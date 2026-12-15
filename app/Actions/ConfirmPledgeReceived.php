<?php

namespace App\Actions;

use App\Models\Pledge;
use App\PledgeStatus;
use Illuminate\Support\Facades\DB;

class ConfirmPledgeReceived
{
    public function __construct(private IssueGuestCard $issueGuestCard) {}

    public function handle(Pledge $pledge): Pledge
    {
        return DB::transaction(function () use ($pledge): Pledge {
            $pledge->refresh();

            if ($pledge->status !== PledgeStatus::Received) {
                $pledge->forceFill(['status' => PledgeStatus::Received])->save();
            }

            $guest = $pledge->guest;

            if ($guest !== null && ! $guest->cardIsIssued()) {
                $this->issueGuestCard->handle($guest);
            }

            return $pledge->refresh();
        });
    }
}
