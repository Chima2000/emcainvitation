@extends('layouts.dashboard')

@section('title', __('Guest Gala').' · '.$event->title)
@section('heading', __('Guest Gala'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-event-back :href="route('events.show', $event)" :hint="__('Back to :title', ['title' => $event->title])" />
    <x-button :href="route('events.guests.index', $event)" variant="secondary">{{ __('Guests') }}</x-button>
@endsection

@section('content')
    <section id="guest-gala" class="card">
        <div class="card-header">
            <h2 class="card-title mb-0">{{ __('Guest photos') }}</h2>
        </div>
        <div class="card-body">
            @if (session('gala_notice'))
                <div class="alert alert-success" role="status" data-emca-dismiss>{{ session('gala_notice') }}</div>
            @endif

            <p class="text-body">{{ __('Guests can add photos from their invitation link. Only you see this gallery in v1.') }}</p>

            @if ($photos->isEmpty())
                <p class="text-body mb-0">{{ __('No guest photos yet.') }}</p>
            @else
                <div class="row g-3">
                    @foreach ($photos as $photo)
                        <div class="col-6 col-md-4 col-lg-3">
                            <div class="card h-100">
                                <img
                                    src="{{ $photo->publicUrl() }}"
                                    alt="{{ $photo->caption ?: __('Guest photo') }}"
                                    class="card-img-top"
                                    style="aspect-ratio: 1 / 1; object-fit: cover;"
                                    loading="lazy"
                                >
                                <div class="card-body p-2">
                                    <div class="fw-semibold small">{{ $photo->guest?->name ?? __('Guest') }}</div>
                                    @if (filled($photo->caption))
                                        <div class="text-body small">{{ $photo->caption }}</div>
                                    @endif
                                    <form
                                        method="POST"
                                        action="{{ route('events.guest-gala.destroy', [$event, $photo]) }}"
                                        class="mt-2"
                                        data-emca-confirm="{{ __('Remove this photo?') }}"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Remove') }}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="mt-3">{{ $photos->links() }}</div>
            @endif
        </div>
    </section>
@endsection
