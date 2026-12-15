<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\GiftRegistryItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['event_id', 'title', 'description', 'url', 'quantity', 'sort_order'])]
class GiftRegistryItem extends Model
{
    /** @use HasFactory<GiftRegistryItemFactory> */
    use HasFactory;

    use HasPublicId;
    use SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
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
     * @return HasMany<GiftRegistryClaim, $this>
     */
    public function claims(): HasMany
    {
        return $this->hasMany(GiftRegistryClaim::class);
    }

    public function claimedCount(): int
    {
        if ($this->relationLoaded('claims')) {
            return $this->claims->count();
        }

        return $this->claims()->count();
    }

    public function remaining(): int
    {
        return max(0, $this->quantity - $this->claimedCount());
    }

    public function isAvailable(): bool
    {
        return $this->remaining() > 0;
    }
}
