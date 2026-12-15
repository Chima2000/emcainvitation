{{-- Settings module: summary, editable RSVP/visibility, signup, lifecycle. --}}
@php
    $control = $control ?? 'form-select';
    $tz = $tz ?? $event->scheduleTimezone();
    $rsvpDeadlineValue = old(
        'rsvp_deadline',
        $event->rsvp_deadline?->timezone(config('app.timezone'))->format('Y-m-d\TH:i') ?? ''
    );
@endphp
<section id="settings" class="mt-1 mb-5">
    <div class="card mb-3">
        <div class="card-header">
            <h2 class="h6 mb-0">{{ __('Status') }}</h2>
        </div>
        <div class="card-body">
            <dl class="row mb-0">
                <dt class="col-sm-3">{{ __('Lifecycle') }}</dt>
                <dd class="col-sm-9">{{ $statusBits }}</dd>
                <dt class="col-sm-3">{{ __('Payment') }}</dt>
                <dd class="col-sm-9">
                    {{ $event->payment_status?->label() ?? __('Unpaid') }}
                    @if ($event->package)
                        · {{ $event->package->name }}
                    @endif
                    · <a href="{{ route('events.billing', $event) }}">{{ __('Package and wallet') }}</a>
                </dd>
            </dl>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">
            <h2 class="h6 mb-0">{{ __('RSVP and visibility') }}</h2>
        </div>
        <div class="card-body">
            <p class="text-body">{{ __('Change how guests reply, capacity, and whether this event appears on the public list.') }}</p>
            <form method="POST" action="{{ route('events.settings.update', $event) }}">
                @csrf
                @method('PUT')
                <x-field name="timezone" label="{{ __('Timezone') }}">
                    <x-input id="settings-timezone" name="timezone" value="{{ old('timezone', $event->timezone ?: $tz) }}" list="settings-timezone-list" required autocomplete="off" />
                    <datalist id="settings-timezone-list">
                        @foreach ([
                            'Africa/Dar_es_Salaam',
                            'Africa/Nairobi',
                            'Africa/Kampala',
                            'Africa/Kigali',
                            'UTC',
                        ] as $zone)
                            <option value="{{ $zone }}"></option>
                        @endforeach
                    </datalist>
                </x-field>

                <x-field name="rsvp_deadline" label="{{ __('RSVP deadline (optional)') }}">
                    <x-input id="settings-rsvp_deadline" name="rsvp_deadline" type="datetime-local" value="{{ $rsvpDeadlineValue }}" autocomplete="off" />
                </x-field>

                <input type="hidden" name="allow_plus_ones" value="0">
                <x-toggle
                    name="allow_plus_ones"
                    id="settings-allow_plus_ones"
                    :label="__('Allow plus-ones')"
                    :checked="(bool) old('allow_plus_ones', $event->allow_plus_ones)"
                />

                <div class="row">
                    <div class="col-md-6">
                        <x-field name="max_plus_ones" label="{{ __('Max plus-ones per guest') }}">
                            <x-input id="settings-max_plus_ones" name="max_plus_ones" type="number" min="0" max="20" value="{{ old('max_plus_ones', $event->max_plus_ones) }}" autocomplete="off" />
                        </x-field>
                    </div>
                    <div class="col-md-6">
                        <x-field name="max_attendance" label="{{ __('Max attendance (seats)') }}">
                            <x-input id="settings-max_attendance" name="max_attendance" type="number" min="1" value="{{ old('max_attendance', $event->max_attendance) }}" autocomplete="off" />
                        </x-field>
                    </div>
                </div>

                <input type="hidden" name="meal_preferences_enabled" value="0">
                <x-toggle
                    name="meal_preferences_enabled"
                    id="settings-meal_preferences_enabled"
                    :label="__('Ask guests about meal preferences')"
                    :checked="(bool) old('meal_preferences_enabled', $event->meal_preferences_enabled)"
                />

                <input type="hidden" name="is_public" value="0">
                <x-toggle
                    name="is_public"
                    id="settings-is_public"
                    :label="__('List this event on the public upcoming page once it is published')"
                    :checked="(bool) old('is_public', $event->is_public)"
                />

                <x-button>{{ __('Save settings') }}</x-button>
            </form>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-header">
            <h2 class="h6 mb-0">{{ __('Guest signup link') }}</h2>
        </div>
        <div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div class="flex-grow-1 min-w-0">
                <p class="mb-0 text-body">{{ __('Share this link so people can add themselves. Manage guests and renew the link on the Guests page.') }}</p>
                <code class="d-block mt-2 text-break" data-registration-url>{{ $event->registrationUrl() }}</code>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-outline-secondary" data-copy-registration-url data-copied="{{ __('Link copied') }}">
                    <i class="fi fi-rr-copy me-1" aria-hidden="true"></i>{{ __('Copy link') }}
                </button>
                <a class="btn btn-outline-primary" href="{{ route('events.guests.index', $event) }}">
                    <i class="fi fi-rr-users me-1" aria-hidden="true"></i>{{ __('Open guests') }}
                </a>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="h6 mb-0">{{ __('Danger zone') }}</h2>
        </div>
        <div class="card-body">
            <p class="text-body">{{ __('Cancel stops RSVPs. Archive hides the event from the active list. These need a confirmation.') }}</p>
            <div class="d-flex flex-wrap gap-2">
                @if (! $event->status->isTerminal())
                    <form method="POST" action="{{ route('events.status.update', $event) }}" data-emca-confirm="{{ __('Cancel this event? Guests will no longer be able to RSVP.') }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ \App\EventStatus::Cancelled->value }}">
                        <button type="submit" class="btn btn-outline-danger"><i class="fi fi-rr-ban me-1" aria-hidden="true"></i>{{ __('Cancel event') }}</button>
                    </form>
                    <form method="POST" action="{{ route('events.status.update', $event) }}" data-emca-confirm="{{ __('Archive this event?') }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ \App\EventStatus::Archived->value }}">
                        <button type="submit" class="btn btn-outline-secondary"><i class="fi fi-rr-archive me-1" aria-hidden="true"></i>{{ __('Archive event') }}</button>
                    </form>
                @elseif ($event->status === \App\EventStatus::Cancelled)
                    <form method="POST" action="{{ route('events.status.update', $event) }}">
                        @csrf
                        <input type="hidden" name="status" value="{{ \App\EventStatus::Draft->value }}">
                        <button type="submit" class="btn btn-outline-primary"><i class="fi fi-rr-undo me-1" aria-hidden="true"></i>{{ __('Restore as draft') }}</button>
                    </form>
                @else
                    <p class="text-body mb-0">{{ __('This event is archived.') }}</p>
                @endif
            </div>
        </div>
    </div>
</section>
