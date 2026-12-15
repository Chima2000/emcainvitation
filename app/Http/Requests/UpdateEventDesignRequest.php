<?php

namespace App\Http\Requests;

use App\CardFont;
use App\CardLayout;
use App\EventStatus;
use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Models\Event;
use App\Models\InvitationTemplate;
use App\Support\CardTextSlots;
use App\Support\EventContentModerator;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

class UpdateEventDesignRequest extends FormRequest
{
    use AuthorizesOwnedEvent;

    protected function prepareForValidation(): void
    {
        $usesOrganizationName = $this->boolean('host_name_is_organization');
        $organizationName = $this->input('organization_name');
        $slots = $this->input('text_slots');

        if (is_string($slots)) {
            $decoded = json_decode($slots, true);
            $slots = is_array($decoded) ? $decoded : null;
        }

        $this->merge([
            'host_name' => $usesOrganizationName && is_string($organizationName)
                ? trim($organizationName)
                : (string) $this->user()?->name,
            'host_name_is_organization' => $usesOrganizationName,
            'show_hosted_by' => $this->boolean('show_hosted_by'),
            'partner_name' => $this->filled('partner_name') ? $this->input('partner_name') : null,
            'kicker' => $this->filled('kicker') ? $this->input('kicker') : null,
            'invitation_template_id' => $this->filled('invitation_template_id') ? $this->input('invitation_template_id') : null,
            'headline' => $this->filled('headline') ? $this->input('headline') : null,
            'hosts_line' => $this->filled('hosts_line') ? $this->input('hosts_line') : null,
            'invite_line' => $this->filled('invite_line') ? $this->input('invite_line') : null,
            'guest_title_line' => $this->filled('guest_title_line') ? $this->input('guest_title_line') : null,
            'message' => $this->filled('message') ? $this->input('message') : null,
            'closing_line' => $this->filled('closing_line') ? $this->input('closing_line') : null,
            'contact_line' => $this->filled('contact_line') ? $this->input('contact_line') : null,
            'dress_code' => $this->filled('dress_code') ? $this->input('dress_code') : null,
            'bride_name' => $this->filled('bride_name') ? $this->input('bride_name') : null,
            'groom_name' => $this->filled('groom_name') ? $this->input('groom_name') : null,
            'bride_family' => $this->filled('bride_family') ? $this->input('bride_family') : null,
            'groom_family' => $this->filled('groom_family') ? $this->input('groom_family') : null,
            'ceremony_place' => $this->filled('ceremony_place') ? $this->input('ceremony_place') : null,
            'reception_venue' => $this->filled('reception_venue') ? $this->input('reception_venue') : null,
            'reception_time' => $this->filled('reception_time') ? $this->input('reception_time') : null,
            'arrive_by' => $this->filled('arrive_by') ? $this->input('arrive_by') : null,
            'dress_code_colors' => is_array($this->input('dress_code_colors'))
                ? array_values(array_filter($this->input('dress_code_colors'), fn (mixed $color): bool => $color !== null && $color !== ''))
                : $this->input('dress_code_colors'),
            'text_slots' => is_array($slots) ? CardTextSlots::normalize($slots) : null,
        ]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string|Closure>
     */
    public function rules(): array
    {
        $eventRules = [
            'title' => ['required', 'string', 'max:120'],
            'type' => ['required', 'string', $this->categoryRule()],
            'intent' => ['nullable', Rule::in(['draft', 'submit'])],
            'host_name' => ['required', 'string', 'max:120'],
            'host_name_is_organization' => ['required', 'boolean'],
            'show_hosted_by' => ['boolean'],
            'organization_name' => ['nullable', 'required_if_accepted:host_name_is_organization', 'string', 'max:120'],
            'partner_name' => ['nullable', 'string', 'max:120'],
            'kicker' => ['nullable', 'string', 'max:80'],
            'headline' => ['nullable', 'string', 'max:160'],
            'enabled_modules' => ['nullable', 'array'],
            'enabled_modules.check_in' => ['sometimes', 'boolean'],
            'enabled_modules.committees' => ['sometimes', 'boolean'],
            'enabled_modules.messages' => ['sometimes', 'boolean'],
            'enabled_modules.pledges' => ['sometimes', 'boolean'],
            'enabled_modules.budget' => ['sometimes', 'boolean'],
            'enabled_modules.seating' => ['sometimes', 'boolean'],
            'enabled_modules.guest_gala' => ['sometimes', 'boolean'],
            'enabled_modules.guestbook' => ['sometimes', 'boolean'],
            'enabled_modules.gift_registry' => ['sometimes', 'boolean'],
            'enabled_modules.tasks' => ['sometimes', 'boolean'],
            'enabled_modules.vendors' => ['sometimes', 'boolean'],
            'hosts_line' => ['nullable', 'string', 'max:255'],
            'invite_line' => ['nullable', 'string', 'max:255'],
            'guest_title_line' => ['nullable', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:2000'],
            'closing_line' => ['nullable', 'string', 'max:255'],
            'contact_line' => ['nullable', 'string', 'max:160'],
            'venue' => ['required', 'string', 'max:200'],
            'event_date' => ['required', 'date', $this->notBeforeTodayUnlessUnchanged()],
            'dress_code' => ['nullable', 'string', 'max:120'],
            'bride_name' => ['nullable', 'string', 'max:120'],
            'groom_name' => ['nullable', 'string', 'max:120'],
            'bride_family' => ['nullable', 'string', 'max:120'],
            'groom_family' => ['nullable', 'string', 'max:120'],
            'ceremony_place' => ['nullable', 'string', 'max:200'],
            'reception_venue' => ['nullable', 'string', 'max:200'],
            'reception_time' => ['nullable', 'string', 'max:40'],
            'arrive_by' => ['nullable', 'string', 'max:80'],
            'dress_code_colors' => ['nullable', 'array'],
            'dress_code_colors.*' => ['required', 'regex:/\A#[0-9A-Fa-f]{6}\z/'],
            'invitation_template_id' => ['nullable', 'integer', Rule::exists('invitation_templates', 'id')],
            'is_public' => ['sometimes', 'boolean'],
        ];

        if ($this->user()?->isLead()) {
            return [
                ...$eventRules,
                'status' => ['nullable', Rule::enum(EventStatus::class)],
                'text_slots' => ['nullable', 'array'],
            ];
        }

        $color = ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'];

        return [
            ...$eventRules,
            'paper' => $color,
            'ink' => $color,
            'accent' => $color,
            'font' => ['required', Rule::enum(CardFont::class)],
            'layout' => ['required', Rule::enum(CardLayout::class)],
            'background' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_background' => ['sometimes', 'boolean'],
            'hide_template_background' => ['sometimes', 'boolean'],
            'portrait' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_portrait' => ['sometimes', 'boolean'],
            'intro_video' => ['nullable', 'file', 'mimetypes:video/mp4,video/webm,video/quicktime', 'max:20480'],
            'remove_intro_video' => ['sometimes', 'boolean'],
            'text_slots' => ['nullable', 'array'],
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
            'background' => __('Background picture'),
            'portrait' => __('Your photo'),
            'intro_video' => __('Intro video'),
            'text_slots' => __('Text positions'),
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $templateId = $this->input('invitation_template_id');
                $template = $templateId ? InvitationTemplate::query()->find($templateId) : null;

                if ($template instanceof InvitationTemplate) {
                    if ($this->user()?->isLead() && $template->host_only) {
                        $validator->errors()->add(
                            'invitation_template_id',
                            __('This template is for hosts. Choose another, or become a host.'),
                        );
                    }

                    if ($template->user_id && (int) $template->user_id !== (int) $this->user()?->id) {
                        $validator->errors()->add(
                            'invitation_template_id',
                            __('That card belongs to another host.'),
                        );
                    }
                }

                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $event = $this->route('event');
                app(EventContentModerator::class)->validateSubmit(
                    $validator,
                    $this->all(),
                    $this->user(),
                    $event instanceof Event ? $event : null,
                );
            },
        ];
    }

    private function categoryRule(): Exists
    {
        $event = $this->route('event');
        $currentType = $event instanceof Event ? $event->getRawOriginal('type') : null;

        return Rule::exists('event_categories', 'slug')->where(
            fn (Builder $query) => $query->where('is_active', true)->when(
                $currentType,
                fn (Builder $query) => $query->orWhere('slug', $currentType),
            ),
        );
    }

    /**
     * A new date cannot be before today. An event that is already in the past may keep its saved date.
     */
    private function notBeforeTodayUnlessUnchanged(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $chosen = Carbon::parse((string) $value)->timezone(config('app.timezone'));
            $today = now()->timezone(config('app.timezone'))->startOfDay();

            if ($chosen->greaterThanOrEqualTo($today)) {
                return;
            }

            $event = $this->route('event');
            $stored = $event instanceof Event
                ? $event->event_date->timezone(config('app.timezone'))->format('Y-m-d H:i')
                : null;

            if ($stored !== null && $chosen->format('Y-m-d H:i') === $stored) {
                return;
            }

            $fail(__('Choose today or a later date.'));
        };
    }
}
