{{-- Pledges module. --}}
@php
    $control = $control ?? 'form-select';
    $editPledgeId = (string) (request('edit') ?: session('pledge_edit', ''));
    $editPledge = $editPledgeId !== ''
        ? $event->pledges->firstWhere(fn ($pledge) => (string) $pledge->public_id === $editPledgeId)
        : null;
    $openPledgeAdd = request('modal') === 'add' && $editPledge === null;
    $openPledgeEdit = $editPledge !== null;
    $pledgeGuests = $event->guests()->orderBy('name')->get(['id', 'name', 'phone']);
    $pledgeTiers = $event->relationLoaded('pledgeTiers')
        ? $event->pledgeTiers->sortBy(['sort_order', 'id'])->values()
        : $event->pledgeTiers()->orderBy('sort_order')->orderBy('id')->get();
    $payAccounts = old('contribution_pay_accounts', $event->contribution_pay_accounts ?? []);
    $payLabels = \App\Support\EventContributionAccounts::labels();
@endphp
@if ($event->moduleEnabled('pledges'))
<section id="pledges" class="card mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="card-title mb-0">{{ __('Pledges') }}</h2>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#pledge-add-modal">
            <i class="fi fi-rr-plus me-1" aria-hidden="true"></i>{{ __('Add pledge') }}
        </button>
    </div>
    <div class="card-body">
        @unless (auth()->user()->isLead())
            <form method="GET" action="{{ route('events.messages.preview', $event) }}" class="border rounded p-3 mb-3">
                <h3 class="h6">{{ __('Pledge note') }}</h3>
                <p class="text-body">{{ __('Prepare one note for each guest with an open pledge. It uses the same message list, and it tells them their own balance.') }}</p>
                <input type="hidden" name="purpose" value="pledge">
                <input type="hidden" name="audience" value="waiting">
                <select name="channel" class="{{ $control }} mb-2" aria-label="{{ __('Channel') }}">
                    @foreach (\App\MessageChannel::cases() as $channel)
                        @continue(! $channel->isEventChannel())
                        <option value="{{ $channel->value }}">{{ $channel->label() }} · TZS {{ number_format($billing['prices']['pledge'][$channel->value]) }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary" type="submit"><i class="fi fi-rr-eye me-1" aria-hidden="true"></i>{{ __('Review') }}</button>
            </form>
        @endunless
        @if (session('pledge_notice'))
            <div class="alert alert-success" role="status" data-pledge-notice data-emca-dismiss>{{ session('pledge_notice') }}</div>
        @endif

        <div class="card mb-3">
            <div class="card-body">
                <h3 class="h6">{{ __('Where guests should pay') }}</h3>
                <p class="text-body">{{ __('These are your own till numbers and bank accounts. Guests see them on the contribution page. Emca does not collect this money.') }}</p>
                <form method="POST" action="{{ route('events.contribution-accounts.update', $event) }}">
                    @csrf
                    @method('PUT')
                    <div class="row g-2">
                        @foreach ($payLabels as $channel => $label)
                            <div class="col-md-6">
                                <x-field :name="'contribution_pay_accounts.'.$channel" :label="$label">
                                    <x-input
                                        :name="'contribution_pay_accounts['.$channel.']'"
                                        :value="$payAccounts[$channel] ?? ''"
                                        :placeholder="__('Lipa namba or account details')"
                                    />
                                </x-field>
                            </div>
                        @endforeach
                    </div>
                    <x-button class="mt-1">{{ __('Save payment accounts') }}</x-button>
                </form>
            </div>
        </div>
        <div class="card mb-3">
            <div class="card-body">
                <h3 class="h6">{{ __('Contribution levels') }}</h3>
                <p class="text-body">{{ __('Guests pick one of these amounts when they join. Invitation cards stay locked until you mark a pledge Received.') }}</p>
                <form method="POST" action="{{ route('events.pledge-tiers.store', $event) }}" class="row g-2 align-items-end mb-3">
                    @csrf
                    <div class="col-md-5">
                        <x-field name="label" label="{{ __('Label') }}">
                            <x-input name="label" value="{{ old('label') }}" required placeholder="{{ __('VIP table') }}" />
                        </x-field>
                    </div>
                    <div class="col-md-4">
                        <x-field name="amount" label="{{ __('Amount (TZS)') }}">
                            <x-input name="amount" type="text" inputmode="numeric" autocomplete="off" data-emca-money value="{{ old('amount') }}" required />
                        </x-field>
                    </div>
                    <div class="col-md-3">
                        <x-button>{{ __('Add level') }}</x-button>
                    </div>
                </form>
                @forelse ($pledgeTiers as $tier)
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border rounded p-2 mb-2">
                        <span>{{ $tier->label }} · TZS {{ number_format($tier->amount) }}</span>
                        <form method="POST" action="{{ route('events.pledge-tiers.destroy', [$event, $tier]) }}" data-emca-confirm="{{ __('Remove this contribution level?') }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fi fi-rr-trash me-1" aria-hidden="true"></i>{{ __('Remove') }}</button>
                        </form>
                    </div>
                @empty
                    <p class="text-body mb-0">{{ __('No contribution levels yet.') }}</p>
                @endforelse
            </div>
        </div>

        <div class="row g-3 align-items-start emca-data-panel" data-simplebar>
            @forelse ($event->pledges as $pledge)
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span>
                                    @if ($pledge->guest)
                                        <span class="text-body">{{ $pledge->guest->name }} · </span>
                                    @endif
                                    <span class="fw-semibold">{{ $pledge->donor_name }}</span>
                                    <span class="text-body">TZS {{ number_format($pledge->amount) }} {{ $pledge->note }}</span>
                                    @if ($pledge->guest_reported_paid_at && $pledge->status !== \App\PledgeStatus::Received)
                                        <span class="badge text-bg-info">{{ __('Guest reported paid') }}</span>
                                    @endif
                                    @if ($pledge->guest && ! $pledge->guest->cardIsIssued())
                                        <span class="badge text-bg-secondary">{{ __('Card waiting') }}</span>
                                    @endif
                                </span>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <a class="btn btn-sm btn-light" href="{{ route('events.pledges.index', ['event' => $event, 'edit' => $pledge->getRouteKey()]) }}">
                                        <i class="fi fi-rr-edit me-1" aria-hidden="true"></i>{{ __('Edit') }}
                                    </a>
                                    <form method="POST" action="{{ route('events.pledges.update', [$event, $pledge]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="{{ $control }}" aria-label="{{ __('Status') }}" onchange="this.form.submit()">
                                            @foreach (\App\PledgeStatus::cases() as $status)
                                                <option value="{{ $status->value }}" @selected($pledge->status === $status)>{{ $status->label() }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                    <form method="POST" action="{{ route('events.pledges.destroy', [$event, $pledge]) }}" data-emca-confirm="{{ __('Remove this pledge?') }}">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fi fi-rr-trash me-1" aria-hidden="true"></i>{{ __('Remove') }}</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-12">
                    <div class="card"><div class="card-body text-body">{{ __('No pledges yet.') }}</div></div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<div class="modal fade" id="pledge-add-modal" tabindex="-1" aria-labelledby="pledge-add-modal-label" aria-hidden="true" @if ($openPledgeAdd) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="pledge-add-modal-label">{{ __('Add pledge') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="{{ route('events.pledges.store', $event) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <x-field name="guest_id" label="{{ __('Linked guest') }}">
                                <select id="pledge-add-guest_id" name="guest_id" class="{{ $control }}" data-pledge-guest>
                                    <option value="">{{ __('None') }}</option>
                                    @foreach ($pledgeGuests as $pledgeGuest)
                                        <option value="{{ $pledgeGuest->id }}" data-pledge-phone="{{ $pledgeGuest->phone }}" @selected((string) old('guest_id') === (string) $pledgeGuest->id)>{{ $pledgeGuest->name }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="donor_name" label="{{ __('Name') }}">
                                <x-input id="pledge-add-donor_name" name="donor_name" value="{{ old('donor_name') }}" required />
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="phone" label="{{ __('Phone') }}">
                                <x-input id="pledge-add-phone" name="phone" value="{{ old('phone') }}" />
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="amount" label="{{ __('Amount (TZS)') }}">
                                <x-input id="pledge-add-amount" name="amount" type="text" inputmode="numeric" autocomplete="off" data-emca-money value="{{ old('amount') }}" required />
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="status" label="{{ __('Status') }}">
                                <select id="pledge-add-status" name="status" class="{{ $control }}" required>
                                    @foreach (\App\PledgeStatus::cases() as $status)
                                        <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="note" label="{{ __('Note') }}">
                                <x-input id="pledge-add-note" name="note" value="{{ old('note') }}" />
                            </x-field>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                        <x-button>{{ __('Add pledge') }}</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if ($editPledge)
    @php $pledgeBag = 'pledge-'.$editPledge->id; @endphp
    <div class="modal fade" id="pledge-edit-modal" tabindex="-1" aria-labelledby="pledge-edit-modal-label" aria-hidden="true" @if ($openPledgeEdit) data-emca-open="1" @endif>
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="pledge-edit-modal-label">{{ __('Edit pledge') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ route('events.pledges.update', [$event, $editPledge]) }}">
                        @csrf
                        @method('PATCH')
                        <x-field name="guest_id" :for="'pledge-edit-guest'" :bag="$pledgeBag" label="{{ __('Linked guest') }}">
                            <select id="pledge-edit-guest" name="guest_id" class="{{ $control }}" data-pledge-guest>
                                <option value="">{{ __('None') }}</option>
                                @foreach ($pledgeGuests as $pledgeGuest)
                                    <option value="{{ $pledgeGuest->id }}" data-pledge-phone="{{ $pledgeGuest->phone }}" @selected((string) old('guest_id', $editPledge->guest_id) === (string) $pledgeGuest->id)>{{ $pledgeGuest->name }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field name="donor_name" :for="'pledge-edit-name'" :bag="$pledgeBag" label="{{ __('Name') }}">
                            <x-input id="pledge-edit-name" name="donor_name" :value="old('donor_name', $editPledge->donor_name)" :bag="$pledgeBag" required />
                        </x-field>
                        <x-field name="phone" :for="'pledge-edit-phone'" :bag="$pledgeBag" label="{{ __('Phone') }}">
                            <x-input id="pledge-edit-phone" name="phone" :value="old('phone', $editPledge->phone)" :bag="$pledgeBag" />
                        </x-field>
                        <x-field name="amount" :for="'pledge-edit-amount'" :bag="$pledgeBag" label="{{ __('Amount (TZS)') }}">
                            <x-input id="pledge-edit-amount" name="amount" type="text" inputmode="numeric" autocomplete="off" data-emca-money :value="old('amount', $editPledge->amount)" :bag="$pledgeBag" required />
                        </x-field>
                        <x-field name="status" :for="'pledge-edit-status'" :bag="$pledgeBag" label="{{ __('Status') }}">
                            <select id="pledge-edit-status" name="status" class="{{ $control }}" required>
                                @foreach (\App\PledgeStatus::cases() as $status)
                                    <option value="{{ $status->value }}" @selected(old('status', $editPledge->status->value) === $status->value)>{{ $status->label() }}</option>
                                @endforeach
                            </select>
                        </x-field>
                        <x-field name="note" :for="'pledge-edit-note'" :bag="$pledgeBag" label="{{ __('Note') }}">
                            <x-input id="pledge-edit-note" name="note" :value="old('note', $editPledge->note)" :bag="$pledgeBag" />
                        </x-field>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <button class="btn btn-primary" type="submit"><i class="fi fi-rr-disk me-1" aria-hidden="true"></i>{{ __('Save pledge') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif

<script>
    if (!window.emcaPledgeGuestReady) {
        window.emcaPledgeGuestReady = true;

        document.addEventListener('change', (event) => {
            const select = event.target.closest('[data-pledge-guest]');

            if (!select || !select.form) {
                return;
            }

            const phone = select.form.querySelector('input[name="phone"]');
            const chosen = select.selectedOptions[0];

            if (!phone) {
                return;
            }

            phone.value = chosen?.dataset.pledgePhone ?? '';
        });
    }
</script>
@endif
