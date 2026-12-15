{{-- Messages module. --}}
@php
    $control = $control ?? 'form-select';
@endphp
    <section id="messages" class="card mt-4">
        <div class="card-header">
            <h2 class="card-title mb-0">{{ __('Messages') }}</h2>
        </div>
        <div class="card-body">
            <p class="text-body">{{ __('Preparing a message records it here. Open WhatsApp or SMS beside the guest to deliver it.') }}</p>
            @if (auth()->user()->isLead())
                @include('partials.trial-lock')
            @else
            <div class="row g-3">
                @foreach ([
                    'events.invitations.send' => [__('Prepare invitations'), \App\MessagePurpose::Invitation],
                    'events.reminders.send' => [__('Prepare reminders'), \App\MessagePurpose::Reminder],
                    'events.thanks.send' => [__('Prepare thank-yous'), \App\MessagePurpose::Thanks],
                ] as $routeName => [$label, $purposeCase])
                    <div class="col-md-4">
                        <form method="POST" action="{{ route($routeName, $event) }}" class="border rounded p-3 h-100 d-flex flex-column">
                            @csrf
                            <input type="hidden" name="purpose" value="{{ $purposeCase->value }}">
                            <p class="fw-semibold">{{ $label }}</p>
                            <select name="audience" class="{{ $control }} mb-2" aria-label="{{ __('Who receives it') }}">
                                <option value="waiting">{{ __('Everyone still waiting') }}</option>
                                <option value="unreplied">{{ __('Only people who have not replied') }}</option>
                                @if ($guestGroups->isNotEmpty())
                                    <option value="group">{{ __('A guest group') }}</option>
                                @endif
                            </select>
                            @if ($guestGroups->isNotEmpty())
                                <select name="group_id" class="{{ $control }} mb-2" aria-label="{{ __('Guest group') }}">
                                    @foreach ($guestGroups as $group)
                                        <option value="{{ $group->id }}">{{ $group->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                            <select name="channel" class="{{ $control }} mb-2" aria-label="{{ __('Channel') }}">
                                @foreach (\App\MessageChannel::cases() as $channel)
                                    @continue(! $channel->isEventChannel())
                                    <option value="{{ $channel->value }}">{{ $channel->label() }} · TZS {{ number_format($billing['prices'][$purposeCase->value][$channel->value]) }}</option>
                                @endforeach
                            </select>
                            <small class="text-body mb-3">
                                @if ($billing['allowance'][$purposeCase->value] > 0)
                                    {{ __('Package covers the next :count.', ['count' => number_format($billing['allowance'][$purposeCase->value])]) }}
                                @else
                                    {{ __('Price per guest, paid from your wallet.') }}
                                @endif
                            </small>
                            <button class="btn btn-primary w-100 mt-auto" type="submit" formmethod="GET" formaction="{{ route('events.messages.preview', $event) }}"><i class="fi fi-rr-eye me-1" aria-hidden="true"></i>{{ __('Review') }}</button>
                        </form>
                    </div>
                @endforeach
            </div>
            <form method="POST" action="{{ route('events.reminder.update', $event) }}" class="border rounded p-3 mt-3">
                @csrf
                @method('PUT')
                <h3 class="h6">{{ __('Automatic reminder') }}</h3>
                <p class="text-body">{{ __('Guests who have not replied get one reminder :days days before the event.', ['days' => $event->reminder_days ?: 3]) }}</p>
                @if ($event->auto_reminder_sent_at)
                    <p class="text-body">{{ __('The automatic reminder was prepared on :date.', ['date' => $event->auto_reminder_sent_at->timezone(config('app.timezone'))->translatedFormat('j F Y, g:i A')]) }}</p>
                @endif
                <div class="row g-3 align-items-end">
                    <div class="col-md-4">
                        <x-field name="reminder_days" label="{{ __('Days before the event') }}">
                            <x-input name="reminder_days" type="number" min="1" max="14" value="{{ old('reminder_days', $event->reminder_days ?: 3) }}" required />
                        </x-field>
                    </div>
                    <div class="col-md-4">
                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" role="switch" id="auto_reminder" name="auto_reminder" value="1" @checked(old('auto_reminder', $event->auto_reminder))>
                            <label class="form-check-label" for="auto_reminder">{{ __('Automatic reminder') }}</label>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <x-button class="mb-3">{{ __('Save reminder') }}</x-button>
                    </div>
                </div>
            </form>
            @endif
            <div class="card mt-3">
                <div class="card-header">
                    @include('events.partials.record-toggle', [
                        'id' => 'message-list',
                        'show' => __('Show messages'),
                        'hide' => __('Hide messages'),
                        'count' => $event->messages->count(),
                        'open' => false,
                    ])
                </div>
                <div class="card-body emca-scroll-card" id="message-list" hidden data-simplebar>
                <ul class="list-group list-group-flush">
                    @forelse ($event->messages as $message)
                        <li class="list-group-item px-0">
                            <p class="fw-semibold mb-0">{{ $message->guest?->name ?? __('Guest') }}, {{ $message->purpose->label() }}, {{ $message->channel->label() }}</p>
                            <p class="text-body mb-1">{{ $message->sent_at?->timezone(config('app.timezone'))->translatedFormat('j M Y, g:i A') }}</p>
                            <p class="mb-0">{!! preg_replace('#(https?://[^\s<]+)#', '<a href="$1" class="emca-share-link" target="_blank" rel="noopener">$1</a>', e($message->body)) !!}</p>
                        </li>
                    @empty
                        <li class="list-group-item px-0 text-body">{{ __('No messages prepared yet.') }}</li>
                    @endforelse
                </ul>
                </div>
            </div>
        </div>
    </section>
