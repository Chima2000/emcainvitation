<?php

namespace App\Actions;

use App\CommitteeRole;
use App\Models\Committee;
use Illuminate\Support\Facades\DB;

class SyncCommitteeMembers
{
    /**
     * @param  list<int>  $participantIds
     * @param  array<int, string>  $rolesByGuestId
     */
    public function handle(
        Committee $committee,
        array $participantIds,
        int $chairGuestId,
        ?int $secretaryGuestId = null,
        ?int $treasurerGuestId = null,
        array $rolesByGuestId = [],
    ): void {
        $participantIds = array_values(array_unique(array_map('intval', $participantIds)));

        if (! in_array($chairGuestId, $participantIds, true)) {
            $participantIds[] = $chairGuestId;
        }

        if ($secretaryGuestId !== null && ! in_array($secretaryGuestId, $participantIds, true)) {
            $participantIds[] = $secretaryGuestId;
        }

        if ($treasurerGuestId !== null && ! in_array($treasurerGuestId, $participantIds, true)) {
            $participantIds[] = $treasurerGuestId;
        }

        $sync = [];

        foreach ($participantIds as $guestId) {
            $role = $rolesByGuestId[$guestId]
                ?? $this->roleFor($guestId, $chairGuestId, $secretaryGuestId, $treasurerGuestId);

            $sync[$guestId] = ['role' => $role->value];
        }

        DB::transaction(function () use ($committee, $sync, $chairGuestId): void {
            $committee->guests()->sync($sync);
            $committee->forceFill(['leader_guest_id' => $chairGuestId])->save();
        });
    }

    private function roleFor(
        int $guestId,
        int $chairGuestId,
        ?int $secretaryGuestId,
        ?int $treasurerGuestId,
    ): CommitteeRole {
        return match (true) {
            $guestId === $chairGuestId => CommitteeRole::Chair,
            $secretaryGuestId !== null && $guestId === $secretaryGuestId => CommitteeRole::Secretary,
            $treasurerGuestId !== null && $guestId === $treasurerGuestId => CommitteeRole::Treasurer,
            default => CommitteeRole::Member,
        };
    }
}
