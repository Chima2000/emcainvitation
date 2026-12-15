@props([
    'design' => \App\Models\InvitationTemplate::defaultDesign(),
    'categorySlug' => null,
    'kicker' => null,
    'title',
    'hosts',
    'inviteLine' => null,
    'guestTitleLine' => null,
    'headline' => null,
    'when',
    'venue',
    'message' => null,
    'closingLine' => null,
    'contactLine' => null,
    'hostedBy' => null,
    'dressCode' => null,
    'dressCodeColors' => [],
    'lines' => [],
    'guestName' => null,
    'serial' => null,
    'qr' => null,
    'compact' => false,
    'placeholders' => false,
])

@php
    $portraitSlot = $design['portrait_slot'] ?? null;
    $portraitUrl = $design['portrait_url'] ?? null;
    $showsPortrait = is_array($portraitSlot) && filled($portraitUrl);
    $photoBox = is_array($portraitSlot) ? ($portraitSlot['box'] ?? null) : null;
    $scene = is_string($design['scene'] ?? null) && $design['scene'] !== '' ? $design['scene'] : null;
    $textSlots = is_array($design['text_slots'] ?? null) ? $design['text_slots'] : null;
    $placed = is_array($textSlots) && $textSlots !== [];
    // The event title is for the dashboard; only classic scene artwork prints it on the card.
    $showsTitle = $scene !== null && ! $placed;
    $slotStyle = fn (?string $key): string => $placed
        ? \App\Support\CardTextSlots::style($textSlots[$key] ?? null)
        : '';
    $samples = $placeholders ? \App\Support\CategoryCardWording::for($categorySlug) : null;
    $titleText = filled($title) ? $title : ($placeholders ? ($samples['title'] ?? __('Event title')) : '');
    // On the create/edit preview the category example shows faded until the host types their own words.
    $example = fn (string $key): string => $placeholders ? (string) ($samples[$key] ?? '') : '';
    $kickerText = $kicker === null && ! $placeholders ? __('Invitation') : (filled($kicker) ? $kicker : $example('kicker'));
    $kickerIsPlaceholder = $placeholders && blank($kicker);
    $hostsText = filled($hosts) ? $hosts : ($placeholders ? ($example('hosts_line') ?: __('Your names here')) : '');
    $inviteText = filled($inviteLine) ? $inviteLine : $example('invite_line');
    $guestTitlesText = filled($guestTitleLine) ? $guestTitleLine : $example('guest_title_line');
    $whenText = filled($when) ? $when : ($placeholders ? __('Your date and time') : '');
    $venueText = filled($venue) ? $venue : ($placeholders ? ($samples['venue'] ?? __('Your venue')) : '');
    $guestText = filled($guestName) ? $guestName : ($placeholders ? __('A guest\'s name') : '');
    $messageText = filled($message) ? $message : $example('message');
    $headlineText = filled($headline) ? $headline : $example('headline');
    $closingText = filled($closingLine) ? $closingLine : $example('closing_line');
    $contactText = filled($contactLine) ? $contactLine : $example('contact_line');
    $hostedByText = filled($hostedBy) ? __('Hosted by :names', ['names' => $hostedBy]) : '';
    $titleIsPlaceholder = $placeholders && blank($title);
    $hostsIsPlaceholder = $placeholders && blank($hosts);
    $inviteIsPlaceholder = $placeholders && blank($inviteLine);
    $guestTitlesIsPlaceholder = $placeholders && blank($guestTitleLine);
    $whenIsPlaceholder = $placeholders && blank($when);
    $venueIsPlaceholder = $placeholders && blank($venue);
    $guestIsPlaceholder = $placeholders && blank($guestName);
    $messageIsPlaceholder = $placeholders && blank($message);
    $headlineIsPlaceholder = $placeholders && blank($headline);
    $closingIsPlaceholder = $placeholders && blank($closingLine);
    $contactIsPlaceholder = $placeholders && blank($contactLine);
@endphp
@once
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ \App\CardFont::stylesheetUrl() }}">
    <link rel="stylesheet" href="{{ asset('css/invitation-card.css') }}?v={{ filemtime(public_path('css/invitation-card.css')) }}">
