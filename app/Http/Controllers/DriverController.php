<?php

namespace App\Http\Controllers;

use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Http\Resources\OrderItemResource;
use App\Http\Resources\OrderResource;
use App\Http\Traits\ApiResponse;
use App\Http\Requests\ResolveItemRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DriverController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly OrderService $orderService) {}

    /**
     * Return orders in ready_for_review for the driver's van.
     */
    public function index(Request $request): JsonResponse
    {
        $orders = Order::forUser($request->user())
            ->where('status', OrderStatus::ReadyForReview)
            ->with(['van', 'createdBy', 'approvedBy'])
            ->withCount('orderItems')
            ->latest()
            ->paginate(20);

        return $this->success(OrderResource::collection($orders)->response()->getData(true));
    }

    /**
     * Fetch order details including items for the driver.
     */
    public function show(Order $order, Request $request): JsonResponse
    {
        // Enforce scope manually for a single record check
        $visible = Order::forUser($request->user())->where('id', $order->id)->exists();
        if (! $visible) {
            return $this->error(__('orders.forbidden', [], 'en'), null, 403);
        }

        $order->load(['orderItems.product', 'orderItems.claimedBy', 'orderItems.preparedBy', 'orderItems.reviewedBy', 'van', 'createdBy', 'approvedBy', 'reviewingBy', 'activityLogs.user']);

        return $this->success(new OrderResource($order));
    }

    /**
     * Acquire a review lock on an order.
     * Returns 423 if it's locked by someone else.
     */
    public function acquireLock(Order $order, Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        if ($order->isLockedByOther($userId)) {
            $order->load('reviewingBy');
            return $this->error(
                __('orders.locked_by_other', ['name' => $order->reviewingBy?->name ?? 'another user']),
                null,
                423
            );
        }

        $order->update([
            'reviewing_by'    => $userId,
            'reviewing_since' => now(),
        ]);

        return $this->success(['locked' => true]);
    }

    /**
     * Release the review lock (called on unmount).
     */
    public function releaseLock(Order $order, Request $request): JsonResponse
    {
        if ($order->reviewing_by === $request->user()->id) {
            $order->update(['reviewing_by' => null, 'reviewing_since' => null]);
        }

        return $this->success(['released' => true]);
    }

    /**
     * Heartbeat to refresh the lock timestamp.
     */
    public function heartbeat(Order $order, Request $request): JsonResponse
    {
        if ($order->reviewing_by === $request->user()->id) {
            $order->update(['reviewing_since' => now()]);
        }

        return $this->success(['ok' => true]);
    }

    /**
     * Driver reviews an item by submitting the quantity they counted.
     */
    public function reviewItem(OrderItem $item, Request $request): JsonResponse
    {
        $request->validate([
            'driver_qty' => 'required|numeric|min:0'
        ]);

        $order = $item->order;
        if ($order->status !== OrderStatus::ReadyForReview) {
            return $this->error(__('orders.locked_or_invalid_status'), null, 423);
        }

        $driverQty = (float) $request->driver_qty;
        $actualQty = (float) $item->actual_qty;

        if ($driverQty === $actualQty) {
            // Match! Confirm the item.
            $newStatus = $item->status;
            if ($item->status === OrderItemStatus::ShortageUnresolved) {
                // Shortage accepted by driver -> resolve the shortage.
                $newStatus = OrderItemStatus::CountCorrected;
            } elseif ($item->status === OrderItemStatus::Discrepancy) {
                // Was discrepancy, now matches
                $newStatus = OrderItemStatus::Prepared; // or whatever previous status was. Prepared is safe if actual == ordered
                if ($actualQty < $item->ordered_qty) {
                    $newStatus = OrderItemStatus::CountCorrected;
                }
            }

            $item->update([
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'status'      => $newStatus,
                'driver_qty'  => $driverQty,
            ]);

            $order->activityLogs()->create([
                'user_id' => $request->user()->id,
                'action'  => 'driver_item_confirmed',
                'metadata' => [
                    'item_id' => $item->id,
                    'product' => $item->product?->name,
                    'qty'     => $driverQty
                ]
            ]);

        } else {
            // Mismatch! Discrepancy.
            $item->update([
                'reviewed_by' => null, // clear review since it's disputed
                'reviewed_at' => null,
                'status'      => OrderItemStatus::Discrepancy,
                'driver_qty'  => $driverQty,
            ]);

            $order->activityLogs()->create([
                'user_id' => $request->user()->id,
                'action'  => 'driver_item_discrepancy',
                'metadata' => [
                    'item_id'    => $item->id,
                    'product'    => $item->product?->name,
                    'actual_qty' => $actualQty,
                    'driver_qty' => $driverQty
                ]
            ]);
        }

        $item->load('claimedBy', 'preparedBy', 'reviewedBy');
        return $this->success(new OrderItemResource($item));
    }

    /**
     * Driver or Sales Rep marks a discrepancy as physically resolved.
     */
    public function resolveDiscrepancy(OrderItem $item, Request $request): JsonResponse
    {
        $order = $item->order;
        if ($order->status !== OrderStatus::ReadyForReview) {
            return $this->error(__('orders.locked_or_invalid_status'), null, 423);
        }

        if ($item->status !== OrderItemStatus::Discrepancy) {
            return $this->error('Item is not in discrepancy state.', null, 400);
        }

        $request->validate([
            'driver_qty' => 'nullable|numeric|min:0'
        ]);

        $driverQty = $request->has('driver_qty') && $request->driver_qty !== null 
            ? (float) $request->driver_qty 
            : (float) $item->driver_qty;
        
        $item->update([
            'driver_qty'  => $driverQty,
            'actual_qty'  => $driverQty,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'status'      => ($driverQty < $item->ordered_qty) ? OrderItemStatus::CountCorrected : OrderItemStatus::Prepared,
        ]);

        $order->activityLogs()->create([
            'user_id' => $request->user()->id,
            'action'  => 'driver_discrepancy_resolved',
            'metadata' => [
                'item_id'      => $item->id,
                'product'      => $item->product?->name,
                'resolved_qty' => $driverQty
            ]
        ]);

        $item->load('claimedBy', 'preparedBy', 'reviewedBy');
        return $this->success(new OrderItemResource($item));
    }

    public function resolveShortage(OrderItem $item, ResolveItemRequest $request): JsonResponse
    {
        $order = $item->order;
        if ($order->status !== OrderStatus::ReadyForReview) {
            return $this->error(__('orders.locked_or_invalid_status'), null, 423);
        }

        if ($item->status !== OrderItemStatus::ShortageUnresolved) {
            return $this->error('Item is not in shortage state.', null, 400);
        }

        $resolution = OrderItemStatus::from($request->resolution);
        
        $updateData = ['status' => $resolution, 'reviewed_by' => $request->user()->id, 'reviewed_at' => now()];

        if ($resolution === OrderItemStatus::CountCorrected) {
            $updateData['actual_qty'] = $request->actual_qty;
            $updateData['driver_qty'] = $request->actual_qty;
        } elseif ($resolution === OrderItemStatus::ExcessReturned) {
            $updateData['actual_qty'] = $item->ordered_qty;
            $updateData['driver_qty'] = $item->ordered_qty;
        } else {
            // e.g. genuine shortage
            $updateData['driver_qty'] = $item->actual_qty;
        }

        $item->update($updateData);

        $order->activityLogs()->create([
            'user_id' => $request->user()->id,
            'action'  => 'driver_shortage_resolved',
            'metadata' => [
                'item_id'      => $item->id,
                'product'      => $item->product?->name,
                'resolution'   => $resolution->value,
                'resolved_qty' => $updateData['driver_qty']
            ]
        ]);

        $item->load('claimedBy', 'preparedBy', 'reviewedBy');
        return $this->success(new OrderItemResource($item));
    }

    /**
     * Dispatch gate: transition to dispatched if no shortages exist.
     */
    public function dispatchOrder(Order $order, Request $request): JsonResponse
    {
        if ($order->status !== OrderStatus::ReadyForReview) {
            return $this->error(__('orders.locked_or_invalid_status'), null, 423);
        }

        // Dispatch gate: reject if any unresolved shortages exist that haven't been reviewed
        $hasShortages = $order->orderItems()
            ->where('status', OrderItemStatus::ShortageUnresolved)
            ->whereNull('reviewed_by')
            ->exists();
            
        if ($hasShortages) {
            return $this->error(__('orders.cannot_dispatch_shortages'), null, 422);
        }

        // Enforce that all items are reviewed
        $unreviewed = $order->orderItems()->whereNull('reviewed_by')->exists();
        if ($unreviewed) {
            return $this->error(__('orders.cannot_dispatch_unreviewed'), null, 422);
        }

        $order = $this->orderService->transitionTo($order, OrderStatus::Dispatched, $request->user());
        $order->load('orderItems.product', 'orderItems.claimedBy', 'orderItems.preparedBy', 'orderItems.reviewedBy', 'van', 'createdBy', 'approvedBy', 'activityLogs.user');

        return $this->success(new OrderResource($order));
    }

    /**
     * Return orders in dispatched status for the driver.
     */
    public function inTransit(Request $request): JsonResponse
    {
        $orders = Order::forUser($request->user())
            ->where('status', OrderStatus::Dispatched)
            ->with(['van', 'createdBy', 'approvedBy', 'activityLogs'])
            ->withCount('orderItems')
            ->latest()
            ->paginate(20);

        return $this->success(OrderResource::collection($orders)->response()->getData(true));
    }

    /**
     * Mark dispatched order as delivered.
     */
    public function deliverOrder(Order $order, Request $request): JsonResponse
    {
        if ($order->status !== OrderStatus::Dispatched) {
            return $this->error(__('orders.locked_or_invalid_status'), null, 423);
        }

        $order = $this->orderService->transitionTo($order, OrderStatus::Delivered, $request->user());
        $order->load('orderItems.product', 'van', 'createdBy', 'approvedBy', 'activityLogs.user');

        return $this->success(new OrderResource($order));
    }
}
