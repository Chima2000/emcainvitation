<?php

use App\Models\Event;
use App\Models\Guest;
use App\Models\User;
use App\Support\CsvSafe;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('door messages and settings live on their own workspace pages', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => [
            'check_in' => true,
            'messages' => true,
            'committees' => false,
            'pledges' => false,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee(__('Open door'))
        ->assertSee(__('Open messages'))
        ->assertSee(__('Open settings'))
        ->assertDontSee('data-door-card', false)
        ->assertDontSee('name="purpose"', false);

    $this->actingAs($host)->get(route('events.door', $event))->assertOk()->assertSee('data-door-card', false);
    $this->actingAs($host)->get(route('events.messages.index', $event))->assertOk()->assertSee('name="purpose"', false);
    $this->actingAs($host)->get(route('events.settings', $event))->assertOk()->assertSee(__('Cancel event'));

    $this->actingAs($other)->get(route('events.door', $event))->assertNotFound();
    $this->actingAs($other)->get(route('events.messages.index', $event))->assertNotFound();
    $this->actingAs($other)->get(route('events.settings', $event))->assertNotFound();
});

test('workspace module pages show a back to overview button', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => [
            'check_in' => true,
            'messages' => true,
            'committees' => true,
            'pledges' => true,
            'budget' => true,
            'seating' => true,
            'tasks' => true,
            'vendors' => true,
        ],
    ]);

    foreach ([
        'events.guests.index',
        'events.door',
        'events.messages.index',
        'events.settings',
        'events.analytics',
        'events.committees.index',
        'events.billing',
        'events.pledges.index',
        'events.budget.index',
        'events.tasks.index',
        'events.vendors.index',
        'events.design.edit',
    ] as $routeName) {
        $this->actingAs($host)
            ->get(route($routeName, $event))
            ->assertOk()
            ->assertSee(__('Back to overview'))
            ->assertSee('fi-rr-arrow-small-left', false)
            ->assertSee(route('events.show', $event), false);
    }
});

test('event overview is a hub without records or module forms', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => [
            'check_in' => true,
            'messages' => true,
            'committees' => true,
            'pledges' => true,
            'budget' => true,
            'seating' => true,
            'tasks' => true,
            'vendors' => true,
        ],
    ]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee('id="overview"', false)
        ->assertSee(__('Open guests'))
        ->assertSee(__('Open analytics'))
        ->assertSee(__('Open package'))
        ->assertSee(__('Open pledges'))
        ->assertSee(__('Open budget'))
        ->assertSee(__('Open tasks'))
        ->assertSee(__('Open vendors'))
        ->assertDontSee('id="records"', false)
        ->assertDontSee('id="pledges"', false)
        ->assertDontSee('id="billing"', false)
        ->assertDontSee('data-emca-event-link="records"', false)
        ->assertDontSee('data-copy-registration-url', false)
        ->assertDontSee(__('Guest signup link'))
        ->assertDontSee(__('Export RSVP CSV'));
});

test('pledges budget tasks and vendors live on their own workspace pages', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => [
            'check_in' => false,
            'messages' => false,
            'committees' => false,
            'pledges' => true,
            'budget' => true,
            'tasks' => true,
            'vendors' => true,
        ],
    ]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee(__('Open pledges'))
        ->assertSee(__('Open budget'))
        ->assertSee(__('Open tasks'))
        ->assertSee(__('Open vendors'))
        ->assertDontSee('id="pledges"', false)
        ->assertDontSee('id="budget"', false)
        ->assertDontSee('id="tasks"', false)
        ->assertDontSee('id="vendors"', false);

    $this->actingAs($host)->get(route('events.pledges.index', $event))->assertOk()->assertSee('id="pledges"', false);
    $this->actingAs($host)->get(route('events.budget.index', $event))->assertOk()->assertSee('id="budget"', false);
    $this->actingAs($host)->get(route('events.tasks.index', $event))->assertOk()->assertSee('id="tasks"', false);
    $this->actingAs($host)->get(route('events.vendors.index', $event))->assertOk()->assertSee('id="vendors"', false);

    $this->actingAs($other)->get(route('events.pledges.index', $event))->assertNotFound();
    $this->actingAs($other)->get(route('events.budget.index', $event))->assertNotFound();
    $this->actingAs($other)->get(route('events.tasks.index', $event))->assertNotFound();
    $this->actingAs($other)->get(route('events.vendors.index', $event))->assertNotFound();
});

test('analytics committees and billing live on their own workspace pages', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create([
        'enabled_modules' => [
            'check_in' => false,
            'messages' => false,
            'committees' => true,
            'pledges' => false,
            'budget' => false,
            'tasks' => false,
            'vendors' => false,
        ],
    ]);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee(__('Open analytics'))
        ->assertSee(__('Open committees'))
        ->assertSee(__('Open package'))
        ->assertDontSee('id="analytics"', false)
        ->assertDontSee('id="committees"', false)
        ->assertDontSee('id="billing"', false);

    $this->actingAs($host)->get(route('events.analytics', $event))->assertOk()->assertSee('id="analytics"', false);
    $this->actingAs($host)->get(route('events.committees.index', $event))->assertOk()->assertSee('id="committees"', false);
    $this->actingAs($host)->get(route('events.billing', $event))->assertOk()->assertSee('id="billing"', false);

    $this->actingAs($other)->get(route('events.analytics', $event))->assertNotFound();
    $this->actingAs($other)->get(route('events.committees.index', $event))->assertNotFound();
    $this->actingAs($other)->get(route('events.billing', $event))->assertNotFound();
});

