{{-- Committees module: kamati kuu, ndogondogo, door, vikao. --}}
@php
    $control = $control ?? 'form-select';
    $mainCommittee = $mainCommittee ?? $event->mainCommittee();
    $subCommittees = $subCommittees ?? collect();
    $meetings = $meetings ?? collect();
    $editCommittee = $editCommittee ?? null;
    $editMeeting = $editMeeting ?? null;
    $openCommitteeModal = $openCommitteeModal ?? null;
    $doorCommittee = $event->committees->firstWhere('is_door', true);
    $tz = $event->scheduleTimezone();
    $officerGuestId = function ($committee, string $role) {
        return $committee?->guests->first(fn ($g) => ($g->pivot->role ?? null) === $role)?->id;
    };
@endphp
@if ($event->moduleEnabled('committees'))
<section id="committees" class="card mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="card-title mb-0">{{ __('Committees') }}</h2>
        @if ($committeeGuests->isNotEmpty())
            <div class="d-flex flex-wrap gap-2">
                @if (! $mainCommittee)
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#committee-main-modal">
                        <i class="fi fi-rr-plus me-1" aria-hidden="true"></i>{{ __('Create main committee') }}
                    </button>
                @else
                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#committee-sub-modal">
                        <i class="fi fi-rr-plus me-1" aria-hidden="true"></i>{{ __('Add sub-committee') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#committee-meeting-modal">
                        <i class="fi fi-rr-calendar me-1" aria-hidden="true"></i>{{ __('Record meeting') }}
                    </button>
                @endif
            </div>
        @endif
    </div>
    <div class="card-body">
        @if (session('committee_notice'))
            <div class="alert alert-success" role="status" data-committee-notice data-emca-persist>{{ session('committee_notice') }}</div>
        @endif
        @error('committee')
            <div class="alert alert-danger" role="alert">{{ $message }}</div>
        @enderror
        <p class="text-body">{{ __('The main committee (chair, secretary, treasurer, members) owns the event budget and forms sub-committees such as food, drinks, or door.') }}</p>

        @if ($committeeGuests->isEmpty())
            <div class="alert alert-info">{{ __('Add people to the event guest list before creating a committee.') }}</div>
        @endif

        @if ($mainCommittee)
            <div class="card emca-committee-card mb-3">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                    <div class="min-w-0">
                        <h3 class="card-title h6 mb-1 text-break">{{ $mainCommittee->name }} <span class="badge bg-light text-dark">{{ __('Main committee') }}</span></h3>
                        <small class="text-body d-block">
                            {{ \App\CommitteeRole::Chair->label() }}: {{ $mainCommittee->guestWithRole(\App\CommitteeRole::Chair)?->name ?? $mainCommittee->leader?->name ?? '—' }}
                            · {{ \App\CommitteeRole::Secretary->label() }}: {{ $mainCommittee->guestWithRole(\App\CommitteeRole::Secretary)?->name ?? '—' }}
                            · {{ \App\CommitteeRole::Treasurer->label() }}: {{ $mainCommittee->guestWithRole(\App\CommitteeRole::Treasurer)?->name ?? '—' }}
                        </small>
                    </div>
                    <div class="d-flex flex-wrap gap-2 ms-auto">
                        <a class="btn btn-sm btn-light" href="{{ route('events.committees.index', ['event' => $event, 'edit' => $mainCommittee->getRouteKey()]) }}">{{ __('Edit') }}</a>
                        <form method="POST" action="{{ route('events.committees.destroy', [$event, $mainCommittee]) }}" data-emca-confirm="{{ __('Remove the main committee?') }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit">{{ __('Remove') }}</button>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0 emca-committee-members" data-committee-members="{{ $mainCommittee->id }}">
                        @foreach ($mainCommittee->guests as $member)
                            <li class="py-1 text-break">
                                {{ $member->name }}{{ $member->phone ? ' · '.$member->phone : '' }}
                                <span class="badge bg-light text-dark">{{ \App\CommitteeRole::tryFrom($member->pivot->role ?? '')?->label() ?? __('Member') }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        @endif

        <div class="row g-3 align-items-start mb-4">
            @forelse ($subCommittees as $committee)
                <div class="col-12 col-lg-6">
                    <div class="card emca-committee-card">
                        <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
                            <div class="min-w-0">
                                <h3 class="card-title h6 mb-1 text-break">
                                    {{ $committee->name }}
                                    <span class="badge bg-light text-dark">{{ __('Sub-committee') }}</span>
                                    @if ($committee->is_door) <span class="badge bg-light text-dark">{{ __('Door committee') }}</span>@endif
                                </h3>
                                <small class="text-body d-block text-break">{{ __('Chair') }}: {{ $committee->leader?->name ?? '—' }} · {{ trans_choice(':count participant|:count participants', $committee->guests->count()) }}</small>
                            </div>
                            <div class="d-flex flex-wrap gap-2 ms-auto">
                                <a class="btn btn-sm btn-light text-nowrap" href="{{ route('events.committees.index', ['event' => $event, 'edit' => $committee->getRouteKey()]) }}">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('events.committees.destroy', [$event, $committee]) }}" data-emca-confirm="{{ __('Remove this committee? Its budget lines will stay in the event budget.') }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger text-nowrap" type="submit">{{ __('Remove') }}</button>
                                </form>
                            </div>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled mb-3 emca-committee-members" data-committee-members="{{ $committee->id }}">
                                @foreach ($committee->guests as $member)
                                    <li class="py-1 text-break">
                                        {{ $member->name }}{{ $member->phone ? ' · '.$member->phone : '' }}
                                        @if (($member->pivot->role ?? null) === \App\CommitteeRole::Chair->value)
                                            <span class="badge bg-light text-dark">{{ __('Chair') }}</span>
                                        @endif
                                        @if ($committee->is_door && filled($member->door_token))
                                            <span class="badge bg-light text-dark">{{ __('Door link holder') }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>

                            @php $showDoorEditor = ! auth()->user()->isLead() && ($committee->is_door || ! $doorCommittee); @endphp
                            @if ($showDoorEditor)
                                <div class="border rounded-3 p-3">
                                    <h4 class="h6 mb-1">{{ __('Door link') }}</h4>
                                    <p class="text-body mb-2">{{ __('Each member you choose can check guests in at their own door. They must have a phone number and verify with an SMS code before check-in opens.') }}</p>
                                    @foreach ($committee->guests as $member)
                                        @if ($committee->is_door && filled($member->door_token))
                                            @php $doorUrl = $member->doorUrl(); @endphp
                                            <div class="border rounded p-2 mb-2">
                                                <label class="form-label mb-1" for="door-link-{{ $committee->id }}-{{ $member->id }}">{{ $member->name }}</label>
                                                <input id="door-link-{{ $committee->id }}-{{ $member->id }}" class="form-control form-control-sm mb-2 emca-share-link" value="{{ $doorUrl }}" readonly>
                                                <div class="d-flex flex-wrap gap-2">
                                                    <button type="button" class="btn btn-sm btn-light" data-copy="{{ $doorUrl }}" data-copied="{{ __('Copied') }}">{{ __('Copy door link') }}</button>
                                                    @if ($member->doorWhatsAppUrl())
                                                        <a class="btn btn-sm btn-light" href="{{ $member->doorWhatsAppUrl() }}" target="_blank" rel="noopener">{{ __('WhatsApp door link') }}</a>
                                                    @endif
                                                    <form method="POST" action="{{ route('events.committees.door.rotate', [$event, $committee]) }}">
                                                        @csrf
                                                        <input type="hidden" name="guest_id" value="{{ $member->id }}">
                                                        <button class="btn btn-sm btn-outline-secondary" type="submit" data-emca-confirm="{{ __('Renew this door link? The old link will stop working.') }}">{{ __('Renew door link') }}</button>
                                                    </form>
                                                    <form method="POST" action="{{ route('events.committees.door.close', [$event, $committee]) }}">
                                                        @csrf
                                                        @method('DELETE')
                                                        <input type="hidden" name="guest_id" value="{{ $member->id }}">
                                                        <button class="btn btn-sm btn-outline-danger" type="submit">{{ __('Revoke') }}</button>
                                                    </form>
                                                </div>
                                            </div>
                                        @endif
                                    @endforeach
                                    <form method="POST" action="{{ route('events.committees.door', [$event, $committee]) }}" class="d-flex flex-wrap gap-2 align-items-center mb-2">
                                        @csrf
                                        <select name="guest_id" class="{{ $control }}" style="max-width: 16rem;" aria-label="{{ __('Door link holder') }}" required>
                                            @foreach ($committee->guests as $member)
                                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                                            @endforeach
                                        </select>
                                        <button class="btn btn-sm btn-secondary" type="submit">{{ __('Give the door link') }}</button>
                                    </form>
                                    @if ($committee->is_door)
                                        <form method="POST" action="{{ route('events.committees.door.release', [$event, $committee]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-link btn-sm px-0" type="submit">{{ __('Remove this committee from the door link') }}</button>
                                        </form>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                @if ($mainCommittee)
                    <div class="col-12"><p class="text-body mb-0">{{ __('No sub-committees yet. Add food, drinks, door, or another team.') }}</p></div>
                @endif
            @endforelse
        </div>

        @if ($mainCommittee)
            <h3 class="h6">{{ __('Meetings') }}</h3>
            <div class="row g-3 emca-data-panel" data-simplebar>
                @forelse ($meetings as $meeting)
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between gap-2">
                                    <div>
                                        <p class="fw-semibold mb-0">{{ $meeting->title }}</p>
                                        <p class="text-body mb-0">{{ $meeting->committee?->name }} · {{ $meeting->held_at?->timezone($tz)->translatedFormat('j M Y, g:i A') }}</p>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a class="btn btn-sm btn-light" href="{{ route('events.committees.index', ['event' => $event, 'meeting' => $meeting->getRouteKey()]) }}">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('events.committee-meetings.destroy', [$event, $meeting]) }}" data-emca-confirm="{{ __('Remove this meeting?') }}">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger" type="submit">{{ __('Remove') }}</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12"><p class="text-body">{{ __('No meetings recorded yet.') }}</p></div>
                @endforelse
            </div>
        @endif
    </div>
</section>

@include('events.partials.modals.committee-form', [
    'modalId' => 'committee-main-modal',
    'kind' => 'main',
    'open' => $openCommitteeModal === 'main',
    'title' => __('Create main committee'),
    'defaultName' => 'Kamati kuu',
    'showDoor' => false,
    'parentId' => null,
])

@if ($mainCommittee)
    @include('events.partials.modals.committee-form', [
        'modalId' => 'committee-sub-modal',
        'kind' => 'sub',
        'open' => $openCommitteeModal === 'sub',
        'title' => __('Add sub-committee'),
        'defaultName' => '',
        'showDoor' => ! $doorCommittee,
        'parentId' => $mainCommittee->id,
        'doorCommittee' => $doorCommittee,
    ])
@endif

@if ($editCommittee)
    @include('events.partials.modals.committee-edit')
@endif

@if ($mainCommittee)
    @include('events.partials.modals.committee-meeting', [
        'open' => in_array($openCommitteeModal, ['meeting', 'meeting-edit'], true) || $editMeeting !== null,
    ])
@endif
@endif
