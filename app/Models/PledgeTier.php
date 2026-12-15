<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\PledgeTierFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['label', 'amount', 'sort_order'])]
class PledgeTier extends Model
{
    /** @use HasFactory<PledgeTierFactory> */
    use HasFactory;

    use HasPublicId;

    protected $table = 'event_pledge_tiers';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'sort_order' => 'integer',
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
     * @return HasMany<Pledge, $this>
     */
    public function pledges(): HasMany
    {
        return $this->hasMany(Pledge::class, 'pledge_tier_id');
    }
}
