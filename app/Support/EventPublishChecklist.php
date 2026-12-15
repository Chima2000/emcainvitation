<?php

namespace App\Support;

use App\Models\Event;

final class EventPublishChecklist
{
    /**
     * Completeness items for wizard submit step (package / submit).
     *
     * @param  array<string, mixed>  $input
     * @return list<array{key: string, label: string, ready: bool, required: bool}>
     */
    public static function items(?Event $event = null, array $input = []): array
    {
        $title = trim((string) ($input['title'] ?? $event?->title ?? ''));
        $venue = trim((string) ($input['venue'] ?? $event?->venue ?? ''));
        $type = trim((string) ($input['type'] ?? $event?->type?->slug ?? ''));
        $date = trim((string) ($input['event_date'] ?? $event?->event_date?->format('Y-m-d') ?? ''));
        $templateId = $input['invitation_template_id'] ?? $event?->invitation_template_id;
        $hasTemplate = filled($templateId);
        $guestCount = array_key_exists('guests_count', $event?->getAttributes() ?? [])
            ? (int) $event->guests_count
            : (int) ($event?->guests()->count() ?? 0);
        $hasPackage = (bool) ($event?->hasPackage());

        return [
            [
                'key' => 'title',
                'label' => __('Event title'),
                'ready' => $title !== '',
                'required' => true,
            ],
            [
                'key' => 'type',
                'label' => __('Event type'),
                'ready' => $type !== '',
                'required' => true,
            ],
            [
                'key' => 'date',
                'label' => __('Event date'),
                'ready' => $date !== '',
                'required' => true,
            ],
            [
                'key' => 'venue',
                'label' => __('Venue'),
                'ready' => $venue !== '',
                'required' => true,
            ],
            [
                'key' => 'template',
                'label' => __('Invitation template'),
                'ready' => $hasTemplate,
                'required' => false,
            ],
            [
                'key' => 'guests',
                'label' => __('Guests (add on Guests page after save)'),
                'ready' => $guestCount > 0,
                'required' => false,
            ],
            [
                'key' => 'package',
                'label' => __('Package for paid sends'),
                'ready' => $hasPackage,
                'required' => false,
            ],
        ];
    }

    /**
     * @param  list<array{key: string, label: string, ready: bool, required: bool}>  $items
     */
    public static function requiredReady(array $items): bool
    {
        foreach ($items as $item) {
            if ($item['required'] && ! $item['ready']) {
                return false;
            }
        }

        return true;
    }
}
