<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Models\Committee;
use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddCommitteeGuestsRequest extends FormRequest
{
    use AuthorizesOwnedEvent;

    public function getRedirectUrl(): string
    {
        $event = $this->route('event');
        $committee = $this->route('committee');

        if (! $event instanceof Event || ! $committee instanceof Committee) {
            return parent::getRedirectUrl();
        }

        return route('events.committees.index', [
            'event' => $event,
            'edit' => $committee->getRouteKey(),
        ]);
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('guest_ids')) {
            $this->merge([
                'participant_ids' => $this->input('guest_ids'),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $event = $this->route('event');
        $eventId = $event instanceof Event ? $event->id : 0;

        return [
            'participant_ids' => ['required', 'array', 'min:1'],
            'participant_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('guests', 'id')->where('event_id', $eventId),
            ],
        ];
    }
}
