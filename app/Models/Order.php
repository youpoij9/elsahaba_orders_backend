<?php

namespace App\Models;

use App\Constants\Roles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Enums\OrderStatus;
use App\Enums\OrderType;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_name',
        'type',
        'status',
        'van_id',
        'created_by',
        'approved_by',
        'approved_at',
        'rejected_at',
        'rejection_reason',
        'reviewing_by',
        'reviewing_since',
    ];

    protected function casts(): array
    {
        return [
            'type'             => OrderType::class,
            'status'           => OrderStatus::class,
            'approved_at'      => 'datetime',
            'rejected_at'      => 'datetime',
            'reviewing_since'  => 'datetime',
        ];
    }

    /** Lock TTL in minutes. */
    public const LOCK_TTL = 60;

    public function isLockedByOther(int $userId): bool
    {
        if (! $this->reviewing_by || $this->reviewing_by === $userId) {
            return false;
        }
        // Expired?
        if ($this->reviewing_since && $this->reviewing_since->diffInMinutes(now()) >= self::LOCK_TTL) {
            return false;
        }
        return true;
    }

    public function getDisplayIdAttribute(): string
    {
        return $this->created_at->format('Ymd') . '-' . $this->id;
    }

    public function van()
    {
        return $this->belongsTo(Van::class);
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function reviewingBy()
    {
        return $this->belongsTo(User::class, 'reviewing_by');
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function items()
    {
        return $this->orderItems();
    }

    public function activityLogs()
    {
        return $this->hasMany(OrderActivityLog::class);
    }

    /**
     * Scope orders visible to the given user.
     * Full-access roles see all; drivers/sales reps see only their van's orders.
     */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        // Workers also need to see all orders so they can prepare them.
        if ($user->hasAnyRole(array_merge(Roles::ALL_ORDER_VIEWERS, [Roles::WORKER]))) {
            return $query;
        }

        // Driver / sales_rep — restrict to orders assigned to their van(s) OR created by them
        $vanIds = $user->vans()->pluck('vans.id');

        return $query->where(function ($q) use ($vanIds, $user) {
            $q->whereIn('van_id', $vanIds)
              ->orWhere('created_by', $user->id);
        });
    }

    public function logActivity(User $user, string $action, array $metadata = []): void
    {
        $this->activityLogs()->create([
            'user_id' => $user->id,
            'action' => $action,
            'metadata' => $metadata,
        ]);
    }
}
