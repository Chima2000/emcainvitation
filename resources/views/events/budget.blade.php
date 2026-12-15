@extends('layouts.dashboard')

@section('title', __('Budget').' · '.$event->title)
@section('heading', __('Budget'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-event-back :href="route('events.show', $event)" :hint="__('Back to :title', ['title' => $event->title])" />
    @if ($event->moduleEnabled('committees'))
        <x-button :href="route('events.committees.index', $event)" variant="secondary">{{ __('Committees') }}</x-button>
    @endif
@endsection

@section('content')
    @include('events.partials.workspace-budget')
@endsection
