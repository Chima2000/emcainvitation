<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\GiftRegistryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GiftRegistryItem>
 */
class GiftRegistryItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'title' => fake()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'url' => fake()->optional()->url(),
            'quantity' => 1,
            'sort_order' => 0,
        ];
    }
}
