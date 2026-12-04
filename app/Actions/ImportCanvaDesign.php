<?php

namespace App\Actions;

use App\Exceptions\CanvaException;
use App\Models\Event;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Support\CanvaClient;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImportCanvaDesign
{
    public function __construct(
        public CanvaClient $canva,
        public StoreCanvaTokens $tokens,
    ) {}

    public function storePng(User $user, string $designId, string $directory): string
    {
        $bytes = $this->canva->exportPng($this->tokens->accessToken($user), $designId);
        $path = trim($directory, '/').'/'.Str::uuid().'.png';

        Storage::disk('public')->put($path, $bytes);

        return $path;
    }

    public function intoEvent(User $user, Event $event, string $designId): void
    {
        $path = $this->storePng($user, $designId, 'card-backgrounds/events');
        $custom = $event->card_design ?? [];

        if (filled($custom['background_path'] ?? null)) {
            Storage::disk('public')->delete($custom['background_path']);
        }

        $custom['background_path'] = $path;
        $custom['canva_design_id'] = $designId;
        unset($custom['hide_background']);

        $event->update(['card_design' => $custom]);
    }

    public function intoLibrary(User $user, string $designId): void
    {
        if (filled($user->canva_background_path)) {
            Storage::disk('public')->delete($user->canva_background_path);
        }

        $path = $this->storePng($user, $designId, 'card-backgrounds/canva/'.$user->id);

        $user->forceFill([
            'canva_background_path' => $path,
        ])->save();
    }

    public function intoTemplate(User $user, ?InvitationTemplate $template, string $designId): string
    {
        $path = $this->storePng($user, $designId, 'card-backgrounds/templates');

        if ($template instanceof InvitationTemplate) {
            if ($template->background_path) {
                Storage::disk('public')->delete($template->background_path);
            }

            $template->update([
                'background_path' => $path,
                'canva_design_id' => $designId,
            ]);
        }

        return $path;
    }

    public function ensureOwned(User $user, array $context): void
    {
        if ((int) ($context['user_id'] ?? 0) !== $user->id) {
            throw CanvaException::requestFailed(__('That Canva return belongs to another account.'));
        }
    }
}
