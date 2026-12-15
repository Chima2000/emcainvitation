<?php

return [

    'event_types' => [
        'wedding' => 'Harusi',
        'muslim_wedding' => 'Harusi za kiislamu',
        'sendoff' => 'Sendofu',
        'kitchen_party' => 'Sherehe ya jikoni',
        'birthday' => 'Siku za kuzaliwa',
        'gala_dinner' => 'Karamu',
        'anniversary' => 'Maadhimisho',
        'save_the_date' => 'Weka tarehe',
        'contribution' => 'Michango na mikutano',
        'corporate' => 'Kampuni',
        'other' => 'Nyingine',
    ],

    'event_statuses' => [
        'draft' => 'Rasimu',
        'pending_payment' => 'Inasubiri malipo',
        'pending_review' => 'Inasubiri ukaguzi (ya zamani)',
        'published' => 'Imechapishwa',
        'completed' => 'Imekamilika',
        'cancelled' => 'Imefutwa',
        'archived' => 'Imehifadhiwa',
    ],

    'payment_statuses' => [
        'unpaid' => 'Haijalipwa',
        'pending' => 'Malipo yanasubiri',
        'paid' => 'Imelipwa',
        'failed' => 'Malipo yameshindikana',
        'refunded' => 'Imerejeshwa',
    ],

    'payment_intent_statuses' => [
        'pending' => 'Inasubiri',
        'processing' => 'Inachakatwa',
        'paid' => 'Imelipwa',
        'failed' => 'Imeshindikana',
        'cancelled' => 'Imefutwa',
    ],

    'payment_intent_purposes' => [
        'wallet_top_up' => 'Kuongeza salio',
        'package_purchase' => 'Kununua kifurushi',
    ],

    'genders' => [
        'female' => 'Mwanamke',
        'male' => 'Mwanaume',
        'other' => 'Nyingine',
        'prefer_not_to_say' => 'Sitaki kusema',
    ],

    'rsvp' => [
        'pending' => 'Bado hajajibu',
        'attending' => 'Atahudhuria',
        'declined' => 'Hatahudhuria',
    ],

    'pledges' => [
        'pending' => 'Imeahidiwa',
        'received' => 'Imepokelewa',
    ],

    'tasks' => [
        'open' => 'Wazi',
        'done' => 'Imekamilika',
    ],

    'vendors' => [
        'shortlisted' => 'Imeteuliwa',
        'booked' => 'Imewekwa nafasi',
        'declined' => 'Imekataliwa',
    ],

    'purposes' => [
        'invitation' => 'Mwaliko',
        'reminder' => 'Kikumbusho',
        'thanks' => 'Shukrani',
        'pledge' => 'Taarifa ya mchango',
        'trial' => 'Majaribio',
    ],

    'channels' => [
        'whatsapp' => 'WhatsApp',
        'sms' => 'SMS',
        'email' => 'Barua pepe',
    ],

    'message_statuses' => [
        'sent' => 'Imeandaliwa',
        'queued' => 'Inasubiri',
        'delivered' => 'Imefika',
        'failed' => 'Haijatumwa',
    ],

    'vendor_categories' => [
        'Catering' => 'Upishi',
        'Venue' => 'Ukumbi',
        'Photography' => 'Upigaji picha',
        'Music' => 'Muziki',
        'Decor' => 'Mapambo',
        'Transport' => 'Usafiri',
        'Clothing' => 'Mavazi',
        'Other' => 'Nyingine',
    ],

    'budget' => [
        'income' => 'Mapato',
        'expense' => 'Matumizi',
    ],

    'committee_roles' => [
        'chair' => 'Mwenyekiti',
        'secretary' => 'Katibu',
        'treasurer' => 'Mtunza hazina',
        'member' => 'Mjumbe',
    ],

    'meeting_attendance' => [
        'present' => 'Amehudhuria',
        'absent' => 'Hajahudhuria',
        'excused' => 'Ameombwa ruhusa',
    ],

    'wallet_entries' => [
        'top_up' => 'Kuongeza salio',
        'package_purchase' => 'Ununuzi wa kifurushi',
        'message_charge' => 'Malipo ya ujumbe',
        'adjustment' => 'Marekebisho',
        'subscription' => 'Usajili wa huduma',
    ],

    'subscription_periods' => [
        'week' => 'Wiki 1',
        'month' => 'Mwezi 1',
        'two_months' => 'Miezi 2',
        'three_months' => 'Miezi 3',
        'six_months' => 'Miezi 6',
        'year' => 'Mwaka 1',
    ],

    'card_layouts' => [
        'classic' => 'Asili',
        'elegant' => 'Maridadi',
        'modern' => 'Kisasa',
        'minimal' => 'Rahisi',
    ],

    'card_layout_descriptions' => [
        'classic' => 'Maandishi katikati ndani ya mpaka mwembamba.',
        'elegant' => 'Mpaka mnene wa rangi, fremu mbili na mapambo pembeni.',
        'modern' => 'Ukanda wa rangi upande wa kushoto, maandishi kushoto.',
        'minimal' => 'Kadi safi yenye nafasi kubwa na mstari mwembamba.',
    ],

    'top_up_statuses' => [
        'pending' => 'Inasubiri uthibitisho',
        'approved' => 'Imethibitishwa',
        'rejected' => 'Imekataliwa',
    ],

    'payment_methods' => [
        'mpesa' => 'M-Pesa',
        'airtel_money' => 'Airtel Money',
        'mixx_by_yas' => 'Mixx by Yas',
        'halopesa' => 'HaloPesa',
        'bank' => 'Benki',
    ],

    'service_items' => [
        'card' => 'Kadi ya mwaliko',
        'whatsapp' => 'Ujumbe wa WhatsApp',
        'sms' => 'Ujumbe wa SMS',
        'reminder' => 'Kikumbusho',
        'thank_you' => 'Ujumbe wa shukrani',
    ],

    'service_item_descriptions' => [
        'card' => 'Kadi ya kidijitali yenye QR kwa kila mgeni.',
        'whatsapp' => 'Kutuma mwaliko kwa WhatsApp.',
        'sms' => 'Kutuma mwaliko kwa SMS.',
        'reminder' => 'Kikumbusho kwa wageni ambao bado hawajajibu.',
        'thank_you' => 'Shukrani baada ya sherehe kwa waliohudhuria.',
    ],

    'activity_actions' => [
        'event' => [
            'created' => 'Aliunda tukio',
            'updated' => 'Alisasisha tukio',
            'published' => 'Alichapisha tukio',
            'cancelled' => 'Alighairi tukio',
            'archived' => 'Alihifadhi tukio kwenye kumbukumbu',
        ],
        'guest' => [
            'created' => 'Aliongeza mgeni',
            'updated' => 'Alisasisha mgeni',
            'deleted' => 'Aliondoa mgeni',
            'imported' => 'Aliingiza wageni',
            'checked_in' => 'Aliingiza mgeni (check-in)',
        ],
        'messages' => [
            'sent' => 'Aliandaa ujumbe kwa wageni',
        ],
        'package' => [
            'purchased' => 'Alinunua kifurushi',
        ],
        'moderation' => [
            'blocked' => 'Uchapishaji umezuiwa na ukaguzi wa maudhui',
        ],
    ],

];
