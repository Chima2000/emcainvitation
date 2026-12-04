<div class="col-xxl-3 col-lg-4 col-sm-6">
    <div class="card emca-template-card h-100 border-primary-subtle">
        <div class="p-3 pb-0">
            <div class="rounded-3 d-flex flex-column align-items-center justify-content-center text-center px-3" style="min-height: 16rem; background: linear-gradient(160deg, #7d2ae8, #00c4cc); color: #ffffff;">
                <span class="text-uppercase fw-semibold" style="letter-spacing: .18em; font-size: .75rem;">Canva</span>
                <span class="h4 mb-0 mt-2">{{ __('Design a new card') }}</span>
            </div>
        </div>
        <div class="card-body d-flex flex-column">
            <h2 class="h6 mb-1">{{ __('Design in Canva') }}</h2>
            <ol class="text-body text-sm mb-3 ps-3">
                <li>{{ __('Open Canva and design the picture.') }}</li>
                <li>{{ __('Come back and bring the artwork in.') }}</li>
                <li>{{ __('Save it with a name and event type.') }}</li>
                <li>{{ __('Use the card, then edit words and colours here.') }}</li>
            </ol>
            @if (auth()->user()?->isLead())
                <button type="button" class="btn btn-light w-100 mt-auto" disabled>{{ __('Open Canva') }}</button>
            @else
                <div class="d-grid gap-2 mt-auto">
                    <a href="{{ route('canva.library') }}" class="btn btn-primary" target="_blank" rel="noopener">{{ __('1. Open Canva') }}</a>
                    @if (filled(auth()->user()?->canva_design_id))
                        <form method="POST" action="{{ route('canva.library.import') }}">
                            @csrf
                            <button type="submit" class="btn btn-light w-100">{{ __('2. Bring artwork in') }}</button>
                        </form>
                    @endif
                    @if (! empty($pendingCanva))
                        <a href="{{ route('template-library.canva.create') }}" class="btn btn-outline-primary w-100">{{ __('3. Save to my templates') }}</a>
                        <form method="POST" action="{{ route('template-library.canva.discard') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-light w-100">{{ __('Cancel') }}</button>
                        </form>
                    @endif
                </div>
            @endif
            @error('canva')<div class="invalid-feedback d-block mt-2">{{ $message }}</div>@enderror
        </div>
    </div>
</div>
