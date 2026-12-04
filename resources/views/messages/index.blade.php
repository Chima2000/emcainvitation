@extends('layouts.dashboard')

@section('title', __('Messages'))
@section('heading', __('Messages'))
@section('subheading', __('Every invitation, reminder, thank-you, and pledge note prepared across your events.'))

@section('content')
    <div class="row">
        <div class="col-md-4 col-xl-2">
            <div class="card emca-kpi">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="emca-kpi-icon"><i class="fi fi-rr-paper-plane"></i></span>
                    <div>
                        <span class="d-block text-body text-sm">{{ __('Prepared') }}</span>
                        <strong class="d-block fs-5 text-dark">{{ number_format($totals['messages']) }}</strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card emca-kpi">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="emca-kpi-icon is-soft"><i class="fi fi-rr-box-open"></i></span>
                    <div>
                        <span class="d-block text-body text-sm">{{ __('Package') }}</span>
                        <strong class="d-block fs-5 text-dark">{{ number_format($totals['covered']) }}</strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card emca-kpi">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="emca-kpi-icon is-dark"><i class="fi fi-rr-coins"></i></span>
                    <div>
                        <span class="d-block text-body text-sm">{{ __('From wallet') }}</span>
                        <strong class="d-block fs-5 text-dark">TZS {{ number_format($totals['charged']) }}</strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card emca-kpi">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="emca-kpi-icon"><i class="fi fi-rr-time-past"></i></span>
                    <div>
                        <span class="d-block text-body text-sm">{{ __('Queued') }}</span>
                        <strong class="d-block fs-5 text-dark">{{ number_format($totals['queued']) }}</strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card emca-kpi">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="emca-kpi-icon is-soft"><i class="fi fi-rr-check"></i></span>
                    <div>
                        <span class="d-block text-body text-sm">{{ __('Delivered') }}</span>
                        <strong class="d-block fs-5 text-dark">{{ number_format($totals['delivered']) }}</strong>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4 col-xl-2">
            <div class="card emca-kpi">
                <div class="card-body d-flex align-items-center gap-3">
                    <span class="emca-kpi-icon is-dark"><i class="fi fi-rr-cross-circle"></i></span>
                    <div>
                        <span class="d-block text-body text-sm">{{ __('Failed') }}</span>
                        <strong class="d-block fs-5 text-dark">{{ number_format($totals['failed']) }}</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex flex-wrap gap-3 align-items-center justify-content-between">
            <div class="emca-filter-pills">
                <a href="{{ route('messages.index', request()->except(['purpose', 'page'])) }}" @class(['active' => ! $purpose])>{{ __('All') }}</a>
                @foreach (\App\MessagePurpose::cases() as $purposeCase)
                    @continue($purposeCase === \App\MessagePurpose::Trial)
                    <a href="{{ route('messages.index', [...request()->except('page'), 'purpose' => $purposeCase->value]) }}" @class(['active' => $purpose === $purposeCase])>{{ $purposeCase->label() }}</a>
                @endforeach
            </div>
            <div class="emca-filter-pills">
                <a href="{{ route('messages.index', request()->except(['channel', 'page'])) }}" @class(['active' => ! $channel])>{{ __('Any channel') }}</a>
                @foreach (\App\MessageChannel::cases() as $channelCase)
                    @continue(! $channelCase->isEventChannel())
                    <a href="{{ route('messages.index', [...request()->except('page'), 'channel' => $channelCase->value]) }}" @class(['active' => $channel === $channelCase])>{{ $channelCase->label() }}</a>
                @endforeach
            </div>
            <div class="emca-filter-pills">
                <a href="{{ route('messages.index', request()->except(['status', 'page'])) }}" @class(['active' => ! $status])>{{ __('Any status') }}</a>
                @foreach (\App\MessageStatus::cases() as $statusCase)
                    <a href="{{ route('messages.index', [...request()->except('page'), 'status' => $statusCase->value]) }}" @class(['active' => $status === $statusCase])>{{ $statusCase->label() }}</a>
                @endforeach
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>{{ __('Prepared') }}</th>
                        <th>{{ __('Guest') }}</th>
                        <th>{{ __('Event') }}</th>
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
                                {{ $message->guest?->name ?? $message->recipient_name }}
                                <small class="d-block text-body">{{ $message->guest?->phone ?? $message->recipient_address }}</small>
                            </td>
                            <td>
                                @if ($message->event)
                                    <a href="{{ route('events.show', $message->event) }}#messages" class="text-dark">{{ $message->event->title }}</a>
                                @else
                                    <span class="text-body">—</span>
                                @endif
                            </td>
                            <td>{{ $message->purpose->label() }}</td>
                            <td>{{ $message->channel->label() }}</td>
                            <td>
                                <span class="badge {{ $message->status->badgeClass() }}">{{ $message->status->label() }}</span>
                                @if ($message->failure_reason)
                                    <small class="d-block text-body mt-1">{{ __($message->failure_reason) }}</small>
                                @endif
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
                        <tr><td colspan="7"><div class="emca-empty">{{ __('No messages match this view.') }}</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $messages->links('pagination::bootstrap-5') }}</div>
@endsection
