<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'order_id',
        'user_id',
        'action',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata'   => 'array',
            'created_at' => 'datetime',  // DB column uses useCurrent(); cast so it's a Carbon instance
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function update(array $attributes = [], array $options = [])
    {
        throw new \Exception('Order activity logs are append-only and cannot be updated.');
    }

    public function delete()
    {
        throw new \Exception('Order activity logs are append-only and cannot be deleted.');
    }
}
