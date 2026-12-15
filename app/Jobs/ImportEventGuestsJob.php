<?php

namespace App\Jobs;

use App\Actions\ImportGuests;
use App\Models\Event;
use App\Models\User;
use App\QueueName;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Http\UploadedFile;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\Attributes\Queue;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

#[Queue(QueueName::Default)]
#[Timeout(120)]
#[DeleteWhenMissingModels]
class ImportEventGuestsJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $eventId,
        public int $userId,
        public string $storedPath,
        public string $originalName,
    ) {}

    public static function resultKey(int $eventId, int $userId): string
    {
        return "guest-import:{$eventId}:{$userId}";
    }

    public function handle(ImportGuests $importGuests): void
    {
        $event = Event::query()->find($this->eventId);
        $user = User::query()->find($this->userId);

        if (! $event instanceof Event || ! $user instanceof User || (int) $event->user_id !== (int) $user->id) {
            $this->forgetStoredFile();

            return;
        }

        $absolute = Storage::disk('local')->path($this->storedPath);

        if (! is_file($absolute)) {
            Cache::put(self::resultKey($this->eventId, $this->userId), [
                'ok' => false,
                'message' => __('That import file could not be read.'),
                'errors' => [],
            ], now()->addMinutes(15));

            return;
        }

        $file = new UploadedFile($absolute, $this->originalName, null, null, true);

        try {
            $result = $importGuests->handle($event, $file);

            Cache::put(self::resultKey($this->eventId, $this->userId), [
                'ok' => true,
                'imported' => $result['imported'],
                'skipped' => $result['skipped'],
                'stopped_at_trial_limit' => $result['stopped_at_trial_limit'],
                'stopped_at_guest_cap' => $result['stopped_at_guest_cap'],
                'errors' => $result['errors'],
            ], now()->addMinutes(15));
        } catch (ValidationException $exception) {
            Cache::put(self::resultKey($this->eventId, $this->userId), [
                'ok' => false,
                'message' => collect($exception->errors())->flatten()->first() ?? __('Import failed.'),
                'errors' => [],
            ], now()->addMinutes(15));
        } finally {
            $this->forgetStoredFile();
        }
    }

    private function forgetStoredFile(): void
    {
        Storage::disk('local')->delete($this->storedPath);
    }
}
