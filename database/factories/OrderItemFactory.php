<?php

namespace Database\Factories;

use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
use App\Models\Order;
use App\Models\Product;
use App\Enums\OrderItemStatus;

class OrderItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'order_id' => Order::factory(),
            'product_id' => Product::factory(),
            'ordered_qty' => $this->faker->randomFloat(2, 1, 100),
            'actual_qty' => null,
            'status' => OrderItemStatus::Pending,
            'claimed_by' => null,
            'claimed_at' => null,
            'prepared_by' => null,
            'prepared_at' => null,
            'reviewed_by' => null,
            'reviewed_at' => null,
        ];
    }
}
