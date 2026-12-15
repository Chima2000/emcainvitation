<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['gift_registry_item_id', 'guest_id'])]
class GiftRegistryClaim extends Model
{
    /**
     * @return BelongsTo<GiftRegistryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(GiftRegistryItem::class, 'gift_registry_item_id');
    }

    /**
     * @return BelongsTo<Guest, $this>
     */
    public function guest(): BelongsTo
    {
        return $this->belongsTo(Guest::class);
    }
}
