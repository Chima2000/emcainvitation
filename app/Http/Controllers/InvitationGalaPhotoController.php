<?php

namespace App\Http\Controllers;

use App\Actions\StoreGuestGalaPhoto;
use App\Http\Requests\StoreGuestGalaPhotoRequest;
use App\Models\Guest;
use Illuminate\Http\RedirectResponse;

class InvitationGalaPhotoController extends Controller
{
    public function store(StoreGuestGalaPhotoRequest $request, string $token, StoreGuestGalaPhoto $storeGuestGalaPhoto): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return redirect()
                ->route('invitations.show', $token)
                ->with('gala_notice', __('Photo added to the event gallery.'));
        }

        $guest = $this->guest($token);
        $event = $guest->event;

        abort_unless($event->moduleEnabled('guest_gala'), 404);

        $storeGuestGalaPhoto->handle(
            $event,
            $guest,
            $request->file('photo'),
            $request->validated('caption'),
        );

        return redirect()
            ->route('invitations.show', $guest->token)
            ->with('gala_notice', __('Photo added to the event gallery.'));
    }

    private function guest(string $token): Guest
    {
        $guest = Guest::query()->where('token', $token)->firstOrFail();

        abort_unless($guest->event?->acceptsPublicInvites() ?? false, 404);
        abort_unless($guest->invitationIsPublic(), 404);

        return $guest->load('event');
    }
}
