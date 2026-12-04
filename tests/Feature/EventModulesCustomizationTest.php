<?php

use App\Models\Event;
use App\Models\User;

test('disabled modules are hidden on the event workspace', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'title' => 'Lean gathering',
        'enabled_modules' => [
            'check_in' => false,
            'committees' => false,
            'messages' => true,
            'pledges' => false,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('Lean gathering')
        ->assertSee(__('Guest signup link'))
        ->assertSee(__('Messages'))
        ->assertDontSee('id="pledges"', false)
        ->assertDontSee('id="budget"', false)
        ->assertDontSee('id="committees"', false)
        ->assertDontSee('id="check-in"', false);
});
