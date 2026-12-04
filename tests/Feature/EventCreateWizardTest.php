<?php

use App\Models\User;

test('the create event modal is a multi-step wizard', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->get(route('events.index', ['new' => 1]))
        ->assertOk()
        ->assertSee('data-multistep', false)
        ->assertSee('data-step-panel="1"', false)
        ->assertSee('data-step-panel="5"', false)
        ->assertSee('data-event-draft', false)
        ->assertSee('name="intent"', false)
        ->assertSee('value="submit"', false)
        ->assertSee('enabled_modules', false)
        ->assertDontSee('name="status"', false);
});
