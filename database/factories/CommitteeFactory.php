<?php

namespace Database\Factories;

use App\Models\Committee;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Committee>
 */
class CommitteeFactory extends Factory
{
    protected $model = Committee::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'parent_id' => null,
            'name' => fake()->unique()->words(2, true),
            'leader_guest_id' => null,
            'is_door' => false,
            'door_guest_id' => null,
        ];
    }

    public function sub(?Committee $parent = null): static
    {
        return $this->state(function () use ($parent) {
            $parent ??= Committee::factory()->create();

            return [
                'event_id' => $parent->event_id,
                'parent_id' => $parent->id,
            ];
        });
    }

    public function door(): static
    {
        return $this->state(['is_door' => true]);
    }
}
