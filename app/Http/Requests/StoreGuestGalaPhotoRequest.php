<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGuestGalaPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'caption' => $this->filled('caption') ? trim((string) $this->input('caption')) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $maxKb = max(1, (int) config('events.gala_max_kilobytes', 4096));

        return [
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb],
            'caption' => ['nullable', 'string', 'max:200'],
        ];
    }
}
