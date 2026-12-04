<?php

namespace App\Models;

use App\CardFont;
use App\CardLayout;
use App\Casts\EventCategorySlug;
use App\EventStatus;
use App\MessagePurpose;
use App\RsvpStatus;
use App\Support\CardTextSlots;
use App\Support\EventModules;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'public_id',
    'registration_token',
    'invitation_template_id',
    'title',
    'description',
    'type',
    'status',
    'host_name',
    'host_name_is_organization',
    'partner_name',
    'kicker',
    'headline',
    'invite_line',
    'guest_title_line',
    'message',
    'closing_line',
    'contact_line',
    'venue',
    'address',
    'maps_url',
    'latitude',
    'longitude',
    'cover_path',
    'event_date',
    'starts_at',
    'ends_at',
    'rsvp_deadline',
    'allow_plus_ones',
    'max_plus_ones',
    'max_attendance',
    'special_instructions',
    'meal_preferences_enabled',
    'gift_registry_url',
    'dress_code',
    'bride_name',
    'groom_name',
    'bride_family',
    'groom_family',
    'ceremony_place',
    'reception_venue',
    'reception_time',
    'arrive_by',
    'dress_code_colors',
    'card_design',
    'is_public',
    'enabled_modules',
    'admin_verified_at',
    'admin_verified_by',
    'auto_reminder',
    'reminder_days',
    'auto_reminder_sent_at',
])]
class Event extends Model
{
    public const int TrialGuestLimit = 10;

    /** @use HasFactory<EventFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Event $event): void {
            $event->public_id ??= (string) Str::ulid();
            $event->registration_token ??= Str::random(40);
            $event->enabled_modules = EventModules::normalize(
                is_array($event->enabled_modules) ? $event->enabled_modules : null
            );
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => EventCategorySlug::class,
            'status' => EventStatus::class,
            'event_date' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'rsvp_deadline' => 'datetime',
            'allow_plus_ones' => 'boolean',
            'max_plus_ones' => 'integer',
            'max_attendance' => 'integer',
            'meal_preferences_enabled' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'host_name_is_organization' => 'boolean',
            'dress_code_colors' => 'array',
            'card_design' => 'array',
            'is_public' => 'boolean',
            'enabled_modules' => 'array',
            'admin_verified_at' => 'datetime',
            'auto_reminder' => 'boolean',
            'reminder_days' => 'integer',
            'auto_reminder_sent_at' => 'datetime',
            'package_guest_limit' => 'integer',
            'package_reminder_rounds' => 'integer',
            'package_includes_thanks' => 'boolean',
            'package_price_paid' => 'integer',
            'package_purchased_at' => 'datetime',
        ];
    }

    public function isOngoing(): bool
    {
        if ($this->status !== EventStatus::Published) {
            return false;
        }

        $starts = $this->starts_at ?? $this->event_date;
        $ends = $this->ends_at;

        if ($starts === null) {
            return false;
        }

        if ($starts->isFuture()) {
            return false;
        }

        return $ends === null || $ends->isFuture();
    }

    public function rsvpIsOpen(): bool
    {
        if ($this->rsvp_deadline !== null && $this->rsvp_deadline->isPast()) {
            return false;
        }

        return ! ($this->status?->isTerminal() ?? false);
    }

    public function attendingHeadcount(): int
    {
        return (int) $this->guests()
            ->where('rsvp_status', RsvpStatus::Attending)
            ->sum('party_size');
    }

    public function hasAttendanceCapacity(int $partySize = 1): bool
    {
        if ($this->max_attendance === null) {
            return true;
        }

        return ($this->attendingHeadcount() + $partySize) <= $this->max_attendance;
    }

    /**
     * Keep event_date in sync when starts_at is the primary schedule field.
     */
    public function syncScheduleFromStartsAt(): void
    {
        if ($this->starts_at !== null) {
            $this->event_date = $this->starts_at;
        }
    }

    public function moduleEnabled(string $key): bool
    {
        return EventModules::enabled($this->enabled_modules, $key);
    }

    public function registrationUrl(): string
    {
        return route('events.register.show', $this->registration_token);
    }

    public function rotateRegistrationToken(): void
    {
        $this->forceFill(['registration_token' => Str::random(40)])->save();
    }

    public function isAdminVerified(): bool
    {
        return $this->admin_verified_at !== null;
    }

