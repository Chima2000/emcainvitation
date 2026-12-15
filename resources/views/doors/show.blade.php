@extends('layouts.door')

@section('title', __('Door'))

@section('content')
    @include('events.partials.door-checkin-body', [
        'event' => $event,
        'staff' => $staff,
        'recentCheckIns' => $recentCheckIns,
        'formAction' => route('doors.store', $staff->door_token),
        'trialLocked' => false,
    ])
@endsection
