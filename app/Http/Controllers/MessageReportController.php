<?php

namespace App\Http\Controllers;

use App\MessageChannel;
use App\MessagePurpose;
use App\MessageStatus;
use App\Models\OutboundMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class MessageReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $eventIds = $user->events()->pluck('id');
        $purpose = MessagePurpose::tryFrom((string) $request->query('purpose', ''));
        $channel = MessageChannel::tryFrom((string) $request->query('channel', ''));
        $status = MessageStatus::tryFrom((string) $request->query('status', ''));

        $filtered = OutboundMessage::query()
            ->whereIn('event_id', $eventIds)
            ->when($purpose, fn ($query) => $query->where('purpose', $purpose))
            ->when($channel, fn ($query) => $query->where('channel', $channel))
            ->when($status, fn ($query) => $query->where('status', $status));

        return view('messages.index', [
            'messages' => (clone $filtered)
                ->with(['guest:id,name,phone', 'event:id,public_id,title'])
                ->latest()
                ->paginate(25)
                ->withQueryString(),
            'totals' => [
                'messages' => (clone $filtered)->count(),
                'covered' => (clone $filtered)->where('covered_by_package', true)->count(),
                'charged' => (int) (clone $filtered)->sum('cost'),
                'queued' => (clone $filtered)->where('status', MessageStatus::Queued)->count(),
                'delivered' => (clone $filtered)->where('status', MessageStatus::Delivered)->count(),
                'failed' => (clone $filtered)->where('status', MessageStatus::Failed)->count(),
            ],
            'purpose' => $purpose,
            'channel' => $channel,
            'status' => $status,
        ]);
    }
}
