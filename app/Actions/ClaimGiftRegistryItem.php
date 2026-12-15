<?php

namespace App\Actions;

use App\Models\GiftRegistryClaim;
use App\Models\GiftRegistryItem;
use App\Models\Guest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClaimGiftRegistryItem
{
    public function handle(GiftRegistryItem $item, Guest $guest): GiftRegistryClaim
    {
        if ((int) $item->event_id !== (int) $guest->event_id) {
            abort(404);
        }

        return DB::transaction(function () use ($item, $guest): GiftRegistryClaim {
            $locked = GiftRegistryItem::query()
                ->whereKey($item->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->claims()->where('guest_id', $guest->id)->exists()) {
                throw ValidationException::withMessages([
                    'item' => __('You already reserved this gift.'),
                ]);
            }

            if ($locked->claims()->count() >= $locked->quantity) {
                throw ValidationException::withMessages([
                    'item' => __('This gift is already fully reserved.'),
                ]);
            }

            return GiftRegistryClaim::query()->create([
                'gift_registry_item_id' => $locked->id,
                'guest_id' => $guest->id,
            ]);
        });
    }
}
