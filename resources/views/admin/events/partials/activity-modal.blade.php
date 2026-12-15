<div class="modal fade" id="adminEventActivityModal" tabindex="-1" aria-labelledby="adminEventActivityModalLabel" aria-hidden="true" @if ($openActivityModal) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="adminEventActivityModalLabel">{{ __('Activity') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body p-0">
                <form method="GET" action="{{ route('admin.events.show', $event) }}" class="d-flex flex-wrap gap-2 p-3" role="search">
                    <input type="hidden" name="modal" value="activity">
                    <label class="visually-hidden" for="admin-event-activity-q">{{ __('Search activity') }}</label>
                    <input type="search" id="admin-event-activity-q" name="activity_q" value="{{ $activitySearch }}" class="form-control form-control-sm w-auto" placeholder="{{ __('Search activity') }}" aria-label="{{ __('Search activity') }}">
                    <button class="btn btn-sm btn-primary" type="submit"><i class="fi fi-rr-search"></i><span class="visually-hidden">{{ __('Search') }}</span></button>
                </form>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('When') }}</th>
                                <th>{{ __('Action') }}</th>
                                <th>{{ __('Host') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($activities as $activity)
                                <tr>
                                    <td class="text-nowrap">{{ $activity->created_at?->diffForHumans() }}</td>
                                    <td>{{ $activity->label() }}</td>
                                    <td>{{ $activity->user?->name }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3"><div class="emca-empty">{{ __('No host activity recorded yet.') }}</div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            @if ($activities->hasPages())
                <div class="modal-footer justify-content-start">{{ $activities->links('pagination::bootstrap-5') }}</div>
            @else
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                </div>
            @endif
        </div>
    </div>
</div>
