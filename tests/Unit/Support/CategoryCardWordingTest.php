<?php

use App\Models\EventCategory;
use App\Support\CategoryCardWording;
use Illuminate\Support\Collection;
use Tests\TestCase;

uses(TestCase::class);

test('weddings and contribution meetings use different invitation wording', function () {
    $wedding = CategoryCardWording::for('wedding');
    $contribution = CategoryCardWording::for('contribution');
    $funeral = CategoryCardWording::for('funeral');

    expect($wedding['invite_line'])->not->toBe($contribution['invite_line'])
        ->and($wedding['message'])->not->toBe($contribution['message'])
        ->and($funeral['kicker'])->toBe(__('Tangazo la Mazishi'))
        ->and($contribution['guest_title_line'])->toBe(__('Mr&Mrs / Mr / Mwl. / Dr. / Prof. / Mh. / Miss'))
        ->and($wedding['closing_line'])->toContain('harusi');
});

test('related categories share a wording family', function () {
    expect(CategoryCardWording::familyFor('bridal_shower'))->toBe('sendoff')
        ->and(CategoryCardWording::familyFor('sweet_sixteen'))->toBe('birthday')
        ->and(CategoryCardWording::familyFor('awards'))->toBe('corporate')
        ->and(CategoryCardWording::familyFor('unknown_slug'))->toBe('celebration');
});

test('map for categories keys each slug to translated wording', function () {
    $categories = Collection::make([
        new EventCategory(['slug' => 'birthday', 'name' => 'Birthday']),
        new EventCategory(['slug' => 'corporate', 'name' => 'Corporate']),
    ]);

    $map = CategoryCardWording::mapFor($categories);

    expect($map)->toHaveKeys(['birthday', 'corporate'])
        ->and($map['birthday']['kicker'])->toBe(__('Mwaliko wa Siku ya Kuzaliwa'))
        ->and($map['corporate']['invite_line'])->toBe(__('Management of … cordially invites you'));
});
