<?php

namespace App\Http\Requests;

use App\RsvpStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RsvpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'meal_preference' => $this->filled('meal_preference') ? $this->input('meal_preference') : null,
            'website' => $this->filled('website') ? $this->input('website') : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        // Filled honeypot skips real validation so the controller can fake success.
        if (filled($this->input('website'))) {
            return [
                'website' => ['nullable', 'string', 'max:200'],
            ];
        }

        return [
            'rsvp_status' => ['required', Rule::in([RsvpStatus::Attending->value, RsvpStatus::Declined->value])],
            'party_size' => ['required_if:rsvp_status,attending', 'nullable', 'integer', 'min:1', 'max:30'],
            'meal_preference' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'string', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rsvp_status.required' => __('Please tell the host whether you can attend.'),
            'rsvp_status.in' => __('Please tell the host whether you can attend.'),
            'party_size.required_if' => __('Please say how many people are coming.'),
        ];
    }
}
