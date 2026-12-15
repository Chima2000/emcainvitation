<?php

namespace App\Http\Requests;

use App\GuestGender;
use App\Models\Event;
use App\Support\EventPledgeGate;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if (filled($this->input('website'))) {
            return [
                'website' => ['nullable', 'string', 'max:200'],
            ];
        }

        $event = Event::query()
            ->where('registration_token', $this->route('token'))
            ->first();

        $gated = $event instanceof Event && EventPledgeGate::requiresPaidPledge($event);

        return [
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', Rule::enum(GuestGender::class)],
            'party_size' => ['nullable', 'integer', 'min:1', 'max:30'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'pledge_amount' => [$gated ? 'prohibited' : 'nullable', 'integer', 'min:0', 'max:100000000'],
            'pledge_tier_id' => [
                Rule::requiredIf($gated),
                'nullable',
                'integer',
                Rule::exists('event_pledge_tiers', 'id')->where(
                    fn ($query) => $event instanceof Event ? $query->where('event_id', $event->id) : $query->whereRaw('0 = 1')
                ),
            ],
            'pledge_notes' => ['nullable', 'string', 'max:1000'],
            'website' => ['nullable', 'string', 'max:200'],
        ];
    }
}
