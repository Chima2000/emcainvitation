<?php

use App\Models\User;

test('the create event modal is a multi-step wizard', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee('data-multistep', false)
        ->assertSee('data-step-panel="1"', false)
        ->assertSee('data-step-panel="4"', false)
        ->assertDontSee('data-step-panel="5"', false)
        ->assertDontSee('data-draft-guests', false)
        ->assertDontSee('data-event-draft', false)
        ->assertSee('name="intent"', false)
        ->assertSee('value="submit"', false)
        ->assertSee('enabled_modules', false)
        ->assertDontSee('name="status"', false)
        ->assertSee(__('1. Event info'), false)
        ->assertSee(__('2. Template'), false)
        ->assertSee(__('3. RSVP'), false)
        ->assertSee(__('4. Submit'), false)
        ->assertDontSee(__('3. Guests'), false)
        ->assertDontSee(__('5. Preview'), false);
});
