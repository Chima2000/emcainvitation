@extends('layouts.dashboard')

@section('title', __('Gift registry').' · '.$event->title)
@section('heading', __('Gift registry'))
@section('subheading')
    <span class="text-body-secondary">{{ $event->type->label() }} · {{ $event->status->label() }}</span>
@endsection

@section('actions')
    <x-event-back :href="route('events.show', $event)" :hint="__('Back to :title', ['title' => $event->title])" />
    <x-button :href="route('events.guests.index', $event)" variant="secondary">{{ __('Guests') }}</x-button>
@endsection

@section('content')
    <section id="gift-registry" class="card">
        <div class="card-header">
            <h2 class="card-title mb-0">{{ __('Gift list') }}</h2>
        </div>
        <div class="card-body">
            @if (session('gift_registry_notice'))
                <div class="alert alert-success" role="status" data-emca-dismiss>{{ session('gift_registry_notice') }}</div>
            @endif

            <p class="text-body">{{ __('Guests can reserve items from their invitation. External registry URL still works if you set one in RSVP settings.') }}</p>

            <form method="POST" action="{{ route('events.gift-registry.store', $event) }}" class="border rounded p-3 mb-4">
                @csrf
                <h3 class="h6 mb-3">{{ __('Add a gift') }}</h3>
                <div class="row g-2">
                    <div class="col-md-6">
                        <x-field name="title" label="{{ __('Title') }}">
                            <x-input name="title" value="{{ old('title') }}" required maxlength="160" />
                        </x-field>
                    </div>
                    <div class="col-md-3">
                        <x-field name="quantity" label="{{ __('Quantity') }}">
                            <x-input name="quantity" type="number" min="1" max="50" value="{{ old('quantity', 1) }}" required />
                        </x-field>
                    </div>
                    <div class="col-md-3">
                        <x-field name="sort_order" label="{{ __('Order') }}">
                            <x-input name="sort_order" type="number" min="0" value="{{ old('sort_order', 0) }}" />
                        </x-field>
                    </div>
                    <div class="col-md-8">
                        <x-field name="description" label="{{ __('Description') }}">
                            <x-input name="description" value="{{ old('description') }}" maxlength="500" />
                        </x-field>
                    </div>
                    <div class="col-md-4">
                        <x-field name="url" label="{{ __('Link (optional)') }}">
                            <x-input name="url" type="url" value="{{ old('url') }}" maxlength="500" />
                        </x-field>
                    </div>
                </div>
                <x-button class="mt-2">{{ __('Add gift') }}</x-button>
            </form>

            @forelse ($items as $item)
                <div class="border rounded p-3 mb-3">
                    <form method="POST" action="{{ route('events.gift-registry.update', [$event, $item]) }}">
                        @csrf
                        @method('PATCH')
                        <div class="row g-2 align-items-end">
                            <div class="col-md-5">
                                <x-field :name="'title_'.$item->id" label="{{ __('Title') }}">
                                    <x-input name="title" value="{{ old('title', $item->title) }}" required maxlength="160" />
                                </x-field>
                            </div>
                            <div class="col-md-2">
                                <x-field :name="'quantity_'.$item->id" label="{{ __('Quantity') }}">
                                    <x-input name="quantity" type="number" min="1" max="50" value="{{ old('quantity', $item->quantity) }}" required />
                                </x-field>
                            </div>
                            <div class="col-md-2">
                                <x-field :name="'sort_order_'.$item->id" label="{{ __('Order') }}">
                                    <x-input name="sort_order" type="number" min="0" value="{{ old('sort_order', $item->sort_order) }}" />
                                </x-field>
                            </div>
                            <div class="col-md-3">
                                <div class="small text-body mb-2">
                                    {{ __('Reserved :claimed of :total', ['claimed' => $item->claimedCount(), 'total' => $item->quantity]) }}
                                </div>
                                <x-button variant="secondary">{{ __('Save') }}</x-button>
                            </div>
                            <div class="col-md-8">
                                <x-field :name="'description_'.$item->id" label="{{ __('Description') }}">
                                    <x-input name="description" value="{{ old('description', $item->description) }}" maxlength="500" />
                                </x-field>
                            </div>
                            <div class="col-md-4">
                                <x-field :name="'url_'.$item->id" label="{{ __('Link (optional)') }}">
                                    <x-input name="url" type="url" value="{{ old('url', $item->url) }}" maxlength="500" />
                                </x-field>
                            </div>
                        </div>
                    </form>
                    @if ($item->claims->isNotEmpty())
                        <p class="small text-body mb-2 mt-2">
                            {{ __('Reserved by: :names', ['names' => $item->claims->pluck('guest.name')->filter()->implode(', ')]) }}
                        </p>
                    @endif
                    <form
                        method="POST"
                        action="{{ route('events.gift-registry.destroy', [$event, $item]) }}"
                        data-emca-confirm="{{ __('Remove this gift?') }}"
                    >
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-secondary">{{ __('Remove') }}</button>
                    </form>
                </div>
            @empty
                <p class="text-body mb-0">{{ __('No gifts listed yet.') }}</p>
            @endforelse
        </div>
    </section>
@endsection
