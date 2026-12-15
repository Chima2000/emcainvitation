{{-- Vendors module. --}}
@php
    $control = $control ?? 'form-select';
    $editVendorId = (string) (request('edit') ?: session('vendor_edit', ''));
    $editVendor = $editVendorId !== ''
        ? $event->vendors->firstWhere(fn ($vendor) => (string) $vendor->public_id === $editVendorId)
        : null;
    $openVendorAdd = request('modal') === 'add' && $editVendor === null;
    $openVendorEdit = $editVendor !== null;
@endphp
@if ($event->moduleEnabled('vendors'))
<section id="vendors" class="card mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="card-title mb-0">{{ __('Vendors') }}</h2>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#vendor-add-modal">
            <i class="fi fi-rr-plus me-1" aria-hidden="true"></i>{{ __('Add vendor') }}
        </button>
    </div>
    <div class="card-body">
        @if (session('vendor_notice'))
            <div class="alert alert-success" role="status" data-vendor-notice data-emca-dismiss>{{ session('vendor_notice') }}</div>
        @endif

        <div class="row g-3 align-items-start emca-data-panel" data-simplebar>
            @forelse ($event->vendors as $vendor)
                <div class="col-md-6">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <span>
                                    <span class="fw-semibold">{{ $vendor->name }}</span>
                                    <span class="text-body">{{ __('labels.vendor_categories.'.$vendor->category) }}, {{ $vendor->phone }} @if ($vendor->price) , TZS {{ number_format($vendor->price) }} @endif</span>
                                </span>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <a class="btn btn-sm btn-light" href="{{ route('events.vendors.index', ['event' => $event, 'edit' => $vendor->getRouteKey()]) }}">
                                        <i class="fi fi-rr-edit me-1" aria-hidden="true"></i>{{ __('Edit') }}
                                    </a>
                                    <form method="POST" action="{{ route('events.vendors.update', [$event, $vendor]) }}">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="{{ $control }}" aria-label="{{ __('Status') }}" onchange="this.form.submit()">
                                            @foreach (\App\VendorStatus::cases() as $status)
                                                <option value="{{ $status->value }}" @selected($vendor->status === $status)>{{ $status->label() }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                    <form method="POST" action="{{ route('events.vendors.destroy', [$event, $vendor]) }}" data-emca-confirm="{{ __('Remove this vendor?') }}">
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
                    <div class="card"><div class="card-body text-body">{{ __('No vendors yet.') }}</div></div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<div class="modal fade" id="vendor-add-modal" tabindex="-1" aria-labelledby="vendor-add-modal-label" aria-hidden="true" @if ($openVendorAdd) data-emca-open="1" @endif>
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5" id="vendor-add-modal-label">{{ __('Add vendor') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
            </div>
            <div class="modal-body">
                <form method="POST" action="{{ route('events.vendors.store', $event) }}">
                    @csrf
                    <div class="row">
                        <div class="col-md-6">
                            <x-field name="name" label="{{ __('Name') }}">
                                <x-input id="vendor-add-name" name="name" value="{{ old('name') }}" required />
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="category" label="{{ __('Category') }}">
                                <select id="vendor-add-category" name="category" class="{{ $control }}" required>
                                    @foreach (\App\Http\Requests\StoreVendorRequest::categories() as $category)
                                        <option value="{{ $category }}" @selected(old('category') === $category)>{{ __('labels.vendor_categories.'.$category) }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="phone" label="{{ __('Phone') }}">
                                <x-input id="vendor-add-phone" name="phone" value="{{ old('phone') }}" />
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="price" label="{{ __('Price (TZS)') }}">
                                <x-input id="vendor-add-price" name="price" type="text" inputmode="numeric" autocomplete="off" data-emca-money value="{{ old('price') }}" />
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="status" label="{{ __('Status') }}">
                                <select id="vendor-add-status" name="status" class="{{ $control }}" required>
                                    @foreach (\App\VendorStatus::cases() as $status)
                                        <option value="{{ $status->value }}" @selected(old('status') === $status->value)>{{ $status->label() }}</option>
                                    @endforeach
                                </select>
                            </x-field>
                        </div>
                        <div class="col-md-6">
                            <x-field name="notes" label="{{ __('Notes') }}">
                                <x-input id="vendor-add-notes" name="notes" value="{{ old('notes') }}" />
                            </x-field>
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                        <x-button>{{ __('Add vendor') }}</x-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@if ($editVendor)
    @php $vendorBag = 'vendor-'.$editVendor->id; @endphp
    <div class="modal fade" id="vendor-edit-modal" tabindex="-1" aria-labelledby="vendor-edit-modal-label" aria-hidden="true" @if ($openVendorEdit) data-emca-open="1" @endif>
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="vendor-edit-modal-label">{{ __('Edit vendor') }}</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Close') }}"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" action="{{ route('events.vendors.update', [$event, $editVendor]) }}">
                        @csrf
                        @method('PATCH')
                        <div class="row">
                            <div class="col-md-6">
                                <x-field name="name" :for="'vendor-edit-name'" :bag="$vendorBag" label="{{ __('Name') }}">
                                    <x-input id="vendor-edit-name" name="name" :value="old('name', $editVendor->name)" :bag="$vendorBag" required />
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="category" :for="'vendor-edit-category'" :bag="$vendorBag" label="{{ __('Category') }}">
                                    <select id="vendor-edit-category" name="category" class="{{ $control }}" required>
                                        @foreach (\App\Http\Requests\StoreVendorRequest::categories() as $category)
                                            <option value="{{ $category }}" @selected(old('category', $editVendor->category) === $category)>{{ __('labels.vendor_categories.'.$category) }}</option>
                                        @endforeach
                                    </select>
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="phone" :for="'vendor-edit-phone'" :bag="$vendorBag" label="{{ __('Phone') }}">
                                    <x-input id="vendor-edit-phone" name="phone" :value="old('phone', $editVendor->phone)" :bag="$vendorBag" />
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="price" :for="'vendor-edit-price'" :bag="$vendorBag" label="{{ __('Price (TZS)') }}">
                                    <x-input id="vendor-edit-price" name="price" type="text" inputmode="numeric" autocomplete="off" data-emca-money :value="old('price', $editVendor->price)" :bag="$vendorBag" />
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="status" :for="'vendor-edit-status'" :bag="$vendorBag" label="{{ __('Status') }}">
                                    <select id="vendor-edit-status" name="status" class="{{ $control }}" required>
                                        @foreach (\App\VendorStatus::cases() as $status)
                                            <option value="{{ $status->value }}" @selected(old('status', $editVendor->status->value) === $status->value)>{{ $status->label() }}</option>
                                        @endforeach
                                    </select>
                                </x-field>
                            </div>
                            <div class="col-md-6">
                                <x-field name="notes" :for="'vendor-edit-notes'" :bag="$vendorBag" label="{{ __('Notes') }}">
                                    <x-input id="vendor-edit-notes" name="notes" :value="old('notes', $editVendor->notes)" :bag="$vendorBag" />
                                </x-field>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('Close') }}</button>
                            <button class="btn btn-primary" type="submit"><i class="fi fi-rr-disk me-1" aria-hidden="true"></i>{{ __('Save vendor') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif
@endif
