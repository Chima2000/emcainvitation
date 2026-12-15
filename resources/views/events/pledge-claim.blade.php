@extends('layouts.marketing')

@section('title', __('Contribution · :title', ['title' => $event->title]))

@section('content')
    <section class="container py-5" style="max-width: 36rem;">
        <h1 class="h3 mb-2">{{ $event->title }}</h1>
        <p class="text-body mb-4">{{ __('Hello :name', ['name' => $guest->name]) }}</p>

        @if (session('status'))
            <div class="alert alert-success" role="status" data-emca-swal data-emca-swal-icon="success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="card border-0 shadow-sm">
            <div class="card-body">
                @if ($cardReady)
                    <h2 class="h5 mb-3">{{ __('Your invitation card is ready') }}</h2>
                    <p class="text-body mb-3">{{ __('Open your card and keep it for the door.') }}</p>
                    <x-button :href="route('invitations.show', $guest->token)">{{ __('Open invitation card') }}</x-button>
                @else
                    <h2 class="h5 mb-3">{{ __('Pay your contribution') }}</h2>
                    @if ($pledge)
                        <p class="mb-2">
                            <span class="fw-semibold">TZS {{ number_format($pledge->amount) }}</span>
                            @if ($pledge->tier)
                                <span class="text-body"> · {{ $pledge->tier->label }}</span>
                            @endif
                        </p>
                        <p class="text-body mb-3">{{ __('Pay the host using one of the accounts below. Then tell us you have paid so the host can confirm. Emca does not collect this money.') }}</p>
                    @else
                        <p class="text-body mb-3">{{ __('No pledge was found for this registration.') }}</p>
                    @endif

                    @if (($payAccounts ?? []) !== [])
                        <div class="mb-4">
                            <h3 class="h6 mb-2">{{ __('Pay to') }}</h3>
                            <div class="row g-2">
                                @foreach ($payAccounts as $channel => $account)
                                    <div class="col-12">
                                        <div
                                            class="border rounded p-3"
                                            style="background: {{ \App\Support\EventContributionAccounts::brandTint($channel) }}; border-color: {{ \App\Support\EventContributionAccounts::brandAccent($channel) }} !important;"
                                        >
                                            <span class="d-block fw-semibold">{{ \App\Support\EventContributionAccounts::label($channel) }}</span>
                                            <span class="d-block text-break">{{ $account }}</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @elseif ($pledge)
                        <div class="alert alert-warning" role="status">
                            {{ __('The host has not published payment accounts yet. Ask them for the till number or bank details.') }}
                        </div>
                    @endif

                    @if ($pledge?->guest_reported_paid_at)
                        <div class="alert alert-info" role="status">
                            {{ __('Thanks. Waiting for the host to confirm payment. Your card will appear here after they mark it Received.') }}
                        </div>
                    @elseif ($pledge)
                        <form method="POST" action="{{ route('events.pledge-claim.paid', $guest->claim_token) }}">
                            @csrf
                            <div class="form-check mb-3">
                                <input class="form-check-input" type="checkbox" value="1" id="confirm" name="confirm" required @checked(old('confirm'))>
                                <label class="form-check-label" for="confirm">{{ __('I have paid this contribution') }}</label>
                            </div>
                            <x-button>{{ __('I have paid') }}</x-button>
                        </form>
                    @endif
                @endif
            </div>
        </div>
    </section>
@endsection
