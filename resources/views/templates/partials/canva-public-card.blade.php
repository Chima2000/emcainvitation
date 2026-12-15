@php
    $canvaHref = match (true) {
        ! auth()->check() => route('login', ['next' => 'templates']),
        auth()->user()->isSuperAdmin() => route('admin.canva'),
        auth()->user()->isLead() => route('template-library.index'),
        default => route('canva.library'),
    };
@endphp
<div class="blog-block wow fadeInUp" data-wow-delay="{{ $delay ?? 200 }}ms">
    <div class="thumb">
        <div class="emca-swatch emca-swatch--canva" style="background-color: #940000; color: #ffffff; --swatch-accent: #f2b8b8;">
            <span class="emca-swatch-kicker" style="color: #f2b8b8;">Canva</span>
            <span class="emca-swatch-title">{{ __('Design in Canva') }}</span>
            <span class="emca-swatch-kicker">{{ __('Bring it back to Emca') }}</span>
        </div>
    </div>
    <div class="content">
        <span class="tag">Canva</span>
        <h3 class="h4 entry-title"><a href="{{ $canvaHref }}" @if (auth()->check() && ! auth()->user()->isLead() && ! auth()->user()->isSuperAdmin()) data-emca-canva-open @endif>{{ __('Design in Canva') }}</a></h3>
        <div class="mascot-post-excerpt">{{ __('Open Canva to design your invitation card, then bring it back into Jumuika Pass.') }}</div>
        <a href="{{ $canvaHref }}" class="link-btn mt-0 emca-canva-action" @if (auth()->check() && ! auth()->user()->isLead() && ! auth()->user()->isSuperAdmin()) data-emca-canva-open @endif>{{ __('Open Canva') }} <i class="fa fa-arrow-right"></i></a>
    </div>
</div>
