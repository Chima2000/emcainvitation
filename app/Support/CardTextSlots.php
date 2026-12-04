<?php

namespace App\Support;

final class CardTextSlots
{
    /**
     * @var list<string>
     */
    public const Keys = ['kicker', 'hosts', 'guest', 'title', 'details', 'message', 'headline', 'footer'];

    /**
     * @return array<string, array{top: float, left: float, width: float, align: string, height?: float}>
     */
    public static function defaults(): array
    {
        return [
            'kicker' => ['top' => 8.0, 'left' => 10.0, 'width' => 80.0, 'align' => 'center'],
            'hosts' => ['top' => 16.0, 'left' => 10.0, 'width' => 80.0, 'align' => 'center'],
            'guest' => ['top' => 24.0, 'left' => 15.0, 'width' => 70.0, 'align' => 'center'],
            'title' => ['top' => 32.0, 'left' => 8.0, 'width' => 84.0, 'align' => 'center'],
            'details' => ['top' => 48.0, 'left' => 12.0, 'width' => 76.0, 'align' => 'center'],
            'message' => ['top' => 62.0, 'left' => 12.0, 'width' => 76.0, 'align' => 'center'],
            'headline' => ['top' => 74.0, 'left' => 10.0, 'width' => 80.0, 'align' => 'center'],
            'footer' => ['top' => 86.0, 'left' => 30.0, 'width' => 40.0, 'align' => 'center'],
        ];
    }

    /**
     * @param  array<string, mixed>|null  $slots
     * @return array<string, array{top: float, left: float, width: float, align: string, height?: float}>|null
     */
    public static function normalize(?array $slots): ?array
    {
        if ($slots === null || $slots === []) {
            return null;
        }

        $normalized = [];

        foreach (self::Keys as $key) {
            if (! isset($slots[$key]) || ! is_array($slots[$key])) {
                continue;
            }

            $slot = self::normalizeSlot($slots[$key]);

            if ($slot !== null) {
                $normalized[$key] = $slot;
            }
        }

        return $normalized === [] ? null : $normalized;
    }

    /**
     * @param  array<string, mixed>|null  $slots
     * @return array<string, array{top: float, left: float, width: float, align: string, height?: float}>
     */
    public static function forEditor(?array $slots): array
    {
        return array_replace(self::defaults(), self::normalize($slots) ?? []);
    }

    /**
     * True when the slots match the baseline after defaults are filled in.
     *
     * @param  array<string, mixed>|null  $slots
     * @param  array<string, mixed>|null  $baseline
     */
    public static function matches(?array $slots, ?array $baseline): bool
    {
        return self::forEditor($slots) === self::forEditor($baseline);
    }

    /**
     * @param  array{top: float, left: float, width: float, align: string, height?: float}|null  $slot
     */
    public static function style(?array $slot): string
    {
        if ($slot === null) {
            return '';
        }

        $style = sprintf(
            'top:%s%%;left:%s%%;width:%s%%;text-align:%s;',
            self::format($slot['top']),
            self::format($slot['left']),
            self::format($slot['width']),
            $slot['align'],
        );

        if (array_key_exists('height', $slot) && is_numeric($slot['height'])) {
            $style .= sprintf('height:%s%%;', self::format((float) $slot['height']));
        }

        return $style;
    }

    /**
     * @param  array<string, mixed>  $slot
     * @return array{top: float, left: float, width: float, align: string, height?: float}|null
     */
    private static function normalizeSlot(array $slot): ?array
    {
        $top = self::percent($slot['top'] ?? null);
        $left = self::percent($slot['left'] ?? null);
        $width = self::percent($slot['width'] ?? null, 10.0, 100.0);
        $align = in_array(($slot['align'] ?? null), ['left', 'center', 'right'], true)
            ? (string) $slot['align']
            : 'center';

        if ($top === null || $left === null || $width === null) {
            return null;
        }

        $normalized = [
            'top' => $top,
            'left' => $left,
            'width' => $width,
            'align' => $align,
        ];

        if (array_key_exists('height', $slot) && $slot['height'] !== null && $slot['height'] !== '') {
            $height = self::percent($slot['height'], 4.0, 100.0);

            if ($height !== null) {
                $normalized['height'] = $height;
            }
        }

        return $normalized;
    }

    private static function percent(mixed $value, float $min = 0.0, float $max = 100.0): ?float
    {
        if (! is_numeric($value)) {
            return null;
        }

        return round(max($min, min($max, (float) $value)), 2);
    }

    private static function format(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.') ?: '0';
    }
}
