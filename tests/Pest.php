<?php

use App\Models\Event;
use App\Models\InvitationTemplate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => Http::preventStrayRequests())
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function invitationDesignForm(Event $event, ?InvitationTemplate $template = null, array $overrides = []): array
{
    $template ??= $event->template;
    $design = $template?->design() ?? InvitationTemplate::defaultDesign();

    return [
        'title' => $event->title,
        'type' => $event->type->slug,
        'host_name' => $event->host_name,
        'host_name_is_organization' => $event->host_name_is_organization ? '1' : '0',
        'partner_name' => $event->partner_name,
        'kicker' => $event->kicker ?? '',
        'venue' => $event->venue,
        'event_date' => $event->event_date->timezone(config('app.timezone'))->format('Y-m-d\TH:i'),
        'status' => $event->status->value,
        'invitation_template_id' => $template?->id,
        'paper' => $design['paper'],
        'ink' => $design['ink'],
        'accent' => $design['accent'],
        'font' => $design['font']->value,
        'layout' => $design['layout']->value,
        'headline' => $event->headline ?? '',
        'message' => $event->message ?? '',
        'dress_code' => $event->dress_code ?? '',
        ...$overrides,
    ];
}

/**
 * Point the SMS gateway at a fake endpoint that accepts every message.
 */
function fakeSmsGateway(int $status = 200): void
{
    config([
        'services.sms.base_url' => 'https://sms.test/send',
        'services.sms.username' => 'emca',
        'services.sms.password' => 'secret',
        'services.sms.from' => 'JUMUIKA',
    ]);

    Http::fake(['sms.test/*' => Http::response('OK', $status)]);
}

/**
 * @return array{to: string, text: string, from: string}
 */
function lastSentSms(): array
{
    $request = Http::recorded()->last()[0];
    parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

    return ['to' => $query['to'], 'text' => $query['text'], 'from' => $query['from']];
}

function lastSentSmsCode(): string
{
    preg_match('/\b(\d{6})\b/', lastSentSms()['text'], $matches);

    return $matches[1];
}

/**
 * Complete the door-staff SMS OTP challenge for the current test session.
 */
function unlockDoorStaff(string $token): void
{
    fakeSmsGateway();

    test()->post(route('doors.otp.send', $token))->assertRedirect(route('doors.show', $token));
    test()->post(route('doors.otp.verify', $token), [
        'code' => lastSentSmsCode(),
    ])->assertRedirect(route('doors.show', $token));
}
