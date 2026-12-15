<?php

namespace App;

enum CommitteeRole: string
{
    case Chair = 'chair';
    case Secretary = 'secretary';
    case Treasurer = 'treasurer';
    case Member = 'member';

    public function label(): string
    {
        return __('labels.committee_roles.'.$this->value);
    }

    public function isOfficer(): bool
    {
        return $this !== self::Member;
    }
}
