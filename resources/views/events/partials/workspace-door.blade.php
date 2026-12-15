{{-- Door check-in module. --}}
@php
    $doorCommittee = $doorCommittee ?? null;
    $openDoorModal = $openDoorModal ?? null;
@endphp

<div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
    <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#door-crew-modal">
        <i class="fi fi-rr-users me-1" aria-hidden="true"></i>{{ __('Crew access') }}
    </button>
</div>

@include('events.partials.door-checkin-body', [
    'event' => $event,
    'staff' => null,
    'recentCheckIns' => $recentCheckIns,
    'formAction' => route('events.check-ins.store', $event),
    'trialLocked' => auth()->user()->isLead(),
])

@include('events.partials.modals.door-crew')
