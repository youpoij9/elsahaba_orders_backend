<?php

namespace App\Http\Controllers;

use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Http\Resources\OrderResource;
use App\Http\Traits\ApiResponse;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Van;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    use ApiResponse;

    /**
     * Get aggregated summary counts of orders grouped by status.
     * Supports date_from / date_to to scope the counts.
     */
    public function summary(Request $request): JsonResponse
    {
        $query = Order::select('status', DB::raw('count(*) as total'))
            ->groupBy('status');

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $counts = $query->pluck('total', 'status')
            ->map(fn($val) => (int) $val);

        return $this->success($counts);
    }

    /**
     * Get paginated orders with filters.
     */
    public function orders(Request $request): JsonResponse
    {
        $query = Order::with(['van', 'createdBy'])
            ->withCount('orderItems as items_count');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('van_id')) {
            $query->where('van_id', $request->van_id);
        }
        if ($request->filled('customer_name')) {
            $query->where('customer_name', 'like', '%' . $request->customer_name . '%');
        }
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate(20);

        return $this->success($orders);
    }

    /**
     * Get full order detail including detailed item histories and audit log.
     */
    public function show(Order $order): JsonResponse
    {
        $order->load([
            'orderItems.product', 
            'orderItems.claimedBy',
            'orderItems.preparedBy', 
            'orderItems.reviewedBy', 
            'van', 
            'createdBy', 
            'approvedBy', 
            'activityLogs.user'
        ]);

        // Ensure logs are sorted oldest to newest
        $order->setRelation('activityLogs', $order->activityLogs->sortBy('created_at')->values());

        return $this->success(new OrderResource($order));
    }

    /**
     * Generate an aggregated shortage report using a single DB query.
     */
    public function shortageReport(Request $request): JsonResponse
    {
        $query = OrderItem::select([
                'products.name as product_name',
                DB::raw('COUNT(order_items.id) as total_events'),
                DB::raw('SUM(order_items.ordered_qty - order_items.actual_qty) as total_qty_shortage'),
                DB::raw("SUM(CASE WHEN order_items.status = '" . OrderItemStatus::ShortageUnresolved->value . "' THEN 1 ELSE 0 END) as genuine_shortages"),
                DB::raw("SUM(CASE WHEN order_items.status = '" . OrderItemStatus::CountCorrected->value . "' THEN 1 ELSE 0 END) as corrected_counts"),
                DB::raw("SUM(CASE WHEN order_items.status = '" . OrderItemStatus::ExcessReturned->value . "' THEN 1 ELSE 0 END) as excess_returned"),
            ])
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('order_items.status', [
                OrderItemStatus::ShortageUnresolved->value,
                OrderItemStatus::CountCorrected->value,
                OrderItemStatus::ExcessReturned->value,
            ]);

        if ($request->filled('date_from')) {
            $query->whereDate('order_items.created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('order_items.created_at', '<=', $request->date_to);
        }
        if ($request->filled('product_id')) {
            $query->where('order_items.product_id', $request->product_id);
        }

        $results = $query->groupBy('order_items.product_id', 'products.name')
            ->orderByDesc('total_qty_shortage')
            ->get();

        return $this->success($results);
    }

    /**
     * Top N products by shortage event count — for the dashboard alert panel.
     */
    public function shortageSummary(Request $request): JsonResponse
    {
        $limit = min((int) $request->input('limit', 5), 20);

        $query = OrderItem::select([
                'products.id as product_id',
                'products.name as product_name',
                DB::raw('COUNT(order_items.id) as total_events'),
                DB::raw('SUM(order_items.ordered_qty - order_items.actual_qty) as total_qty_shortage'),
            ])
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->whereIn('order_items.status', [
                OrderItemStatus::ShortageUnresolved->value,
                OrderItemStatus::CountCorrected->value,
                OrderItemStatus::ExcessReturned->value,
            ]);

        if ($request->filled('date_from')) {
            $query->whereDate('order_items.created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('order_items.created_at', '<=', $request->date_to);
        }

        $results = $query
            ->groupBy('order_items.product_id', 'products.id', 'products.name')
            ->orderByDesc('total_qty_shortage')
            ->limit($limit)
            ->get();

        return $this->success($results);
    }

    /**
     * Per-van order summary + shortage count for the van performance table.
     */
    public function vanSummary(Request $request): JsonResponse
    {
        $dateFrom = $request->input('date_from');
        $dateTo   = $request->input('date_to');

        // Base order counts per van
        $vanStats = DB::table('orders')
            ->join('vans', 'vans.id', '=', 'orders.van_id')
            ->select([
                'vans.id as van_id',
                'vans.name as van_name',
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw("SUM(CASE WHEN orders.status = 'delivered' THEN 1 ELSE 0 END) as delivered"),
                DB::raw("SUM(CASE WHEN orders.status = 'dispatched' THEN 1 ELSE 0 END) as dispatched"),
                DB::raw("SUM(CASE WHEN orders.status = 'pending_preparation' OR orders.status = 'ready_for_review' THEN 1 ELSE 0 END) as in_progress"),
            ])
            ->when($dateFrom, fn($q) => $q->whereDate('orders.created_at', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->whereDate('orders.created_at', '<=', $dateTo))
            ->groupBy('vans.id', 'vans.name')
            ->get()
            ->keyBy('van_id');

        // Shortage events per van
        $shortageStats = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->select([
                'orders.van_id',
                DB::raw('COUNT(order_items.id) as shortage_events'),
            ])
            ->whereIn('order_items.status', [
                OrderItemStatus::ShortageUnresolved->value,
                OrderItemStatus::CountCorrected->value,
                OrderItemStatus::ExcessReturned->value,
            ])
            ->whereNotNull('orders.van_id')
            ->when($dateFrom, fn($q) => $q->whereDate('order_items.created_at', '>=', $dateFrom))
            ->when($dateTo,   fn($q) => $q->whereDate('order_items.created_at', '<=', $dateTo))
            ->groupBy('orders.van_id')
            ->pluck('shortage_events', 'van_id');

        // Driver names per van
        $driverNames = DB::table('van_user')
            ->join('users', 'users.id', '=', 'van_user.user_id')
            ->select('van_user.van_id', DB::raw("STRING_AGG(users.name, ', ') as drivers"))
            ->groupBy('van_user.van_id')
            ->pluck('drivers', 'van_id');

        // Also include vans with zero orders (show them with unassigned or no-order rows)
        $allVans = DB::table('vans')->whereNull('deleted_at')->get();

        $result = $allVans->map(function ($van) use ($vanStats, $shortageStats, $driverNames) {
            $stats = $vanStats->get($van->id);
            return [
                'van_id'          => $van->id,
                'van_name'        => $van->name,
                'drivers'         => $driverNames->get($van->id) ?? null,
                'total_orders'    => $stats?->total_orders ?? 0,
                'delivered'       => $stats?->delivered ?? 0,
                'dispatched'      => $stats?->dispatched ?? 0,
                'in_progress'     => $stats?->in_progress ?? 0,
                'shortage_events' => $shortageStats->get($van->id, 0),
            ];
        });

        return $this->success($result);
    }

    /**
     * Daily order counts by type — for the trend chart.
     */
    public function ordersOverTime(Request $request): JsonResponse
    {
        $dateFrom = $request->input('date_from', now()->subDays(29)->toDateString());
        $dateTo   = $request->input('date_to',   now()->toDateString());

        $rows = DB::table('orders')
            ->select([
                DB::raw('DATE(created_at) as date'),
                'type',
                DB::raw('COUNT(*) as count'),
                DB::raw("SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected"),
            ])
            ->whereDate('created_at', '>=', $dateFrom)
            ->whereDate('created_at', '<=', $dateTo)
            ->groupBy(DB::raw('DATE(created_at)'), 'type')
            ->orderBy('date')
            ->get();

        // Pivot: group by date, then merge types
        $byDate = [];
        foreach ($rows as $row) {
            $d = $row->date;
            if (!isset($byDate[$d])) {
                $byDate[$d] = ['date' => $d, 'customer_order' => 0, 'van_allocation' => 0, 'rejected' => 0];
            }
            $byDate[$d][$row->type]  = (int) $row->count;
            $byDate[$d]['rejected'] += (int) $row->rejected;
        }

        return $this->success(array_values($byDate));
    }
}
