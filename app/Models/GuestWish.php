<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\GuestWishFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['event_id', 'guest_id', 'body'])]
class GuestWish extends Model
{
    /** @use HasFactory<GuestWishFactory> */
    use HasFactory;

    use HasPublicId;
    use SoftDeletes;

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
}
