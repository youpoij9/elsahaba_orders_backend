<?php

namespace App\Http\Controllers;

use App\Constants\Roles;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Http\Traits\ApiResponse;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly OrderService $orderService) {}

    /**
     * Paginated order list with filters.
     * Drivers/sales reps only see orders for their vans (via scopeForUser).
     */
    public function index(Request $request): JsonResponse
    {
        $query = Order::forUser($request->user())
            ->with(['van', 'createdBy'])
            ->withCount('orderItems');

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
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('created_by')) {
            $query->where('created_by', $request->created_by);
        }
        if ($request->filled('driver_id')) {
            $query->whereHas('van.users', function ($q) use ($request) {
                $q->where('users.id', $request->driver_id);
            });
        }
        if ($request->filled('prepared_by')) {
            $query->whereHas('orderItems', function ($q) use ($request) {
                $q->where('prepared_by', $request->prepared_by);
            });
        }

        $orders = $query->latest()->paginate(20);

        return $this->success(OrderResource::collection($orders)->response()->getData(true));
    }

    /**
     * Single order with full eager-loaded data.
     * Drivers/sales reps can only see orders assigned to their van.
     */
    public function show(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if (! $user->hasAnyRole(Roles::ALL_ORDER_VIEWERS)) {
            $visible = Order::forUser($user)->where('id', $order->id)->exists();
            if (! $visible) {
                return $this->error(__('orders.forbidden'), null, 403);
            }
        }

        $order->load('orderItems.product', 'orderItems.claimedBy', 'orderItems.preparedBy', 'orderItems.reviewedBy', 'van', 'createdBy', 'approvedBy', 'activityLogs.user');

        return $this->success(new OrderResource($order));
    }

    /**
     * Create order (full-access users) — skips approval queue.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->create($request->validated(), $request->user());

        return $this->success(new OrderResource($order), __('orders.created_successfully'), 201);
    }



    /**
     * Approve an awaiting order (full-access only).
     */
    public function approve(Request $request, Order $order): JsonResponse
    {
        $order = $this->orderService->approve($order, $request->user());
        $order->load('orderItems.product', 'orderItems.claimedBy', 'orderItems.preparedBy', 'orderItems.reviewedBy', 'van', 'createdBy', 'approvedBy', 'activityLogs.user');

        return $this->success(new OrderResource($order), __('orders.approved_successfully'));
    }

    /**
     * Reject an awaiting order with a reason (full-access only).
     */
    public function reject(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ], [
            'reason.required' => __('orders.reason_required'),
        ]);

        $order = $this->orderService->reject($order, $request->user(), $request->reason);
        $order->load('orderItems.product', 'orderItems.claimedBy', 'orderItems.preparedBy', 'orderItems.reviewedBy', 'van', 'createdBy', 'activityLogs.user');

        return $this->success(new OrderResource($order), __('orders.rejected_successfully'));
    }

    /**
     * PDF import stub — not implemented yet.
     */
    public function pdfParse(): JsonResponse
    {
        return response()->json([
            'data'    => null,
            'message' => __('orders.pdf_parse_not_implemented'),
            'errors'  => null,
        ], 501);
    }

    public function pdfConfirm(): JsonResponse
    {
        return response()->json([
            'data'    => null,
            'message' => __('orders.pdf_confirm_not_implemented'),
            'errors'  => null,
        ], 501);
    }
}
