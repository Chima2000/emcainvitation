<?php

namespace App\Http\Controllers;

use App\Actions\StoreGuestWish;
use App\Http\Requests\StoreGuestWishRequest;
use App\Models\Guest;
use Illuminate\Http\RedirectResponse;

class InvitationGuestbookController extends Controller
{
    public function store(StoreGuestWishRequest $request, string $token, StoreGuestWish $storeGuestWish): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return redirect()
                ->route('invitations.show', $token)
                ->with('guestbook_notice', __('Your message was added to the guestbook.'));
        }

        $guest = $this->guest($token);
        $event = $guest->event;

        abort_unless($event->moduleEnabled('guestbook'), 404);

        $storeGuestWish->handle(
            $event,
            $guest,
            $request->validated('body'),
        );

        return redirect()
            ->route('invitations.show', $guest->token)
            ->with('guestbook_notice', __('Your message was added to the guestbook.'));
    }

    private function guest(string $token): Guest
    {
        $guest = Guest::query()->where('token', $token)->firstOrFail();

        abort_unless($guest->event?->acceptsPublicInvites() ?? false, 404);
        abort_unless($guest->invitationIsPublic(), 404);

        return $guest->load('event');
    }
}
