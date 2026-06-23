<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'product'     => ProductResource::make($this->whenLoaded('product')),
            'ordered_qty' => $this->ordered_qty,
            'actual_qty'  => $this->actual_qty,
            'driver_qty'  => $this->driver_qty,
            'status'      => $this->status->value,
            'claimed_by'  => UserResource::make($this->whenLoaded('claimedBy')),
            'prepared_by' => UserResource::make($this->whenLoaded('preparedBy')),
            'reviewed_by' => UserResource::make($this->whenLoaded('reviewedBy')),
            'claimed_at'  => $this->claimed_at,
            'prepared_at' => $this->prepared_at,
        ];
    }
}

