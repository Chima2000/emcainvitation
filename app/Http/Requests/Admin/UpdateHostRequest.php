<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesPhoneInput;
use App\Models\User;
use App\PhoneInput;
use App\Rules\TanzanianPhoneNumber;
use App\Support\WorldLocations;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateHostRequest extends FormRequest
{
    use NormalizesPhoneInput;

    protected $errorBag = 'hostEdit';

    public function authorize(): bool
    {
        $account = $this->route('user');

        return $account instanceof User && ($this->user()?->can('update', $account) ?? false);
    }

    public function getRedirectUrl(): string
    {
        $account = $this->route('user');

        if (! $account instanceof User) {
            return parent::getRedirectUrl();
        }

        return route('admin.users.show', [
            'user' => $account,
            'edit' => 1,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:60'],
            'last_name' => ['required', 'string', 'max:60'],
            'phone' => [
                'required',
                'string',
                new TanzanianPhoneNumber(PhoneInput::International),
                Rule::unique('users', 'phone')->ignore($this->route('user')),
            ],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            ...WorldLocations::rules($this->all(), required: false),
        ];
    }
}
