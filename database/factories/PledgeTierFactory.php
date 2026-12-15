<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\PledgeTier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PledgeTier>
 */
class PledgeTierFactory extends Factory
{
    protected $model = PledgeTier::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'label' => fake()->randomElement(['Standard', 'VIP table', 'Family table']),
            'amount' => fake()->randomElement([50000, 100000, 250000]),
            'sort_order' => 0,
        ];
    }
}