test('guests live on their own workspace page and another host cannot open it', function () {
    $host = User::factory()->create();
    $other = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    Guest::factory()->for($event)->create(['name' => 'Asha on list']);

    $this->actingAs($host)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertSee(route('events.guests.index', $event), false)
        ->assertSee(__('Open guests'))
        ->assertDontSee('name="party_size"', false);

    $this->actingAs($host)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertSee('Asha on list')
        ->assertSee(__('Add a guest'))
        ->assertSee(__('Import a CSV'))
        ->assertSee(__('Add guest'))
        ->assertSee(__('Import CSV'))
        ->assertDontSee(__('Show guests'));

    $this->actingAs($other)
        ->get(route('events.guests.index', $event))
        ->assertNotFound();
});

test('vip filter shows only vip guests on the guests page', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    Guest::factory()->for($event)->create(['name' => 'VIP Neema', 'is_vip' => true]);
    Guest::factory()->for($event)->create(['name' => 'Regular Juma', 'is_vip' => false]);

    $this->actingAs($host)
        ->get(route('events.guests.index', ['event' => $event, 'vip' => 1]))
        ->assertOk()
        ->assertSee('id="vip-filter"', false)
        ->assertDontSee(__('Show guests'))
        ->assertViewHas('vipOnly', true)
        ->assertViewHas('guests', function ($guests): bool {
            return $guests->count() === 1
                && $guests->first()?->name === 'VIP Neema';
        });
});

test('import runs through the queue job, accepts vip, and reports bad rows', function () {
    Storage::fake('local');
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();

    $csv = implode("\n", [
        'name,phone,email,gender,party_size,notes,table_name,is_vip',
        'Asha Mushi,0712000001,asha@example.com,female,1,Family,A1,yes',
        ',0712000002,bad@example.com,female,1,,,',
        'Bad Gender,0712000003,badg@example.com,alien,1,,,',
    ]);

    $this->actingAs($host)
        ->post(route('events.guests.import', $event), [
            'file' => UploadedFile::fake()->createWithContent('guests.csv', $csv),
        ])
        ->assertRedirect(route('events.guests.index', ['event' => $event, 'modal' => 'import']))
        ->assertSessionHas('status')
        ->assertSessionHas('import_errors');

    expect($event->guests()->count())->toBe(1)
        ->and($event->guests()->sole()->is_vip)->toBeTrue()
        ->and($event->guests()->sole()->name)->toBe('Asha Mushi');
});

test('csv export prefixes formula-like guest names', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->create();
    Guest::factory()->for($event)->create([
        'name' => '=CMD|\'/C calc\'!A0',
        'phone' => '+255712000000',
        'email' => 'safe@example.com',
        'is_vip' => false,
    ]);

    $response = $this->actingAs($host)
        ->get(route('events.rsvp.export', $event))
        ->assertOk();

    $csv = $response->streamedContent();

    expect($csv)->toContain("'=CMD|'")
        ->and($csv)->not->toMatch('/\n=CMD/')
        ->and(CsvSafe::cell('=SUM(A1)'))->toBe("'=SUM(A1)")
        ->and(CsvSafe::cell('Neema'))->toBe('Neema');
});

test('host can regenerate a guest invitation token', function () {
    $host = User::factory()->create();
    $event = Event::factory()->for($host)->published()->create();
    $guest = Guest::factory()->for($event)->create([
        'token' => str_repeat('a', 40),
        'opened_at' => now()->subDay(),
    ]);
    $oldToken = $guest->token;

    $this->actingAs($host)
        ->get(route('events.guests.index', $event))
        ->assertOk()
        ->assertSee(__('Renew invitation link'))
        ->assertSee('data-emca-confirm="'.e(__('Renew this invitation link? The old link will stop working.')).'"', false);

    $this->actingAs($host)
        ->post(route('events.guests.regenerate-token', [$event, $guest]))
        ->assertRedirect(route('events.guests.index', $event));

    $guest->refresh();

    expect($guest->token)->not->toBe($oldToken)
        ->and(strlen($guest->token))->toBe(40)
        ->and($guest->opened_at)->toBeNull();

    $this->get(route('invitations.show', $oldToken))->assertNotFound();
    $this->get(route('invitations.show', $guest->token))->assertOk();
});

test('another host cannot regenerate a guest token', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $event = Event::factory()->for($owner)->create();
    $guest = Guest::factory()->for($event)->create(['token' => str_repeat('b', 40)]);

    $this->actingAs($intruder)
        ->post(route('events.guests.regenerate-token', [$event, $guest]))
        ->assertNotFound();

    expect($guest->fresh()->token)->toBe(str_repeat('b', 40));
});
