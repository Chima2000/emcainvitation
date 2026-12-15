<?php

/**
 * Example wording per event category.
 *
 * The host writes every card line themselves; these texts are only shown as faded
 * examples (input placeholders and the live preview) so each event type guides the
 * host with wording that fits it. Category overrides win over the parent menu_group.
 * Placeholders ({celebrant_names}, {family_one}, {family_two}, {host_name}, {event_name})
 * are replaced with sample values from `samples`, never with the host's data.
 *
 * Keys: hosts_line = "who is inviting", then the card lines in card order.
 */
$titles = 'Ms / Mr & Mrs / Teacher / Dr / Rev';
$contacts = 'Contacts:';
$formalTitles = 'Hon / Prof / Dr / Eng / Mr & Mrs';

$family = function (
    string $kicker,
    string $message,
    string $closing,
    ?string $guestTitles = null,
    string $invite = 'have the pleasure of inviting you',
    string $hosts = 'The family of {family_one}',
) use ($titles, $contacts): array {
    return [
        'hosts_line' => $hosts,
        'kicker' => $kicker,
        'invite_line' => $invite,
        'guest_title_line' => $guestTitles ?? $titles,
        'message' => $message,
        'headline' => '{celebrant_names}',
        'closing_line' => $closing,
        'contact_line' => $contacts,
    ];
};

$hosted = function (
    string $kicker,
    string $message,
    string $closing,
    string $invite = 'have the pleasure of inviting you',
    ?string $guestTitles = null,
    ?string $contact = null,
) use ($titles, $contacts): array {
    return [
        'hosts_line' => '{host_name}',
        'kicker' => $kicker,
        'invite_line' => $invite,
        'guest_title_line' => $guestTitles ?? $titles,
        'message' => $message,
        'headline' => '',
        'closing_line' => $closing,
        'contact_line' => $contact ?? $contacts,
    ];
};

