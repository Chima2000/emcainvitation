<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmPledgeReceived;
use App\Actions\DispatchGuestMessages;
use App\Http\Controllers\Concerns\ManagesOwnedEvent;
use App\Http\Requests\StorePledgeRequest;
use App\Http\Requests\UpdateEventContributionAccountsRequest;
use App\Http\Requests\UpdatePledgeRequest;
use App\MessageChannel;
use App\MessagePurpose;
use App\Models\Event;
use App\Models\Pledge;
use App\PledgeStatus;
use App\Support\EventContributionAccounts;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PledgeController extends Controller
{
    use ManagesOwnedEvent;

    public function index(Request $request, Event $event, DispatchGuestMessages $dispatchGuestMessages): View
    {
        $this->ownedEvent($request, $event);
        $this->requireEventModule($event, 'pledges');

        $event->load([
            'pledges' => fn ($query) => $query->with(['guest', 'tier'])->latest(),
            'pledgeTiers',
        ]);

        return view('events.pledges', [
            'event' => $event,
            'billing' => [
                'prices' => [
                    MessagePurpose::Pledge->value => collect(MessageChannel::cases())
                        ->mapWithKeys(fn (MessageChannel $channel): array => [
                            $channel->value => $dispatchGuestMessages->unitPrice(MessagePurpose::Pledge, $channel),
                        ])
                        ->all(),
                ],
            ],
        ]);
    }

    public function updateAccounts(UpdateEventContributionAccountsRequest $request, Event $event): RedirectResponse
    {
        $this->requireEventModule($event, 'pledges');

        $event->forceFill([
            'contribution_pay_accounts' => EventContributionAccounts::normalize(
                $request->input('contribution_pay_accounts', [])
            ),
        ])->save();

        return $this->pledgeBack($event, __('Payment accounts saved. Guests will see them on the contribution page.'));
    }

    public function store(
        StorePledgeRequest $request,
        Event $event,
        ConfirmPledgeReceived $confirmPledgeReceived,
    ): RedirectResponse {
        $this->requireEventModule($event, 'pledges');

        $pledge = $event->pledges()->create($request->validated());

        if ($pledge->status === PledgeStatus::Received) {
            $confirmPledgeReceived->handle($pledge);

            return $this->pledgeBack($event, __('Payment confirmed. Invitation card issued.'));
        }

        return $this->pledgeBack($event, __('Pledge recorded.'));
    }

    public function update(
        UpdatePledgeRequest $request,
        Event $event,
        Pledge $pledge,
        ConfirmPledgeReceived $confirmPledgeReceived,
    ): RedirectResponse {
        $this->requireEventModule($event, 'pledges');
        $this->ownedChild($event, $pledge);

        $wasReceived = $pledge->status === PledgeStatus::Received;
        $pledge->update($request->validated());

        if (! $wasReceived && $pledge->fresh()->status === PledgeStatus::Received) {
            $confirmPledgeReceived->handle($pledge);

            return $this->pledgeBack($event, __('Payment confirmed. Invitation card issued.'));
        }

        return $this->pledgeBack($event, __('Pledge updated.'));
    }

    public function destroy(Request $request, Event $event, Pledge $pledge): RedirectResponse
    {
        $this->ownedEvent($request, $event);
        $this->ownedChild($event, $pledge);

        $pledge->delete();

        return $this->pledgeBack($event, __('Pledge removed.'));
    }

    private function pledgeBack(Event $event, string $message): RedirectResponse
    {
        return to_route('events.pledges.index', $event)
            ->with('pledge_notice', $message);
    }
}
