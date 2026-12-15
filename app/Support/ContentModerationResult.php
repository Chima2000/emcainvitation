<?php

namespace App\Support;

final class ContentModerationResult
{
    /**
     * @param  list<array{field: string, category: string, term: string}>  $hits
     */
    public function __construct(
        public readonly bool $allowed,
        public readonly array $hits = [],
    ) {}

    public static function pass(): self
    {
        return new self(true);
    }

    /**
     * @param  list<array{field: string, category: string, term: string}>  $hits
     */
    public static function block(array $hits): self
    {
        return new self(false, $hits);
    }

    public function firstMessage(): string
    {
        $hit = $this->hits[0] ?? null;

        if ($hit === null) {
            return __('This content cannot be published.');
        }

        return __('This content cannot be published. Please remove language that violates our guidelines (:category).', [
            'category' => __($hit['category']),
        ]);
    }
}
