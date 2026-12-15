<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class CustomizePasswordRequest extends FormRequest
{
    protected $redirectRoute = 'profile.edit';

    public function authorize(): bool
    {
        $user = $this->user();

        return $user instanceof User && $user->mustChangePassword();
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }
}
