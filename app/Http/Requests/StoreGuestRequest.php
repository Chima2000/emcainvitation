<?php

namespace App\Http\Requests;

use App\GuestGender;
use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Models\Event;
use App\Models\Guest;
use App\RsvpStatus;
use App\Support\EventPledgeGate;
use App\Support\GuestRoster;
use App\Support\GuestTicketPresets;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreGuestRequest extends FormRequest
{
    use AuthorizesOwnedEvent;

    public function getRedirectUrl(): string
    {
        $event = $this->route('event');

        if (! $event instanceof Event) {
            return parent::getRedirectUrl();
        }

        return route('events.guests.index', [
            'event' => $event,
            'modal' => 'add',
        ]);
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('name') && $this->filled('contact_id')) {
            $contact = $this->user()?->contacts()->find($this->integer('contact_id'));

            if ($contact !== null) {
                $this->merge([
                    'name' => $contact->name,
                    'phone' => $this->filled('phone') ? $this->input('phone') : $contact->phone,
                    'email' => $this->filled('email') ? $this->input('email') : $contact->email,
                    'gender' => $this->filled('gender') ? $this->input('gender') : $contact->gender?->value,
                ]);
            }
        }

        $merged = [
            'phone' => $this->filled('phone') ? $this->input('phone') : null,
            'email' => $this->filled('email') ? $this->input('email') : null,
            'gender' => $this->filled('gender') ? $this->input('gender') : null,
            'notes' => $this->filled('notes') ? $this->input('notes') : null,
            'table_name' => $this->filled('table_name') ? $this->input('table_name') : null,
            'meal_preference' => $this->filled('meal_preference') ? $this->input('meal_preference') : null,
        ];

        $preset = $this->input('ticket_preset');

        if (is_string($preset) && $preset !== '') {
            $merged['party_size'] = GuestTicketPresets::partySizeFor(
                $preset,
                $this->filled('party_size') ? $this->integer('party_size') : null,
            );
        }

        $this->merge($merged);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $event = $this->route('event');
        $gated = $event instanceof Event && EventPledgeGate::requiresPaidPledge($event);
        $creating = $this->isMethod('post');

        $preset = $this->input('ticket_preset');
        $groupPreset = in_array($preset, [GuestTicketPresets::Group, GuestTicketPresets::Wakwe], true);
        $partyMin = $groupPreset ? 2 : 1;
        $presetKeys = $event instanceof Event
            ? GuestTicketPresets::keysFor($event)
            : [GuestTicketPresets::Single, GuestTicketPresets::Couple, GuestTicketPresets::Group];

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', Rule::enum(GuestGender::class)],
            'ticket_preset' => ['nullable', 'string', Rule::in($presetKeys)],
            'party_size' => ['required', 'integer', 'min:'.$partyMin, 'max:30'],
            'table_name' => ['nullable', 'string', 'max:40'],
            'is_vip' => ['sometimes', 'boolean'],
            'rsvp_status' => ['nullable', Rule::enum(RsvpStatus::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'meal_preference' => ['nullable', 'string', 'max:120'],
            'pledge_tier_id' => [
                Rule::excludeIf(! $creating),
                'nullable',
                'integer',
                Rule::requiredIf($creating && $gated && $event->pledgeTiers()->exists()),
                Rule::exists('event_pledge_tiers', 'id')->where(
                    fn ($query) => $event instanceof Event ? $query->where('event_id', $event->id) : $query->whereRaw('0 = 1')
                ),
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
                if ($validator->errors()->hasAny(['name', 'phone', 'email'])) {
                    return;
                }

                $event = $this->route('event');

                if (! $event instanceof Event) {
                    return;
                }

                if ($event->guestSlotsRemaining() === 0) {
                    $validator->errors()->add(
                        'name',
                        $event->user?->isLead()
                            ? __('A trial can list :count guests. Become a host to add more.', [
                                'count' => Event::TrialGuestLimit,
                            ])
                            : __('This event can list :count guests for now.', [
                                'count' => (int) config('events.draft_guest_cap', 500),
                            ]),
                    );

                    return;
                }

                $guest = $this->route('guest');
                $roster = GuestRoster::forEvent($event, $guest instanceof Guest ? $guest->id : null);
                $conflicts = $roster->conflicts($this->string('name')->toString(), $this->input('phone'), $this->input('email'));

                foreach ($conflicts as $field) {
                    $validator->errors()->add($field, $field === 'phone'
                        ? __(':name is already on this event with this phone.', [
                            'name' => $roster->phoneHolder($this->input('phone')) ?? __('This guest'),
                        ])
                        : __('This guest is already on the event.'));
                }
            },
        ];
    }
}
