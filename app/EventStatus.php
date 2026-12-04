<?php

namespace App;

enum EventStatus: string
{
    case Draft = 'draft';
    case PendingPayment = 'pending_payment';
    case PendingReview = 'pending_review';
    case Published = 'published';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Archived = 'archived';

    public function label(): string
    {
        return __('labels.event_statuses.'.$this->value);
    }

    /**
     * Statuses a host may choose. Publishing stays pending until an admin verifies.
     *
     * @return list<self>
     */
    public static function forHostSelection(?self $current = null): array
    {
        $options = [
            self::Draft,
            self::PendingPayment,
            self::PendingReview,
            self::Completed,
            self::Cancelled,
            self::Archived,
        ];

        if ($current === self::Published) {
            array_splice($options, 3, 0, [self::Published]);
        }

        return $options;
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Cancelled, self::Archived], true);
    }
}
