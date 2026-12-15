<?php

namespace App\Support;

use App\Models\Event;
use App\RsvpStatus;

final class EventAnalytics
{
    public function __construct(
        public int $invited,
        public int $sent,
        public int $opened,
        public int $attending,
        public int $declined,
        public int $pending,
        public int $checkedIn,
        public int $vip,
        public int $headcount,
        public int $openRate,
        public int $rsvpRate,
        public int $checkInRate,
        public ?int $maxAttendance = null,
        public ?int $mealsAnswered = null,
    ) {}

    public static function for(Event $event, ?int $headcount = null): self
    {
        $invited = self::count($event, 'guests_count', fn (): int => $event->guests()->count());
        $sent = self::count($event, 'sent_count', fn (): int => $event->guests()->whereNotNull('sent_at')->count());
        $opened = self::count($event, 'opened_count', fn (): int => $event->guests()->whereNotNull('opened_at')->count());
        $attending = self::count($event, 'attending_count', fn (): int => $event->guests()->where('rsvp_status', RsvpStatus::Attending)->count());
        $declined = self::count($event, 'declined_count', fn (): int => $event->guests()->where('rsvp_status', RsvpStatus::Declined)->count());
        $pending = self::count($event, 'pending_count', fn (): int => $event->guests()->where('rsvp_status', RsvpStatus::Pending)->count());
        $checkedIn = self::count($event, 'checked_in_count', fn (): int => $event->guests()->whereNotNull('checked_in_at')->count());
        $vip = self::count($event, 'vip_count', fn (): int => $event->guests()->where('is_vip', true)->count());

        $seats = $headcount;
        if ($seats === null) {
            $seats = (int) $event->guests()->where('rsvp_status', RsvpStatus::Attending)->sum('party_size');
        }

        $openRate = $sent > 0 ? (int) round(($opened / $sent) * 100) : 0;
        $rsvpRate = $invited > 0 ? (int) round((($attending + $declined) / $invited) * 100) : 0;
        $checkInRate = $attending > 0 ? (int) round(($checkedIn / $attending) * 100) : 0;

        $mealsAnswered = null;
        if ($event->meal_preferences_enabled) {
            $mealsAnswered = self::count(
                $event,
                'meals_answered_count',
                fn (): int => $event->guests()
                    ->whereNotNull('meal_preference')
                    ->where('meal_preference', '!=', '')
                    ->count()
            );
        }

        return new self(
            invited: $invited,
            sent: $sent,
            opened: $opened,
            attending: $attending,
            declined: $declined,
            pending: $pending,
            checkedIn: $checkedIn,
            vip: $vip,
            headcount: $seats,
            openRate: $openRate,
            rsvpRate: $rsvpRate,
            checkInRate: $checkInRate,
            maxAttendance: $event->max_attendance,
            mealsAnswered: $mealsAnswered,
        );
    }

    public function isEmpty(): bool
    {
        return $this->invited === 0;
    }

    public function capacityLabel(): ?string
    {
        if ($this->maxAttendance === null) {
            return null;
        }

        return $this->headcount.' / '.$this->maxAttendance;
    }

    public function capacityPercent(): ?int
    {
        if ($this->maxAttendance === null || $this->maxAttendance <= 0) {
            return null;
        }

        return (int) min(100, round(($this->headcount / $this->maxAttendance) * 100));
    }

    /**
     * Chart.js / Apex payload matching host dashboard (`emca-dashboard.js`).
     *
     * @return array<string, mixed>
     */
    public function chart(): array
    {
        $chart = [
            'replies' => [
                'labels' => [
                    RsvpStatus::Attending->label(),
                    RsvpStatus::Declined->label(),
                    RsvpStatus::Pending->label(),
                ],
                'data' => [$this->attending, $this->declined, $this->pending],
                'centerLabel' => __('Guests'),
            ],
            'checkIn' => [
                'percent' => $this->checkInRate,
            ],
            'funnel' => [
                'categories' => [
                    __('Invited'),
                    __('Sent'),
                    __('Opened'),
                    __('Attending'),
                    __('Checked in'),
                ],
                'series' => [
                    [
                        'name' => __('Guests'),
                        'data' => [
                            $this->invited,
                            $this->sent,
                            $this->opened,
                            $this->attending,
                            $this->checkedIn,
                        ],
                    ],
                ],
            ],
        ];

        $capacityPercent = $this->capacityPercent();

        if ($capacityPercent !== null) {
            $chart['capacity'] = [
                'percent' => $capacityPercent,
            ];
        }

        return $chart;
    }

    /**
     * @param  callable(): int  $fallback
     */
    private static function count(Event $event, string $attribute, callable $fallback): int
    {
        if (array_key_exists($attribute, $event->getAttributes())) {
            return (int) $event->getAttribute($attribute);
        }

        return $fallback();
    }
}
