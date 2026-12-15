<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\AuthorizesOwnedEvent;
use App\Models\Event;
use App\Models\InvitationTemplate;
use App\Support\CardTextSlots;
use App\Support\EventContentModerator;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\Validation\Validator;

class StoreEventRequest extends FormRequest
{
    use AuthorizesOwnedEvent;

    protected $errorBag = 'createEvent';

    protected function getRedirectUrl(): string
    {
        return route('events.index', ['new' => 1]);
    }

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
            'headline' => $this->filled('headline') ? $this->input('headline') : null,
            'hosts_line' => $this->filled('hosts_line') ? $this->input('hosts_line') : null,
            'invite_line' => $this->filled('invite_line') ? $this->input('invite_line') : null,
            'guest_title_line' => $this->filled('guest_title_line') ? $this->input('guest_title_line') : null,
            'closing_line' => $this->filled('closing_line') ? $this->input('closing_line') : null,
            'contact_line' => $this->filled('contact_line') ? $this->input('contact_line') : null,
            'dress_code' => $this->filled('dress_code') ? $this->input('dress_code') : null,
            'bride_name' => $this->filled('bride_name') ? $this->input('bride_name') : null,
            'groom_name' => $this->filled('groom_name') ? $this->input('groom_name') : null,
            'bride_family' => $this->filled('bride_family') ? $this->input('bride_family') : null,
            'groom_family' => $this->filled('groom_family') ? $this->input('groom_family') : null,
            'reception_venue' => $this->filled('reception_venue') ? $this->input('reception_venue') : null,
            'reception_time' => $this->filled('reception_time') ? $this->input('reception_time') : null,
            'dress_code_colors' => is_array($this->input('dress_code_colors'))
                ? array_values(array_filter($this->input('dress_code_colors'), fn (mixed $color): bool => $color !== null && $color !== ''))
                : $this->input('dress_code_colors'),
            'message' => $this->filled('message') ? $this->input('message') : null,
            'description' => $this->filled('description') ? $this->input('description') : null,
            'address' => $this->filled('address') ? $this->input('address') : null,
            'maps_url' => $this->filled('maps_url') ? $this->input('maps_url') : null,
            'ends_at' => $this->filled('ends_at') ? $this->input('ends_at') : null,
            'rsvp_deadline' => $this->filled('rsvp_deadline') ? $this->input('rsvp_deadline') : null,
            'special_instructions' => $this->filled('special_instructions') ? $this->input('special_instructions') : null,
            'gift_registry_url' => $this->filled('gift_registry_url') ? $this->input('gift_registry_url') : null,
            'max_plus_ones' => $this->filled('max_plus_ones') ? $this->input('max_plus_ones') : null,
            'max_attendance' => $this->filled('max_attendance') ? $this->input('max_attendance') : null,
            'allow_plus_ones' => $this->boolean('allow_plus_ones'),
            'meal_preferences_enabled' => $this->boolean('meal_preferences_enabled'),
            'invitation_template_id' => $this->filled('invitation_template_id') ? $this->input('invitation_template_id') : null,
            'timezone' => $this->filled('timezone')
                ? $this->input('timezone')
                : (string) config('events.default_timezone', 'Africa/Dar_es_Salaam'),
            'text_slots' => is_array($slots) ? CardTextSlots::normalize($slots) : null,
            'draft_guests' => $this->normalizeDraftGuests($this->input('draft_guests')),
        ]);

        // These inputs are no longer in the form; keep stored values unless a client still sends them.
        foreach (['latitude', 'longitude', 'ceremony_place', 'arrive_by'] as $legacyField) {
            if ($this->has($legacyField)) {
                $this->merge([$legacyField => $this->filled($legacyField) ? $this->input($legacyField) : null]);
            }
        }

        if ($this->isDraftIntent()) {
            $this->merge([
                'type' => $this->filled('type') ? $this->input('type') : 'other',
                'venue' => $this->filled('venue') ? $this->input('venue') : __('To be confirmed'),
                'event_date' => $this->filled('event_date')
                    ? $this->input('event_date')
                    : now()->addWeek()->timezone(config('app.timezone'))->format('Y-m-d\TH:i'),
            ]);
        }
    }

    private function isDraftIntent(): bool
    {
        $intent = $this->input('intent');

        if ($intent === 'submit') {
            return false;
        }

        if ($intent === 'draft') {
            return true;
        }

        // Create form defaults to draft; updates without intent stay strict.
        return ! $this->route('event') instanceof Event;
    }

    /**
     * @return list<array{name: string, phone: ?string, is_vip: bool}>
     */
    private function normalizeDraftGuests(mixed $value): array
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            $value = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($value)) {
            return [];
        }

        $guests = [];

        foreach ($value as $guest) {
            if (! is_array($guest)) {
                continue;
            }

            $name = trim((string) ($guest['name'] ?? ''));

            if ($name === '') {
                continue;
            }

            $guests[] = [
                'name' => $name,
                'phone' => filled($guest['phone'] ?? null) ? trim((string) $guest['phone']) : null,
                'is_vip' => filter_var($guest['is_vip'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $guests;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $strict = ! $this->isDraftIntent();

        return [
            'title' => ['required', 'string', 'max:120'],
            'type' => [$strict ? 'required' : 'nullable', 'string', $this->categoryRule()],
            'intent' => ['nullable', Rule::in(['draft', 'submit'])],
            'host_name' => ['required', 'string', 'max:120'],
            'host_name_is_organization' => ['required', 'boolean'],
            'show_hosted_by' => ['boolean'],
            'organization_name' => ['nullable', 'required_if_accepted:host_name_is_organization', 'string', 'max:120'],
            'partner_name' => ['nullable', 'string', 'max:120'],
            'kicker' => ['nullable', 'string', 'max:80'],
            'headline' => ['nullable', 'string', 'max:160'],
            'hosts_line' => ['nullable', 'string', 'max:255'],
            'invite_line' => ['nullable', 'string', 'max:255'],
            'guest_title_line' => ['nullable', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:2000'],
            'closing_line' => ['nullable', 'string', 'max:255'],
            'contact_line' => ['nullable', 'string', 'max:160'],
            'venue' => [$strict ? 'required' : 'nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'address' => ['nullable', 'string', 'max:255'],
            'maps_url' => ['nullable', 'string', 'max:500', $this->mapsUrlRule()],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'timezone' => ['nullable', 'timezone:all'],
            'event_date' => [$strict ? 'required' : 'nullable', 'date', 'after_or_equal:today'],
            'ends_at' => ['nullable', 'date', 'after:event_date'],
            'rsvp_deadline' => ['nullable', 'date'],
            'allow_plus_ones' => ['sometimes', 'boolean'],
            'max_plus_ones' => ['nullable', 'integer', 'min:0', 'max:20'],
            'max_attendance' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'special_instructions' => ['nullable', 'string', 'max:2000'],
            'meal_preferences_enabled' => ['sometimes', 'boolean'],
            'gift_registry_url' => ['nullable', 'url', 'max:500'],
            'cover' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.max(1, (int) config('events.cover_max_kilobytes', 5120))],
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
            'dress_code_colors.*' => ['required', 'regex:/\\A#[0-9A-Fa-f]{6}\\z/'],
            'invitation_template_id' => ['nullable', 'integer', Rule::exists('invitation_templates', 'id')],
            'is_public' => ['sometimes', 'boolean'],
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
            'text_slots' => ['nullable', 'array'],
            'draft_guests' => ['nullable', 'array', 'max:50'],
            'draft_guests.*.name' => ['required', 'string', 'max:120'],
            'draft_guests.*.phone' => ['nullable', 'string', 'max:30'],
            'draft_guests.*.is_vip' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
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

    /**
     * Switched-on categories only, though an event may keep a category the admin later switched off.
     */
    protected function categoryRule(): Exists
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
     * Accept Google Maps links or coordinates only — never raw iframe embeds.
     */
    protected function mapsUrlRule(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || $value === '') {
                return;
            }

            if (str_contains(strtolower($value), '<iframe') || str_contains(strtolower($value), 'javascript:')) {
                $fail(__('Paste a Google Maps link, not an embed code.'));

                return;
            }

            if (preg_match('/^-?\d{1,3}(\.\d+)?\s*,\s*-?\d{1,3}(\.\d+)?$/', trim($value)) === 1) {
                return;
            }

            $parts = parse_url($value);

            if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
                $fail(__('Enter a valid Google Maps URL or coordinates.'));

                return;
            }

            if (! in_array(strtolower((string) $parts['scheme']), ['http', 'https'], true)) {
                $fail(__('Enter a valid Google Maps URL or coordinates.'));

                return;
            }

            $host = strtolower((string) $parts['host']);
            $allowed = str_ends_with($host, 'google.com')
                || str_ends_with($host, 'google.co.tz')
                || str_ends_with($host, 'goo.gl')
                || $host === 'maps.app.goo.gl';

            if (! $allowed) {
                $fail(__('Use a Google Maps link (maps.google.com or maps.app.goo.gl).'));
            }
        };
    }
}
