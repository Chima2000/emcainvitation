<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Support\EventContributionAccounts;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEventContributionAccountsRequest extends FormRequest
{
    use AuthorizesOwnedEvent;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [];

        foreach (EventContributionAccounts::Channels as $channel) {
            $rules['contribution_pay_accounts.'.$channel] = ['nullable', 'string', 'max:160'];
        }

        return $rules;
    }
}
