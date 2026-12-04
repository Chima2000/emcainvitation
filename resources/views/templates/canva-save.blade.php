@extends('layouts.dashboard')

@section('title', __('Save Canva card'))
@section('heading', __('Save your Canva card'))
@section('subheading', __('Pick a name and event type. The group follows that type, same as other templates.'))

@section('content')
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h6 mb-0">{{ __('Artwork from Canva') }}</h2>
                </div>
                <div class="card-body">
                    <img src="{{ $backgroundUrl }}" alt="{{ __('Canva card') }}" class="img-fluid rounded border w-100">
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h6 mb-0">{{ __('Save into your templates') }}</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('template-library.canva.store') }}" id="save-canva-card-form" class="d-grid gap-3">
                        @csrf
                        <div>
                            <label class="form-label" for="canva-card-name">{{ __('Card name') }}</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" id="canva-card-name" name="name" value="{{ old('name', __('My Canva card')) }}" maxlength="80" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="canva-card-category">{{ __('Event type') }}</label>
                            <select class="form-select @error('category') is-invalid @enderror" id="canva-card-category" name="category" required>
                                @foreach (\App\Models\EventCategory::grouped($categories) as $groupLabel => $group)
                                    <optgroup label="{{ $groupLabel }}">
                                        @foreach ($group as $option)
                                            <option value="{{ $option->slug }}" @selected(old('category', $defaultCategory) === $option->slug)>{{ $option->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <small class="text-body">{{ __('The group is the group of this category. A template does not pick a group of its own.') }}</small>
                        </div>
                    </form>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <button type="submit" form="save-canva-card-form" class="btn btn-primary">{{ __('Save to my templates') }}</button>
                        <form method="POST" action="{{ route('template-library.canva.discard') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-light">{{ __('Cancel') }}</button>
                        </form>
                    </div>
                </div>
            </div>
            <div class="alert alert-light border mt-3 mb-0" role="status">
                {{ __('After you save, open the card on an event. Change names, date, colours and fonts here in Emca. Open Canva again only when you want a new picture.') }}
            </div>
        </div>
    </div>
@endsection
