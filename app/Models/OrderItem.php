<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\OrderItemStatus;

class OrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'product_id',
        'ordered_qty',
        'actual_qty',
        'driver_qty',
        'status',
        'claimed_by',
        'claimed_at',
        'prepared_by',
        'prepared_at',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderItemStatus::class,
            'ordered_qty' => 'decimal:2',
            'actual_qty' => 'decimal:2',
            'driver_qty' => 'decimal:2',
            'claimed_at' => 'datetime',
            'prepared_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function claimedBy()
    {
        return $this->belongsTo(User::class, 'claimed_by');
    }

    public function preparedBy()
    {
        return $this->belongsTo(User::class, 'prepared_by');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
