<?php

namespace App;

enum MeetingAttendance: string
{
    case Present = 'present';
    case Absent = 'absent';
    case Excused = 'excused';

    public function label(): string
    {
        return __('labels.meeting_attendance.'.$this->value);
    }
}
