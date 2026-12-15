<?php

namespace App\Actions;

use App\Models\Event;
use App\Models\Guest;
use App\Models\GuestGalaPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StoreGuestGalaPhoto
{
    public function handle(Event $event, Guest $guest, UploadedFile $photo, ?string $caption = null): GuestGalaPhoto
    {
        $perGuest = max(1, (int) config('events.gala_max_photos_per_guest', 5));
        $perEvent = max(1, (int) config('events.gala_max_photos_per_event', 200));

        if ($guest->galaPhotos()->count() >= $perGuest) {
            throw ValidationException::withMessages([
                'photo' => __('You can upload at most :count photos for this event.', ['count' => $perGuest]),
            ]);
        }

        if ($event->galaPhotos()->count() >= $perEvent) {
            throw ValidationException::withMessages([
                'photo' => __('This event gallery is full for now.'),
            ]);
        }

        return DB::transaction(function () use ($event, $guest, $photo, $caption): GuestGalaPhoto {
            $directory = 'guest-gala/'.$event->id;
            $extension = strtolower($photo->getClientOriginalExtension() ?: 'jpg');
            $filename = Str::random(40).'.'.$extension;
            $path = $directory.'/'.$filename;

            $stored = $this->storeReencodedOrOriginal($photo, $path, $extension);

            return GuestGalaPhoto::query()->create([
                'event_id' => $event->id,
                'guest_id' => $guest->id,
                'path' => $stored,
                'caption' => filled($caption) ? $caption : null,
            ]);
        });
    }

    private function storeReencodedOrOriginal(UploadedFile $photo, string $path, string $extension): string
    {
        if (function_exists('imagecreatefromstring') && in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $raw = @file_get_contents($photo->getRealPath());
            $image = is_string($raw) ? @imagecreatefromstring($raw) : false;

            if ($image !== false) {
                ob_start();
                $ok = match ($extension) {
                    'png' => imagepng($image, null, 6),
                    'webp' => function_exists('imagewebp') ? imagewebp($image, null, 82) : false,
                    default => imagejpeg($image, null, 85),
                };
                imagedestroy($image);
                $bytes = ob_get_clean();

                if ($ok && is_string($bytes) && $bytes !== '') {
                    Storage::disk('public')->put($path, $bytes);

                    return $path;
                }
            }
        }

        return $photo->storeAs(dirname($path), basename($path), 'public');
    }
}
