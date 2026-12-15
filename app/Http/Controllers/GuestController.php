<?php

namespace App\Http\Controllers;

use App\Actions\ImportGuests;
use App\Actions\IssueGuestPass;
use App\Actions\RecordActivity;
use App\Actions\RegenerateGuestToken;
use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\ImportGuestsRequest;
use App\Http\Requests\StoreGuestRequest;
use App\Http\Requests\UpdateGuestRequest;
use App\Jobs\ImportEventGuestsJob;
use App\Models\Contact;
use App\Models\Event;
use App\Models\Guest;
use App\Models\PledgeTier;
use App\PledgeStatus;
use App\RsvpStatus;
use App\Support\EventPledgeGate;
use App\Support\EventSeatingBoard;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestController extends Controller
{
    use ManagesOwnedEvent;

    public function index(Request $request, Event $event): View
    {
        $this->ownedEvent($request, $event);

        $search = str_replace(['%', '_'], ['\\%', '\\_'], $request->string('q')->trim()->toString());
        $vipOnly = $request->boolean('vip');
        $rsvpFilter = $request->string('rsvp')->trim()->toString();
        $rsvpStatus = RsvpStatus::tryFrom($rsvpFilter);

        $guests = $event->guests()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('serial', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($vipOnly, fn ($query) => $query->where('is_vip', true))
            ->when($rsvpStatus !== null, fn ($query) => $query->where('rsvp_status', $rsvpStatus))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $event->loadCount([
            'guests',
            'guests as attending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Attending),
            'guests as declined_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Declined),
            'guests as pending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Pending),
        ]);

        $pledgeGate = EventPledgeGate::requiresPaidPledge($event);

        $editGuest = null;
        $editKey = $request->string('edit')->toString();

        if ($editKey !== '') {
            $editGuest = $event->guests()->where('public_id', $editKey)->first();
        }

        $modalQuery = $request->string('modal')->toString();
        $guestToolModals = ['add', 'import', 'group', 'seating', 'guestbook', 'guest-gala', 'gift-registry'];
        $openGuestModal = match (true) {
            $editGuest !== null => 'edit',
            in_array($modalQuery, $guestToolModals, true) => $modalQuery,
            session()->has('import_errors') => 'import',
            default => null,
        };

        $seating = $event->moduleEnabled('seating') ? EventSeatingBoard::for($event) : null;

        return view('events.guests', [
            'event' => $event,
            'guests' => $guests,
            'vipOnly' => $vipOnly,
            'rsvpFilter' => $rsvpStatus?->value ?? '',
            'contacts' => $request->user()->contacts()->get(['id', 'name', 'phone', 'email', 'gender']),
            'committeeGuests' => $event->guests()->orderBy('name')->get(['id', 'name', 'phone', 'gender']),
            'guestGroups' => $event->guestGroups()->with('guests:id,name')->get(),
            'pledgeGate' => $pledgeGate,
            'pledgeTiers' => $pledgeGate
                ? $event->pledgeTiers()->orderBy('sort_order')->orderBy('id')->get()
                : collect(),
            'openGuestModal' => $openGuestModal,
            'editGuest' => $editGuest,
            'tables' => $seating['tables'] ?? collect(),
            'unassigned' => $seating['unassigned'] ?? collect(),
            'totalSeats' => $seating['totalSeats'] ?? 0,
            'assignedSeats' => $seating['assignedSeats'] ?? 0,
            'galaPhotos' => $event->moduleEnabled('guest_gala')
                ? $event->galaPhotos()->with(['guest:id,name'])->latest()->limit(48)->get()
                : collect(),
            'guestbookWishes' => $event->moduleEnabled('guestbook')
                ? $event->wishes()->with(['guest:id,name'])->latest()->limit(50)->get()
                : collect(),
            'giftRegistryItems' => $event->moduleEnabled('gift_registry')
                ? $event->giftRegistryItems()->with(['claims.guest:id,name'])->orderBy('sort_order')->orderBy('id')->get()
                : collect(),
        ]);
    }

    public function store(
        StoreGuestRequest $request,
        Event $event,
        IssueGuestPass $issueGuestPass,
        RecordActivity $recordActivity,
    ): RedirectResponse {
        $gated = EventPledgeGate::requiresPaidPledge($event);
        $tier = null;

        if ($gated && $request->filled('pledge_tier_id')) {
            $tier = PledgeTier::query()
                ->where('event_id', $event->id)
                ->whereKey($request->integer('pledge_tier_id'))
                ->first();
        }

        $guest = $issueGuestPass->handle($event, [
            ...$request->safe()->except(['rsvp_status', 'is_vip', 'contact_id', 'pledge_tier_id', 'ticket_preset']),
            'is_vip' => $request->boolean('is_vip'),
            'rsvp_status' => $request->enum('rsvp_status', RsvpStatus::class) ?? RsvpStatus::Pending,
        ]);

        Contact::remember(
            $request->user(),
            $guest->name,
            $guest->phone,
            $guest->email,
            $guest->gender?->value,
        );

        if ($tier instanceof PledgeTier) {
            $event->pledges()->create([
                'guest_id' => $guest->id,
                'pledge_tier_id' => $tier->id,
                'donor_name' => $guest->name,
                'phone' => $guest->phone,
                'amount' => $tier->amount,
                'status' => PledgeStatus::Pending,
            ]);
        }

        $recordActivity->handle($request->user(), 'guest.created', $event, [
            'guest_id' => $guest->id,
        ], $guest);

        return redirect()
            ->route('events.guests.index', $event)
            ->with('status', $gated
                ? __('Guest added. Their invitation card waits until you mark the contribution Received.')
                : __('Guest added with a one-time card number.'));
    }

    public function edit(Request $request, Event $event, Guest $guest): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $guest);

        return redirect()->route('events.guests.index', [
            'event' => $event,
            'edit' => $guest->getRouteKey(),
        ]);
    }

    public function update(
        UpdateGuestRequest $request,
        Event $event,
        Guest $guest,
        RecordActivity $recordActivity,
    ): RedirectResponse {
        $this->ownedChild($event, $guest);

        $guest->update([
            ...$request->safe()->except(['rsvp_status', 'is_vip', 'contact_id', 'ticket_preset']),
            'is_vip' => $request->boolean('is_vip'),
            'rsvp_status' => $request->enum('rsvp_status', RsvpStatus::class) ?? $guest->rsvp_status,
        ]);

        $recordActivity->handle($request->user(), 'guest.updated', $event, [
            'guest_id' => $guest->id,
        ], $guest);

        return redirect()
            ->route('events.guests.index', $event)
            ->with('status', __('Guest updated.'));
    }

    public function destroy(
        Request $request,
        Event $event,
        Guest $guest,
        RecordActivity $recordActivity,
    ): RedirectResponse {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $guest);

        $guestId = $guest->id;
        $guest->delete();

        $recordActivity->handle($request->user(), 'guest.deleted', $event, [
            'guest_id' => $guestId,
        ]);

        return redirect()
            ->route('events.guests.index', $event)
            ->with('status', __('Guest removed.'));
    }

    public function regenerateToken(
        Request $request,
        Event $event,
        Guest $guest,
        RegenerateGuestToken $regenerateGuestToken,
    ): RedirectResponse {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $guest);

        $regenerateGuestToken->handle($guest);

        return redirect()
            ->route('events.guests.index', $event)
            ->with('status', __('Invitation link renewed. The old link no longer works.'));
    }

    public function import(
        ImportGuestsRequest $request,
        Event $event,
        RecordActivity $recordActivity,
    ): RedirectResponse {
        $upload = $request->file('file');
        $path = $upload->store('guest-imports/'.$event->id);
        $userId = (int) $request->user()->id;
        $resultKey = ImportEventGuestsJob::resultKey((int) $event->id, $userId);

        Cache::forget($resultKey);

        ImportEventGuestsJob::dispatch(
            (int) $event->id,
            $userId,
            $path,
            $upload->getClientOriginalName() ?: 'guests.csv',
        );

        $recordActivity->handle($request->user(), 'guest.imported', $event, [
            'filename' => $upload->getClientOriginalName() ?: 'guests.csv',
        ]);

        if (config('queue.default') !== 'sync') {
            return redirect()
                ->route('events.guests.index', $event)
                ->with('status', __('Guest import started. Refresh this page in a moment.'));
        }

        $result = Cache::pull($resultKey);

        if (! is_array($result)) {
            return redirect()
                ->route('events.guests.index', ['event' => $event, 'modal' => 'import'])
                ->withErrors(['file' => __('Import failed.')]);
        }

        if (! ($result['ok'] ?? false)) {
            return redirect()
                ->route('events.guests.index', ['event' => $event, 'modal' => 'import'])
                ->withErrors(['file' => (string) ($result['message'] ?? __('Import failed.'))]);
        }

        $redirect = redirect()
            ->route('events.guests.index', $event)
            ->with('status', $this->importStatus(
                (int) $result['imported'],
                (int) $result['skipped'],
                (bool) $result['stopped_at_trial_limit'],
                (bool) ($result['stopped_at_guest_cap'] ?? false),
                EventPledgeGate::requiresPaidPledge($event),
            ));

        $errors = $result['errors'] ?? [];

        if (is_array($errors) && $errors !== []) {
            $redirect = redirect()
                ->route('events.guests.index', ['event' => $event, 'modal' => 'import'])
                ->with('status', $this->importStatus(
                    (int) $result['imported'],
                    (int) $result['skipped'],
                    (bool) $result['stopped_at_trial_limit'],
                    (bool) ($result['stopped_at_guest_cap'] ?? false),
                    EventPledgeGate::requiresPaidPledge($event),
                ))
                ->with('import_errors', $errors);
        }

        return $redirect;
    }

    public function template(Request $request, Event $event): StreamedResponse
    {
        $this->ownedEvent($request, $event);

        $columns = ImportGuests::columnsFor($event);
        $sample = ['Asha Mushi', '0712345678', 'asha@example.com', 'female', '2', 'Family', 'High table', 'yes'];

        if (in_array('pledge_tier', $columns, true)) {
            $sample[] = $event->pledgeTiers()->orderBy('sort_order')->orderBy('id')->value('label') ?: 'VIP table';
        }

        return response()->streamDownload(function () use ($columns, $sample): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, $columns);
            fputcsv($handle, $sample);
            fclose($handle);
        }, 'guests-template.csv', ['Content-Type' => 'text/csv']);
    }

    private function importStatus(
        int $imported,
        int $skipped,
        bool $stoppedAtTrialLimit,
        bool $stoppedAtGuestCap = false,
        bool $pledgeGate = false,
    ): string {
        if ($stoppedAtTrialLimit) {
            return trans_choice(
                'Imported :count guest. A trial stops at :limit, so the rest were left out.|Imported :count guests. A trial stops at :limit, so the rest were left out.',
                $imported,
                ['count' => $imported, 'limit' => Event::TrialGuestLimit],
            );
        }

        if ($stoppedAtGuestCap) {
            return trans_choice(
                'Imported :count guest. This event stops at :limit guests for now, so the rest were left out.|Imported :count guests. This event stops at :limit guests for now, so the rest were left out.',
                $imported,
                ['count' => $imported, 'limit' => (int) config('events.draft_guest_cap', 500)],
            );
        }

        if ($imported === 0) {
            return __('Those guests are already on this event.');
        }

        $message = trans_choice('Imported :count guest.|Imported :count guests.', $imported, ['count' => $imported]);

        if ($skipped > 0) {
            $message .= ' '.__(':count already on the list were left out.', ['count' => $skipped]);
        }

        if ($pledgeGate) {
            $message .= ' '.__('Invitation cards stay locked until you mark each contribution Received.');
        }

        return $message;
    }
}
