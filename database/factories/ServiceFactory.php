<?php

namespace Database\Factories;

use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Haircut', 'Hair Color', 'Pedicure', 'Facial', 'Makeup', 'Manicure']).' '.fake()->word(),
            'category' => fake()->randomElement(['Hair', 'Nails', 'Skin', 'Makeup', 'Other']),
            'description' => fake()->sentence(),
            'duration_minutes' => fake()->randomElement([30, 45, 60, 90, 120]),
            'price' => fake()->randomFloat(2, 150, 3000),
            'is_active' => true,
        ];
    }
}
