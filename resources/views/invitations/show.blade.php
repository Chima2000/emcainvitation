@extends('layouts.marketing')

@section('title', $event->title)

@push('head')
    @php
        $shareImage = $event->cardDesign()['background_url'] ?? $event->type?->photoUrl();

        if (is_string($shareImage) && ! str_starts_with($shareImage, 'http')) {
            $shareImage = url($shareImage);
        }
    @endphp
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ __(':hosts invites you to :title', ['hosts' => $event->hostsLabel(), 'title' => $event->title]) }}">
    <meta property="og:description" content="{{ __('On :when at :venue', ['when' => $event->formatSchedule() ?? '', 'venue' => $event->venue]) }}">
    <meta property="og:url" content="{{ route('invitations.show', $guest->token) }}">
    @if (filled($shareImage))
        <meta property="og:image" content="{{ $shareImage }}">
    @endif
@endpush

@section('content')
    @include('layouts.partials.breadcrumb', [
        'title' => $event->title,
        'photoUrl' => $event->type?->photoUrl(true),
        'lead' => $event->hostsLabel(),
    ])

    <section class="section-padding fix">
        <div class="auto-container">
            <div
                class="emca-invite-reveal"
                data-invite-reveal
                data-invite-token="{{ $guest->token }}"
            >
                <div class="emca-invite-seal" data-invite-seal hidden>
                    <button
                        type="button"
                        class="emca-invite-seal__btn"
                        data-invite-open
                        aria-expanded="false"
                        aria-controls="emca-invite-body"
                    >
                        <span class="emca-invite-seal__liner" aria-hidden="true"></span>
                        <span class="emca-invite-seal__flap" aria-hidden="true"></span>
                        <span class="emca-invite-seal__panel">
                            <span class="emca-invite-seal__hosts">{{ $event->hostsLabel() }}</span>
                            <span class="emca-invite-seal__title">{{ $event->title }}</span>
                            <span class="emca-invite-seal__for">{{ __('For :name', ['name' => $guest->name]) }}</span>
                            <span class="emca-invite-seal__cta">{{ __('Tap to open') }}</span>
                        </span>
                        <span class="emca-invite-seal__wax" aria-hidden="true"><span></span></span>
                    </button>
                </div>

                @if (filled($event->introVideoUrl()))
                    <div class="emca-invite-video" data-invite-video hidden>
                        <div class="emca-invite-video__frame">
                            <video
                                data-invite-video-el
                                playsinline
                                preload="metadata"
                                src="{{ $event->introVideoUrl() }}"
                            ></video>
                            <div class="emca-invite-video__actions">
                                <button type="button" class="emca-invite-video__skip" data-invite-video-skip>
                                    {{ __('Continue to invitation') }}
                                </button>
                            </div>
                        </div>
                    </div>
                @endif

                <div class="emca-invite-body" id="emca-invite-body" data-invite-body>
            <div class="row g-5 align-items-start">
                <div class="col-lg-6 wow fadeInLeft" data-wow-delay="200ms">
                    <div class="emca-guest-card" data-guest-card>
                        <x-invitation-card
                            :design="$event->cardDesign()"
                            :category-slug="$event->type?->slug"
                            :kicker="$event->cardKicker()"
                            :title="$event->title"
                            :hosts="$event->cardHostsLabel()"
                            :invite-line="$event->invite_line"
                            :guest-title-line="$event->guest_title_line"
                            :headline="$event->cardHeadline()"
                            :when="$event->formatSchedule()"
                            :venue="$event->venue"
                            :message="$event->cardMessage()"
                            :closing-line="$event->closing_line"
                            :contact-line="$event->contact_line"
                            :hosted-by="$event->cardHostedBy()"
                            :dress-code="$event->dress_code"
                            :dress-code-colors="$event->dress_code_colors ?? []"
                            :lines="$event->weddingCardLines()"
                            :guest-name="$guest->name"
                            :qr="route('invitations.show', $guest->token)"
                            :serial="$guest->serial"
                        />
                        <div class="emca-card-actions">
                            <button type="button" data-card-download data-card-file="{{ $guest->serial }}.pdf">{{ __('Download') }}</button>
                            <button type="button" data-card-print>{{ __('Print') }}</button>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6 wow fadeInUp" data-wow-delay="300ms" data-emca-region="rsvp">
                    <div class="sec-title mb-30">
                        <div class="h6 sub-title">{{ __('This card is for') }}</div>
                        <h2 class="h2 title">{{ $guest->name }}</h2>
                    </div>
                    <p class="text">{{ __('Show the card number or the code at the door. It can be used once.') }}</p>

                    @include('invitations.partials.event-details')
                    @include('invitations.partials.guestbook')
                    @include('invitations.partials.gift-registry')
                    @include('invitations.partials.guest-gala-upload')

                    @if (filled($event->special_instructions))
                        <div class="emca-panel mt-20">
                            <p class="mb-0"><strong>{{ __('Notes from the host') }}</strong></p>
                            <p class="mb-0 mt-2">{{ $event->special_instructions }}</p>
                        </div>
                    @endif
                    @if (! $event->rsvpIsOpen())
                        <div class="emca-panel mt-30">
                            <p class="mb-0">{{ __('RSVP is closed for this event.') }}</p>
                        </div>
                    @else
                        <form method="POST" action="{{ route('invitations.rsvp', $guest->token) }}" class="emca-form emca-panel mt-30">
                            @csrf
                            <div class="emca-honeypot" aria-hidden="true">
                                <label for="website">{{ __('Website') }}</label>
                                <input type="text" name="website" id="website" value="" tabindex="-1" autocomplete="off">
                            </div>
                            <h3 class="h4 mb-20">{{ __('Will you attend?') }}</h3>
                            <div class="emca-rsvp-options">
                                @foreach ([[\App\RsvpStatus::Attending, __('Yes, I will attend'), 'fa-circle-check'], [\App\RsvpStatus::Declined, __('No, I cannot attend'), 'fa-circle-xmark']] as [$status, $label, $icon])
                                    <label class="emca-rsvp-option">
                                        <input type="radio" name="rsvp_status" value="{{ $status->value }}" @checked(old('rsvp_status', $guest->rsvp_status->value) === $status->value) required>
                                        <span><i class="fa-light {{ $icon }}"></i> {{ $label }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('rsvp_status')<p class="form-error">{{ $message }}</p>@enderror
                            @php
                                $maxParty = 1;
                                if ($event->allow_plus_ones) {
                                    $maxParty = 1 + (int) ($event->max_plus_ones ?? 29);
                                }
                            @endphp
                            <div class="mt-20 mb-30">
                                <input class="form-control" type="number" min="1" max="{{ $maxParty }}" name="party_size" value="{{ old('party_size', $guest->party_size) }}" placeholder="{{ __('How many people, if you are coming?') }}" aria-label="{{ __('How many people, if you are coming?') }}" @disabled(! $event->allow_plus_ones)>
                                @unless ($event->allow_plus_ones)
                                    <input type="hidden" name="party_size" value="1">
                                @endunless
                                @error('party_size')<p class="form-error">{{ $message }}</p>@enderror
                            </div>
                            @if ($event->meal_preferences_enabled)
                                <div class="mb-30">
                                    <label class="form-label" for="meal_preference">{{ __('Meal preference') }}</label>
                                    <select class="form-control" id="meal_preference" name="meal_preference">
                                        <option value="">{{ __('No preference') }}</option>
                                        @foreach ([
                                            'Vegetarian' => __('Vegetarian'),
                                            'Chicken' => __('Chicken'),
                                            'Fish' => __('Fish'),
                                            'Other' => __('Other'),
                                        ] as $mealValue => $mealLabel)
                                            <option value="{{ $mealValue }}" @selected(old('meal_preference', $guest->meal_preference) === $mealValue)>{{ $mealLabel }}</option>
                                        @endforeach
                                    </select>
                                    @error('meal_preference')<p class="form-error">{{ $message }}</p>@enderror
                                </div>
                            @endif
                            <x-site-button>{{ __('Save reply') }}</x-site-button>
                        </form>
                    @endif
                </div>
            </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
    <script>
        (function () {
            const root = document.querySelector('[data-invite-reveal]');
            if (! root) {
                return;
            }

            const seal = root.querySelector('[data-invite-seal]');
            const openBtn = root.querySelector('[data-invite-open]');
            const body = root.querySelector('[data-invite-body]');
            const videoStage = root.querySelector('[data-invite-video]');
            const videoEl = root.querySelector('[data-invite-video-el]');
            const videoSkip = root.querySelector('[data-invite-video-skip]');
            const storageKey = 'emca-invite-open:' + (root.dataset.inviteToken || '');
            const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            const alreadyOpen = storageKey !== 'emca-invite-open:' && window.sessionStorage.getItem(storageKey) === '1';

            function playOpenChime() {
                if (reduceMotion || (! window.AudioContext && ! window.webkitAudioContext)) {
                    return;
                }

                try {
                    const Ctx = window.AudioContext || window.webkitAudioContext;
                    const ctx = new Ctx();
                    const now = ctx.currentTime;
                    [[523.25, 0], [659.25, 0.08], [783.99, 0.16]].forEach(function (tone) {
                        const osc = ctx.createOscillator();
                        const gain = ctx.createGain();
                        osc.type = 'sine';
                        osc.frequency.value = tone[0];
                        gain.gain.setValueAtTime(0.0001, now + tone[1]);
                        gain.gain.exponentialRampToValueAtTime(0.05, now + tone[1] + 0.02);
                        gain.gain.exponentialRampToValueAtTime(0.0001, now + tone[1] + 0.28);
                        osc.connect(gain);
                        gain.connect(ctx.destination);
                        osc.start(now + tone[1]);
                        osc.stop(now + tone[1] + 0.32);
                    });
                    window.setTimeout(function () {
                        ctx.close();
                    }, 700);
                } catch (error) {
                    // Ignore audio failures; invitation still opens.
                }
            }

            function showBody(persist) {
                root.classList.remove('is-sealed', 'is-opening', 'is-video');
                root.classList.add('is-open');
                if (seal) {
                    seal.hidden = true;
                }
                if (videoStage) {
                    videoStage.hidden = true;
                }
                if (videoEl) {
                    videoEl.pause();
                }
                if (body) {
                    body.removeAttribute('inert');
                }
                if (openBtn) {
                    openBtn.setAttribute('aria-expanded', 'true');
                }
                if (persist && storageKey !== 'emca-invite-open:') {
                    window.sessionStorage.setItem(storageKey, '1');
                }
            }

            function showVideo() {
                root.classList.remove('is-sealed', 'is-opening');
                root.classList.add('is-video');
                if (seal) {
                    seal.hidden = true;
                }
                if (body) {
                    body.setAttribute('inert', '');
                }
                if (videoStage) {
                    videoStage.hidden = false;
                }
                if (videoEl) {
                    videoEl.muted = false;
                    const playPromise = videoEl.play();
                    if (playPromise && typeof playPromise.catch === 'function') {
                        playPromise.catch(function () {
                            videoEl.controls = true;
                        });
                    }
                }
            }

            function sealInvite() {
                root.classList.add('is-sealed');
                root.classList.remove('is-open', 'is-video');
                if (seal) {
                    seal.hidden = false;
                }
                if (videoStage) {
                    videoStage.hidden = true;
                }
                if (body) {
                    body.setAttribute('inert', '');
                }
                if (openBtn) {
                    openBtn.setAttribute('aria-expanded', 'false');
                    openBtn.focus({ preventScroll: true });
                }
            }

            function afterEnvelope(persist) {
                if (videoEl && videoStage && ! reduceMotion) {
                    if (persist && storageKey !== 'emca-invite-open:') {
                        window.sessionStorage.setItem(storageKey, '1');
                    }
                    showVideo();
                    return;
                }

                showBody(persist);
            }

            if (alreadyOpen || reduceMotion) {
                showBody(false);
            } else {
                sealInvite();
            }

            openBtn?.addEventListener('click', function () {
                playOpenChime();
                root.classList.add('is-opening');
                window.setTimeout(function () {
                    afterEnvelope(true);
                }, reduceMotion ? 0 : 620);
            });

            videoSkip?.addEventListener('click', function () {
                showBody(true);
            });

            videoEl?.addEventListener('ended', function () {
                showBody(true);
            });
        })();

        document.querySelectorAll('[data-qr]').forEach((node) => {
            if (!window.QRCode || !node.dataset.qr) {
                return;
            }
            new window.QRCode(node, {
                text: node.dataset.qr,
                width: 144,
                height: 144,
                colorDark: '#16171a',
                colorLight: '#ffffff',
                correctLevel: window.QRCode.CorrectLevel.M,
            });
        });

        document.querySelectorAll('[data-jp-countdown]').forEach((root) => {
            const targetMs = Date.parse(root.dataset.target || '');
            if (! Number.isFinite(targetMs)) {
                return;
            }

            const grid = root.querySelector('[data-jp-countdown-grid]');
            const status = root.querySelector('[data-jp-countdown-status]');
            const days = root.querySelector('[data-jp-days]');
            const hours = root.querySelector('[data-jp-hours]');
            const mins = root.querySelector('[data-jp-mins]');
            const secs = root.querySelector('[data-jp-secs]');

            function paint() {
                const diff = targetMs - Date.now();

                if (diff <= 0) {
                    if (grid) {
                        grid.classList.add('d-none');
                    }
                    if (status) {
                        status.textContent = root.dataset.labelNow || '';
                        status.classList.remove('d-none');
                    }
                    return false;
                }

                const totalSec = Math.floor(diff / 1000);
                if (days) days.textContent = String(Math.floor(totalSec / 86400));
                if (hours) hours.textContent = String(Math.floor((totalSec % 86400) / 3600));
                if (mins) mins.textContent = String(Math.floor((totalSec % 3600) / 60));
                if (secs) secs.textContent = String(totalSec % 60);

                return true;
            }

            if (paint()) {
                window.setInterval(paint, 1000);
            }
        });
        function cardPdf(blob) {
            const pageWidth = 419.53;

            return createImageBitmap(blob).then(function (bitmap) {
                const canvas = document.createElement('canvas');
                canvas.width = bitmap.width;
                canvas.height = bitmap.height;
                const context = canvas.getContext('2d');
                context.fillStyle = '#ffffff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(bitmap, 0, 0);

                return new Promise(function (resolve) {
                    canvas.toBlob(function (jpeg) {
                        resolve(jpeg.arrayBuffer().then(function (buffer) {
                            return pdfDocument(canvas.width, canvas.height, new Uint8Array(buffer), pageWidth, pageWidth * canvas.height / canvas.width);
                        }));
                    }, 'image/jpeg', 0.95);
                });
            });
        }

        function pdfDocument(width, height, jpeg, pageWidth, pageHeight) {
            const encoder = new TextEncoder();
            const chunks = [];
            let offset = 0;
            const offsets = [0];

            function add(bytes) {
                chunks.push(bytes);
                offset += bytes.length;
            }

            function text(value) {
                add(encoder.encode(value));
            }

            function object(body) {
                offsets.push(offset);
                text(offsets.length - 1 + ' 0 obj\n');
                add(body);
                text('\nendobj\n');
            }

            text('%PDF-1.4\n');
            object(encoder.encode('<< /Type /Catalog /Pages 2 0 R >>'));
            object(encoder.encode('<< /Type /Pages /Kids [3 0 R] /Count 1 >>'));
            object(encoder.encode('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' + pageWidth.toFixed(2) + ' ' + pageHeight.toFixed(2) + '] /Contents 4 0 R /Resources << /XObject << /Im0 5 0 R >> >> >>'));

            const draw = encoder.encode('q ' + pageWidth.toFixed(2) + ' 0 0 ' + pageHeight.toFixed(2) + ' 0 0 cm /Im0 Do Q');
            object(concatBytes([
                encoder.encode('<< /Length ' + draw.length + ' >>\nstream\n'),
                draw,
                encoder.encode('\nendstream'),
            ]));
            object(concatBytes([
                encoder.encode('<< /Type /XObject /Subtype /Image /Width ' + width + ' /Height ' + height + ' /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length ' + jpeg.length + ' >>\nstream\n'),
                jpeg,
                encoder.encode('\nendstream'),
            ]));

            const xref = offset;
            text('xref\n0 ' + offsets.length + '\n');
            text('0000000000 65535 f \n');
            offsets.slice(1).forEach(function (start) {
                text(String(start).padStart(10, '0') + ' 00000 n \n');
            });
            text('trailer << /Size ' + offsets.length + ' /Root 1 0 R >>\nstartxref\n' + xref + '\n%%EOF');

            return new Blob(chunks, { type: 'application/pdf' });
        }

        function concatBytes(parts) {
            const total = parts.reduce(function (sum, part) {
                return sum + part.length;
            }, 0);
            const bytes = new Uint8Array(total);
            let position = 0;
            parts.forEach(function (part) {
                bytes.set(part, position);
                position += part.length;
            });

            return bytes;
        }

        document.querySelector('[data-card-print]')?.addEventListener('click', function () {
            window.print();
        });

        document.querySelector('[data-card-download]')?.addEventListener('click', async function (event) {
            const button = event.currentTarget;
            const card = document.querySelector('[data-guest-card] .jp-card');

            if (!card) {
                return;
            }

            const label = button.textContent;
            button.disabled = true;
            button.textContent = @json(__('Saving…'));
            const previousScroll = window.scrollY;
            const previousTransform = card.style.transform;
            const previousOrigin = card.style.transformOrigin;

            try {
                const box = card.getBoundingClientRect();
                const fit = Math.min(1, (window.innerHeight - 16) / box.height, (window.innerWidth - 16) / box.width);

                if (fit < 1) {
                    card.style.transformOrigin = 'top center';
                    card.style.transform = 'scale(' + fit + ')';
                }

                card.scrollIntoView({ block: 'center' });
                await new Promise(function (resolve) {
                    window.requestAnimationFrame(function () {
                        window.requestAnimationFrame(resolve);
                    });
                });

                const { toBlob } = await import('https://cdn.jsdelivr.net/npm/html-to-image@1.11.13/+esm');
                const blob = await toBlob(card, {
                    pixelRatio: Math.min(3, 2 / fit),
                    filter(node) {
                        return !(node.tagName === 'IMG' && ! node.getAttribute('src'));
                    },
                });

                if (!blob) {
                    throw new Error('empty');
                }

                const pdf = await cardPdf(blob);
                const link = document.createElement('a');
                link.href = URL.createObjectURL(pdf);
                link.download = button.dataset.cardFile || 'invitation.pdf';
                document.body.appendChild(link);
                link.click();
                link.remove();
                window.setTimeout(function () {
                    URL.revokeObjectURL(link.href);
                }, 1500);
            } catch (error) {
                if (error && error.name === 'AbortError') {
                    return;
                }

                window.emcaAlert({ icon: 'error', text: @json(__('The card could not be saved on this phone. Print it instead.')) });
            } finally {
                card.style.transform = previousTransform;
                card.style.transformOrigin = previousOrigin;
                window.scrollTo(0, previousScroll);
                button.disabled = false;
                button.textContent = label;
            }
        });
    </script>
@endpush

@push('head')
    <style>
        .emca-invite-reveal {
            position: relative;
        }

        .emca-invite-seal,
        .emca-invite-video {
            display: none;
            justify-content: center;
            padding: 1.5rem 0 2rem;
        }

        .emca-invite-reveal.is-sealed .emca-invite-seal,
        .emca-invite-reveal.is-video .emca-invite-video {
            display: flex;
        }

        .emca-invite-reveal.is-sealed .emca-invite-body,
        .emca-invite-reveal.is-video .emca-invite-body {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
            pointer-events: none;
        }

        .emca-invite-seal__btn {
            position: relative;
            width: min(100%, 21rem);
            border: 0;
            padding: 0;
            background: transparent;
            cursor: pointer;
            text-align: center;
            color: inherit;
            perspective: 900px;
            filter: drop-shadow(0 22px 36px rgba(50, 0, 0, 0.28));
        }

        .emca-invite-seal__btn:focus-visible {
            outline: 2px solid #940000;
            outline-offset: 6px;
            border-radius: 0.75rem;
        }

        .emca-invite-seal__liner {
            position: absolute;
            inset: 4.2rem 0.9rem 0.65rem;
            border-radius: 0 0 0.85rem 0.85rem;
            background:
                linear-gradient(135deg, rgba(255, 248, 230, 0.55), rgba(255, 255, 255, 0.08) 40%, transparent 70%),
                repeating-linear-gradient(0deg, rgba(255, 255, 255, 0.03) 0 2px, transparent 2px 6px);
            pointer-events: none;
        }

        .emca-invite-seal__flap {
            display: block;
            height: 5rem;
            margin: 0 0.65rem -1px;
            background:
                linear-gradient(180deg, #4a0000 0%, #7a0000 38%, #940000 100%);
            clip-path: polygon(0 100%, 50% 8%, 100% 100%);
            transform-origin: top center;
            box-shadow: inset 0 -8px 18px rgba(0, 0, 0, 0.18);
        }

        .emca-invite-seal__panel {
            display: grid;
            gap: 0.45rem;
            justify-items: center;
            padding: 3.1rem 1.5rem 2.35rem;
            border-radius: 0 0 1rem 1rem;
            background:
                radial-gradient(circle at 50% 12%, rgba(255, 220, 180, 0.22), transparent 40%),
                linear-gradient(165deg, #b01d1d 0%, #940000 42%, #5c0000 100%);
            color: #fff7ef;
            box-shadow:
                inset 0 1px 0 rgba(255, 255, 255, 0.18),
                inset 0 -20px 40px rgba(0, 0, 0, 0.18);
            min-height: 15rem;
            place-content: center;
            border: 1px solid rgba(255, 220, 180, 0.18);
            border-top: 0;
        }

        .emca-invite-seal__hosts {
            font-size: 1.2rem;
            font-weight: 700;
            line-height: 1.3;
            max-width: 17rem;
            text-shadow: 0 1px 0 rgba(0, 0, 0, 0.2);
        }

        .emca-invite-seal__title {
            font-size: 0.86rem;
            opacity: 0.88;
            max-width: 17rem;
            line-height: 1.35;
        }

        .emca-invite-seal__for {
            font-size: 0.95rem;
            opacity: 0.95;
            max-width: 17rem;
            margin-top: 0.15rem;
        }

        .emca-invite-seal__cta {
            margin-top: 0.55rem;
            font-size: 0.78rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            opacity: 0.96;
            animation: emca-invite-pulse 1.8s ease-in-out infinite;
        }

        .emca-invite-seal__wax {
            position: absolute;
            left: 50%;
            top: 4.15rem;
            width: 3.5rem;
            height: 3.5rem;
            margin-left: -1.75rem;
            border-radius: 999px;
            background:
                radial-gradient(circle at 32% 28%, rgba(255, 255, 255, 0.45), transparent 42%),
                radial-gradient(circle at 50% 55%, #e0b84a 0%, #b8860b 55%, #6b4f08 100%);
            box-shadow:
                0 8px 16px rgba(0, 0, 0, 0.28),
                inset 0 -3px 6px rgba(0, 0, 0, 0.2);
            pointer-events: none;
            display: grid;
            place-items: center;
        }

        .emca-invite-seal__wax span {
            width: 1.15rem;
            height: 1.15rem;
            border: 1.5px solid rgba(90, 50, 0, 0.45);
            border-radius: 999px;
            box-shadow: inset 0 0 0 2px rgba(255, 230, 160, 0.25);
        }

        .emca-invite-video__frame {
            width: min(100%, 26rem);
            display: grid;
            gap: 0.85rem;
        }

        .emca-invite-video__frame video {
            width: 100%;
            border-radius: 0.85rem;
            background: #111;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.28);
            max-height: min(70vh, 28rem);
            object-fit: contain;
        }

        .emca-invite-video__actions {
            display: flex;
            justify-content: center;
        }

        .emca-invite-video__skip {
            min-height: 42px;
            padding: 0.55rem 1.25rem;
            border: 0;
            border-radius: 999px;
            background: #940000;
            color: #fff;
            font-weight: 650;
            font-size: 0.9rem;
        }

        .emca-invite-reveal.is-opening .emca-invite-seal__flap {
            animation: emca-invite-flap 0.58s ease forwards;
        }

        .emca-invite-reveal.is-opening .emca-invite-seal__btn {
            animation: emca-invite-lift 0.58s ease forwards;
        }

        .emca-invite-reveal.is-opening .emca-invite-seal__wax {
            animation: emca-invite-wax 0.45s ease forwards;
        }

        .emca-invite-reveal.is-open .emca-invite-body,
        .emca-invite-reveal.is-video .emca-invite-video {
            animation: emca-invite-fade 0.45s ease both;
        }

        @keyframes emca-invite-flap {
            to {
                transform: rotateX(-158deg);
                opacity: 0.28;
            }
        }

        @keyframes emca-invite-lift {
            to {
                transform: translateY(-1rem) scale(0.97);
                opacity: 0;
            }
        }

        @keyframes emca-invite-wax {
            40% {
                transform: scale(1.08);
            }
            to {
                transform: scale(0.7);
                opacity: 0;
            }
        }

        @keyframes emca-invite-fade {
            from {
                opacity: 0;
                transform: translateY(0.75rem);
            }
            to {
                opacity: 1;
                transform: none;
            }
        }

        @keyframes emca-invite-pulse {
            0%, 100% { opacity: 0.78; }
            50% { opacity: 1; }
        }

        @media (prefers-reduced-motion: reduce) {
            .emca-invite-reveal.is-opening .emca-invite-seal__flap,
            .emca-invite-reveal.is-opening .emca-invite-seal__btn,
            .emca-invite-reveal.is-opening .emca-invite-seal__wax,
            .emca-invite-reveal.is-open .emca-invite-body,
            .emca-invite-reveal.is-video .emca-invite-video,
            .emca-invite-seal__cta {
                animation: none;
            }
        }

        .jp-event-kicker {
            font-size: 0.75rem;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            font-weight: 650;
            color: #55585e;
            margin: 0;
        }

        .jp-event-countdown-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.5rem;
            text-align: center;
        }

        .jp-event-countdown-grid span {
            display: block;
            font-size: 1.35rem;
            font-weight: 700;
            line-height: 1.2;
        }

        .jp-event-countdown-grid small {
            color: #55585e;
            font-size: 0.7rem;
        }

        .jp-event-swatches {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
        }

        .jp-event-swatch {
            width: 1.35rem;
            height: 1.35rem;
            border-radius: 999px;
            border: 1px solid rgba(0, 0, 0, 0.12);
            display: inline-block;
        }

        .emca-honeypot {
            position: absolute;
            left: -10000px;
            top: auto;
            width: 1px;
            height: 1px;
            overflow: hidden;
        }

        .emca-guest-card {
            width: 100%;
            max-width: 26rem;
            margin-inline: auto;
        }

        .emca-card-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-top: 12px;
        }

        .emca-card-actions button {
            min-height: 40px;
            border: 0;
            border-radius: 8px;
            background: #940000;
            color: #fff;
            font-size: 0.8rem;
            font-weight: 650;
        }

        .emca-card-actions button[data-card-print] {
            background: #1f1f1f;
        }

        .emca-card-actions button:disabled {
            opacity: 0.7;
        }

        @media (max-width: 767.98px) {
            .emca-card-actions {
                gap: 6px;
                margin-top: 8px;
            }

            .emca-card-actions button {
                min-height: 34px;
                border-radius: 6px;
                font-size: 0.75rem;
            }
        }

        @media print {
            @page {
                margin: 8mm;
            }

            html,
            body {
                background: #fff !important;
            }

            .main-header,
            .sticky-header,
            .mobile-menu,
            .main-footer,
            .page-title,
            .preloader,
            .back-to-top-wrapper,
            .emca-card-actions,
            .emca-invite-seal,
            .emca-invite-video,
            [data-emca-region="rsvp"] {
                display: none !important;
            }

            .emca-invite-reveal.is-sealed .emca-invite-body,
            .emca-invite-reveal.is-video .emca-invite-body {
                position: static !important;
                width: auto !important;
                height: auto !important;
                margin: 0 !important;
                overflow: visible !important;
                clip: auto !important;
                white-space: normal !important;
                pointer-events: auto !important;
            }

            .wow {
                visibility: visible !important;
                opacity: 1 !important;
                animation: none !important;
            }

            .page-wrapper,
            .fix,
            .auto-container,
            .row,
            [class*="col-"] {
                position: static !important;
                overflow: visible !important;
                transform: none !important;
                height: auto !important;
                max-height: none !important;
            }

            .section-padding {
                padding: 0 !important;
            }

            .emca-guest-card,
            .emca-guest-card .jp-card,
            .emca-guest-card .jp-card * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            .emca-guest-card {
                position: static !important;
                left: auto !important;
                top: auto !important;
                width: 148mm !important;
                max-width: none !important;
            }

            .emca-guest-card .jp-card {
                width: 148mm !important;
                max-width: none !important;
                margin: 0;
                box-shadow: none;
                break-inside: avoid;
            }
        }
    </style>
@endpush
