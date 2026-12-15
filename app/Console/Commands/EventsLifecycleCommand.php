<?php

namespace App\Console\Commands;

use App\EventStatus;
use App\Models\Event;
use App\Support\EventStatusTransition;
use Illuminate\Console\Command;

class EventsLifecycleCommand extends Command
{
    protected $signature = 'events:lifecycle {--dry-run : List events that would change without saving}';

    protected $description = 'Mark published events as completed when their end time has passed (safe lifecycle skeleton).';

    public function handle(EventStatusTransition $transitions): int
    {
        $query = Event::query()
            ->where('status', EventStatus::Published)
            ->where(function ($inner): void {
                $inner->whereNotNull('ends_at')->where('ends_at', '<', now())
                    ->orWhere(function ($fallback): void {
                        $fallback->whereNull('ends_at')
                            ->whereNotNull('event_date')
                            ->where('event_date', '<', now()->subDay());
                    });
            });

        $count = 0;

        $query->orderBy('id')->chunkById(100, function ($events) use ($transitions, &$count): void {
            foreach ($events as $event) {
                if ($this->option('dry-run')) {
                    $this->line("Would complete event {$event->public_id}");
                    $count++;

                    continue;
                }

                $transitions->apply($event, EventStatus::Completed);
                $event->save();
                $count++;
            }
        });

        $this->info($this->option('dry-run')
            ? "Dry run: {$count} event(s) would be marked completed."
            : "Marked {$count} event(s) as completed.");

        return self::SUCCESS;
    }
}