    /**
     * Hosts save a draft or submit for admin verification. They never publish themselves.
     */
    public function statusForHostSave(string $intent = 'draft'): EventStatus
    {
        if ($intent === 'submit') {
            return EventStatus::PendingReview;
        }

        if ($this->exists && $this->status === EventStatus::Published) {
            return EventStatus::Published;
        }

        if ($this->exists && $this->status === EventStatus::Completed) {
            return EventStatus::Completed;
        }

        return EventStatus::Draft;
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_verified_by');
    }

    /**
     * @return BelongsTo<Package, $this>
     */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * @return HasMany<WalletTransaction, $this>
     */
    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function hasPackage(): bool
    {
        return $this->package_purchased_at !== null;
    }

    public function trialGuestsRemaining(): ?int
    {
        if (! $this->user?->isLead()) {
            return null;
        }

        $listed = array_key_exists('guests_count', $this->getAttributes())
            ? (int) $this->guests_count
            : $this->guests()->count();

        return max(0, self::TrialGuestLimit - $listed);
    }

    /**
     * How many messages of a purpose the purchased package still covers.
     */
    public function packageAllowanceLeft(MessagePurpose $purpose): int
    {
        if (! $this->hasPackage()) {
            return 0;
        }

        $allowance = match ($purpose) {
            MessagePurpose::Invitation => $this->package_guest_limit,
            MessagePurpose::Reminder => $this->package_guest_limit * $this->package_reminder_rounds,
            MessagePurpose::Thanks => $this->package_includes_thanks ? $this->package_guest_limit : 0,
            MessagePurpose::Pledge => 0,
            MessagePurpose::Trial => 0,
        };

        $used = $this->messages()
            ->where('purpose', $purpose)
            ->where('covered_by_package', true)
            ->count();

        return max(0, $allowance - $used);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<InvitationTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(InvitationTemplate::class, 'invitation_template_id');
    }

    /**
     * @return HasMany<Guest, $this>
     */
    public function guests(): HasMany
    {
        return $this->hasMany(Guest::class);
    }

    /**
     * @return HasMany<Pledge, $this>
     */
    public function pledges(): HasMany
    {
        return $this->hasMany(Pledge::class);
    }

    /**
     * @return HasMany<BudgetItem, $this>
     */
    public function budgetItems(): HasMany
    {
        return $this->hasMany(BudgetItem::class);
    }

    /**
     * @return HasMany<Committee, $this>
     */
    public function committees(): HasMany
    {
        return $this->hasMany(Committee::class);
    }

    /**
     * @return HasMany<EventTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(EventTask::class);
    }

    /**
     * @return HasMany<Vendor, $this>
     */
    public function vendors(): HasMany
    {
        return $this->hasMany(Vendor::class);
    }

    /**
     * @return HasMany<OutboundMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(OutboundMessage::class);
    }

    /**
     * @param  Builder<Event>  $query
     * @return Builder<Event>
     */
    #[Scope]
    protected function upcoming(Builder $query): Builder
    {
        return $query
            ->where('status', EventStatus::Published)
            ->where('is_public', true)
            ->where('event_date', '>=', now()->startOfDay())
            ->orderBy('event_date');
    }

    public function hostsLabel(): string
    {
        if ($this->partner_name) {
            return $this->host_name.' & '.$this->partner_name;
        }

        return $this->host_name;
    }

    public function cardHeadline(): string
    {
        return $this->headline ?: ($this->template?->shownHeadline() ?: __('You are invited'));
    }

    public function cardMessage(): ?string
    {
        return $this->message ?: $this->template?->shownMessage();
    }

    /**
     * Extra lines a wedding card can print in the details it already shows.
     *
     * @return list<string>
     */
    public function weddingCardLines(): array
    {
        if ($this->type?->slug !== 'wedding') {
            return [];
        }

        $lines = [];
        $couple = trim(implode(' & ', array_filter([$this->bride_name, $this->groom_name])));

        if ($couple !== '') {
            $lines[] = $couple;
        }

        if (filled($this->bride_family)) {
            $lines[] = __('Bride’s family: :name', ['name' => $this->bride_family]);
        }

        if (filled($this->groom_family)) {
            $lines[] = __('Groom’s family: :name', ['name' => $this->groom_family]);
        }

        if (filled($this->ceremony_place)) {
            $lines[] = __('Vows at :place', ['place' => $this->ceremony_place]);
        }

        if (filled($this->arrive_by)) {
            $lines[] = __('Arrive by :time', ['time' => $this->arrive_by]);
        }

        return $lines;
    }

