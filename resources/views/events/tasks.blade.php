@extends('layouts.dashboard')

@section('title', __('Tasks').' · '.$event->title)
@section('heading', __('Tasks'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-event-back :href="route('events.show', $event)" :hint="__('Back to :title', ['title' => $event->title])" />
@endsection

@section('content')
    @include('events.partials.workspace-tasks')
@endsection
