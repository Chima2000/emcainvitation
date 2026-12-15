<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Guest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class EventsRetainGuestDataCommand extends Command
{
    protected $signature = 'events:retain-guest-data {--dry-run : Show how many guests would be anonymized}';

    protected $description = 'Anonymize guest personal data N days after the event ends (retention skeleton).';

    public function handle(): int
    {
        $days = max(1, (int) config('events.retention_days', 90));
        $cutoff = now()->subDays($days);

        $eventIds = Event::query()
            ->where(function ($query) use ($cutoff): void {
                $query->whereNotNull('ends_at')->where('ends_at', '<=', $cutoff)
                    ->orWhere(function ($fallback) use ($cutoff): void {
                        $fallback->whereNull('ends_at')
                            ->whereNotNull('event_date')
                            ->where('event_date', '<=', $cutoff);
                    });
            })
            ->pluck('id');

        if ($eventIds->isEmpty()) {
            $this->info('No events past the retention window.');

            return self::SUCCESS;
        }

        $guests = Guest::query()
            ->whereIn('event_id', $eventIds)
            ->where(function ($query): void {
                $query->whereNotNull('phone')
                    ->orWhereNotNull('email')
                    ->orWhereNotNull('notes');
            });

        $count = (clone $guests)->count();

        if ($this->option('dry-run')) {
            $this->info("Dry run: {$count} guest(s) would be anonymized.");

            return self::SUCCESS;
        }

        DB::transaction(function () use ($guests): void {
            $guests->orderBy('id')->chunkById(200, function ($chunk): void {
                foreach ($chunk as $guest) {
                    $guest->forceFill([
                        'phone' => null,
                        'email' => null,
                        'notes' => null,
                    ])->save();
                }
            });
        });

        $this->info("Anonymized {$count} guest(s).");

        return self::SUCCESS;
    }
}
