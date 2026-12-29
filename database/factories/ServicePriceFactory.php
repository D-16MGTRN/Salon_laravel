<?php

namespace Database\Factories;

use App\Models\Service;
use App\Models\ServicePrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServicePrice>
 */
class ServicePriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'price' => fake()->randomFloat(2, 150, 3000),
            'changed_by' => null,
        ];
    }
}
