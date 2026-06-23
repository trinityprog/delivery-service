<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class CourierFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tenant_id'    => Tenant::factory(),
            'name'         => $this->faker->name(),
            'phone'        => $this->faker->phoneNumber(),
            'vehicle_type' => $this->faker->randomElement(['car', 'motorcycle', 'bicycle']),
            'active'       => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }
}
