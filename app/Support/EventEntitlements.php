<?php

namespace App\Support;

use App\MessagePurpose;
use App\Models\Event;
use App\PaymentStatus;
use Illuminate\Validation\ValidationException;

class EventEntitlements
{
    public function __construct(public Event $event) {}

    public static function for(Event $event): self
    {
        return new self($event);
    }

    public function hasPaidPackage(): bool
    {
        return $this->event->hasPackage();
    }

    public function paymentIsPaid(): bool
    {
        return ($this->event->payment_status ?? PaymentStatus::Unpaid) === PaymentStatus::Paid
            || $this->hasPaidPackage();
    }

    public function guestLimit(): int
    {
        if ($this->event->user?->isLead()) {
            return Event::TrialGuestLimit;
        }

        if ($this->hasPaidPackage()) {
            return max(0, (int) $this->event->package_guest_limit);
        }

        return max(0, (int) config('events.draft_guest_cap', 500));
    }

    public function canAddGuests(int $additional = 1): bool
    {
        $listed = array_key_exists('guests_count', $this->event->getAttributes())
            ? (int) $this->event->guests_count
            : $this->event->guests()->count();

        return ($listed + $additional) <= $this->guestLimit();
    }

    /**
     * Whether the host may prepare outbound messages for this purpose.
     *
     * Full hosts may pay-as-you-go from the wallet without a package. Leads cannot blast.
     * Package snapshots only change what is covered for free (see packageAllowanceLeft).
     */
    public function canSend(MessagePurpose $purpose): bool
    {
        if ($purpose === MessagePurpose::Trial) {
            return false;
        }

        $this->event->loadMissing('user');

        $user = $this->event->user;

        if ($user === null || $user->isLead()) {
            return false;
        }

        return true;
    }

    public function assertCanSend(MessagePurpose $purpose): void
    {
        if ($this->canSend($purpose)) {
            return;
        }

        throw ValidationException::withMessages([
            'messages' => $this->sendDeniedMessage($purpose),
        ]);
    }

    public function sendDeniedMessage(MessagePurpose $purpose): string
    {
        $this->event->loadMissing('user');

        if ($this->event->user?->isLead()) {
            return __('Become a host before sending :purpose messages.', [
                'purpose' => mb_strtolower($purpose->label()),
            ]);
        }

        return __('Sending :purpose messages is not available for this event.', [
            'purpose' => mb_strtolower($purpose->label()),
        ]);
    }

    public function canUseCheckIn(): bool
    {
        return EventModules::enabled($this->event->enabled_modules, 'check_in');
    }

    public function canUseModule(string $key): bool
    {
        return EventModules::enabled($this->event->enabled_modules, $key);
    }

    public function includesThanks(): bool
    {
        return $this->hasPaidPackage() && (bool) $this->event->package_includes_thanks;
    }

    public function reminderRounds(): int
    {
        return $this->hasPaidPackage() ? max(0, (int) $this->event->package_reminder_rounds) : 0;
    }
}
