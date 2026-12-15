<?php

namespace App\Http\Controllers;

use App\Actions\ClaimGiftRegistryItem;
use App\Models\GiftRegistryItem;
use App\Models\Guest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InvitationGiftRegistryController extends Controller
{
    public function claim(Request $request, string $token, GiftRegistryItem $item, ClaimGiftRegistryItem $claimGiftRegistryItem): RedirectResponse
    {
        if (filled($request->input('website'))) {
            return redirect()
                ->route('invitations.show', $token)
                ->with('gift_registry_notice', __('Gift reserved. Thank you.'));
        }

        $guest = $this->guest($token);
        $event = $guest->event;

        abort_unless($event->moduleEnabled('gift_registry'), 404);
        abort_unless((int) $item->event_id === (int) $event->id, 404);

        $claimGiftRegistryItem->handle($item, $guest);

        return redirect()
            ->route('invitations.show', $guest->token)
            ->with('gift_registry_notice', __('Gift reserved. Thank you.'));
    }

    private function guest(string $token): Guest
    {
        $guest = Guest::query()->where('token', $token)->firstOrFail();

        abort_unless($guest->event?->acceptsPublicInvites() ?? false, 404);
        abort_unless($guest->invitationIsPublic(), 404);

        return $guest->load('event');
    }
}
