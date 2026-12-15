<?php

use App\Models\Event;
use App\Models\User;

test('a host can update RSVP and visibility settings', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'timezone' => 'Africa/Dar_es_Salaam',
        'allow_plus_ones' => true,
        'max_plus_ones' => 2,
        'is_public' => false,
        'meal_preferences_enabled' => false,
    ]);

    $this->actingAs($host)
        ->get(route('events.settings', $event))
        ->assertOk()
        ->assertSee(__('RSVP and visibility'))
        ->assertSee(__('Danger zone'))
        ->assertSee(__('Save settings'))
        ->assertDontSee('<h2 class="h5 mb-3">'.e(__('Settings')).'</h2>', false);

    $this->actingAs($host)
        ->put(route('events.settings.update', $event), [
            'timezone' => 'Africa/Nairobi',
            'rsvp_deadline' => now()->addWeek()->format('Y-m-d\TH:i'),
            'allow_plus_ones' => '0',
            'max_plus_ones' => '',
            'max_attendance' => 120,
            'meal_preferences_enabled' => '1',
            'is_public' => '1',
        ])
        ->assertRedirect(route('events.settings', $event))
        ->assertSessionHas('status', __('Settings saved.'));

    $event->refresh();

    expect($event->timezone)->toBe('Africa/Nairobi')
        ->and($event->allow_plus_ones)->toBeFalse()
        ->and($event->max_plus_ones)->toBeNull()
        ->and($event->max_attendance)->toBe(120)
        ->and($event->meal_preferences_enabled)->toBeTrue()
        ->and($event->is_public)->toBeTrue()
        ->and($event->rsvp_deadline)->not->toBeNull();
});

test('another host cannot update settings', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $this->actingAs($other)
        ->put(route('events.settings.update', $event), [
            'timezone' => 'UTC',
            'allow_plus_ones' => '1',
            'meal_preferences_enabled' => '0',
            'is_public' => '0',
        ])
        ->assertNotFound();
});
