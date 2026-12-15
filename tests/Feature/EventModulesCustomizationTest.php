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
            'seating' => false,
            'guest_gala' => false,
            'guestbook' => false,
            'gift_registry' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('Lean gathering')
        ->assertSee(__('Open guests'))
        ->assertSee(__('Open messages'))
        ->assertDontSee('id="pledges"', false)
        ->assertDontSee('id="budget"', false)
        ->assertDontSee('id="committees"', false)
        ->assertDontSee('id="check-in"', false)
        ->assertDontSee(route('events.door', $event), false)
        ->assertDontSee(route('events.committees.index', $event), false)
        ->assertDontSee(route('events.pledges.index', $event), false)
        ->assertDontSee(route('events.budget.index', $event), false)
        ->assertDontSee(__('Open seating'))
        ->assertDontSee(__('Open Guest Gala'))
        ->assertDontSee(__('Open guestbook'))
        ->assertDontSee(__('Open gift registry'));

    $this->actingAs($host)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertSee(__('Guest signup link'));
});
