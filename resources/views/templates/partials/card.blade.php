@php
    $useCardUrl = auth()->check()
        ? route('events.index', ['new' => 1, 'template' => $template->id])
        : route('register', ['template' => $template->id]);
    $face = $template->galleryFace() ?? [];
@endphp
<div class="blog-block emca-template-envelope wow fadeInUp" data-wow-delay="{{ $delay ?? 200 }}ms">
    <div class="thumb">
        <div
            class="emca-envelope"
            style="--envelope-face: {{ $template->accent }}; --swatch-accent: {{ $template->accent }};"
        >
            <div class="emca-envelope__liner" aria-hidden="true"></div>
            <div class="emca-envelope__card">
                <x-invitation-card
                    compact
                    class="jp-card--sample emca-envelope__invite"
                    :design="$template->design()"
                    :kicker="$template->category?->label()"
                    :title="$face['title'] ?? $template->name"
                    :hosts="$face['hosts'] ?? __('Your names here')"
                    :guest-name="$face['guest'] ?? __('A guest\'s name')"
                    :headline="$template->shownHeadline()"
                    :when="$face['when'] ?? __('Your date and time')"
                    :venue="$face['venue'] ?? __('Your venue')"
                    :message="$template->shownMessage()"
                />
            </div>
            <div class="emca-envelope__pocket" aria-hidden="true">
                <svg class="emca-envelope__rim" viewBox="0 0 320 28" preserveAspectRatio="none" focusable="false">
                    <path d="M0 28 C40 28 48 4 80 4 C112 4 120 28 160 28 C200 28 208 4 240 4 C272 4 280 28 320 28 L320 28 L0 28 Z"></path>
                </svg>
                <span class="emca-envelope__shade"></span>
                <span class="emca-envelope__fiber"></span>
                <span class="emca-envelope__band"></span>
                <span class="emca-envelope__bow">
                    <span class="emca-envelope__bow-loop emca-envelope__bow-loop--l"></span>
                    <span class="emca-envelope__bow-loop emca-envelope__bow-loop--r"></span>
                    <span class="emca-envelope__bow-knot"></span>
                    <span class="emca-envelope__bow-tail emca-envelope__bow-tail--l"></span>
                    <span class="emca-envelope__bow-tail emca-envelope__bow-tail--r"></span>
                </span>
            </div>
        </div>
    </div>
    <div class="content">
        <a href="{{ route('templates.index', ['category' => $template->category?->slug]) }}" class="tag">{{ $template->category?->label() }}</a>
        <h3 class="h4 entry-title"><a href="{{ $useCardUrl }}">{{ $template->name }}</a></h3>
        <div class="mascot-post-excerpt">{{ $template->description }}</div>
        <span class="emca-price mt-3">TZS {{ number_format($template->price) }}</span>
        <a href="{{ $useCardUrl }}" class="link-btn mt-0">{{ __('Use this card') }} <i class="fa fa-arrow-right"></i></a>
    </div>
</div>
