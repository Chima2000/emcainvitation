@extends('layouts.dashboard')

@section('title', __('Guestbook').' · '.$event->title)
@section('heading', __('Guestbook'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-event-back :href="route('events.show', $event)" :hint="__('Back to :title', ['title' => $event->title])" />
    <x-button :href="route('events.guests.index', $event)" variant="secondary">{{ __('Guests') }}</x-button>
@endsection

@section('content')
    <section id="guestbook" class="card">
        <div class="card-header">
            <h2 class="card-title mb-0">{{ __('Well wishes') }}</h2>
        </div>
        <div class="card-body">
            @if (session('guestbook_notice'))
                <div class="alert alert-success" role="status" data-emca-dismiss>{{ session('guestbook_notice') }}</div>
            @endif

            <p class="text-body">{{ __('Guests leave messages from their invitation link. They also appear on the public invitation page.') }}</p>

            @if ($wishes->isEmpty())
                <p class="text-body mb-0">{{ __('No messages yet.') }}</p>
            @else
                <ul class="list-unstyled mb-0">
                    @foreach ($wishes as $wish)
                        <li class="border rounded p-3 mb-2">
                            <div class="d-flex flex-wrap justify-content-between gap-2">
                                <div>
                                    <div class="fw-semibold">{{ $wish->guest?->name ?? __('Guest') }}</div>
                                    <p class="mb-0 mt-1" style="white-space: pre-wrap;">{{ $wish->body }}</p>
                                    <div class="small text-body mt-1">{{ $wish->created_at?->timezone($event->scheduleTimezone())->translatedFormat('j M Y, g:i A') }}</div>
                                </div>
                                <form
                                    method="POST"
                                    action="{{ route('events.guestbook.destroy', [$event, $wish]) }}"
                                    data-emca-confirm="{{ __('Remove this message?') }}"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Remove') }}</button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-3">{{ $wishes->links() }}</div>
            @endif
        </div>
    </section>
@endsection
