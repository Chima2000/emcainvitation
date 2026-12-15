<?php

namespace App\Http\Controllers\Admin;

use App\EventStatus;
use App\Http\Controllers\Controller;
use App\MessagePurpose;
use App\MessageStatus;
use App\Models\ActivityLog;
use App\Models\Event;
use App\PaymentStatus;
use App\PledgeStatus;
use App\RsvpStatus;
use App\Support\EventModules;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $status = EventStatus::tryFrom((string) $request->query('status', ''));
        $paymentStatus = PaymentStatus::tryFrom((string) $request->query('payment_status', ''));
        $when = in_array($request->query('when'), ['upcoming', 'past'], true) ? $request->query('when') : null;
        $search = str_replace(['%', '_'], ['\\%', '\\_'], $request->string('q')->trim()->toString());

        return view('admin.events.index', [
            'events' => Event::query()
                ->with(['user:id,public_id,name,phone', 'package:id,name'])
                ->withCount([
                    'guests',
                    'guests as checked_in_count' => fn ($query) => $query->whereNotNull('checked_in_at'),
                ])
                ->when($status, fn ($query) => $query->where('status', $status))
                ->when($paymentStatus, fn ($query) => $query->where('payment_status', $paymentStatus))
                ->when($when === 'upcoming', fn ($query) => $query->where('event_date', '>=', now()->startOfDay())->reorder()->orderBy('event_date'))
                ->when($when === 'past', fn ($query) => $query->where('event_date', '<', now()->startOfDay()))
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($inner) use ($search): void {
                        $inner->where('title', 'like', "%{$search}%")
                            ->orWhere('venue', 'like', "%{$search}%")
                            ->orWhere('host_name', 'like', "%{$search}%")
                            ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$search}%"));
                    });
                })
                ->when($when !== 'upcoming', fn ($query) => $query->latest('event_date'))
                ->paginate(20)
                ->withQueryString(),
            'statuses' => EventStatus::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
            'status' => $status,
            'paymentStatus' => $paymentStatus,
            'when' => $when,
        ]);
    }

    public function show(Request $request, Event $event): View
    {
        $event->load(['user', 'template', 'package']);
        $event->loadCount([
            'guests',
            'guests as attending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Attending),
            'guests as declined_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Declined),
            'guests as pending_count' => fn ($query) => $query->where('rsvp_status', RsvpStatus::Pending),
            'guests as checked_in_count' => fn ($query) => $query->whereNotNull('checked_in_at'),
            'messages',
        ]);

        $modules = EventModules::normalize($event->enabled_modules);
        $enabledModuleLabels = collect(EventModules::labels())
            ->filter(fn (string $label, string $key) => $modules[$key] ?? false)
            ->values()
            ->all();

        $guestSearch = str_replace(['%', '_'], ['\\%', '\\_'], $request->string('guest_q')->trim()->toString());
        $guestReply = RsvpStatus::tryFrom((string) $request->query('rsvp', ''));
        $messageStatus = MessageStatus::tryFrom((string) $request->query('message_status', ''));
        $messagePurpose = MessagePurpose::tryFrom((string) $request->query('purpose', ''));
        $activitySearch = str_replace(['%', '_'], ['\\%', '\\_'], $request->string('activity_q')->trim()->toString());
        $modal = (string) $request->query('modal', '');

        return view('admin.events.show', [
            'event' => $event,
            'guests' => $event->guests()
                ->when($guestSearch !== '', function ($query) use ($guestSearch): void {
                    $query->where(function ($inner) use ($guestSearch): void {
                        $inner->where('name', 'like', "%{$guestSearch}%")
                            ->orWhere('serial', 'like', "%{$guestSearch}%");
                    });
                })
                ->when($guestReply, fn ($query) => $query->where('rsvp_status', $guestReply))
                ->latest()
                ->paginate(15, ['*'], 'guests')
                ->withQueryString()
                ->appends(['modal' => 'guests']),
            'messages' => $event->messages()
                ->with('guest:id,name')
                ->when($messageStatus, fn ($query) => $query->where('status', $messageStatus))
                ->when($messagePurpose, fn ($query) => $query->where('purpose', $messagePurpose))
                ->latest()
                ->paginate(10, ['*'], 'messages')
                ->withQueryString()
                ->appends(['modal' => 'messages']),
            'charges' => $event->walletTransactions()->latest()->limit(8)->get(),
            'spent' => (int) -$event->walletTransactions()->sum('amount'),
            'pledged' => (int) $event->pledges()->where('status', PledgeStatus::Received)->sum('amount'),
            'enabledModuleLabels' => $enabledModuleLabels,
            'timezone' => $event->scheduleTimezone(),
            'activities' => ActivityLog::query()
                ->where('event_id', $event->id)
                ->with('user:id,public_id,name')
                ->when($activitySearch !== '', function ($query) use ($activitySearch): void {
                    $query->where(function ($inner) use ($activitySearch): void {
                        $inner->where('action', 'like', "%{$activitySearch}%")
                            ->orWhereHas('user', fn ($user) => $user->where('name', 'like', "%{$activitySearch}%"));
                    });
                })
                ->latest('created_at')
                ->paginate(15, ['*'], 'activity')
                ->withQueryString()
                ->appends(['modal' => 'activity']),
            'activityCount' => ActivityLog::query()->where('event_id', $event->id)->count(),
            'guestSearch' => $request->string('guest_q')->trim()->toString(),
            'guestReply' => $guestReply,
            'messageStatus' => $messageStatus,
            'messagePurpose' => $messagePurpose,
            'activitySearch' => $request->string('activity_q')->trim()->toString(),
            'openGuestsModal' => $modal === 'guests' || ($modal === '' && $request->filled('guests')),
            'openMessagesModal' => $modal === 'messages' || ($modal === '' && $request->filled('messages')),
            'openActivityModal' => $modal === 'activity' || ($modal === '' && $request->filled('activity')),
            'messageStatuses' => MessageStatus::cases(),
            'messagePurposes' => array_values(array_filter(
                MessagePurpose::cases(),
                fn (MessagePurpose $purpose): bool => $purpose !== MessagePurpose::Trial,
            )),
            'rsvpStatuses' => RsvpStatus::cases(),
        ]);
    }
}
