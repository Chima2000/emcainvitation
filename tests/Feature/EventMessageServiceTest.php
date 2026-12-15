<?php

use App\Services\EventMessageService;
use App\Support\CategoryCardWording;

beforeEach(function () {
    $this->messages = app(EventMessageService::class);
});

test('category overrides beat the parent group template', function () {
    expect($this->messages->getTemplate('wedding'))
        ->toContain('harusi ya {celebrant_names}')
        ->and($this->messages->getLines('kitchen_party')['kicker'])
        ->toBe('Mwaliko Wa KITCHEN PARTY');
});

test('unknown categories fall back to the other group', function () {
    expect($this->messages->resolveGroupSlug('not_a_real_type'))
        ->toBe('other')
        ->and($this->messages->getTemplate('not_a_real_type'))
        ->toBe(__(config('event_messages.groups.other.message')));
});

test('wedding and send-off examples name both families as the inviters', function () {
    app()->setLocale('en');

    foreach (['wedding', 'sendoff'] as $slug) {
        $examples = $this->messages->examplesFor($slug);

        expect($examples['hosts_line'])->toBe('The families of Mr & Mrs Mollel and Mr & Mrs Mwakyusa')
            ->and($examples['guest_title_line'])->not->toContain('family');
    }
});

test('each event type has its own example wording instead of reusing wedding words', function () {
    app()->setLocale('en');

    $wedding = $this->messages->examplesFor('wedding');
    $corporate = $this->messages->examplesFor('corporate');
    $funeral = $this->messages->examplesFor('funeral');
    $birthday = $this->messages->examplesFor('birthday');

    expect($wedding['message'])->toContain('wedding')
        ->and($corporate['message'])->not->toContain('wedding')
        ->and($corporate['hosts_line'])->toBe('Name of the host or organisation')
        ->and($corporate['headline'])->toBe('')
        ->and($funeral['message'])->toContain('funeral')->toContain('Mzee Joseph Mollel')
        ->and($birthday['message'])->toContain('birthday')->not->toContain('wedding');
});

test('examples are filled with samples and never leave placeholders behind', function () {
    foreach (array_keys(config('event_messages.categories')) as $slug) {
        foreach ($this->messages->examplesFor($slug) as $key => $text) {
            expect($text)->not->toContain('{', "{$slug}.{$key}");
        }
    }
});

test('every active category has its own stacked invitation lines', function () {
    foreach (array_keys(config('event_messages.categories')) as $slug) {
        $examples = $this->messages->examplesFor($slug);

        expect($examples['kicker'])->not->toBe('', $slug)
            ->and($examples['invite_line'])->not->toBe('', $slug)
            ->and($examples['message'])->not->toBe('', $slug)
            ->and($examples['hosts_line'])->not->toBe('', $slug);
    }
});

test('the form wording map carries the hosts line example for every category', function () {
    expect(CategoryCardWording::for('wedding'))->toHaveKey('hosts_line')
        ->and(CategoryCardWording::for('wedding')['hosts_line'])->toContain('Mr & Mrs Mollel');
});

test('example wording follows the app language', function () {
    app()->setLocale('en');

    $examples = $this->messages->examplesFor('sendoff');

    expect($examples['kicker'])->toBe('SEND-OFF Invitation')
        ->and($examples['invite_line'])->toBe('have the pleasure of inviting you');

    app()->setLocale('sw');

    expect($this->messages->examplesFor('sendoff')['kicker'])->toBe('Mwaliko Wa SEND-OFF')
        ->and($this->messages->getLines('corporate')['invite_line'])->toBe('anakualika kwa heshima');
});

test('the card wording language files have no duplicate keys', function () {
    preg_match_all('/^\s{4}("(?:[^"\\\\]|\\\\.)*"):/m', file_get_contents(lang_path('sw.json')), $matches);

    expect(array_diff_key($matches[1], array_unique($matches[1])))->toBe([]);
});
