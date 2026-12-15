<?php

namespace App\Support;

use App\Models\Event;
use App\Models\Guest;
use Illuminate\Support\Collection;

class EventSeatingBoard
{
    /**
     * @return array{tables: Collection<int, array{name: string, guests: Collection<int, Guest>, seats: int, count: int}>, unassigned: Collection<int, Guest>, totalSeats: int, assignedSeats: int}
     */
    public static function for(Event $event): array
    {
        $guests = $event->guests()
            ->orderBy('name')
            ->get(['id', 'public_id', 'name', 'party_size', 'table_name', 'rsvp_status', 'is_vip']);

        $tables = $guests
            ->filter(fn (Guest $guest): bool => filled($guest->table_name))
            ->groupBy(fn (Guest $guest): string => (string) $guest->table_name)
            ->map(fn ($rows, string $name): array => [
                'name' => $name,
                'guests' => $rows->values(),
                'seats' => (int) $rows->sum('party_size'),
                'count' => $rows->count(),
            ])
            ->sortKeys(SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $unassigned = $guests->filter(fn (Guest $guest): bool => blank($guest->table_name))->values();

        return [
            'tables' => $tables,
            'unassigned' => $unassigned,
            'totalSeats' => (int) $guests->sum('party_size'),
            'assignedSeats' => (int) $guests->filter(fn (Guest $guest): bool => filled($guest->table_name))->sum('party_size'),
        ];
    }
}
