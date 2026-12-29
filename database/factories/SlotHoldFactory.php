<?php

namespace Database\Factories;

use App\Models\SlotHold;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlotHold>
 */
class SlotHoldFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => User::factory()->state(['role' => 'customer']),
            'start_at' => now()->addDay()->setTime(10, 0),
            'segments' => [],
            'expires_at' => now()->addMinutes(SlotHold::MINUTES),
        ];
    }
}
