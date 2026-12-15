<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\PledgeStatus;
use Database\Factories\PledgeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['guest_id', 'pledge_tier_id', 'donor_name', 'phone', 'amount', 'status', 'note', 'guest_reported_paid_at'])]
class Pledge extends Model
{
    /** @use HasFactory<PledgeFactory> */
    use HasFactory;

    use HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'status' => PledgeStatus::class,
            'guest_reported_paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Guest, $this>
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }

    /**
     * @return BelongsTo<PledgeTier, $this>
     */
    public function tier(): BelongsTo
    {
        return $this->belongsTo(PledgeTier::class, 'pledge_tier_id');
    }
}
