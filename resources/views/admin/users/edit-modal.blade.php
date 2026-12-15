@php
    $editErrors = $errors->getBag('hostEdit');
    $openEditModal = request()->boolean('edit') || $editErrors->any();
    $editTitle = match (true) {
        $user->isSuperAdmin() => __('Edit account'),
        $user->isLead() => __('Edit lead'),
        default => __('Edit host'),
    };
    $saveLabel = match (true) {
        $user->isSuperAdmin() => __('Save account'),
        $user->isLead() => __('Save lead'),
        default => __('Save host'),
    };
@endphp

@can('update', $user)
    <div class="modal fade" id="editHostModal" tabindex="-1" aria-labelledby="editHostModalLabel" aria-hidden="true" @if ($openEditModal) data-emca-open="1" @endif>
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header py-3">
                    <div>
                        <h5 class="modal-title" id="editHostModalLabel">{{ $editTitle }}</h5>
                        <p class="text-body mb-0 small">{{ $user->name }}</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <form method="POST" action="{{ route('admin.users.update', $user) }}" data-location-form data-locations-base="{{ url('/locations') }}">
                    @csrf
                    @method('PUT')
                    <div class="modal-body">
                        @include('admin.users.fields', ['user' => $user, 'idPrefix' => 'edit-host-', 'bag' => 'hostEdit'])
                        @if ($user->isLead())
                            <hr>
                            <h2 class="h6 mb-3">{{ __('Location and address') }}</h2>
                            <x-profile-location-fields :user="$user" id-prefix="edit-host-" bag="hostEdit" />
                            <div class="mt-3">
                                <label class="form-label" for="edit-host-address-line">{{ __('House, building or landmark (optional)') }}</label>
                                <input class="form-control @if ($editErrors->has('address_line') || $errors->has('address_line')) is-invalid @endif" id="edit-host-address-line" type="text" name="address_line" value="{{ old('address_line', $user->address_line) }}" maxlength="255">
                                @if ($editErrors->has('address_line'))
                                    <div class="invalid-feedback">{{ $editErrors->first('address_line') }}</div>
                                @elseif ($errors->has('address_line'))
                                    <div class="invalid-feedback">{{ $errors->first('address_line') }}</div>
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light waves-effect waves-light" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                        <x-button>{{ $saveLabel }}</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endcan
