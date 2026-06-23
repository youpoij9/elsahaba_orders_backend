<?php

namespace App\Services;

use App\Constants\Roles;
use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Exceptions\InvalidStatusTransitionException;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Legal status transition map.
     * Key = current status value, Value = array of allowed next status values.
     */
    private const TRANSITIONS = [
        'awaiting_approval'   => ['pending_preparation', 'rejected'],
        'pending_preparation' => ['ready_for_review'],
        'ready_for_review'    => ['dispatched'],
        'dispatched'          => ['delivered'],
    ];


    /**
     * Create an order with its line items.
     * Full-access users skip the approval queue.
     */
    public function create(array $data, User $createdBy): Order
    {
        $isFullAccess = $createdBy->hasAnyRole(Roles::FULL_ACCESS);

        // Always start at awaiting_approval so the admin can manually approve it
        $initialStatus = $isFullAccess
            ? OrderStatus::PendingPreparation
            : OrderStatus::AwaitingApproval;

        return DB::transaction(function () use ($data, $createdBy, $initialStatus) {
            /** @var Order $order */
            $order = Order::create([
                'customer_name' => $data['customer_name'],
                'type'          => $data['type'],
                'van_id'        => $data['van_id'] ?? null,
                'status'        => $initialStatus,
                'created_by'    => $createdBy->id,
            ]);

            foreach ($data['items'] as $item) {
                $order->orderItems()->create([
                    'product_id'  => $item['product_id'],
                    'ordered_qty' => $item['ordered_qty'],
                    'status'      => OrderItemStatus::Pending,
                ]);
            }

            $totalQty = collect($data['items'])->sum('ordered_qty');
            $order->logActivity($createdBy, 'order_created', [
                'status' => $initialStatus->value,
                'items_count' => count($data['items']),
                'qty' => $totalQty,
            ]);

            return $order->load('orderItems.product', 'van', 'createdBy');
        });
    }

    /**
     * Approve an awaiting order, transitioning it to pending_preparation.
     */
    public function approve(Order $order, User $approvedBy): Order
    {
        $order = $this->transitionTo($order, OrderStatus::PendingPreparation, $approvedBy);

        $order->update([
            'approved_by' => $approvedBy->id,
            'approved_at' => now(),
        ]);

        return $order->fresh();
    }

    /**
     * Reject an awaiting order with a reason.
     */
    public function reject(Order $order, User $rejectedBy, string $reason): Order
    {
        $order = $this->transitionTo($order, OrderStatus::Rejected, $rejectedBy);

        $order->update([
            'rejected_at'      => now(),
            'rejection_reason' => $reason,
        ]);

        return $order->fresh();
    }

    /**
     * Central transition method — validates legality, updates status, logs activity.
     *
     * @throws InvalidStatusTransitionException
     */
    public function transitionTo(Order $order, OrderStatus $newStatus, User $actor): Order
    {
        $currentValue = $order->status->value;
        $newValue     = $newStatus->value;

        $allowed = self::TRANSITIONS[$currentValue] ?? [];

        if (! in_array($newValue, $allowed, true)) {
            throw new InvalidStatusTransitionException($currentValue, $newValue);
        }

        $order->update(['status' => $newStatus]);

        $order->logActivity($actor, 'status_changed', [
            'from' => $currentValue,
            'to'   => $newValue,
        ]);

        return $order->fresh();
    }
}
