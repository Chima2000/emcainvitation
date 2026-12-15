<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\MeetingAttendance;
use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCommitteeMeetingRequest extends FormRequest
{
    use AuthorizesOwnedEvent;

    public function getRedirectUrl(): string
    {
        $event = $this->route('event');

        if (! $event instanceof Event) {
            return parent::getRedirectUrl();
        }

        return route('events.committees.index', [
            'event' => $event,
            'modal' => 'meeting',
        ]);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'agenda' => $this->filled('agenda') ? $this->input('agenda') : null,
            'minutes' => $this->filled('minutes') ? $this->input('minutes') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $event = $this->route('event');
        $eventId = $event instanceof Event ? $event->id : 0;

        return [
            'committee_id' => [
                'required',
                'integer',
                Rule::exists('committees', 'id')->where('event_id', $eventId),
            ],
            'held_at' => ['required', 'date'],
            'title' => ['required', 'string', 'max:160'],
            'agenda' => ['nullable', 'string', 'max:5000'],
            'minutes' => ['nullable', 'string', 'max:10000'],
            'attendance' => ['nullable', 'array'],
            'attendance.*' => ['required', Rule::enum(MeetingAttendance::class)],
        ];
    }
}
