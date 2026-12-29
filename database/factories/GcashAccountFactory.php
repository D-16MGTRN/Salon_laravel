<?php

namespace Database\Factories;

use App\Models\GcashAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GcashAccount>
 */
class GcashAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'number' => fake()->numerify('09#########'),
        ];
    }
}
