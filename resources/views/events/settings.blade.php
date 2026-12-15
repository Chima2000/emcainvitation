@extends('layouts.dashboard')

@section('title', __('Settings').' · '.$event->title)
@section('heading', __('Settings'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-event-back :href="route('events.show', $event)" :hint="__('Back to :title', ['title' => $event->title])" />
    <x-button :href="route('events.design.edit', $event)" variant="secondary">{{ __('Edit invitation') }}</x-button>
@endsection

@section('content')
    @include('events.partials.workspace-settings')
@endsection
