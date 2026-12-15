{{-- Seating module: assign guests to tables via table_name. --}}
@php
    $control = $control ?? 'form-select';
    $seatingEmbedded = $seatingEmbedded ?? false;
@endphp
@if ($event->moduleEnabled('seating'))
@unless ($seatingEmbedded)
<section id="seating" class="card mt-4">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="card-title mb-0">{{ __('Seating') }}</h2>
        <a class="btn btn-sm btn-light" href="{{ route('events.seating.print', $event) }}" target="_blank" rel="noopener">
            <i class="fi fi-rr-print me-1" aria-hidden="true"></i>{{ __('Print table cards') }}
        </a>
    </div>
    <div class="card-body">
@endunless
        @if (session('seating_notice'))
            <div class="alert alert-success" role="status" data-emca-dismiss>{{ session('seating_notice') }}</div>
        @endif

        <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
            <p class="text-body mb-0">
                {{ __('Assigned seats :assigned of :total.', [
                    'assigned' => number_format($assignedSeats),
                    'total' => number_format($totalSeats),
                ]) }}
            </p>
            @if ($seatingEmbedded)
                <a class="btn btn-sm btn-light" href="{{ route('events.seating.print', $event) }}" target="_blank" rel="noopener">
                    <i class="fi fi-rr-print me-1" aria-hidden="true"></i>{{ __('Print table cards') }}
                </a>
            @endif
        </div>
        <p class="text-body">{{ __('Create a table by typing its name when you place a guest. Works for any event type.') }}</p>

        <div class="row g-3 align-items-start">
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h3 class="h6 mb-0">{{ __('Unassigned') }} ({{ $unassigned->count() }})</h3>
                    </div>
                    <div class="card-body emca-scroll-card" data-simplebar>
                        @forelse ($unassigned as $guest)
                            <div class="border rounded p-3 mb-2">
                                <div class="fw-semibold">{{ $guest->name }}@if ($guest->is_vip) · {{ __('VIP') }}@endif</div>
                                <div class="text-body small">{{ __('Seats :count', ['count' => $guest->party_size]) }} · {{ $guest->rsvp_status->label() }}</div>
                                <form method="POST" action="{{ route('events.seating.assign', [$event, $guest]) }}" class="mt-2">
                                    @csrf
                                    @method('PUT')
                                    <div class="input-group input-group-sm">
                                        <input type="text" name="table_name" class="form-control" maxlength="40" list="seating-table-names" placeholder="{{ __('Table name') }}" required aria-label="{{ __('Table name') }}">
                                        <button class="btn btn-primary" type="submit">{{ __('Seat') }}</button>
                                    </div>
                                </form>
                            </div>
                        @empty
                            <p class="text-body mb-0">{{ __('Every guest has a table, or there are no guests yet.') }}</p>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="row g-3">
                    @forelse ($tables as $table)
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <h3 class="h6 mb-0">{{ $table['name'] }}</h3>
                                    <span class="small text-body">{{ __('Seats :count', ['count' => $table['seats']]) }} · {{ trans_choice(':count guest|:count guests', $table['count'], ['count' => $table['count']]) }}</span>
                                </div>
                                <div class="card-body emca-scroll-card" data-simplebar>
                                    <form method="POST" action="{{ route('events.seating.rename', $event) }}" class="mb-3">
                                        @csrf
                                        <input type="hidden" name="from" value="{{ $table['name'] }}">
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="to" class="form-control" maxlength="40" value="{{ $table['name'] }}" required aria-label="{{ __('Rename table') }}">
                                            <button class="btn btn-light" type="submit">{{ __('Rename') }}</button>
                                        </div>
                                    </form>
                                    <ul class="list-unstyled mb-0">
                                        @foreach ($table['guests'] as $guest)
                                            <li class="d-flex flex-wrap align-items-center justify-content-between gap-2 border-bottom py-2">
                                                <span>
                                                    <span class="fw-semibold">{{ $guest->name }}</span>
                                                    <span class="text-body small"> · {{ __('Seats :count', ['count' => $guest->party_size]) }}</span>
                                                </span>
                                                <form method="POST" action="{{ route('events.seating.assign', [$event, $guest]) }}">
                                                    @csrf
                                                    @method('PUT')
                                                    <input type="hidden" name="table_name" value="">
                                                    <button class="btn btn-sm btn-outline-secondary" type="submit">{{ __('Unseat') }}</button>
                                                </form>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="card"><div class="card-body text-body">{{ __('No tables yet. Seat a guest to create the first table.') }}</div></div>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <datalist id="seating-table-names">
            @foreach ($tables as $table)
                <option value="{{ $table['name'] }}"></option>
            @endforeach
        </datalist>
@unless ($seatingEmbedded)
    </div>
</section>
@endunless
@endif
