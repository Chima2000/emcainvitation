<?php

namespace Database\Factories;

use App\Models\Event;
use App\Models\Guest;
use App\RsvpStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Guest>
 */
class GuestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory()->published(),
            'name' => fake()->name(),
            'party_size' => 1,
            'is_vip' => false,
            'rsvp_status' => RsvpStatus::Pending,
            'serial' => 'EM-'.fake()->unique()->numerify('######'),
            'token' => Str::random(40),
            'card_issued_at' => now(),
        ];
    }

    public function awaitingCard(): static
    {
        return $this->state(fn (array $attributes): array => [
            'claim_token' => Str::random(40),
            'card_issued_at' => null,
        ]);
    }

    /**
     * Indicate that the guest has accepted the invitation.
     */
    public function attending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'rsvp_status' => RsvpStatus::Attending,
        ]);
    }

    public function vip(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_vip' => true,
        ]);
    }
}
