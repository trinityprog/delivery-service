<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id'        => Tenant::factory(),
            'external_id'      => null,
            'customer_name'    => $this->faker->name(),
            'phone'            => $this->faker->phoneNumber(),
            'pickup_address'   => $this->faker->address(),
            'delivery_address' => $this->faker->address(),
            'delivery_date'    => $this->faker->dateTimeBetween('now', '+30 days')->format('Y-m-d'),
            'status'           => OrderStatus::New,
        ];
    }

    public function stale(): static
    {
        return $this->state(['created_at' => now()->subHour()]);
    }
}
