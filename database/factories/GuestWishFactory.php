<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestWish;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestWish>
 */
class GuestWishFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'guest_id' => Guest::factory(),
            'body' => fake()->sentence(12),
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
