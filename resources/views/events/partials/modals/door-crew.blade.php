@php
    $open = ($openDoorModal ?? null) === 'crew';
    $doorCommittee = $doorCommittee ?? null;
    $control = 'form-select form-select-sm';
@endphp
<div class="modal fade" id="door-crew-modal" tabindex="-1" aria-labelledby="door-crew-modal-label" aria-hidden="true" @if ($open) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="door-crew-modal-label">{{ __('Crew access') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="text-body mb-3">{{ __('Each member you choose can check guests in at their own door. They must have a phone number and verify with an SMS code before check-in opens.') }}</p>

                @if ($errors->has('guest_id'))
                    <div class="alert alert-danger" role="alert">{{ $errors->first('guest_id') }}</div>
                @endif

                @if (! $doorCommittee)
                    <div class="border rounded-3 p-3">
                        <p class="mb-2">{{ __('Create a door sub-committee on Committees first, then give crew door links here.') }}</p>
                        @if ($event->moduleEnabled('committees'))
                            <a class="btn btn-sm btn-primary" href="{{ route('events.committees.index', $event) }}">{{ __('Open committees') }}</a>
                        @endif
                    </div>
                @elseif (auth()->user()->isLead())
                    <p class="mb-0 text-body">{{ __('Upgrade to a full host account to give door links to your crew.') }}</p>
                @else
                    @foreach ($doorCommittee->guests as $member)
                        @if (filled($member->door_token))
                            @php $doorUrl = $member->doorUrl(); @endphp
                            <div class="border rounded p-2 mb-2">
                                <label class="form-label mb-1" for="door-crew-link-{{ $member->id }}">{{ $member->name }}</label>
                                <input id="door-crew-link-{{ $member->id }}" class="form-control form-control-sm mb-2 emca-share-link" value="{{ $doorUrl }}" readonly>
                                <div class="d-flex flex-wrap gap-2">
                                    <button type="button" class="btn btn-sm btn-light" data-copy="{{ $doorUrl }}" data-copied="{{ __('Copied') }}">{{ __('Copy door link') }}</button>
                                    @if ($member->doorWhatsAppUrl())
                                        <a class="btn btn-sm btn-light" href="{{ $member->doorWhatsAppUrl() }}" target="_blank" rel="noopener">{{ __('WhatsApp door link') }}</a>
                                    @endif
                                    <form method="POST" action="{{ route('events.committees.door.rotate', [$event, $doorCommittee]) }}">
                                        @csrf
                                        <input type="hidden" name="guest_id" value="{{ $member->id }}">
                                        <input type="hidden" name="return" value="door">
                                        <button class="btn btn-sm btn-outline-secondary" type="submit" data-emca-confirm="{{ __('Renew this door link? The old link will stop working.') }}">{{ __('Renew door link') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('events.committees.door.close', [$event, $doorCommittee]) }}">
                                        @csrf
                                        @method('DELETE')
                                        <input type="hidden" name="guest_id" value="{{ $member->id }}">
                                        <input type="hidden" name="return" value="door">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">{{ __('Revoke') }}</button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    @endforeach

                    <form method="POST" action="{{ route('events.committees.door', [$event, $doorCommittee]) }}" class="d-flex flex-wrap gap-2 align-items-center">
                        @csrf
                        <input type="hidden" name="return" value="door">
                        <select name="guest_id" class="{{ $control }}" style="max-width: 16rem;" aria-label="{{ __('Door link holder') }}" required>
                            @foreach ($doorCommittee->guests as $member)
                                <option value="{{ $member->id }}">{{ $member->name }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn-sm btn-secondary" type="submit">{{ __('Give the door link') }}</button>
                    </form>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
            </div>
        </div>
    </div>
</div>
