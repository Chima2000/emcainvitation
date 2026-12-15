@extends('layouts.dashboard')

@section('title', __('Seating').' · '.$event->title)
@section('heading', __('Seating'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-event-back :href="route('events.show', $event)" :hint="__('Back to :title', ['title' => $event->title])" />
    <x-button :href="route('events.guests.index', $event)" variant="secondary">{{ __('Guests') }}</x-button>
    <x-button :href="route('events.seating.print', $event)" variant="secondary" target="_blank" rel="noopener">{{ __('Print table cards') }}</x-button>
@endsection

@section('content')
    @include('events.partials.workspace-seating')
@endsection
