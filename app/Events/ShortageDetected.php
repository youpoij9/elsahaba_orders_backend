<?php

namespace App\Events;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ShortageDetected
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public bool $afterCommit = true;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public Order $order,
        public OrderItem $item,
        public User $worker
    ) {}
}
