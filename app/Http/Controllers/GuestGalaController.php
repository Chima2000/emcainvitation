<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Controllers\Concerns\ReturnsToGuestsModal;
use App\Models\Event;
use App\Models\GuestGalaPhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GuestGalaController extends Controller
{
    use ManagesOwnedEvent;
    use ReturnsToGuestsModal;

    public function index(Request $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'guest_gala');

        return $this->redirectGuestsModal($event, 'guest-gala');
    }

    public function destroy(Request $request, Event $event, GuestGalaPhoto $photo): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'guest_gala');
        $this->ownedChild($event, $photo);

        $path = $photo->path;
        $photo->delete();

        if (filled($path) && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        return $this->backToGuestsModal(
            $event,
            'guest-gala',
            'gala_notice',
            __('Photo removed from the gallery.'),
        );
    }
}
