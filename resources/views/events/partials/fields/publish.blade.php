@php($isPublicChecked = $errors->getBag($errorBag)->any() ? (bool) old('is_public') : ($current?->is_public ?? false))
@php($packages = $packages ?? collect())
@if ($reviewStep ?? false)
    <h3 class="h6 mb-3">{{ __('Preview, package, and submit') }}</h3>
    <p class="small text-body">{{ __('Check the live invitation on the right. Save a draft anytime, or submit for admin verification when you are ready. Paid send features need a package and wallet balance.') }}</p>
@endif

@if (($reviewStep ?? false) && $packages->isNotEmpty() && ! auth()->user()->isLead())
    <div class="mb-3">
        <h4 class="h6">{{ __('Invitation packages') }}</h4>
        <p class="small text-body-secondary">{{ __('Choose a package after the event is saved, from the event page Billing section. Top-ups are verified by the payment gateway before wallet credit.') }}</p>
        <ul class="list-group">
            @foreach ($packages as $package)
                <li class="list-group-item d-flex justify-content-between align-items-start gap-2">
                    <div>
                        <strong>{{ $package->name }}</strong>
                        <div class="small text-body-secondary">{{ __('Up to :count guests', ['count' => number_format($package->guest_limit)]) }}</div>
                    </div>
                    <span class="text-nowrap">TZS {{ number_format($package->price) }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif

@if (auth()->user()->isLead())
    <div class="alert alert-warning" role="status">
        {{ __('Publishing and the public list open after you become a host.') }}
        <a href="{{ route('become-host.create') }}">{{ __('Become a host') }}</a>
    </div>
@else
    <x-toggle
        name="is_public"
        :id="$inputId('is_public')"
        :bag="$errorBag"
        :label="__('List this event on the public upcoming page once it is published')"
        :checked="$isPublicChecked"
        data-draft-field
    />
    @if ($showIntent ?? false)
        <input type="hidden" name="intent" value="{{ old('intent', 'draft') }}">
    @endif
@endif
