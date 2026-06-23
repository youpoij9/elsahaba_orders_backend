<?php

namespace Database\Factories;

use App\Models\Van;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Van>
 */
class VanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Van ' . $this->faker->unique()->numberBetween(1, 100),
            'status' => 'active',
        ];
    }
}
