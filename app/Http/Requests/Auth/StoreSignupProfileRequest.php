<?php

namespace App\Http\Requests\Auth;

use App\Support\PendingHostSignup;
use App\Support\WorldLocations;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreSignupProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return app(PendingHostSignup::class)->isVerified($this)
            && app(PendingHostSignup::class)->details($this) !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return WorldLocations::rules($this->all(), required: true);
    }
}
