<?php

namespace Database\Factories;

use App\EventStatus;
use App\Models\Event;
use App\Models\User;
use App\PaymentStatus;
use App\Support\EventModules;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'public_id' => (string) Str::ulid(),
            'registration_token' => Str::random(40),
            'title' => fake()->sentence(3),
            'type' => fake()->randomElement(['wedding', 'sendoff', 'kitchen_party', 'birthday', 'corporate', 'other']),
            'status' => EventStatus::Draft,
            'timezone' => 'Africa/Dar_es_Salaam',
            'host_name' => fake()->firstName(),
            'venue' => fake()->city(),
            'event_date' => now()->addMonth(),
            'starts_at' => now()->addMonth(),
            'allow_plus_ones' => true,
            'enabled_modules' => EventModules::defaults(),
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EventStatus::Draft,
        ]);
    }

    public function paid(): static
    {
        return $this->afterCreating(function (Event $event): void {
            $event->forceFill([
                'payment_status' => PaymentStatus::Paid,
                'package_guest_limit' => 100,
                'package_reminder_rounds' => 1,
                'package_includes_thanks' => false,
                'package_price_paid' => 120000,
                'package_purchased_at' => now(),
            ])->save();
        });
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EventStatus::Published,
            'is_public' => true,
            'admin_verified_at' => now(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EventStatus::Cancelled,
        ]);
    }
}
