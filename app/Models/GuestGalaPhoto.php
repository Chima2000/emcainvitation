<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use Database\Factories\GuestGalaPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable(['event_id', 'guest_id', 'path', 'caption'])]
class GuestGalaPhoto extends Model
{
    /** @use HasFactory<GuestGalaPhotoFactory> */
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

    public function publicUrl(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}
