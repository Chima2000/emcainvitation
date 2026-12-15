<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Models\Event;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class RenameEventTableRequest extends FormRequest
{
    use AuthorizesOwnedEvent;

    protected function prepareForValidation(): void
    {
        $this->merge([
            'from' => trim((string) $this->input('from', '')),
            'to' => trim((string) $this->input('to', '')),
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from' => ['required', 'string', 'max:40'],
            'to' => ['required', 'string', 'max:40'],
        ];
    }

    /**
     * @return array<int, \Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $event = $this->route('event');

                if (! $event instanceof Event) {
                    return;
                }

                $from = $this->string('from')->toString();

                if (! $event->guests()->where('table_name', $from)->exists()) {
                    $validator->errors()->add('from', __('That table was not found.'));
                }
            },
        ];
    }
}
