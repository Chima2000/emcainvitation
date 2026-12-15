<?php

use App\Models\EventCategory;
use App\Support\CategoryCardWording;

test('active category options no longer offer muslim wedding separately', function () {
    expect(EventCategory::options()->pluck('slug')->all())->not->toContain('muslim_wedding')
        ->and(EventCategory::options()->pluck('slug')->all())->toContain('wedding')
        ->and(CategoryCardWording::familyFor('muslim_wedding'))->toBe('wedding')
        ->and(CategoryCardWording::familyFor('wedding'))->toBe('wedding');
});
