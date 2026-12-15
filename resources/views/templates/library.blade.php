@extends('layouts.dashboard')

@section('title', __('Templates'))
@section('heading', __('Templates'))
@section('subheading', __('Save a Canva card into a category, then change words and colours on the event design page.'))

@section('content')
    @if ($forEvent)
        <div class="alert alert-primary d-flex flex-wrap align-items-center justify-content-between gap-2" role="status">
            <span>{{ __('Pick a card for :title. It opens the invitation designer so you can place the text there.', ['title' => $forEvent->title]) }}</span>
            <a href="{{ route('events.design.edit', $forEvent) }}" class="btn btn-sm btn-light">{{ __('Back to edit invitation') }}</a>
        </div>
    @endif

    @if (! empty($pendingCanva))
        <div class="alert alert-primary d-flex flex-wrap align-items-center justify-content-between gap-2" role="status">
            <span>{{ __('You have Canva artwork ready to save into your templates.') }}</span>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('template-library.canva.create') }}" class="btn btn-sm btn-light">{{ __('Save to my templates') }}</a>
                <form method="POST" action="{{ route('template-library.canva.discard') }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-light">{{ __('Cancel') }}</button>
                </form>
            </div>
        </div>
    @endif

    <div class="card emca-filter-card">
        <div class="card-body py-3 d-grid gap-3">
            <form method="GET" action="{{ route('template-library.index') }}" class="d-flex flex-wrap gap-2" role="search">
                @if ($activeCategory)
                    <input type="hidden" name="category" value="{{ $activeCategory->slug }}">
                @endif
                @if ($forEvent)
                    <input type="hidden" name="event" value="{{ $forEvent->id }}">
                @endif
                @if ($mineOnly)
                    <input type="hidden" name="mine" value="1">
                @endif
                <input type="search" name="q" value="{{ $search }}" class="form-control" placeholder="{{ __('Search templates') }}" aria-label="{{ __('Search templates') }}">
                <button class="btn btn-primary" type="submit">{{ __('Search') }}</button>
            </form>
            <x-category-choice
                :categories="$categories"
                :active="$activeCategory"
                route-name="template-library.index"
                :query="array_filter(['q' => $search, 'event' => $forEvent?->id, 'mine' => $mineOnly ? 1 : null])"
            />
        </div>
    </div>

    @php
        $showCanvaTemplate = ! $mineOnly && $activeCategory === null && ($search === '' || str_contains(mb_strtolower($search), 'canva'));
        $mine = $templates->filter->isHostCard();
        $catalog = $mineOnly ? collect() : $templates->reject->isHostCard();
    @endphp
    <div class="emca-template-fold" id="template-cards">
    @if ($mine->isNotEmpty())
        <h2 class="h6 text-uppercase text-body-secondary mb-3">{{ __('My Canva cards') }}</h2>
        <div class="row mb-4">
            @foreach ($mine as $template)
                @include('templates.partials.library-card', ['folded' => false, 'forEvent' => $forEvent])
            @endforeach
        </div>
        @unless ($mineOnly)
            <h2 class="h6 text-uppercase text-body-secondary mb-3">{{ __('Catalog') }}</h2>
        @endunless
    @elseif ($mineOnly)
        <div class="row mb-4">
            <div class="col-12">
                <div class="card"><div class="card-body"><div class="emca-empty">{{ $search !== '' ? __('No templates match that search.') : __('You have no saved Canva cards yet. Open Canva from an event design page, then save the card here.') }}</div></div></div>
            </div>
        </div>
    @endif
    <div class="row" id="template-library-more">
        @if ($showCanvaTemplate)
            @include('templates.partials.canva-library-card')
        @endif
        @forelse ($catalog as $template)
            @include('templates.partials.library-card', ['folded' => $loop->index >= 6, 'forEvent' => $forEvent])
        @empty
            @unless ($showCanvaTemplate || $mine->isNotEmpty() || $mineOnly)
                <div class="col-12">
                    <div class="card"><div class="card-body"><div class="emca-empty">{{ $search !== '' ? __('No templates match that search.') : __('No templates in this category yet.') }}</div></div></div>
                </div>
            @endunless
        @endforelse
    </div>
    @if ($catalog->count() > 6)
        @include('partials.view-more', ['id' => 'template-library-more', 'open' => false, 'class' => 'emca-fold-bar d-flex justify-content-center my-4'])
    @endif
    </div>
@endsection
