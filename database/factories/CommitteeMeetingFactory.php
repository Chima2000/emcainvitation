<?php

namespace Database\Factories;

use App\Models\Committee;
use App\Models\CommitteeMeeting;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommitteeMeeting>
 */
class CommitteeMeetingFactory extends Factory
{
    protected $model = CommitteeMeeting::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'committee_id' => Committee::factory(),
            'held_at' => now()->subDay(),
            'title' => fake()->sentence(3),
            'agenda' => fake()->paragraph(),
            'minutes' => fake()->paragraph(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (CommitteeMeeting $meeting): void {
            if ($meeting->committee_id && ! $meeting->event_id) {
                $meeting->event_id = Committee::query()->whereKey($meeting->committee_id)->value('event_id');
            }
        });
    }
}
