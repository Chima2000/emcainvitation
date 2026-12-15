@extends('layouts.dashboard')

@section('title', __('Analytics').' · '.$event->title)
@section('heading', __('Analytics'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-event-back :href="route('events.show', $event)" :hint="__('Back to :title', ['title' => $event->title])" />
    <x-button :href="route('events.rsvp.export', $event)" variant="secondary">{{ __('Export RSVP CSV') }}</x-button>
    <x-button :href="route('events.guests.index', $event)" variant="secondary">{{ __('Open guests') }}</x-button>
@endsection

@section('content')
    @include('events.partials.workspace-analytics')
@endsection

@unless ($analytics->isEmpty())
    @push('scripts')
        <script src="{{ asset('admin/assets/libs/chartjs/chart.js') }}"></script>
        <script src="{{ asset('admin/assets/libs/apexcharts/apexcharts.min.js') }}"></script>
        <script src="{{ asset('admin/assets/js/emca-dashboard.js') }}?v={{ filemtime(public_path('admin/assets/js/emca-dashboard.js')) }}" data-emca-rerun></script>
    @endpush
@endunless
