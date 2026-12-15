<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Models\Committee;
use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventCommitteeRequest extends FormRequest
{
    use AuthorizesOwnedEvent;

    public function getRedirectUrl(): string
    {
        $event = $this->route('event');
        $committee = $this->route('committee');

        if (! $event instanceof Event) {
            return parent::getRedirectUrl();
        }

        if ($committee instanceof Committee) {
            return route('events.committees.index', [
                'event' => $event,
                'edit' => $committee->getRouteKey(),
            ]);
        }

        $modal = $this->input('kind') === 'sub' ? 'sub' : 'main';

        return route('events.committees.index', [
            'event' => $event,
            'modal' => $modal,
        ]);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('door_guest_ids')) {
            $this->merge(['door_guest_ids' => []]);
        }

        $this->merge([
            'secretary_guest_id' => $this->filled('secretary_guest_id') ? $this->input('secretary_guest_id') : null,
            'treasurer_guest_id' => $this->filled('treasurer_guest_id') ? $this->input('treasurer_guest_id') : null,
            'parent_id' => $this->filled('parent_id') ? $this->input('parent_id') : null,
            'kind' => $this->input('kind', $this->filled('parent_id') ? 'sub' : 'main'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $event = $this->route('event');
        $eventId = $event instanceof Event ? $event->id : 0;
        $committee = $this->route('committee');
        $isUpdate = $committee instanceof Committee;

        return [
            'kind' => ['nullable', Rule::in(['main', 'sub'])],
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('committees', 'name')
                    ->where('event_id', $eventId)
                    ->ignore($isUpdate ? $committee->id : null),
            ],
            'parent_id' => [
                Rule::excludeIf($isUpdate),
                'nullable',
                'integer',
                Rule::exists('committees', 'id')->where(fn ($query) => $query
                    ->where('event_id', $eventId)
                    ->whereNull('parent_id')),
            ],
            'leader_guest_id' => [
                'required',
                'integer',
                Rule::exists('guests', 'id')->where('event_id', $eventId),
            ],
            'secretary_guest_id' => [
                'nullable',
                'integer',
                'different:leader_guest_id',
                'different:treasurer_guest_id',
                Rule::exists('guests', 'id')->where('event_id', $eventId),
            ],
            'treasurer_guest_id' => [
                'nullable',
                'integer',
                'different:leader_guest_id',
                'different:secretary_guest_id',
                Rule::exists('guests', 'id')->where('event_id', $eventId),
            ],
            'participant_ids' => ['required', 'array', 'min:1'],
            'participant_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('guests', 'id')->where('event_id', $eventId),
            ],
            'is_door' => ['boolean'],
            'door_guest_ids' => ['array'],
            'door_guest_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('guests', 'id')->where('event_id', $eventId),
            ],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $hasParticipantErrors = collect($validator->errors()->keys())
                    ->contains(fn (string $key): bool => str_starts_with($key, 'participant_ids.'));

                if ($validator->errors()->hasAny(['leader_guest_id', 'participant_ids']) || $hasParticipantErrors) {
                    return;
                }

                $participantIds = array_map('intval', $this->input('participant_ids', []));
                $chairId = $this->integer('leader_guest_id');

                if (! in_array($chairId, $participantIds, true)) {
                    $validator->errors()->add('leader_guest_id', __('The committee leader must also be selected as a participant.'));
                }

                foreach (['secretary_guest_id', 'treasurer_guest_id'] as $officer) {
                    if ($this->filled($officer) && ! in_array($this->integer($officer), $participantIds, true)) {
                        $validator->errors()->add($officer, __('Each officer must also be selected as a participant.'));
                    }
                }

                $event = $this->route('event');
                $committee = $this->route('committee');
                $creatingMain = ! $committee instanceof Committee
                    && ($this->input('kind') === 'main' || ! $this->filled('parent_id'));

                if ($creatingMain && $event instanceof Event) {
                    $alreadyHasMain = $event->committees()
                        ->whereNull('parent_id')
                        ->exists();

                    if ($alreadyHasMain) {
                        $validator->errors()->add('kind', __('This event already has a main committee.'));
                    }
                }

                $creatingOrUpdatingSub = $committee instanceof Committee
                    ? ! $committee->isRoot()
                    : ($this->input('kind') === 'sub' || $this->filled('parent_id'));

                if ($creatingMain && $this->boolean('is_door')) {
                    $validator->errors()->add('is_door', __('The door team must be a sub-committee under the main committee.'));
                }

                if (! $this->boolean('is_door')) {
                    return;
                }

                if (! $creatingOrUpdatingSub && ! ($committee instanceof Committee && $committee->is_door)) {
                    $validator->errors()->add('is_door', __('The door team must be a sub-committee under the main committee.'));

                    return;
                }

                $doorGuestIds = array_map('intval', $this->input('door_guest_ids', []));

                if ($doorGuestIds === [] || array_diff($doorGuestIds, $participantIds) !== []) {
                    $validator->errors()->add('door_guest_ids', __('Each door link must belong to a selected member of this committee.'));
                }

                $alreadyHasDoor = Committee::query()
                    ->where('event_id', $event instanceof Event ? $event->id : 0)
                    ->where('is_door', true)
                    ->when($committee instanceof Committee, fn ($query) => $query->whereKeyNot($committee->id))
                    ->exists();

                if ($alreadyHasDoor) {
                    $validator->errors()->add('is_door', __('This event already has a door committee.'));
                }
            },
        ];
    }
}
