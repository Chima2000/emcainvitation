<?php

namespace App\Actions;

use App\Exceptions\CanvaException;
use App\Models\Event;
use App\Models\InvitationTemplate;
use App\Models\User;
use App\Support\CanvaClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class OpenCanvaEditor
{
    public function __construct(
        public CanvaClient $canva,
        public StoreCanvaTokens $tokens,
    ) {}

    /**
     * @param  array{context: string, event_id?: int, template_id?: int, return_route?: string}  $context
     */
    public function handle(
        User $user,
        array $context,
        ?string $existingDesignId = null,
        ?string $title = null,
        ?string $seedPath = null,
    ): string {
        if (! $this->canva->isConfigured()) {
            throw CanvaException::notConfigured();
        }

        $accessToken = $this->tokens->accessToken($user);

        if (filled($existingDesignId)) {
            $design = $this->canva->getDesign($accessToken, $existingDesignId);
        } else {
            $assetId = $this->seedAssetId($accessToken, $seedPath);
            $design = $this->canva->createDesign(
                $accessToken,
                $title ?: __('Invitation card'),
                $assetId,
            );
        }

        $this->rememberDesign($user, $context, (string) $design['id']);

        $correlation = Str::lower(Str::random(24));

        Cache::put($this->cacheKey($correlation), [
            ...$context,
            'user_id' => $user->id,
            'design_id' => $design['id'],
        ], now()->addDay());

        return $this->canva->editUrlWithReturn($design['urls']['edit_url'], $correlation);
    }

    public function forEvent(User $user, Event $event): string
    {
        $designId = is_string($event->card_design['canva_design_id'] ?? null)
            ? $event->card_design['canva_design_id']
            : null;

        $event->loadMissing('template');

        if ($designId === null) {
            $fromTemplate = $event->template?->canva_design_id;
            $designId = is_string($fromTemplate) && $fromTemplate !== '' ? $fromTemplate : null;
        }

        $seedPath = is_string($event->card_design['background_path'] ?? null)
            ? $event->card_design['background_path']
            : null;

        if (! filled($seedPath)) {
            $fromTemplate = $event->template?->background_path;
            $seedPath = is_string($fromTemplate) && $fromTemplate !== '' ? $fromTemplate : null;
        }

        return $this->handle(
            $user,
            [
                'context' => 'event',
                'event_id' => $event->id,
            ],
            $designId,
            $event->title ?: __('Invitation card'),
            $seedPath,
        );
    }

    public function forLibrary(User $user): string
    {
        $designId = is_string($user->canva_design_id ?? null) ? $user->canva_design_id : null;
        $seedPath = is_string($user->canva_background_path ?? null) ? $user->canva_background_path : null;

        return $this->handle(
            $user,
            ['context' => 'library'],
            $designId,
            __('Invitation card'),
            $seedPath,
        );
    }

    public function forAdmin(User $user, ?InvitationTemplate $template = null): string
    {
        return $this->handle(
            $user,
            [
                'context' => 'admin_template',
                'template_id' => $template?->id,
            ],
            $template?->canva_design_id,
            $template?->name ?: __('Card template'),
            $template?->background_path,
        );
    }

    /**
     * @return array{context: string, user_id: int, design_id: string, event_id?: int, template_id?: int}|null
     */
    public function pullContext(string $correlationState): ?array
    {
        $payload = Cache::pull($this->cacheKey($correlationState));

        return is_array($payload) ? $payload : null;
    }

    private function seedAssetId(string $accessToken, ?string $seedPath): ?string
    {
        if (! filled($seedPath) || ! Storage::disk('public')->exists($seedPath)) {
            return null;
        }

        $bytes = Storage::disk('public')->get($seedPath);

        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        return $this->canva->uploadAsset($accessToken, $bytes, basename($seedPath));
    }

    /**
     * @param  array{context: string, event_id?: int, template_id?: int}  $context
     */
    private function rememberDesign(User $user, array $context, string $designId): void
    {
        if (($context['context'] ?? null) === 'event' && filled($context['event_id'] ?? null)) {
            $event = Event::query()->find($context['event_id']);

            if ($event instanceof Event && (int) $event->user_id === (int) $user->id) {
                $custom = $event->card_design ?? [];
                $custom['canva_design_id'] = $designId;
                $event->update(['card_design' => $custom]);
            }

            return;
        }

        if (($context['context'] ?? null) === 'admin_template' && filled($context['template_id'] ?? null)) {
            InvitationTemplate::query()
                ->whereKey($context['template_id'])
                ->update(['canva_design_id' => $designId]);

            return;
        }

        if (($context['context'] ?? null) === 'library') {
            $user->forceFill(['canva_design_id' => $designId])->save();

            return;
        }

        if (($context['context'] ?? null) === 'admin_template' && empty($context['template_id'])) {
            Cache::put('canva.pending_admin_design.'.$user->id, $designId, now()->addDay());
        }
    }

    private function cacheKey(string $correlationState): string
    {
        return 'canva.return.'.$correlationState;
    }
}
