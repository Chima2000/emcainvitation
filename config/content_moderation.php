<?php

/**
 * V1 word-list moderation (SW + EN). Terms are matched as whole words (case-insensitive).
 * Replace the ContentModerator binding to use a Python/HTTP adapter later.
 */
return [
    'categories' => [
        'profanity' => [
            'fuck', 'fucking', 'shit', 'bitch', 'asshole', 'bastard', 'dick', 'cunt',
            'pussy', 'motherfucker', 'bullshit',
            'malaya', 'mshenzi', 'mjinga', 'mbuzi', 'pumbavu', 'mende', 'kahaba',
        ],
        'sexual' => [
            'porn', 'porno', 'xxx', 'nude', 'nudes', 'naked', 'sex tape', 'onlyfans',
            'blowjob', 'handjob', 'orgasm', 'erotic',
            'ngono', 'uchafu', 'mapenzi ya ngono',
        ],
        'hate' => [
            'nigger', 'nigga', 'kike', 'spic', 'chink', 'faggot', 'retard',
            'kill all', 'death to',
        ],
    ],
];
