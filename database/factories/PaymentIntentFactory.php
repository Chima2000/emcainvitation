<?php

namespace Database\Factories;

use App\Models\PaymentIntent;
use App\Models\User;
use App\PaymentIntentPurpose;
use App\PaymentIntentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<PaymentIntent>
 */
class PaymentIntentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'purpose' => PaymentIntentPurpose::WalletTopUp,
            'provider' => 'manual',
            'provider_reference' => 'pi_'.Str::lower(Str::random(16)),
            'amount' => fake()->numberBetween(5000, 100000),
            'currency' => 'TZS',
            'status' => PaymentIntentStatus::Pending,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => PaymentIntentStatus::Paid,
            'verified_at' => now(),
        ]);
    }
}
