<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesPhoneInput;
use App\Models\User;
use App\PhoneInput;
use App\Rules\TanzanianPhoneNumber;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreHostRequest extends FormRequest
{
    use NormalizesPhoneInput;

    protected $redirectRoute = 'admin.users.index';

    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->exists('phone')) {
            $this->merge([
                'phone' => preg_replace('/\s+/', '', (string) $this->input('phone')) ?? '',
            ]);
        }

        if ($this->exists('email')) {
            $this->merge([
                'email' => mb_strtolower(trim((string) $this->input('email'))),
            ]);
        }
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'phone' => ['required', 'string', new TanzanianPhoneNumber(PhoneInput::International), Rule::unique('users', 'phone')],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.unique' => __('This host is already registered and cannot be onboarded again.'),
            'email.unique' => __('This host is already registered and cannot be onboarded again.'),
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $alreadyRegistered = __('This host is already registered and cannot be onboarded again.');

                if (! $validator->errors()->has('phone') && User::phoneIsRegistered((string) $this->input('phone'))) {
                    $validator->errors()->add('phone', $alreadyRegistered);
                }

                if (! $validator->errors()->has('email') && User::emailIsRegistered((string) $this->input('email'))) {
                    $validator->errors()->add('email', $alreadyRegistered);
                }
            },
        ];
    }
}
