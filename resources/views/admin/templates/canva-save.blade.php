@extends('layouts.admin')

@section('title', __('Save Canva template'))
@section('heading', __('Review Canva artwork'))

@section('breadcrumb')
    <li class="breadcrumb-item">{{ __('Catalog') }}</li>
    <li class="breadcrumb-item"><a href="{{ route('admin.templates.index') }}">{{ __('Card templates') }}</a></li>
    <li class="breadcrumb-item active" aria-current="page">{{ __('Save Canva template') }}</li>
@endsection

@section('content')
    @php
        $templateErrors = $errors->getBag('template');
    @endphp
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h6 mb-0">{{ __('Artwork from Canva') }}</h2>
                </div>
                <div class="card-body">
                    <img src="{{ $backgroundUrl }}" alt="{{ __('Canva card') }}" class="img-fluid rounded border w-100">
                    <p class="small text-body mt-3 mb-0">{{ __('This picture becomes the card background. Fill in the details on the right, then save it into the catalog.') }}</p>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title h6 mb-0">{{ __('Save into the catalog') }}</h2>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.templates.canva.store') }}" class="row g-3">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label" for="canva-template-name">{{ __('Name') }}</label>
                            <input type="text" class="form-control @if ($templateErrors->has('name')) is-invalid @endif" id="canva-template-name" name="name" value="{{ old('name', __('Canva card')) }}" maxlength="80" required>
                            @if ($templateErrors->has('name'))<div class="invalid-feedback">{{ $templateErrors->first('name') }}</div>@endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="canva-template-category">{{ __('Event type') }}</label>
                            <select class="form-select @if ($templateErrors->has('category')) is-invalid @endif" id="canva-template-category" name="category" required>
                                @foreach (\App\Models\EventCategory::grouped($categories) as $groupLabel => $group)
                                    <optgroup label="{{ $groupLabel }}">
                                        @foreach ($group as $option)
                                            <option value="{{ $option->slug }}" @selected(old('category', $defaultCategory) === $option->slug)>{{ $option->label() }}@if (! $option->is_active) · {{ __('switched off') }}@endif</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            @if ($templateErrors->has('category'))<div class="invalid-feedback">{{ $templateErrors->first('category') }}</div>@endif
                            <small class="text-body">{{ __('The group is the group of this category. A template does not pick a group of its own.') }}</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="canva-template-motif">{{ __('Motif') }}</label>
                            <input type="text" class="form-control @if ($templateErrors->has('motif')) is-invalid @endif" id="canva-template-motif" name="motif" value="{{ old('motif', 'Canva') }}" maxlength="60" required>
                            @if ($templateErrors->has('motif'))<div class="invalid-feedback">{{ $templateErrors->first('motif') }}</div>@endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="canva-template-price">{{ __('Price (TZS)') }}</label>
                            <input type="text" inputmode="numeric" autocomplete="off" data-emca-money class="form-control @if ($templateErrors->has('price')) is-invalid @endif" id="canva-template-price" name="price" value="{{ old('price', 0) }}" required>
                            @if ($templateErrors->has('price'))<div class="invalid-feedback">{{ $templateErrors->first('price') }}</div>@endif
                            <div class="form-check mt-3">
                                <input class="form-check-input" type="checkbox" id="canva-template-host-only" name="host_only" value="1" @checked(old('host_only'))>
                                <label class="form-check-label" for="canva-template-host-only">{{ __('Hosts only') }}</label>
                            </div>
                        </div>
                        @foreach (['paper' => [__('Paper colour'), '#faf7f7'], 'ink' => [__('Text colour'), '#16171a'], 'accent' => [__('Accent colour'), '#940000']] as $colorField => [$colorLabel, $colorDefault])
                            <div class="col-md-4">
                                <label class="form-label" for="canva-template-{{ $colorField }}">{{ $colorLabel }}</label>
                                <input type="color" class="form-control form-control-color w-100 @if ($templateErrors->has($colorField)) is-invalid @endif" id="canva-template-{{ $colorField }}" name="{{ $colorField }}" value="{{ old($colorField, $colorDefault) }}" required>
                                @if ($templateErrors->has($colorField))<div class="invalid-feedback">{{ $templateErrors->first($colorField) }}</div>@endif
                            </div>
                        @endforeach
                        <div class="col-md-6">
                            <label class="form-label" for="canva-template-font">{{ __('Font for names and headline') }}</label>
                            <select class="form-select @if ($templateErrors->has('font')) is-invalid @endif" id="canva-template-font" name="font">
                                @foreach ($fonts as $font)
                                    <option value="{{ $font->value }}" style="font-family: {{ $font->family() }};" @selected(old('font', 'playfair') === $font->value)>{{ $font->label() }}</option>
                                @endforeach
                            </select>
                            @if ($templateErrors->has('font'))<div class="invalid-feedback">{{ $templateErrors->first('font') }}</div>@endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="canva-template-layout">{{ __('Layout') }}</label>
                            <select class="form-select @if ($templateErrors->has('layout')) is-invalid @endif" id="canva-template-layout" name="layout">
                                @foreach ($layouts as $layout)
                                    <option value="{{ $layout->value }}" @selected(old('layout', 'classic') === $layout->value)>{{ $layout->label() }} · {{ $layout->description() }}</option>
                                @endforeach
                            </select>
                            @if ($templateErrors->has('layout'))<div class="invalid-feedback">{{ $templateErrors->first('layout') }}</div>@endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="canva-template-headline">{{ __('Default headline') }}</label>
                            <input type="text" class="form-control @if ($templateErrors->has('default_headline')) is-invalid @endif" id="canva-template-headline" name="default_headline" value="{{ old('default_headline') }}" maxlength="160" placeholder="{{ __('You are invited') }}">
                            @if ($templateErrors->has('default_headline'))<div class="invalid-feedback">{{ $templateErrors->first('default_headline') }}</div>@endif
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="canva-template-message">{{ __('Default message on the card') }}</label>
                            <textarea class="form-control @if ($templateErrors->has('default_message')) is-invalid @endif" id="canva-template-message" name="default_message" rows="2" maxlength="2000">{{ old('default_message') }}</textarea>
                            @if ($templateErrors->has('default_message'))<div class="invalid-feedback">{{ $templateErrors->first('default_message') }}</div>@endif
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="canva-template-description">{{ __('Description') }}</label>
                            <textarea class="form-control @if ($templateErrors->has('description')) is-invalid @endif" id="canva-template-description" name="description" rows="3" maxlength="500" required>{{ old('description', __('Designed in Canva and saved in the catalog.')) }}</textarea>
                            @if ($templateErrors->has('description'))<div class="invalid-feedback">{{ $templateErrors->first('description') }}</div>@endif
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-2">
                            <x-button>{{ __('Save template') }}</x-button>
                            <a href="{{ route('admin.templates.index') }}" class="btn btn-light">{{ __('Cancel') }}</a>
                        </div>
                    </form>
                </div>
            </div>
            <div class="alert alert-light border mt-3 mb-0" role="status">
                {{ __('Hosts change names, date, colours and wording on each event. Open Canva again only when you want a new picture for this template.') }}
            </div>
        </div>
    </div>
@endsection
