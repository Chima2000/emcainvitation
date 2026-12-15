@extends('layouts.dashboard')

@section('title', __('Package and wallet').' · '.$event->title)
@section('heading', __('Package and wallet'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-event-back :href="route('events.show', $event)" :hint="__('Back to :title', ['title' => $event->title])" />
    @unless (auth()->user()->isLead())
        <x-button :href="route('wallet.index')" variant="secondary">{{ __('Wallet') }}</x-button>
    @endunless
@endsection

@section('content')
    @include('events.partials.workspace-billing')
@endsection
