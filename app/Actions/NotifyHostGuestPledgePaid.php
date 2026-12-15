<?php

namespace App\Actions;

use App\Models\Event;
use App\Models\Guest;
use App\Models\Pledge;
use App\Support\SmsGateway;
use Illuminate\Support\Facades\Log;

class NotifyHostGuestPledgePaid
{
    public function __construct(private SmsGateway $smsGateway) {}

    public function handle(Event $event, Guest $guest, Pledge $pledge): void
    {
        $host = $event->user;
        $phone = $host?->phone;

        if (! filled($phone)) {
            Log::info('Host pledge-paid SMS skipped: no host phone.', [
                'event_id' => $event->id,
                'guest_id' => $guest->id,
            ]);

            return;
        }

        $amount = number_format((int) $pledge->amount);
        $message = __('Jumuika Pass: :guest reported paying TZS :amount for :event. Mark the pledge Received to issue their invitation card.', [
            'guest' => $guest->name,
            'amount' => $amount,
            'event' => $event->title,
        ]);

        $this->smsGateway->send((string) $phone, $message);
    }
}
