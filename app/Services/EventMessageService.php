<?php

namespace App\Services;

use App\EventCategoryGroup;
use App\Models\EventCategory;
use Illuminate\Support\Collection;

class EventMessageService
{
    /**
     * @return list<string>
     */
    public function lineKeys(): array
    {
        /** @var list<string> $keys */
        $keys = config('event_messages.line_keys', [
            'kicker',
            'invite_line',
            'guest_title_line',
            'message',
            'headline',
            'closing_line',
            'contact_line',
        ]);

        return $keys;
    }

    /**
     * Resolved multi-line template for a category (before placeholder fill).
     *
     * @return array{
     *     hosts_line: string,
     *     kicker: string,
     *     invite_line: string,
     *     guest_title_line: string,
     *     message: string,
     *     headline: string,
     *     closing_line: string,
     *     contact_line: string
     * }
     */
    public function getLines(?string $categorySlug): array
    {
        $slug = (string) $categorySlug;
        $defaults = $this->emptyLines();
        $overrides = config('event_messages.categories', []);

        if ($slug !== '' && isset($overrides[$slug]) && is_array($overrides[$slug])) {
            return $this->localize(array_merge($defaults, $overrides[$slug]));
        }

        $group = $this->resolveGroupSlug($slug);
        $groups = config('event_messages.groups', []);

        if (isset($groups[$group]) && is_array($groups[$group])) {
            return $this->localize(array_merge($defaults, $groups[$group]));
        }

        $other = $groups['other'] ?? [];

        return $this->localize(array_merge($defaults, is_array($other) ? $other : []));
    }

    /**
     * Translate the wording lines into the current app locale (config text is the translation key).
     *
     * @template T of array<string, string>
     *
     * @param  T  $lines
     * @return T
     */
    private function localize(array $lines): array
    {
        foreach ([...$this->lineKeys(), 'hosts_line'] as $key) {
            if (isset($lines[$key]) && $lines[$key] !== '') {
                $lines[$key] = __($lines[$key]);
            }
        }

        return $lines;
    }

    /**
     * Message body template only (backward compatible).
     */
    public function getTemplate(?string $categorySlug): string
    {
        return (string) ($this->getLines($categorySlug)['message'] ?? '');
    }

    /**
     * Faded example wording for a category: every card line plus the "who is inviting" line,
     * with sample values filled in. Guidance for the host; never stored.
     *
     * @return array{
     *     hosts_line: string,
     *     kicker: string,
     *     invite_line: string,
     *     guest_title_line: string,
     *     message: string,
     *     headline: string,
     *     closing_line: string,
     *     contact_line: string
     * }
     */
    public function examplesFor(?string $categorySlug): array
    {
        $lines = $this->getLines($categorySlug);
        $variables = $this->sampleVariables((string) $categorySlug);
        $examples = [];

        foreach ([...$this->lineKeys(), 'hosts_line'] as $key) {
            $examples[$key] = $this->fill((string) ($lines[$key] ?? ''), $variables);
        }

        return $examples;
    }

    /**
     * Map each category slug to its example wording (for the create/edit form).
     *
     * @param  Collection<int, EventCategory>|iterable<EventCategory>  $categories
     * @return array<string, array<string, string>>
     */
    public function examplesMapFor(iterable $categories): array
    {
        $map = [];

        foreach ($categories as $category) {
            $map[$category->slug] = $this->examplesFor($category->slug);
        }

        return $map;
    }

    /**
     * @return array<string, string>
     */
    private function sampleVariables(string $slug): array
    {
        $samples = (array) config('event_messages.samples', []);
        $celebrant = (array) ($samples['celebrant'] ?? []);

        $celebrantName = (string) ($celebrant['default'] ?? '…');

        foreach (['couple', 'person', 'memorial', 'household'] as $kind) {
            if (in_array($slug, (array) ($celebrant[$kind] ?? []), true)) {
                $celebrantName = (string) ($celebrant[$kind.'_name'] ?? $celebrantName);

                break;
            }
        }

        return [
            'celebrant_names' => $celebrantName,
            'family_one' => (string) ($samples['family_one'] ?? ''),
            'family_two' => (string) ($samples['family_two'] ?? ''),
            'host_name' => __((string) ($samples['host_name'] ?? '')),
            'event_name' => (string) ($samples['event_name'] ?? ''),
        ];
    }

    public function resolveGroupSlug(?string $categorySlug): string
    {
        $slug = (string) $categorySlug;

        if ($slug === '') {
            return EventCategoryGroup::Other->value;
        }

        $category = EventCategory::findBySlug($slug);

        if ($category?->menu_group instanceof EventCategoryGroup) {
            return $category->menu_group->value;
        }

        foreach (EventCategoryGroup::cases() as $group) {
            if (in_array($slug, $group->legacySlugs(), true)) {
                return $group->value;
            }
        }

        return EventCategoryGroup::Other->value;
    }

    /**
     * @param  array<string, string|null>  $variables
     */
    public function fill(string $template, array $variables): string
    {
        $allowed = [
            'celebrant_names',
            'family_one',
            'family_two',
            'host_name',
            'guest_name',
            'event_name',
            'event_date',
            'event_time',
            'event_location',
            'host_names',
        ];

        $message = $template;

        foreach ($allowed as $key) {
            $token = '{'.$key.'}';
            $value = trim((string) ($variables[$key] ?? ''));

            if ($value === '') {
                $message = str_replace($token, '', $message);

                continue;
            }

            $message = str_replace($token, $value, $message);
        }

        // "Familia ya" / "The family of" with nothing after → drop the incomplete host line before connector cleanup.
        $message = preg_replace('/^(Familia ya|The family of)\s*$/ui', '', trim($message)) ?? $message;
        // Drop orphaned connectors left when a placeholder was empty ("harusi ya." / "wedding of" / trailing "ya").
        $message = preg_replace('/\b(ya|wa|za|la|cha|na|of|for|and|to)\s*(?=[.,;:!?])/ui', '', $message) ?? $message;
        $message = preg_replace('/\b(ya|wa|za|la|cha|na|of|for|and|to)\s*$/ui', '', $message) ?? $message;
        $message = preg_replace('/\s{2,}/u', ' ', $message) ?? $message;
        $message = preg_replace('/\s+([.,;:!?])/u', '$1', $message) ?? $message;

        return trim($message);
    }

    /**
     * @return array{
     *     hosts_line: string,
     *     kicker: string,
     *     invite_line: string,
     *     guest_title_line: string,
     *     message: string,
     *     headline: string,
     *     closing_line: string,
     *     contact_line: string
     * }
     */
    private function emptyLines(): array
    {
        return [
            'hosts_line' => '{host_name}',
            'kicker' => '',
            'invite_line' => '',
            'guest_title_line' => '',
            'message' => '',
            'headline' => '',
            'closing_line' => '',
            'contact_line' => '',
        ];
    }
}
