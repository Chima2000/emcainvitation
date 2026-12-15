<?php

namespace App\Support;

use App\Contracts\ContentModerator;

class WordListContentModerator implements ContentModerator
{
    public function check(array $fields): ContentModerationResult
    {
        /** @var array<string, list<string>> $categories */
        $categories = config('content_moderation.categories', []);
        $hits = [];

        foreach ($fields as $field => $text) {
            $normalized = $this->normalize((string) $text);

            if ($normalized === '') {
                continue;
            }

            foreach ($categories as $category => $terms) {
                foreach ($terms as $term) {
                    $needle = $this->normalize((string) $term);

                    if ($needle === '' || ! $this->containsTerm($normalized, $needle)) {
                        continue;
                    }

                    $hits[] = [
                        'field' => (string) $field,
                        'category' => (string) $category,
                        'term' => (string) $term,
                    ];
                }
            }
        }

        return $hits === [] ? ContentModerationResult::pass() : ContentModerationResult::block($hits);
    }

    private function normalize(string $value): string
    {
        $value = mb_strtolower(trim($value));
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return $value;
    }

    private function containsTerm(string $haystack, string $needle): bool
    {
        if (str_contains($needle, ' ')) {
            return str_contains($haystack, $needle);
        }

        return preg_match('/(?:^|[^\p{L}\p{N}_])'.preg_quote($needle, '/').'(?:$|[^\p{L}\p{N}_])/u', $haystack) === 1;
    }
}