    /**
     * @return HasMany<GuestGroup, $this>
     */
    public function guestGroups(): HasMany
    {
        return $this->hasMany(GuestGroup::class)->orderBy('name');
    }

    /**
     * The template look with the host's own changes on top.
     *
     * @return array{paper: string, ink: string, accent: string, font: CardFont, layout: CardLayout, background_url: ?string, portrait_url: ?string, portrait_slot: ?array{shape: string}}
     */
    public function cardDesign(): array
    {
        $design = $this->template?->design() ?? InvitationTemplate::defaultDesign();
        $custom = $this->card_design ?? [];

        foreach (['paper', 'ink', 'accent'] as $color) {
            if (filled($custom[$color] ?? null)) {
                $design[$color] = $custom[$color];
            }
        }

        $design['font'] = CardFont::tryFrom((string) ($custom['font'] ?? '')) ?? $design['font'];
        $design['layout'] = CardLayout::tryFrom((string) ($custom['layout'] ?? '')) ?? $design['layout'];

        if (filled($custom['background_path'] ?? null)) {
            $design['background_url'] = '/storage/'.ltrim(str_replace('\\', '/', $custom['background_path']), '/');
        } elseif (! empty($custom['hide_background'])) {
            $design['background_url'] = null;
        }

        $usingTemplateArt = ! filled($custom['background_path'] ?? null) && empty($custom['hide_background']);

        if (! $usingTemplateArt) {
            $design['portrait_url'] = null;
            $design['portrait_slot'] = null;
            // Canva exports are full-bleed artwork; keep the scene layout so the picture is visible.
            $design['scene'] = filled($custom['canva_design_id'] ?? null) ? 'canva' : null;
        } elseif (filled($custom['portrait_path'] ?? null)) {
            $design['portrait_url'] = '/storage/'.ltrim(str_replace('\\', '/', $custom['portrait_path']), '/');
        }

        $slotSource = isset($custom['text_slots']) && is_array($custom['text_slots'])
            ? $custom['text_slots']
            : (is_array($design['text_slots'] ?? null) ? $design['text_slots'] : null);

        $design['text_slots'] = InvitationTemplate::placedTextSlots(
            CardTextSlots::normalize($slotSource),
            is_string($design['scene'] ?? null) ? $design['scene'] : null,
        );

        return $design;
    }

    /**
     * Colours for this event's box on the events list.
     *
     * Host edits sit on top of the chosen template. Events with no card yet use the default palette.
     *
     * @return array{paper: string, ink: string, accent: string}
     */
    public function listCardPalette(): array
    {
        $design = $this->cardDesign();
        $fallback = InvitationTemplate::defaultDesign();
        $palette = [];

        foreach (['paper', 'ink', 'accent'] as $color) {
            $palette[$color] = self::hexColor($design[$color] ?? null) ?? $fallback[$color];
        }

        return $palette;
    }

    private static function hexColor(mixed $color): ?string
    {
        if (! is_string($color) || preg_match('/^#[0-9A-Fa-f]{6}$/', $color) !== 1) {
            return null;
        }

        return $color;
    }

    public function cardKicker(): string
    {
        if (filled($this->kicker)) {
            return $this->kicker;
        }

        return $this->template?->category?->label() ?? $this->type?->label() ?? __('Invitation');
    }

    public function guestMatchingCode(string $code): ?Guest
    {
        $code = trim($code);

        if ($code === '') {
            return null;
        }

        $token = $this->passToken($code);

        if ($token !== null) {
            return $this->soleGuest('token', $token);
        }

        return $this->soleGuest('serial', strtoupper($code));
    }

    /**
     * Admit only when one guest on this event owns the exact card number or code.
     */
    private function soleGuest(string $column, string $value): ?Guest
    {
        $guests = $this->guests()->where($column, $value)->limit(2)->get();

        if ($guests->count() !== 1) {
            return null;
        }

        return $guests->first();
    }

    /**
     * The invitation or door link is the code. Anything else is a card number.
     */
    private function passToken(string $code): ?string
    {
        $path = parse_url($code, PHP_URL_PATH);

        if (! is_string($path)) {
            return null;
        }

        if (preg_match('#^/(?:i|check-in)/([A-Za-z0-9]{20,80})/?$#', $path, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }
}
