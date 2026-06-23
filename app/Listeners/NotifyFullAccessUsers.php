<?php

namespace App\Listeners;

use App\Events\ShortageDetected;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class NotifyFullAccessUsers implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(ShortageDetected $event): void
    {
        Log::info('ShortageDetected', [
            'order_id'   => $event->order->id,
            'item_id'    => $event->item->id,
            'worker_id'  => $event->worker->id,
            'product_id' => $event->item->product_id,
            'ordered'    => $event->item->ordered_qty,
            'actual'     => $event->item->actual_qty,
        ]);
    }
}