return [
    'line_keys' => [
        'kicker',
        'invite_line',
        'guest_title_line',
        'message',
        'headline',
        'closing_line',
        'contact_line',
    ],

    'groups' => [
        'weddings' => [
            'hosts_line' => 'The families of {family_one} and {family_two}',
            'kicker' => 'Invitation',
            'invite_line' => 'have the pleasure of inviting you',
            'guest_title_line' => $titles,
            'message' => 'With great joy, we invite you to join {event_name}. Your presence will bring us honour and joy.',
            'headline' => '{celebrant_names}',
            'closing_line' => 'Your presence is what makes this celebration a success.',
            'contact_line' => $contacts,
        ],
        'faith' => [
            'hosts_line' => 'The family of {family_one}',
            'kicker' => 'Invitation',
            'invite_line' => 'respectfully invite you',
            'guest_title_line' => $titles,
            'message' => 'With respect and gratitude, we invite you to join {event_name}. Let us share this special occasion together.',
            'headline' => '{celebrant_names}',
            'closing_line' => 'You are welcome.',
            'contact_line' => $contacts,
        ],
        'festivals' => [
            'hosts_line' => '{host_name}',
            'kicker' => 'Invitation',
            'invite_line' => 'have the pleasure of inviting you',
            'guest_title_line' => $titles,
            'message' => 'Come and celebrate {event_name} with us. We hope you will be part of this joy.',
            'headline' => '',
            'closing_line' => 'You are most welcome.',
            'contact_line' => $contacts,
        ],
        'gatherings' => [
            'hosts_line' => '{host_name}',
            'kicker' => 'Invitation',
            'invite_line' => 'have the pleasure of inviting you',
            'guest_title_line' => $titles,
            'message' => 'We are delighted to invite you to {event_name}. Come and enjoy a good time together.',
            'headline' => '',
            'closing_line' => 'You are welcome.',
            'contact_line' => $contacts,
        ],
        'work' => [
            'hosts_line' => '{host_name}',
            'kicker' => 'Invitation',
            'invite_line' => 'cordially invites you',
            'guest_title_line' => 'Hon / Prof / Dr / Eng / Mr & Mrs',
            'message' => 'We are pleased to invite you to join {event_name}. Your presence will contribute to the success of this event.',
            'headline' => '',
            'closing_line' => 'Your presence will honour the occasion.',
            'contact_line' => 'RSVP:',
        ],
        'other' => [
            'hosts_line' => '{host_name}',
            'kicker' => 'Invitation',
            'invite_line' => 'have the pleasure of inviting you',
            'guest_title_line' => $titles,
            'message' => 'We invite you to join {event_name}. We look forward to seeing you on this special day.',
            'headline' => '',
            'closing_line' => 'You are welcome.',
            'contact_line' => $contacts,
        ],
    ],

    'categories' => [
        'wedding' => $family('WEDDING Invitation', 'to the wedding of {celebrant_names}', 'Your presence is what makes this wedding a success.', null, 'have the pleasure of inviting you', 'The families of {family_one} and {family_two}'),
        'sendoff' => $family('SEND-OFF Invitation', 'to the Send Off celebration for their beloved daughter', 'Your presence will complete this celebration.', null, 'have the pleasure of inviting you', 'The families of {family_one} and {family_two}'),
        'kitchen_party' => $family('KITCHEN PARTY Invitation', 'to the kitchen party of {celebrant_names}', 'Your presence will make the day complete.', 'Miss / Mrs / Ms / Mr'),
        'bridal_shower' => $family('BRIDAL SHOWER Invitation', 'to the bridal shower of {celebrant_names}', 'Your presence will complete this joy.', 'Miss / Mrs / Ms / Mr'),
        'bridesmaid' => $family('BRIDAL PARTY Invitation', 'to invite you to be one of the bridesmaids of {celebrant_names}', 'Thank you for standing with us.'),
        'groomsman' => $family('GROOMSMAN Invitation', 'to invite you to be one of the groomsmen of {celebrant_names}', 'Thank you for standing with us.'),
        'rehearsal_dinner' => $family('REHEARSAL DINNER Invitation', 'to the rehearsal dinner of {celebrant_names}', 'Come, let us prepare together.', null, 'have the pleasure of inviting you', 'The families of {family_one} and {family_two}'),
        'anniversary' => $family('ANNIVERSARY Invitation', 'to the anniversary of {celebrant_names}', 'Your presence will complete our joy.'),
        'save_the_date' => $family('SAVE THE DATE', 'please save the date for the celebration of {celebrant_names}', 'A formal invitation will follow.'),
        'birthday' => $family('BIRTHDAY Invitation', 'to the birthday celebration of {celebrant_names}', 'Your presence is the greatest gift.'),
        'sweet_sixteen' => $family('SWEET SIXTEEN Invitation', 'to the 16th birthday celebration of {celebrant_names}', 'Your presence is the greatest gift.'),
        'quinceanera' => $family('QUINCEANERA Invitation', 'to the 15th birthday celebration of {celebrant_names}', 'Your presence is the greatest gift.'),
        'graduation' => $family('GRADUATION Invitation', 'to the graduation of {celebrant_names}', 'Come, let us celebrate together.'),
        'baby_shower' => $family('BABY SHOWER Invitation', 'to the baby shower of {celebrant_names}', 'Your presence is a blessing to us.', 'Miss / Mrs / Ms / Mr'),
        'gender_reveal' => $family('GENDER REVEAL Invitation', 'to the gender reveal of the baby of {celebrant_names}', 'Your presence is a blessing to us.', 'Miss / Mrs / Ms / Mr'),

        'church' => $family('SERVICE Invitation', 'to the service of {event_name}', 'Come, let us worship together.'),
        'baptism' => $family('BAPTISM Invitation', 'to the baptism of {celebrant_names}', 'Come, let us share together.'),
        'first_communion' => $family('FIRST COMMUNION Invitation', 'to the first communion of {celebrant_names}', 'Come, let us share together.'),
        'ramadan' => $family('IFTAR Invitation', 'to the iftar of {event_name}', 'May the blessings of Ramadan be with you.'),
        'eid' => $family('EID Invitation', 'to the Eid celebration of {event_name}', 'Eid Mubarak.'),
        'funeral' => $family('Funeral Announcement', 'to the funeral service of {celebrant_names}', 'May God comfort you.', null, 'respectfully invites you'),
        'celebration_of_life' => $family('Celebration of Life', 'to the celebration of the life of {celebrant_names}', 'May God comfort you.', null, 'respectfully invites you'),

        'holiday' => $hosted('HOLIDAY Invitation', 'come and celebrate {event_name} with us', 'You are most welcome.'),
        'christmas' => $hosted('CHRISTMAS Invitation', 'come and celebrate Christmas with us', 'Merry Christmas.'),
        'thanksgiving' => $hosted('THANKSGIVING Invitation', 'come and share the thanksgiving of {event_name}', 'You are welcome.'),
        'easter' => $hosted('EASTER Invitation', 'come and celebrate Easter with us', 'Happy Easter.'),
        'valentines' => $family('VALENTINE’S Invitation', 'to the celebration of {celebrant_names}', 'Come and celebrate together.'),
        'halloween' => $hosted('HALLOWEEN Invitation', 'come and celebrate {event_name} with us', 'You are welcome.'),

        'gala_dinner' => $hosted('GALA DINNER Invitation', 'to the dinner of {event_name}', 'Welcome to the table.', 'have the pleasure of inviting you', $formalTitles),
        'banquet' => $hosted('BANQUET Invitation', 'to the dinner of {event_name}', 'Welcome to the table.', 'have the pleasure of inviting you', $formalTitles),
        'brunch' => $hosted('BRUNCH Invitation', 'to the brunch of {event_name}', 'You are welcome.'),
        'breakfast' => $hosted('BREAKFAST Invitation', 'to the breakfast of {event_name}', 'You are welcome.'),
        'luncheon' => $hosted('LUNCHEON Invitation', 'to the luncheon of {event_name}', 'You are welcome.'),
        'cookout' => $hosted('COOKOUT Invitation', 'to the cookout of {event_name}', 'You are welcome.'),
        'picnic' => $hosted('PICNIC Invitation', 'to the picnic of {event_name}', 'You are welcome.'),
        'wine_tasting' => $hosted('WINE TASTING Invitation', 'to the wine tasting of {event_name}', 'You are welcome.'),
        'housewarming' => $family('HOUSEWARMING Invitation', 'to the housewarming of {celebrant_names}', 'Your presence will bless this home.'),
        'open_house' => $hosted('OPEN HOUSE Invitation', 'to the open house of {event_name}', 'You are welcome.'),
        'get_together' => $hosted('GET-TOGETHER Invitation', 'to the get-together of {event_name}', 'You are welcome.'),
        'movie_night' => $hosted('MOVIE NIGHT Invitation', 'to the movie night of {event_name}', 'You are welcome.'),
        'sleepover' => $family('SLEEPOVER Invitation', 'to the sleepover of {celebrant_names}', 'You are welcome.'),
        'sports' => $hosted('SPORTS Invitation', 'to the sports event of {event_name}', 'You are welcome.'),
        'football' => $hosted('FOOTBALL Invitation', 'to the match of {event_name}', 'You are welcome.'),
        'exhibition' => $hosted('EXHIBITION Invitation', 'to the exhibition of {event_name}', 'You are welcome.', 'cordially invites you', $formalTitles),
        'safari' => $hosted('TRIP Invitation', 'to the trip of {event_name}', 'You are welcome.'),
        'travel' => $hosted('TRIP Invitation', 'to the trip of {event_name}', 'You are welcome.'),

        'contribution' => $family('CONTRIBUTION MEETING Invitation', 'to the contribution meeting of {event_name}', 'Your presence is important to the success of this meeting.', 'Mr & Mrs / Mr / Teacher / Dr. / Prof. / Hon. / Miss'),
        'corporate' => $hosted('Invitation', 'We are pleased to invite you to join {event_name}. Your presence will contribute to the success of this event.', 'Your presence will honour the occasion.', 'cordially invites you', $formalTitles, 'RSVP:'),
        'awards' => $hosted('Invitation', 'We invite you to {event_name}. Come and celebrate success together.', 'Your presence will honour the occasion.', 'cordially invites you', $formalTitles, 'RSVP:'),
        'black_tie' => $hosted('Invitation', 'We invite you to {event_name}', 'Black tie.', 'cordially invites you', $formalTitles, 'RSVP:'),
        'masquerade' => $hosted('MASQUERADE Invitation', 'to the masquerade of {event_name}', 'You are welcome.'),
    ],

    /*
     * Sample values that fill the placeholders above (shown faded, never saved).
     * Names are not translated; the generic labels are English keys.
     */
    'samples' => [
        'celebrant' => [
            'default' => '…',
            'couple' => ['wedding', 'rehearsal_dinner', 'anniversary', 'save_the_date', 'valentines'],
            'couple_name' => 'Asha & Juma',
            'person' => [
                'sendoff', 'kitchen_party', 'bridal_shower', 'bridesmaid', 'groomsman', 'birthday', 'sweet_sixteen',
                'quinceanera', 'graduation', 'baby_shower', 'gender_reveal', 'baptism', 'first_communion', 'sleepover',
            ],
            'person_name' => 'Neema',
            'memorial' => ['funeral', 'celebration_of_life'],
            'memorial_name' => 'Mzee Joseph Mollel',
            'household' => ['housewarming'],
            'household_name' => 'Mr & Mrs Mollel',
        ],
        'family_one' => 'Mr & Mrs Mollel',
        'family_two' => 'Mr & Mrs Mwakyusa',
        'host_name' => 'Name of the host or organisation',
        'event_name' => '…',
    ],
];
