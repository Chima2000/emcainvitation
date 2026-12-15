<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestGalaPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestGalaPhoto>
 */
class GuestGalaPhotoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'guest_id' => Guest::factory(),
            'path' => 'guest-gala/'.fake()->uuid().'.jpg',
            'caption' => fake()->optional()->sentence(3),
        ];
    }

    public function forGuest(Guest $guest): static
    {
        return $this->state(fn (): array => [
            'event_id' => $guest->event_id,
            'guest_id' => $guest->id,
        ]);
    }
}
