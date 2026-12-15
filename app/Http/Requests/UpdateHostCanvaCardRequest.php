<?php

namespace App\Http\Requests;

use App\CardFont;
use App\CardLayout;
use App\Models\InvitationTemplate;
use App\Support\CardTextSlots;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateHostCanvaCardRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $template = $this->route('template');

        return $user !== null
            && ! $user->isLead()
            && ! $user->isSuperAdmin()
            && $template instanceof InvitationTemplate
            && $template->isHostCard()
            && (int) $template->user_id === (int) $user->id;
    }

    protected function prepareForValidation(): void
    {
        $slots = $this->input('text_slots');

        if (is_string($slots)) {
            $decoded = json_decode($slots, true);
            $slots = is_array($decoded) ? $decoded : null;
        }

        $this->merge([
            'default_headline' => $this->filled('default_headline') ? $this->input('default_headline') : null,
            'default_message' => $this->filled('default_message') ? $this->input('default_message') : null,
            'text_slots' => is_array($slots) ? CardTextSlots::normalize($slots) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $color = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        return [
            'name' => ['required', 'string', 'max:80'],
            'category' => ['required', 'string', Rule::exists('event_categories', 'slug')->where('is_active', true)],
            'default_headline' => ['nullable', 'string', 'max:160'],
            'default_message' => ['nullable', 'string', 'max:2000'],
            'paper' => $color,
            'ink' => $color,
            'accent' => $color,
            'font' => ['required', Rule::enum(CardFont::class)],
            'layout' => ['required', Rule::enum(CardLayout::class)],
            'text_slots' => ['nullable', 'array'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $slots = $this->input('text_slots');

                if (! is_array($slots)) {
                    return;
                }

                foreach (array_keys($slots) as $key) {
                    if (! in_array($key, CardTextSlots::Keys, true)) {
                        $validator->errors()->add('text_slots', __('That text block cannot be positioned.'));
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'paper' => __('Paper colour'),
            'ink' => __('Text colour'),
            'accent' => __('Accent colour'),
            'default_headline' => __('Card headline'),
            'default_message' => __('Message on the card'),
            'text_slots' => __('Text positions'),
        ];
    }
}
