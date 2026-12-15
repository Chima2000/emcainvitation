<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEventSettingsRequest extends FormRequest
{
    use AuthorizesOwnedEvent;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'rsvp_deadline' => $this->filled('rsvp_deadline') ? $this->input('rsvp_deadline') : null,
            'max_plus_ones' => $this->filled('max_plus_ones') ? $this->input('max_plus_ones') : null,
            'max_attendance' => $this->filled('max_attendance') ? $this->input('max_attendance') : null,
            'allow_plus_ones' => $this->boolean('allow_plus_ones'),
            'meal_preferences_enabled' => $this->boolean('meal_preferences_enabled'),
            'is_public' => $this->boolean('is_public'),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'timezone' => ['required', 'timezone:all'],
            'rsvp_deadline' => ['nullable', 'date'],
            'allow_plus_ones' => ['required', 'boolean'],
            'max_plus_ones' => ['nullable', 'integer', 'min:0', 'max:20'],
            'max_attendance' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'meal_preferences_enabled' => ['required', 'boolean'],
            'is_public' => ['required', 'boolean'],
        ];
    }

    public function getRedirectUrl(): string
    {
        $event = $this->route('event');

        return route('events.settings', $event);
    }
}
