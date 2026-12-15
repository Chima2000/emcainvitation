<div class="modal fade" id="adminEventMessagesModal" tabindex="-1" aria-labelledby="adminEventMessagesModalLabel" aria-hidden="true" @if ($openMessagesModal) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="adminEventMessagesModalLabel">{{ __('Latest messages') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body p-0">
                <form method="GET" action="{{ route('admin.events.show', $event) }}" class="d-flex flex-wrap gap-2 p-3" role="search">
                    <input type="hidden" name="modal" value="messages">
                    <label class="visually-hidden" for="admin-event-message-purpose">{{ __('Purpose') }}</label>
                    <select id="admin-event-message-purpose" name="purpose" class="form-select form-select-sm w-auto" aria-label="{{ __('Purpose') }}" onchange="this.form.requestSubmit()">
                        <option value="">{{ __('All') }}</option>
                        @foreach ($messagePurposes as $purposeCase)
                            <option value="{{ $purposeCase->value }}" @selected($messagePurpose === $purposeCase)>{{ $purposeCase->label() }}</option>
                        @endforeach
                    </select>
                    <label class="visually-hidden" for="admin-event-message-status">{{ __('Status') }}</label>
                    <select id="admin-event-message-status" name="message_status" class="form-select form-select-sm w-auto" aria-label="{{ __('Status') }}" onchange="this.form.requestSubmit()">
                        <option value="">{{ __('Any status') }}</option>
                        @foreach ($messageStatuses as $statusCase)
                            <option value="{{ $statusCase->value }}" @selected($messageStatus === $statusCase)>{{ $statusCase->label() }}</option>
                        @endforeach
                    </select>
                    <a href="{{ route('admin.messages.index') }}" class="btn btn-sm btn-outline-light btn-shadow">{{ __('All messages') }}</a>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('Prepared') }}</th>
                                <th>{{ __('Guest') }}</th>
                                <th>{{ __('Purpose') }}</th>
                                <th>{{ __('Channel') }}</th>
                                <th>{{ __('Status') }}</th>
                                <th class="text-end">{{ __('Cost') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($messages as $message)
                                <tr>
                                    <td class="text-nowrap">{{ $message->created_at->translatedFormat('d M, H:i') }}</td>
                                    <td>
                                        <span class="d-block fw-semibold">{{ $message->guest?->name ?? '—' }}</span>
                                        <small class="d-block text-body text-truncate">{{ \Illuminate\Support\Str::limit($message->body, 80) }}</small>
                                    </td>
                                    <td>{{ $message->purpose->label() }}</td>
                                    <td>{{ $message->channel->label() }}</td>
                                    <td>
                                        <span class="badge {{ $message->status->badgeClass() }}">{{ $message->status->label() }}</span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        @if ($message->covered_by_package)
                                            <span class="badge bg-primary-subtle text-primary">{{ __('Package') }}</span>
                                        @else
                                            TZS {{ number_format($message->cost) }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="emca-empty">{{ __('No messages yet.') }}</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($messages->hasPages())
                <div class="modal-footer justify-content-start">{{ $messages->links('pagination::bootstrap-5') }}</div>
            @else
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                </div>
            @endif
        </div>
    </div>
</div>
