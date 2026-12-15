<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Opaque ULID route keys so numeric database IDs never appear in URLs.
 *
 * @mixin Model
 */
trait HasPublicId
{
    protected static function bootHasPublicId(): void
    {
        static::creating(function (Model $model): void {
            if (! filled($model->getAttribute('public_id'))) {
                $model->setAttribute('public_id', (string) Str::ulid());
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function getRouteKey(): mixed
    {
        $routeKeyName = $this->getRouteKeyName();
        $key = $this->getAttribute($routeKeyName);

        if (filled($key) || ! $this->exists || $this->getKey() === null) {
            return $key;
        }

        $loaded = $this->newQueryWithoutScopes()
            ->whereKey($this->getKey())
            ->value($routeKeyName);

        if (filled($loaded)) {
            $this->setAttribute($routeKeyName, $loaded);
        }

        return $this->getAttribute($routeKeyName);
    }
}
