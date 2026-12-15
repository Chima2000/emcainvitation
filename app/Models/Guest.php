<?php

namespace App\Models;

use App\GuestGender;
use App\Models\Concerns\HasPublicId;
use App\RsvpStatus;
use App\Support\EventPledgeGate;
use Database\Factories\GuestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email', 'gender', 'party_size', 'table_name', 'is_vip', 'rsvp_status', 'notes', 'meal_preference'])]
class Guest extends Model
{
    /** @use HasFactory<GuestFactory> */
    use HasFactory;

    use HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'party_size' => 'integer',
            'is_vip' => 'boolean',
            'gender' => GuestGender::class,
            'rsvp_status' => RsvpStatus::class,
            'sent_at' => 'datetime',
            'opened_at' => 'datetime',
            'checked_in_at' => 'datetime',
            'card_issued_at' => 'datetime',
        ];
    }

    public function cardIsIssued(): bool
    {
        return $this->card_issued_at !== null;
    }

    public function invitationIsPublic(): bool
    {
        $event = $this->event;

        if ($event === null) {
            return false;
        }

        if (! EventPledgeGate::requiresPaidPledge($event)) {
            return true;
        }

        return $this->cardIsIssued();
    }

    public function claimUrl(): ?string
    {
        if (! filled($this->claim_token)) {
            return null;
        }

        return route('events.pledge-claim.show', $this->claim_token);
    }

    public function doorUrl(): ?string
    {
        if (! filled($this->door_token)) {
            return null;
        }

        return route('doors.show', $this->door_token);
    }

    public function doorWhatsAppUrl(): ?string
    {
        $url = $this->doorUrl();
        $phone = $this->internationalPhone();

        if ($url === null || $phone === null) {
            return null;
        }

        $message = __('Door check-in for :event: :url', [
            'event' => $this->event?->title ?? '',
            'url' => $url,
        ]);

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($message);
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return HasMany<Pledge, $this>
     */
    public function pledges(): HasMany
    {
        return $this->hasMany(Pledge::class);
    }

    /**
     * @return HasMany<GuestGalaPhoto, $this>
     */
    public function galaPhotos(): HasMany
    {
        return $this->hasMany(GuestGalaPhoto::class);
    }

    /**
     * @return HasMany<GuestWish, $this>
     */
    public function wishes(): HasMany
    {
        return $this->hasMany(GuestWish::class);
    }

    /**
     * @return BelongsToMany<Committee, $this>
     */
    public function committees(): BelongsToMany
    {
        return $this->belongsToMany(Committee::class);
    }

    /**
     * @return HasMany<OutboundMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(OutboundMessage::class);
    }

    public function isCheckedIn(): bool
    {
        return $this->checked_in_at !== null;
    }

    public static function phoneKey(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            return '255'.substr($digits, 1);
        }

        return $digits;
    }

    public function internationalPhone(): ?string
    {
        return self::phoneKey($this->phone);
    }

    public function invitationMessage(): string
    {
        $event = $this->event;
        $when = $event->event_date->timezone($event->timezone ?: config('app.timezone'))->translatedFormat('l, j F Y, g:i A');

        $message = __('Hello :name, :hosts invites you to :title on :when at :venue. Your card number is :serial. It can be used once at the door. Open your card: :url', [
            'name' => $this->name,
            'hosts' => $event->hostsLabel(),
            'title' => $event->title,
            'when' => $when,
            'venue' => $event->venue,
            'serial' => $this->serial,
            'url' => route('invitations.show', $this->token),
        ]);

        $maps = $event->mapsLink();

        if ($maps !== null) {
            $message .= ' '.__('Directions: :url', ['url' => $maps]);
        }

        return $message;
    }

    public function whatsAppUrl(): ?string
    {
        if (! $this->cardIsIssued()) {
            return null;
        }

        $phone = $this->internationalPhone();

        if ($phone === null) {
            return null;
        }

        return 'https://wa.me/'.$phone.'?text='.rawurlencode($this->invitationMessage());
    }

    public function smsUrl(): ?string
    {
        if (! $this->cardIsIssued()) {
            return null;
        }

        $phone = $this->internationalPhone();

        if ($phone === null) {
            return null;
        }

        return 'sms:+'.$phone.'?&body='.rawurlencode($this->invitationMessage());
    }
}
