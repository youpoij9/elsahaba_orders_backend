<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
use App\Models\Van;
use App\Models\User;
use App\Enums\OrderStatus;
use App\Enums\OrderType;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_name' => $this->faker->company(),
            'type' => OrderType::CustomerOrder,
            'status' => OrderStatus::PendingPreparation,
            'van_id' => Van::factory(),
            'created_by' => User::factory(),
            'approved_by' => null,
            'approved_at' => null,
            'rejected_at' => null,
            'rejection_reason' => null,
        ];
    }
}
