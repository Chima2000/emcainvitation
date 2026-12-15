<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Draft guest soft cap (full hosts)
    |--------------------------------------------------------------------------
    |
    | Leads still use Event::TrialGuestLimit. Package guest_limit is enforced
    | when sending invitations and when purchasing/upgrading a package.
    |
    */

    'draft_guest_cap' => (int) env('EVENTS_DRAFT_GUEST_CAP', 500),

    'token_length' => 40,

    'retention_days' => (int) env('EVENTS_GUEST_RETENTION_DAYS', 90),

    'cover_max_kilobytes' => (int) env('EVENTS_COVER_MAX_KB', 5120),

    'default_timezone' => env('EVENTS_DEFAULT_TIMEZONE', 'Africa/Dar_es_Salaam'),

    'public_rate_limits' => [
        'rsvp_per_minute' => (int) env('EVENTS_RSVP_RATE_PER_MINUTE', 20),
        'register_per_minute' => (int) env('EVENTS_REGISTER_RATE_PER_MINUTE', 20),
        'webhook_per_minute' => (int) env('EVENTS_WEBHOOK_RATE_PER_MINUTE', 60),
        'gala_upload_per_minute' => (int) env('EVENTS_GALA_UPLOAD_RATE_PER_MINUTE', 10),
        'guestbook_per_minute' => (int) env('EVENTS_GUESTBOOK_RATE_PER_MINUTE', 10),
    ],

    'gala_max_kilobytes' => (int) env('EVENTS_GALA_MAX_KB', 4096),

    'gala_max_photos_per_guest' => (int) env('EVENTS_GALA_MAX_PER_GUEST', 5),

    'gala_max_photos_per_event' => (int) env('EVENTS_GALA_MAX_PER_EVENT', 200),

    'guestbook_max_wishes_per_guest' => (int) env('EVENTS_GUESTBOOK_MAX_PER_GUEST', 3),

    'guestbook_max_wishes_per_event' => (int) env('EVENTS_GUESTBOOK_MAX_PER_EVENT', 500),

    'gift_registry_max_items' => (int) env('EVENTS_GIFT_REGISTRY_MAX_ITEMS', 50),

];
