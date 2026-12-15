<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Pledge;
use App\PledgeStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pledge>
 */
class PledgeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'donor_name' => fake()->name(),
            'amount' => fake()->randomElement([10000, 25000, 50000, 100000]),
            'status' => PledgeStatus::Pending,
        ];
    }
}
