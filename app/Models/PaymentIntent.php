<?php

namespace App\Models;

use App\PaymentIntentPurpose;
use App\PaymentIntentStatus;
use Database\Factories\PaymentIntentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'event_id',
    'top_up_request_id',
    'package_id',
    'purpose',
    'provider',
    'provider_reference',
    'checkout_url',
    'amount',
    'currency',
    'status',
    'meta',
    'provider_payload',
    'verified_at',
])]
class PaymentIntent extends Model
{
    /** @use HasFactory<PaymentIntentFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'provider' => 'manual',
        'currency' => 'TZS',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purpose' => PaymentIntentPurpose::class,
            'status' => PaymentIntentStatus::class,
            'amount' => 'integer',
            'meta' => 'array',
            'provider_payload' => 'array',
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<TopUpRequest, $this>
     */
    public function topUpRequest(): BelongsTo
    {
        return $this->belongsTo(TopUpRequest::class);
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function isPending(): bool
    {
        return in_array($this->status, [PaymentIntentStatus::Pending, PaymentIntentStatus::Processing], true);
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentIntentStatus::Paid;
    }
}
