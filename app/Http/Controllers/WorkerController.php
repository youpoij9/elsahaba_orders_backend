<?php

namespace App\Http\Controllers;

use App\Enums\OrderItemStatus;
use App\Enums\OrderStatus;
use App\Events\ShortageDetected;
use App\Http\Requests\ResolveItemRequest;
use App\Http\Requests\SubmitItemRequest;
use App\Http\Resources\OrderItemResource;
use App\Http\Resources\OrderResource;
use App\Http\Traits\ApiResponse;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WorkerController extends Controller
{
    use ApiResponse;

    public function __construct(private readonly OrderService $orderService) {}

    public function orders(Request $request): JsonResponse
    {
        $orders = Order::where('status', OrderStatus::PendingPreparation)
            ->with(['van', 'createdBy'])
            ->withCount([
                'orderItems as items_total',
                'orderItems as items_prepared' => function ($query) {
                    $query->where('status', '!=', OrderItemStatus::Pending);
                }
            ])
            ->latest()
            ->paginate(20);

        return $this->success(OrderResource::collection($orders)->response()->getData(true));
    }

    public function claim(OrderItem $item, Request $request): JsonResponse
    {
        $order = $item->order;

        if ($order->status !== OrderStatus::PendingPreparation) {
            return $this->error('Order is locked.', null, 423);
        }

        try {
            $user = $request->user();

            $updatedItem = DB::transaction(function () use ($item, $user) {
                $lockedItem = OrderItem::lockForUpdate()->findOrFail($item->id);

                if ($lockedItem->claimed_by !== null && $lockedItem->claimed_by !== $user->id) {
                    throw new \Exception('Item already claimed by another user', 409);
                }

                if ($lockedItem->claimed_by === null) {
                    $lockedItem->update([
                        'claimed_by' => $user->id,
                        'claimed_at' => now(),
                    ]);
                }

                return $lockedItem;
            });

            $updatedItem->load('claimedBy', 'preparedBy', 'reviewedBy');
            return $this->success(new OrderItemResource($updatedItem));
        } catch (\Exception $e) {
            if ($e->getCode() === 409) {
                // Fetch the claiming user to provide a better error message
                $claimingUser = $item->fresh()->claimedBy;
                return $this->error('Item already claimed by ' . ($claimingUser->name ?? 'another user'), null, 409);
            }
            throw $e;
        }
    }

    public function submit(OrderItem $item, SubmitItemRequest $request): JsonResponse
    {
        $order = $item->order;

        if ($order->status !== OrderStatus::PendingPreparation) {
            return $this->error('Order is locked.', null, 423);
        }

        $user = $request->user();

        if ($item->claimed_by !== $user->id) {
            return $this->error('You have not claimed this item.', null, 403);
        }

        $actualQty = (float) $request->actual_qty;
        $orderedQty = (float) $item->ordered_qty;

        $newStatus = $actualQty < $orderedQty
            ? OrderItemStatus::ShortageUnresolved
            : OrderItemStatus::Prepared;

        $item->update([
            'actual_qty'  => $actualQty,
            'status'      => $newStatus,
            'prepared_by' => $user->id,
            'prepared_at' => now(),
        ]);

        if ($newStatus === OrderItemStatus::ShortageUnresolved) {
            ShortageDetected::dispatch($order, $item, $user);
        }

        $this->checkOrderCompletion($order);

        $item->load('claimedBy', 'preparedBy', 'reviewedBy');
        return $this->success(new OrderItemResource($item));
    }

    public function resolve(OrderItem $item, ResolveItemRequest $request): JsonResponse
    {
        $order = $item->order;

        if ($order->status !== OrderStatus::PendingPreparation) {
            return $this->error('Order is locked.', null, 423);
        }

        $resolution = OrderItemStatus::from($request->resolution);
        
        $updateData = ['status' => $resolution];

        if ($resolution === OrderItemStatus::CountCorrected) {
            $updateData['actual_qty'] = $request->actual_qty;
        } elseif ($resolution === OrderItemStatus::ExcessReturned) {
            $updateData['actual_qty'] = $item->ordered_qty;
        }

        $item->update($updateData);

        $this->checkOrderCompletion($order);

        $item->load('claimedBy', 'preparedBy', 'reviewedBy');
        return $this->success(new OrderItemResource($item));
    }

    private function checkOrderCompletion(Order $order): void
    {
        // Check if there are any pending items left
        $hasPending = $order->orderItems()->where('status', OrderItemStatus::Pending)->exists();

        if (! $hasPending) {
            // All items are prepared (or resolved), order is ready for review
            $this->orderService->transitionTo($order, OrderStatus::ReadyForReview, auth()->user());
        }
    }
}
