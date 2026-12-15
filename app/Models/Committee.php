<?php

namespace App\Models;

use App\CommitteeRole;
use App\Models\Concerns\HasPublicId;
use Database\Factories\CommitteeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'leader_guest_id', 'parent_id', 'is_door', 'door_guest_id'])]
class Committee extends Model
{
    /** @use HasFactory<CommitteeFactory> */
    use HasFactory;

    use HasPublicId;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_door' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<Committee, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Committee, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    /**
     * @return BelongsTo<Guest, $this>
     */
    public function leader(): BelongsTo
    {
        return $this->belongsTo(Guest::class, 'leader_guest_id');
    }

    /**
     * @return BelongsToMany<Guest, $this>
     */
    public function guests(): BelongsToMany
    {
        return $this->belongsToMany(Guest::class)
            ->withPivot('role')
            ->orderBy('name');
    }

    /**
     * @return HasMany<BudgetItem, $this>
     */
    public function budgetItems(): HasMany
    {
        return $this->hasMany(BudgetItem::class);
    }

    /**
     * @return HasMany<CommitteeMeeting, $this>
     */
    public function meetings(): HasMany
    {
        return $this->hasMany(CommitteeMeeting::class)->latest('held_at');
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public function guestWithRole(CommitteeRole $role): ?Guest
    {
        return $this->guests->first(
            fn (Guest $guest): bool => ($guest->pivot->role ?? null) === $role->value
        );
    }

    /**
     * @param  Builder<Committee>  $query
     * @return Builder<Committee>
     */
    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * @param  Builder<Committee>  $query
     * @return Builder<Committee>
     */
    public function scopeSubs(Builder $query): Builder
    {
        return $query->whereNotNull('parent_id');
    }
}
