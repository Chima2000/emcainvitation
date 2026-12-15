<?php

namespace App\Models;

use App\MeetingAttendance;
use App\Models\Concerns\HasPublicId;
use Database\Factories\CommitteeMeetingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['event_id', 'committee_id', 'held_at', 'title', 'agenda', 'minutes'])]
class CommitteeMeeting extends Model
{
    /** @use HasFactory<CommitteeMeetingFactory> */
    use HasFactory, HasPublicId, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'held_at' => 'datetime',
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
     * @return BelongsTo<Committee, $this>
     */
    public function committee(): BelongsTo
    {
        return $this->belongsTo(Committee::class);
    }

    /**
     * @return BelongsToMany<Guest, $this>
     */
    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(Guest::class, 'committee_meeting_guest')
            ->withPivot('attendance')
            ->orderBy('name');
    }

    public function attendanceFor(Guest $guest): ?MeetingAttendance
    {
        $value = $guest->pivot->attendance ?? null;

        return is_string($value) ? MeetingAttendance::tryFrom($value) : null;
    }
}
