<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Controllers\Concerns\ReturnsToGuestsModal;
use App\Models\Event;
use App\Models\GuestWish;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GuestbookController extends Controller
{
    use ManagesOwnedEvent;
    use ReturnsToGuestsModal;

    public function index(Request $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'guestbook');

        return $this->redirectGuestsModal($event, 'guestbook');
    }

    public function destroy(Request $request, Event $event, GuestWish $wish): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'guestbook');
        $this->ownedChild($event, $wish);

        $wish->delete();

        return $this->backToGuestsModal(
            $event,
            'guestbook',
            'guestbook_notice',
            __('Message removed from the guestbook.'),
        );
    }
}
