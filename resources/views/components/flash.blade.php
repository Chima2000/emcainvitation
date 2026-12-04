@php
    $walletProblem = session('wallet_paused') ?? $errors->first('wallet');
    $canTopUp = auth()->check() && ! auth()->user()->isSuperAdmin() && ! auth()->user()->isLead();
    $swalStatus = session('status');
    $swalError = session('error');
@endphp

@if ($swalStatus)
    <div class="d-none" data-emca-swal data-emca-swal-icon="success" data-emca-swal-title="{{ __('Saved') }}">{{ $swalStatus }}</div>
@endif

@if ($swalError)
    <div class="d-none" data-emca-swal data-emca-swal-icon="error" data-emca-swal-title="{{ __('Something went wrong') }}">{{ $swalError }}</div>
@endif

@foreach (['top_up', 'package_id', 'canva'] as $flashErrorKey)
    @if ($errors->has($flashErrorKey))
        <div class="d-none" data-emca-swal data-emca-swal-icon="error" data-emca-swal-title="{{ __('Something went wrong') }}">{{ $errors->first($flashErrorKey) }}</div>
    @endif
@endforeach

@if ($walletProblem)
    <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2" role="alert" data-emca-dismiss>
        <span><i class="fi fi-rr-wallet me-1"></i> {{ $walletProblem }}</span>
        @if ($canTopUp)
            <a href="{{ route('wallet.index') }}#top-up" class="btn btn-sm btn-primary">{{ __('Top up wallet') }}</a>
        @endif
    </div>
@endif
