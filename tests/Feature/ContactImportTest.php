<?php

use App\Models\Contact;
use App\Models\User;
use Illuminate\Http\UploadedFile;

test('a host can download the contact import template', function () {
    $host = User::factory()->create();

    $download = $this->actingAs($host)
        ->get(route('contacts.template'));

    $download->assertOk();
    expect($download->streamedContent())->toContain('name,phone,email,gender,notes')
        ->and($download->streamedContent())->toContain('Asha Mushi');
});

test('a host can import contacts from a csv and skip repeated rows', function () {
    $host = User::factory()->create();
    $host->contacts()->create([
        'name' => 'Existing Guest',
        'phone' => '0700111222',
        'email' => 'existing@example.com',
    ]);

    $this->actingAs($host)
        ->post(route('contacts.import'), [
            'file' => UploadedFile::fake()->createWithContent(
                'contacts.csv',
                "name,phone,email,gender,notes\nAsha Mushi,0712345678,asha@example.com,female,Family\nNeema Lyimo,0722000000,neema@example.com,female,\nAsha Mushi,0712345678,other@example.com,female,Again\nExisting Guest,0700111222,updated@example.com,female,Updated note\n",
            ),
        ])
        ->assertRedirect(route('contacts.index'))
        ->assertSessionHas('status', trans_choice('Imported :count contact.|Imported :count contacts.', 3, ['count' => 3]).' '.__(':count repeated rows were left out.', ['count' => 1]));

    expect($host->contacts()->count())->toBe(3)
        ->and($host->contacts()->where('phone', '0712345678')->value('email'))->toBe('asha@example.com')
        ->and($host->contacts()->where('phone', '0700111222')->value('notes'))->toBe('Updated note')
        ->and($host->contacts()->where('phone', '0700111222')->value('email'))->toBe('updated@example.com');
});

test('an empty contact import is rejected', function () {
    $host = User::factory()->create();

    $this->actingAs($host)
        ->post(route('contacts.import'), [
            'file' => UploadedFile::fake()->createWithContent('empty.csv', "name,phone\n"),
        ])
        ->assertRedirect()
        ->assertSessionHasErrors('file');

    expect(Contact::query()->count())->toBe(0);
});

test('guests must sign in to import contacts', function () {
    $this->post(route('contacts.import'), [
        'file' => UploadedFile::fake()->createWithContent('contacts.csv', "name,phone\nAsha,0712345678\n"),
    ])->assertRedirect(route('login'));
});
