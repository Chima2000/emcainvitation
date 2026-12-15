<?php

namespace App\Models;

use App\Models\Concerns\HasPublicId;
use App\TaskStatus;
use Database\Factories\EventTaskFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'due_on', 'status', 'notes'])]
class EventTask extends Model
{
    /** @use HasFactory<EventTaskFactory> */
    use HasFactory;

    use HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'status' => TaskStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}
