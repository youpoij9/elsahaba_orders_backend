<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'display_id'       => $this->display_id,
            'customer_name'    => $this->customer_name,
            'type'             => $this->type->value,
            'status'           => $this->status->value,
            'van'              => VanResource::make($this->whenLoaded('van')),
            'items'            => OrderItemResource::collection($this->whenLoaded('orderItems')),
            'created_by'       => UserResource::make($this->whenLoaded('createdBy')),
            'approved_by'      => UserResource::make($this->whenLoaded('approvedBy')),
            'approved_at'      => $this->approved_at?->toDateTimeString(),
            'rejected_at'      => $this->rejected_at?->toDateTimeString(),
            'rejection_reason' => $this->rejection_reason,
            'created_at'       => $this->created_at->toDateTimeString(),
            'items_count'      => $this->whenLoaded('orderItems', fn () => $this->orderItems->count(), $this->order_items_count ?? null),
            'activity_log'     => $this->whenLoaded('activityLogs', fn () =>
                $this->activityLogs->map(function ($log) {
                    $meta = $log->metadata;
                    if (is_array($meta)) {
                        if (isset($meta['from'])) {
                            $meta['from'] = trans("logs.statuses.{$meta['from']}");
                        }
                        if (isset($meta['to'])) {
                            $meta['to'] = trans("logs.statuses.{$meta['to']}");
                        }
                        if (isset($meta['resolution'])) {
                            $meta['resolution'] = trans("logs.statuses.{$meta['resolution']}");
                        }
                        if (isset($meta['status'])) {
                            $meta['status'] = trans("logs.statuses.{$meta['status']}");
                        }
                    }
                    return [
                        'action'     => trans("logs.actions.{$log->action}"),
                        'metadata'   => $meta,
                        'actor'      => $log->relationLoaded('user') ? [
                            'id'   => $log->user?->id,
                            'name' => $log->user?->name,
                        ] : null,
                        'created_at' => $log->created_at?->toDateTimeString(),
                    ];
                })
            ),
        ];
    }
}

