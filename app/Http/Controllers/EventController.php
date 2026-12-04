<?php

namespace App\Http\Controllers;

use App\Actions\DispatchGuestMessages;
use App\Actions\IssueGuestPass;
use App\BudgetKind;
use App\EventStatus;
use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\MessageChannel;
use App\MessagePurpose;
use App\Models\Event;
use App\Models\InvitationTemplate;
use App\Models\Package;
use App\PledgeStatus;
use App\RsvpStatus;
use App\Support\CardTextSlots;
use App\Support\ChosenInvitationTemplate;
use App\Support\EventModules;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    use ManagesOwnedEvent;

    public function index(Request $request, ChosenInvitationTemplate $chosenInvitationTemplate): View
    {
        if ($request->boolean('new')) {
            app()->terminating(function () use ($request, $chosenInvitationTemplate): void {
                $chosenInvitationTemplate->forget($request);
            });
        }

        return view('events.index', [
            'events' => $request->user()
                ->events()
                ->with('template')
                ->withCount('guests')
                ->oldest()
                ->orderBy('id')
                ->paginate(12),
        ]);
    }

    public function upcoming(): View
    {
        return view('events.upcoming', [
            'events' => Event::query()->upcoming()->with(['template', 'user'])->paginate(12),
        ]);
    }

    public function create(Request $request): RedirectResponse
    {
        return redirect()->route('events.index', array_filter([
            'new' => 1,
            'template' => $request->integer('template') ?: null,
        ]));
    }

    public function store(
        StoreEventRequest $request,
        ChosenInvitationTemplate $chosenInvitationTemplate,
        IssueGuestPass $issueGuestPass,
    ): RedirectResponse {
        $chosenInvitationTemplate->forget($request);
        $lead = $request->user()->isLead();
        $intent = $request->input('intent', 'draft') === 'submit' ? 'submit' : 'draft';
        $status = $lead
            ? EventStatus::Draft
            : (new Event)->statusForHostSave($intent);

        $attributes = [
            ...$request->safe()->except([
                'is_public',
                'organization_name',
                'text_slots',
                'status',
                'intent',
                'enabled_modules',
                'cover',
                'draft_guests',
            ]),
            'is_public' => $lead ? false : $request->boolean('is_public'),
            'status' => $status,
            'starts_at' => $request->date('event_date'),
            'allow_plus_ones' => $request->boolean('allow_plus_ones', true),
            'meal_preferences_enabled' => $request->boolean('meal_preferences_enabled'),
            'enabled_modules' => EventModules::fromRequest($request->input('enabled_modules')),
            'admin_verified_at' => null,
            'admin_verified_by' => null,
        ];

        if ($request->hasFile('cover')) {
            $attributes['cover_path'] = $request->file('cover')->store('event-covers', 'public');
        }

        if (! $lead) {
            $textSlots = $request->validated('text_slots');
            $template = InvitationTemplate::query()->find($request->validated('invitation_template_id'));

            if (is_array($textSlots)
                && $textSlots !== []
                && ! CardTextSlots::matches($textSlots, $template?->textSlots())
            ) {
                $attributes['card_design'] = ['text_slots' => $textSlots];
            }
        }

        $event = $request->user()->events()->create($attributes);

        foreach ($request->validated('draft_guests') ?? [] as $draftGuest) {
            if ($event->trialGuestsRemaining() === 0) {
                break;
            }

            $guest = $issueGuestPass->handle($event, [
                'name' => $draftGuest['name'],
                'phone' => $draftGuest['phone'] ?? null,
            ]);
            $guest->forceFill(['is_vip' => (bool) ($draftGuest['is_vip'] ?? false)])->save();
        }

        $message = $status === EventStatus::PendingReview
            ? __('Event created and sent for admin verification. It cannot be published until an admin verifies it.')
            : __('Event created. Open Edit invitation to refine the card design for this event.');

        return redirect()
            ->route('events.show', $event)
            ->with('status', $message);
    }

    public function show(Request $request, Event $event, DispatchGuestMessages $dispatchGuestMessages): View
    {
        $this->ownedEvent($request, $event);

        $search = str_replace(['%', '_'], ['\\%', '\\_'], $request->string('q')->trim()->toString());
        $vipOnly = $request->boolean('vip');

        $guests = $event->guests()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($inner) use ($search): void {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('serial', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($vipOnly, fn ($query) => $query->where('is_vip', true))
            ->latest()
            ->get();

        $event->load([
            'template',
            'pledges' => fn ($query) => $query->with('guest')->latest(),
            'budgetItems' => fn ($query) => $query->with('committee')->latest(),
            'committees.leader',
            'committees.guests',
            'tasks' => fn ($query) => $query->orderBy('due_on'),
            'vendors' => fn ($query) => $query->latest(),
        ]);

        $event->setRelation(
            'messages',
            $event->messages()->with('guest')->latest()->limit(15)->get(),
        );

        $event->loadCount([
            'guests',
            'guests as attending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Attending),
            'guests as declined_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Declined),
            'guests as pending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Pending),
            'guests as checked_in_count' => fn ($query) => $query->whereNotNull('checked_in_at'),
            'guests as vip_count' => fn ($query) => $query->where('is_vip', true),
            'guests as sent_count' => fn ($query) => $query->whereNotNull('sent_at'),
            'guests as opened_count' => fn ($query) => $query->whereNotNull('opened_at'),
        ]);

        return view('events.show', [
            'event' => $event,
            'guests' => $guests,
            'vipOnly' => $vipOnly,
            'committeeGuests' => $event->guests()->orderBy('name')->get(['id', 'name', 'phone', 'gender']),
            'recentCheckIns' => $event->guests()->whereNotNull('checked_in_at')->latest('checked_in_at')->get(['name', 'serial', 'checked_in_at']),
            'income' => (int) $event->budgetItems->where('kind', BudgetKind::Income)->sum('amount'),
            'expense' => (int) $event->budgetItems->where('kind', BudgetKind::Expense)->sum('amount'),
            'receivedPledges' => (int) $event->pledges->where('status', PledgeStatus::Received)->sum('amount'),
            'headcount' => (int) $event->guests()->where('rsvp_status', RsvpStatus::Attending)->sum('party_size'),
            'billing' => $this->billingSummary($request, $event, $dispatchGuestMessages),
            'contacts' => $request->user()->contacts()->get(['id', 'name', 'phone', 'email', 'gender']),
            'guestGroups' => $event->guestGroups()->with('guests:id,name')->get(),
            'openPledgeTotal' => (int) $event->pledges->where('status', PledgeStatus::Pending)->sum('amount'),
            'openPledgeCount' => $event->pledges->where('status', PledgeStatus::Pending)->count(),
        ]);
    }

    public function exportRsvp(Request $request, Event $event): StreamedResponse
    {
        $this->ownedEvent($request, $event);

        $filename = 'rsvp-'.$event->public_id.'.csv';

        return response()->streamDownload(function () use ($event): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Name', 'Phone', 'Email', 'VIP', 'RSVP', 'Party size', 'Table', 'Sent at', 'Opened at', 'Checked in at']);

            $event->guests()->orderBy('name')->chunk(200, function ($guests) use ($handle): void {
                foreach ($guests as $guest) {
                    fputcsv($handle, [
                        $guest->name,
                        $guest->phone,
                        $guest->email,
                        $guest->is_vip ? 'yes' : 'no',
                        $guest->rsvp_status?->value,
                        $guest->party_size,
                        $guest->table_name,
                        optional($guest->sent_at)?->toIso8601String(),
                        optional($guest->opened_at)?->toIso8601String(),
                        optional($guest->checked_in_at)?->toIso8601String(),
                    ]);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * @return array{balance: int, spent: int, allowance: array<string, int>, prices: array<string, array<string, int>>, upgrades: Collection<int, Package>}
     */
    private function billingSummary(Request $request, Event $event, DispatchGuestMessages $dispatchGuestMessages): array
    {
        $event->loadMissing('package');

        return [
            'balance' => $request->user()->wallet_balance,
            'spent' => (int) -$event->walletTransactions()->sum('amount'),
            'allowance' => collect(MessagePurpose::cases())
                ->mapWithKeys(fn (MessagePurpose $purpose): array => [$purpose->value => $event->packageAllowanceLeft($purpose)])
                ->all(),
            'prices' => collect(MessagePurpose::cases())
                ->mapWithKeys(fn (MessagePurpose $purpose): array => [
                    $purpose->value => collect(MessageChannel::cases())
                        ->mapWithKeys(fn (MessageChannel $channel): array => [$channel->value => $dispatchGuestMessages->unitPrice($purpose, $channel)])
                        ->all(),
                ])
                ->all(),
            'upgrades' => Package::query()
                ->active()
                ->when($event->hasPackage(), fn ($query) => $query->where('price', '>', $event->package_price_paid))
                ->get(),
        ];
    }

    public function edit(Request $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);

        return redirect()->route('events.design.edit', $event);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);

        $intent = $request->input('intent', 'draft') === 'submit' ? 'submit' : 'draft';
        $status = $request->user()->isLead()
            ? EventStatus::Draft
            : $event->statusForHostSave($intent);

        $attributes = [
            ...$request->safe()->except([
                'is_public',
                'organization_name',
                'status',
                'intent',
                'enabled_modules',
                'cover',
                'draft_guests',
            ]),
            'is_public' => $request->boolean('is_public'),
            'status' => $status,
            'starts_at' => $request->date('event_date'),
            'allow_plus_ones' => $request->boolean('allow_plus_ones', true),
            'meal_preferences_enabled' => $request->boolean('meal_preferences_enabled'),
            'enabled_modules' => EventModules::fromRequest($request->input('enabled_modules')),
        ];

        if ($request->hasFile('cover')) {
            $attributes['cover_path'] = $request->file('cover')->store('event-covers', 'public');
        }

        if ($request->user()->isLead()) {
            $attributes['is_public'] = false;
        }

        if ($status !== EventStatus::Published) {
            $attributes['admin_verified_at'] = null;
            $attributes['admin_verified_by'] = null;
        }

        $event->update($attributes);

        $message = $status === EventStatus::PendingReview
            ? __('Event saved. An admin must verify it before it can be published.')
            : __('Event details saved.');

        return redirect()
            ->route('events.show', $event)
            ->with('status', $message);
    }

    public function reminder(Request $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'messages');

        $validated = $request->validate([
            'reminder_days' => ['required', 'integer', 'min:1', 'max:14'],
        ]);
        $enabled = $request->boolean('auto_reminder');

        $event->update([
            'auto_reminder' => $enabled,
            'reminder_days' => $validated['reminder_days'],
        ]);

        return redirect()
            ->route('events.show', $event)
            ->withFragment('messages')
            ->with('status', $enabled
                ? __('Guests who have not replied get one reminder :days days before the event.', ['days' => $validated['reminder_days']])
                : __('The automatic reminder is stopped.'));
    }

    public function rotateRegistration(Request $request, Event $event): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $event->rotateRegistrationToken();

        return redirect()
            ->route('events.show', $event)
            ->withFragment('guests')
            ->with('status', __('A new guest signup link is ready. The old link no longer works.'));
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        abort_unless($request->user()?->can('delete', $event) ?? false, 404);

        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('status', __('Event deleted.'));
    }
}
