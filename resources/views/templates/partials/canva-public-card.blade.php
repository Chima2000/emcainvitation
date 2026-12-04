@php
    $canvaHref = match (true) {
        ! auth()->check() => route('login', ['next' => 'templates']),
        auth()->user()->isSuperAdmin() => route('admin.canva'),
        auth()->user()->isLead() => route('template-library.index'),
        default => route('canva.library'),
    };
@endphp
<article class="col-lg-4 col-md-6 mascot-entry">
    <div class="blog-entry">
        <div class="entry-image-wrapper">
            <span class="emca-swatch-kicker" style="color: #ffffff;">Canva</span>
            <span class="emca-swatch-title">{{ __('Design in Canva') }}</span>
        </div>
        <span class="tag">Canva</span>
        <h3 class="h4 entry-title">{{ __('Design in Canva') }}</h3>
        <div class="mascot-post-excerpt">{{ __('Open Canva to design your invitation card, then bring it back into Jumuika Pass.') }}</div>
        <a href="{{ $canvaHref }}" class="emca-canva-action">{{ __('Open Canva') }}</a>
    </div>
</article>
