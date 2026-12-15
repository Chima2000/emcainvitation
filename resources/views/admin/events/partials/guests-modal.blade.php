<div class="modal fade" id="adminEventGuestsModal" tabindex="-1" aria-labelledby="adminEventGuestsModalLabel" aria-hidden="true" @if ($openGuestsModal) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="adminEventGuestsModalLabel">{{ __('Guest list') }} <span class="badge bg-light text-dark ms-1">{{ number_format($event->guests_count) }}</span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body p-0">
                <form method="GET" action="{{ route('admin.events.show', $event) }}" class="d-flex flex-wrap gap-2 p-3" role="search">
                    <input type="hidden" name="modal" value="guests">
                    <label class="visually-hidden" for="admin-event-guest-q">{{ __('Search guests') }}</label>
                    <input type="search" id="admin-event-guest-q" name="guest_q" value="{{ $guestSearch }}" class="form-control form-control-sm w-auto" placeholder="{{ __('Search guests') }}" aria-label="{{ __('Search guests') }}">
                    <label class="visually-hidden" for="admin-event-guest-rsvp">{{ __('Reply') }}</label>
                    <select id="admin-event-guest-rsvp" name="rsvp" class="form-select form-select-sm w-auto" aria-label="{{ __('Reply') }}" onchange="this.form.requestSubmit()">
                        <option value="">{{ __('Any reply') }}</option>
                        @foreach ($rsvpStatuses as $rsvpCase)
                            <option value="{{ $rsvpCase->value }}" @selected($guestReply === $rsvpCase)>{{ $rsvpCase->label() }}</option>
                        @endforeach
                    </select>
                    <button class="btn btn-sm btn-primary" type="submit"><i class="fi fi-rr-search"></i><span class="visually-hidden">{{ __('Search') }}</span></button>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Guest') }}</th>
                                <th>{{ __('Email') }}</th>
                                <th>{{ __('Gender') }}</th>
                                <th>{{ __('Pass') }}</th>
                                <th class="text-center">{{ __('Party') }}</th>
                                <th>{{ __('Reply') }}</th>
                                <th>{{ __('Checked in') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($guests as $guest)
                                <tr>
                                    <td>
                                        <span class="d-flex align-items-center gap-2">
                                            <span class="avatar avatar-xs rounded-circle bg-primary-subtle text-primary flex-shrink-0">{{ mb_strtoupper(mb_substr($guest->name, 0, 1)) }}</span>
                                            <span class="min-w-0">
                                                <span class="d-block fw-semibold text-truncate">{{ $guest->name }}</span>
                                                @if ($guest->phone)
                                                    <small class="d-block text-body text-truncate">{{ $guest->phone }}</small>
                                                @endif
                                            </span>
                                        </span>
                                    </td>
                                    <td class="text-break">{{ $guest->email ?: '—' }}</td>
                                    <td>{{ $guest->gender?->label() ?? '—' }}</td>
                                    <td class="text-nowrap"><code class="text-dark">{{ $guest->serial }}</code></td>
                                    <td class="text-center">{{ $guest->party_size }}</td>
                                    <td><span class="badge {{ $rsvpBadge($guest->rsvp_status) }}">{{ $guest->rsvp_status->label() }}</span></td>
                                    <td class="text-nowrap">{{ $guest->checked_in_at?->translatedFormat('d M, H:i') ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="7"><div class="emca-empty">{{ __('No guests added yet.') }}</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($guests->hasPages())
                <div class="modal-footer justify-content-start">{{ $guests->links('pagination::bootstrap-5') }}</div>
            @else
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                </div>
            @endif
        </div>
    </div>
</div>
