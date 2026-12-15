<?php

namespace App\Http\Controllers;

use App\Actions\SyncCommitteeMembers;
use App\CommitteeRole;
use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\AddCommitteeGuestsRequest;
use App\Http\Requests\EventCommitteeRequest;
use App\Http\Requests\StoreCommitteeMeetingRequest;
use App\Http\Requests\UpdateCommitteeMeetingRequest;
use App\Models\Committee;
use App\Models\CommitteeMeeting;
use App\Models\Event;
use App\Models\Guest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class EventCommitteeController extends Controller
{
    use ManagesOwnedEvent;

    public function index(Request $request, Event $event): View
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'committees');

        $event->load([
            'committees.leader',
            'committees.guests',
            'committees.children.leader',
            'committees.children.guests',
            'committeeMeetings' => fn ($query) => $query->with(['committee', 'attendees'])->latest('held_at')->limit(20),
        ]);

        $main = $event->mainCommittee();

        return view('events.committees', [
            'event' => $event,
            'mainCommittee' => $main,
            'subCommittees' => $main
                ? $event->committees->where('parent_id', $main->id)->values()
                : collect(),
            'committeeGuests' => $event->guests()->orderBy('name')->get(['id', 'name', 'phone', 'gender']),
            'meetings' => $event->committeeMeetings,
            'editCommittee' => $this->resolveEditCommittee($request, $event),
            'openCommitteeModal' => $this->resolveOpenModal($request, $event),
            'editMeeting' => $this->resolveEditMeeting($request, $event),
        ]);
    }

    public function store(
        EventCommitteeRequest $request,
        Event $event,
        SyncCommitteeMembers $syncCommitteeMembers,
    ): RedirectResponse {
        $this->requireEventModule($event, 'committees');
        $attributes = $request->validated();
        $isDoor = $request->boolean('is_door');
        $kind = $attributes['kind'] ?? ($request->filled('parent_id') ? 'sub' : 'main');

        DB::transaction(function () use ($event, $attributes, $isDoor, $kind, $syncCommitteeMembers): void {
            if ($isDoor && $event->committees()->where('is_door', true)->lockForUpdate()->exists()) {
                throw ValidationException::withMessages([
                    'is_door' => __('This event already has a door committee.'),
                ]);
            }

            $parentId = null;

            if ($kind === 'sub') {
                $parentId = isset($attributes['parent_id'])
                    ? (int) $attributes['parent_id']
                    : $event->mainCommittee()?->id;

                if ($parentId === null) {
                    throw ValidationException::withMessages([
                        'parent_id' => __('Create the main committee before adding a sub-committee.'),
                    ]);
                }
            }

            $committee = $event->committees()->create([
                'name' => $attributes['name'],
                'parent_id' => $parentId,
                'leader_guest_id' => $attributes['leader_guest_id'],
                'is_door' => $isDoor && $parentId !== null,
            ]);

            $syncCommitteeMembers->handle(
                $committee,
                array_map('intval', $attributes['participant_ids']),
                (int) $attributes['leader_guest_id'],
                isset($attributes['secretary_guest_id']) ? (int) $attributes['secretary_guest_id'] : null,
                isset($attributes['treasurer_guest_id']) ? (int) $attributes['treasurer_guest_id'] : null,
            );

            if ($committee->is_door) {
                $this->issueDoorLinksForGuests($event, $attributes['door_guest_ids'] ?? []);
            }
        });

        return to_route('events.committees.index', $event)
            ->with('status', $kind === 'main'
                ? __('Main committee created.')
                : __('Sub-committee created.'));
    }

    public function update(
        EventCommitteeRequest $request,
        Event $event,
        Committee $committee,
        SyncCommitteeMembers $syncCommitteeMembers,
    ): RedirectResponse {
        $this->ownedChild($event, $committee);
        $attributes = $request->validated();
        $previousMemberIds = $committee->guests()->pluck('guests.id')->all();

        DB::transaction(function () use ($committee, $attributes, $syncCommitteeMembers, $request): void {
            $committee->update([
                'name' => $attributes['name'],
            ]);

            if (! $committee->isRoot() && $request->boolean('is_door') && ! $committee->is_door) {
                abort_if($committee->event->committees()->where('is_door', true)->whereKeyNot($committee->id)->exists(), 404);
                $committee->forceFill(['is_door' => true])->save();
            }

            $syncCommitteeMembers->handle(
                $committee,
                array_map('intval', $attributes['participant_ids']),
                (int) $attributes['leader_guest_id'],
                isset($attributes['secretary_guest_id']) ? (int) $attributes['secretary_guest_id'] : null,
                isset($attributes['treasurer_guest_id']) ? (int) $attributes['treasurer_guest_id'] : null,
            );

            if ($committee->is_door && $request->boolean('is_door')) {
                $this->issueDoorLinksForGuests($committee->event, $attributes['door_guest_ids'] ?? []);
            }
        });

        $committee->refresh();
        $participantIds = array_map('intval', $attributes['participant_ids']);

        if ($committee->is_door && $committee->door_guest_id !== null && ! in_array((int) $committee->door_guest_id, $participantIds, true)) {
            $committee->forceFill(['door_guest_id' => null])->save();
        }

        $this->closeUnusedDoors($event, $previousMemberIds);

        return to_route('events.committees.index', $event)
            ->with('status', __('Committee updated.'));
    }

    public function addGuests(AddCommitteeGuestsRequest $request, Event $event, Committee $committee): RedirectResponse
    {
        $this->ownedChild($event, $committee);

        $ids = array_map('intval', $request->validated('participant_ids'));
        $payload = [];

        foreach ($ids as $id) {
            $payload[$id] = ['role' => CommitteeRole::Member->value];
        }

        $committee->guests()->syncWithoutDetaching($payload);

        return to_route('events.committees.index', [
            'event' => $event,
            'edit' => $committee->getRouteKey(),
        ])->with('status', __('Guests added to the committee.'));
    }

    public function destroy(Request $request, Event $event, Committee $committee): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $committee);

        if ($committee->isRoot() && $committee->children()->exists()) {
            return to_route('events.committees.index', $event)
                ->withErrors(['committee' => __('Remove sub-committees before removing the main committee.')]);
        }

        $memberIds = $committee->guests()->pluck('guests.id')->all();
        $committee->delete();
        $this->closeUnusedDoors($event, $memberIds);

        return to_route('events.committees.index', $event)
            ->with('status', __('Committee removed. Its budget lines remain in the event budget.'));
    }

    public function storeMeeting(StoreCommitteeMeetingRequest $request, Event $event): RedirectResponse
    {
        $this->requireEventModule($event, 'committees');
        $data = $request->validated();

        $meeting = DB::transaction(function () use ($event, $data) {
            $meeting = $event->committeeMeetings()->create([
                'committee_id' => $data['committee_id'],
                'held_at' => $data['held_at'],
                'title' => $data['title'],
                'agenda' => $data['agenda'] ?? null,
                'minutes' => $data['minutes'] ?? null,
            ]);

            $this->syncMeetingAttendance($meeting, $data['attendance'] ?? []);

            return $meeting;
        });

        return to_route('events.committees.index', $event)
            ->with('status', __('Meeting recorded.'))
            ->with('committee_notice', __('Meeting :title saved.', ['title' => $meeting->title]));
    }

    public function updateMeeting(
        UpdateCommitteeMeetingRequest $request,
        Event $event,
        CommitteeMeeting $meeting,
    ): RedirectResponse {
        $this->ownedEvent($request, $event);
        abort_unless((int) $meeting->event_id === (int) $event->id, 404);

        $data = $request->validated();

        DB::transaction(function () use ($meeting, $data): void {
            $meeting->update([
                'committee_id' => $data['committee_id'],
                'held_at' => $data['held_at'],
                'title' => $data['title'],
                'agenda' => $data['agenda'] ?? null,
                'minutes' => $data['minutes'] ?? null,
            ]);

            $this->syncMeetingAttendance($meeting, $data['attendance'] ?? []);
        });

        return to_route('events.committees.index', $event)
            ->with('status', __('Meeting updated.'));
    }

    public function destroyMeeting(Request $request, Event $event, CommitteeMeeting $meeting): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        abort_unless((int) $meeting->event_id === (int) $event->id, 404);

        $meeting->delete();

        return to_route('events.committees.index', $event)
            ->with('status', __('Meeting removed.'));
    }

    public function assignDoor(Request $request, Event $event, Committee $committee): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $committee);
        abort_if($committee->isRoot(), 404);

        if (! $committee->is_door) {
            abort_if($event->committees()->where('is_door', true)->whereKeyNot($committee->id)->exists(), 404);
            $committee->forceFill(['is_door' => true])->save();
        }

        $guestId = $request->validate([
            'guest_id' => ['required', 'integer', Rule::exists('guests', 'id')->where('event_id', $event->id)],
        ])['guest_id'];

        abort_unless($committee->guests()->whereKey($guestId)->exists(), 404);

        $guest = Guest::query()->findOrFail($guestId);

        if ($guest->internationalPhone() === null) {
            throw $this->doorValidationException($request, $event, [
                'guest_id' => __('Add a phone number for :name before giving a door link. They must verify by SMS.', [
                    'name' => $guest->name,
                ]),
            ]);
        }

        $this->issueDoorLink($guest);

        return $this->committeeBack($request, $event, __('Door link for :name is ready.', ['name' => $guest->name]));
    }

    public function closeDoor(Request $request, Event $event, Committee $committee): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $committee);
        abort_unless($committee->is_door, 404);

        $guestId = $request->validate([
            'guest_id' => ['required', 'integer', Rule::exists('guests', 'id')->where('event_id', $event->id)],
        ])['guest_id'];

        abort_unless($committee->guests()->whereKey($guestId)->exists(), 404);

        $guest = Guest::query()->whereKey($guestId)->whereNotNull('door_token')->firstOrFail();
        $guestName = $guest->name;
        $guest->forceFill(['door_token' => null])->save();

        if ((int) $committee->door_guest_id === (int) $guest->id) {
            $committee->forceFill(['door_guest_id' => null])->save();
        }

        return $this->committeeBack($request, $event, __(':name was removed from the door link.', [
            'name' => $guestName,
        ]));
    }

    public function rotateDoor(Request $request, Event $event, Committee $committee): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $committee);
        abort_unless($committee->is_door, 404);

        $guestId = $request->validate([
            'guest_id' => ['required', 'integer', Rule::exists('guests', 'id')->where('event_id', $event->id)],
        ])['guest_id'];

        abort_unless($committee->guests()->whereKey($guestId)->exists(), 404);

        $guest = Guest::query()->findOrFail($guestId);

        if ($guest->internationalPhone() === null) {
            throw $this->doorValidationException($request, $event, [
                'guest_id' => __('Add a phone number for :name before renewing a door link. They must verify by SMS.', [
                    'name' => $guest->name,
                ]),
            ]);
        }

        $guest->forceFill(['door_token' => Str::random(48)])->save();

        return $this->committeeBack($request, $event, __('Door link for :name was renewed. The old link no longer works.', [
            'name' => $guest->name,
        ]));
    }

    public function releaseDoor(Request $request, Event $event, Committee $committee): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $committee);
        abort_unless($committee->is_door, 404);

        $memberIds = $committee->guests()->pluck('guests.id')->all();
        $committee->forceFill([
            'is_door' => false,
            'door_guest_id' => null,
        ])->save();
        $this->closeUnusedDoors($event, $memberIds);

        return $this->committeeBack($request, $event, __('This committee was removed from the door link.'));
    }

    /**
     * @param  array<string|int, string>  $attendance
     */
    private function syncMeetingAttendance(CommitteeMeeting $meeting, array $attendance): void
    {
        $sync = [];

        foreach ($attendance as $guestId => $status) {
            $sync[(int) $guestId] = ['attendance' => $status];
        }

        $meeting->attendees()->sync($sync);
    }

    /**
     * @param  list<int|string>  $guestIds
     */
    private function issueDoorLinksForGuests(Event $event, array $guestIds): void
    {
        $doorGuests = Guest::query()
            ->where('event_id', $event->id)
            ->whereIn('id', $guestIds)
            ->get();

        foreach ($doorGuests as $doorGuest) {
            if ($doorGuest->internationalPhone() === null) {
                throw ValidationException::withMessages([
                    'door_guest_ids' => __('Add a phone number for :name before giving a door link. They must verify by SMS.', [
                        'name' => $doorGuest->name,
                    ]),
                ]);
            }
        }

        $doorGuests->each(fn (Guest $guest) => $this->issueDoorLink($guest));
    }

    private function resolveEditCommittee(Request $request, Event $event): ?Committee
    {
        $editKey = $request->string('edit')->toString();

        if ($editKey === '') {
            return null;
        }

        return $event->committees->firstWhere('public_id', $editKey)
            ?? $event->committees()->where('public_id', $editKey)->with('guests')->first();
    }

    private function resolveEditMeeting(Request $request, Event $event): ?CommitteeMeeting
    {
        $editKey = $request->string('meeting')->toString();

        if ($editKey === '') {
            return null;
        }

        return $event->committeeMeetings()
            ->with('attendees')
            ->where('public_id', $editKey)
            ->first();
    }

    private function resolveOpenModal(Request $request, Event $event): ?string
    {
        if ($request->filled('edit')) {
            return 'edit';
        }

        if ($request->filled('meeting')) {
            return 'meeting-edit';
        }

        $modal = $request->string('modal')->toString();

        return in_array($modal, ['main', 'sub', 'meeting'], true) ? $modal : null;
    }

    private function committeeBack(Request $request, Event $event, string $message): RedirectResponse
    {
        if ($request->string('return')->toString() === 'door') {
            return to_route('events.door', [
                'event' => $event,
                'modal' => 'crew',
            ])->with('status', $message);
        }

        return to_route('events.committees.index', $event)
            ->with('committee_notice', $message);
    }

    /**
     * @param  array<string, string>  $messages
     */
    private function doorValidationException(Request $request, Event $event, array $messages): ValidationException
    {
        $exception = ValidationException::withMessages($messages);

        if ($request->string('return')->toString() === 'door') {
            $exception->redirectTo(route('events.door', [
                'event' => $event,
                'modal' => 'crew',
            ]));
        }

        return $exception;
    }

    private function issueDoorLink(Guest $guest): void
    {
        if ($guest->door_token === null) {
            $guest->forceFill(['door_token' => Str::random(48)])->save();
        }
    }

    /**
     * @param  list<int>  $guestIds
     */
    private function closeUnusedDoors(Event $event, array $guestIds): void
    {
        if ($guestIds === []) {
            return;
        }

        $doorMemberIds = $event->committees()
            ->where('is_door', true)
            ->first()
            ?->guests()
            ->pluck('guests.id')
            ->all() ?? [];

        Guest::query()
            ->where('event_id', $event->id)
            ->whereIn('id', $guestIds)
            ->whereNotNull('door_token')
            ->when($doorMemberIds !== [], fn ($query) => $query->whereNotIn('id', $doorMemberIds))
            ->update(['door_token' => null]);
    }
}