@endonce

<article
    {{ $attributes->class(['jp-card', 'jp-card--'.$design['layout']->value, 'jp-card--compact' => $compact, 'jp-card--has-photo' => $showsPortrait, 'jp-card--scene' => $scene !== null && ! $placed, 'jp-card--scene-'.$scene => $scene !== null && ! $placed, 'jp-card--placed' => $placed]) }}
    style="--jp-paper: {{ $design['paper'] }}; --jp-ink: {{ $design['ink'] }}; --jp-accent: {{ $design['accent'] }}; --jp-font: {{ $design['font']->family() }};@if ($design['background_url']) --jp-bg: url('{{ $design['background_url'] }}');@endif @if (is_array($photoBox)) --photo-copy: {{ $photoBox['copy'] }};@endif"
>
    <div class="jp-card__frame" aria-hidden="true"></div>
    <svg class="jp-card__bloom jp-card__bloom--north" viewBox="48 0 74 62" aria-hidden="true">
        <path d="M96 18c-8 10-6 22 2 28-12-2-22 2-28 10 2-12 8-20 16-26-10 2-20-2-26-10 10 0 18-2 26-6 2 6 6 8 10 4z" />
        <path d="M78 8c2 14 12 22 24 24-14 2-22 12-24 24-2-14-12-22-24-24 14-2 22-12 24-24z" />
        <path d="M108 36c-6 8-4 16 2 20-8 0-14 4-18 10 2-8 6-14 12-16-6 2-12 0-16-4 6 0 12-2 16-6 1 4 3 6 4-4z" />
    </svg>
    <svg class="jp-card__bloom jp-card__bloom--south" viewBox="-2 58 74 66" aria-hidden="true">
        <path d="M24 102c8-10 6-22-2-28 12 2 22-2 28-10-2 12-8 20-16 26 10-2 20 2 26 10-10 0-18 2-26 6-2-6-6-8-10-4z" />
        <path d="M42 112c-2-14-12-22-24-24 14-2 22-12 24-24 2 14 12 22 24 24-14 2-22 12-24 24z" />
        <path d="M12 84c6-8 4-16-2-20 8 0 14-4 18-10-2 8-6 14-12 16 6-2 12 0 16 4-6 0-12 2-16 6-1-4-3-6-4 4z" />
    </svg>
    <img
        data-card-photo
        class="jp-card__photo jp-card__photo--{{ $portraitSlot['shape'] ?? 'frame' }}"
        alt=""
        @if (is_array($photoBox)) style="--photo-top: {{ $photoBox['top'] }}; --photo-left: {{ $photoBox['left'] }}; --photo-width: {{ $photoBox['width'] }}; --photo-height: {{ $photoBox['height'] }}; --photo-radius: {{ $photoBox['radius'] }}; --photo-clip: {{ $photoBox['clip'] }};" @endif
        @if ($portraitUrl) src="{{ $portraitUrl }}" @endif
        @unless ($showsPortrait) hidden @endunless
    >
    <div class="jp-card__body" @if ($placed) data-card-placed @endif>
        <p @class(['jp-card__kicker', 'jp-card__is-placeholder' => $kickerIsPlaceholder]) data-card-field="kicker" data-card-slot="kicker" @if ($slotStyle('kicker') !== '') style="{{ $slotStyle('kicker') }}" @endif @if ($kickerText === '') hidden @endif>{{ $kickerText }}</p>
        <div class="jp-card__hosts-group" data-card-slot="hosts" @if ($slotStyle('hosts') !== '') style="{{ $slotStyle('hosts') }}" @endif>
            <p @class(['jp-card__hosts', 'jp-card__is-placeholder' => $hostsIsPlaceholder]) data-card-field="hosts" @if ($hostsText === '') hidden @endif>{{ $hostsText }}</p>
            <p @class(['jp-card__invite', 'jp-card__is-placeholder' => $inviteIsPlaceholder]) data-card-field="invite_line" @if ($inviteText === '') hidden @endif>{{ $inviteText }}</p>
            <p @class(['jp-card__guest-titles', 'jp-card__is-placeholder' => $guestTitlesIsPlaceholder]) data-card-field="guest_title_line" @if ($guestTitlesText === '') hidden @endif>{{ $guestTitlesText }}</p>
        </div>
        <p @class(['jp-card__guest', 'jp-card__is-placeholder' => $guestIsPlaceholder]) data-card-field="guest" data-card-slot="guest" @if ($slotStyle('guest') !== '') style="{{ $slotStyle('guest') }}" @endif @if ($guestText === '') hidden @endif>{{ $guestText }}</p>
        <p @class(['jp-card__message', 'jp-card__is-placeholder' => $messageIsPlaceholder]) data-card-field="message" data-card-slot="message" @if ($slotStyle('message') !== '') style="{{ $slotStyle('message') }}" @endif @if ($messageText === '') hidden @endif>{{ $messageText }}</p>
        <p @class(['jp-card__headline', 'jp-card__is-placeholder' => $headlineIsPlaceholder]) data-card-field="headline" data-card-slot="headline" @if ($slotStyle('headline') !== '') style="{{ $slotStyle('headline') }}" @endif @if ($headlineText === '') hidden @endif>{{ $headlineText }}</p>
        <h2 @class(['jp-card__title', 'jp-card__is-placeholder' => $titleIsPlaceholder]) data-card-field="title" data-card-slot="title" @if ($slotStyle('title') !== '') style="{{ $slotStyle('title') }}" @endif @if ($titleText === '' || ! $showsTitle) hidden @endif>{{ $titleText }}</h2>
        <div class="jp-card__details" data-card-slot="details" @if ($slotStyle('details') !== '') style="{{ $slotStyle('details') }}" @endif>
            <p @class(['jp-card__is-placeholder' => $whenIsPlaceholder]) data-card-field="when" @if ($whenText === '') hidden @endif>{{ $whenText }}</p>
            <p @class(['jp-card__is-placeholder' => $venueIsPlaceholder]) data-card-field="venue" @if ($venueText === '') hidden @endif>{{ $venueText }}</p>
            <p data-card-field="dress_code" @if (! $dressCode) hidden @endif>{{ $dressCode ? __('Dress: :code', ['code' => $dressCode]) : '' }}</p>
            <div data-card-lines>
                @foreach ($lines as $line)
                    <p>{{ $line }}</p>
                @endforeach
            </div>
            <div class="jp-card__dress-code-colors" data-card-field="dress_code_colors" aria-label="{{ __('Dress code colors') }}" @if (! $dressCodeColors) hidden @endif>
                @foreach ($dressCodeColors as $color)
                    <span class="jp-card__color-swatch" style="background-color: {{ $color }};" title="{{ $color }}" aria-label="{{ $color }}"></span>
                @endforeach
            </div>
            <p @class(['jp-card__closing', 'jp-card__is-placeholder' => $closingIsPlaceholder]) data-card-field="closing_line" @if ($closingText === '') hidden @endif>{{ $closingText }}</p>
            <p @class(['jp-card__contact', 'jp-card__is-placeholder' => $contactIsPlaceholder]) data-card-field="contact_line" @if ($contactText === '') hidden @endif>{{ $contactText }}</p>
            <p class="jp-card__hosted-by" data-card-field="hosted_by" @if ($hostedByText === '') hidden @endif>{{ $hostedByText }}</p>
        </div>
        @if ($qr || $serial || $placeholders)
            {{-- The card number and QR have a fixed place at the bottom so they never cover the wording. --}}
            <div class="jp-card__footer" data-card-footer>
                @if ($qr)
                    <div data-qr="{{ $qr }}" class="jp-card__qr"></div>
                @elseif ($placeholders)
                    <div class="jp-card__qr jp-card__qr--sample" aria-hidden="true"></div>
                @endif
                @if ($serial || $placeholders)
                    <p @class(['jp-card__serial', 'jp-card__is-placeholder' => ! $serial])>{{ $serial ?: 'EM-000000' }}</p>
                @endif
            </div>
        @endif
    </div>
</article>
