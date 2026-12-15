<?php

return [

    'event_types' => [
        'wedding' => 'Weddings',
        'muslim_wedding' => 'Muslim weddings',
        'sendoff' => 'Sendoff',
        'kitchen_party' => 'Kitchen party',
        'birthday' => 'Birthdays',
        'gala_dinner' => 'Gala dinner',
        'anniversary' => 'Anniversary',
        'save_the_date' => 'Save the date',
        'contribution' => 'Contributions & meetings',
        'corporate' => 'Corporate',
        'other' => 'Other',
    ],

    'event_statuses' => [
        'draft' => 'Draft',
        'pending_payment' => 'Waiting for payment',
        'pending_review' => 'Pending review (legacy)',
        'published' => 'Published',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'archived' => 'Archived',
    ],

    'payment_statuses' => [
        'unpaid' => 'Unpaid',
        'pending' => 'Payment pending',
        'paid' => 'Paid',
        'failed' => 'Payment failed',
        'refunded' => 'Refunded',
    ],

    'payment_intent_statuses' => [
        'pending' => 'Pending',
        'processing' => 'Processing',
        'paid' => 'Paid',
        'failed' => 'Failed',
        'cancelled' => 'Cancelled',
    ],

    'payment_intent_purposes' => [
        'wallet_top_up' => 'Wallet top-up',
        'package_purchase' => 'Package purchase',
    ],

    'genders' => [
        'female' => 'Female',
        'male' => 'Male',
        'other' => 'Other',
        'prefer_not_to_say' => 'Prefer not to say',
    ],

    'rsvp' => [
        'pending' => 'Waiting',
        'attending' => 'Attending',
        'declined' => 'Declined',
    ],

    'pledges' => [
        'pending' => 'Promised',
        'received' => 'Received',
    ],

    'tasks' => [
        'open' => 'Open',
        'done' => 'Done',
    ],

    'vendors' => [
        'shortlisted' => 'Shortlisted',
        'booked' => 'Booked',
        'declined' => 'Declined',
    ],

    'purposes' => [
        'invitation' => 'Invitation',
        'reminder' => 'Reminder',
        'thanks' => 'Thank you',
        'pledge' => 'Pledge note',
        'trial' => 'Trial',
    ],

    'channels' => [
        'whatsapp' => 'WhatsApp',
        'sms' => 'SMS',
        'email' => 'Email',
    ],

    'message_statuses' => [
        'sent' => 'Prepared',
        'queued' => 'Queued',
        'delivered' => 'Delivered',
        'failed' => 'Not sent',
    ],

    'vendor_categories' => [
        'Catering' => 'Catering',
        'Venue' => 'Venue',
        'Photography' => 'Photography',
        'Music' => 'Music',
        'Decor' => 'Decor',
        'Transport' => 'Transport',
        'Clothing' => 'Clothing',
        'Other' => 'Other',
    ],

    'budget' => [
        'income' => 'Income',
        'expense' => 'Expense',
    ],

    'committee_roles' => [
        'chair' => 'Chairperson',
        'secretary' => 'Secretary',
        'treasurer' => 'Treasurer',
        'member' => 'Member',
    ],

    'meeting_attendance' => [
        'present' => 'Present',
        'absent' => 'Absent',
        'excused' => 'Excused',
    ],

    'wallet_entries' => [
        'top_up' => 'Top-up',
        'package_purchase' => 'Package purchase',
        'message_charge' => 'Message charge',
        'adjustment' => 'Adjustment',
        'subscription' => 'Subscription',
    ],

    'subscription_periods' => [
        'week' => '1 week',
        'month' => '1 month',
        'two_months' => '2 months',
        'three_months' => '3 months',
        'six_months' => '6 months',
        'year' => '1 year',
    ],

    'card_layouts' => [
        'classic' => 'Classic',
        'elegant' => 'Elegant',
        'modern' => 'Modern',
        'minimal' => 'Minimal',
    ],

    'card_layout_descriptions' => [
        'classic' => 'Centred text inside a fine border.',
        'elegant' => 'Thick coloured border, double frame and corner ornaments.',
        'modern' => 'Colour strip on the left, text aligned left.',
        'minimal' => 'Plain card with lots of space and a thin line.',
    ],

    'top_up_statuses' => [
        'pending' => 'Waiting for confirmation',
        'approved' => 'Confirmed',
        'rejected' => 'Declined',
    ],

    'payment_methods' => [
        'mpesa' => 'M-Pesa',
        'airtel_money' => 'Airtel Money',
        'mixx_by_yas' => 'Mixx by Yas',
        'halopesa' => 'HaloPesa',
        'bank' => 'Bank transfer',
    ],

    'service_items' => [
        'card' => 'Invitation card',
        'whatsapp' => 'WhatsApp delivery',
        'sms' => 'SMS delivery',
        'reminder' => 'Reminder',
        'thank_you' => 'Thank-you message',
    ],

    'service_item_descriptions' => [
        'card' => 'A digital card with a QR pass for each guest.',
        'whatsapp' => 'Sending the invitation by WhatsApp.',
        'sms' => 'Sending the invitation by SMS.',
        'reminder' => 'A nudge to guests who have not replied yet.',
        'thank_you' => 'A thank-you after the event to guests who came.',
    ],

    'activity_actions' => [
        'event' => [
            'created' => 'Created event',
            'updated' => 'Updated event',
            'published' => 'Published event',
            'cancelled' => 'Cancelled event',
            'archived' => 'Archived event',
        ],
        'guest' => [
            'created' => 'Added guest',
            'updated' => 'Updated guest',
            'deleted' => 'Removed guest',
            'imported' => 'Imported guests',
            'checked_in' => 'Checked in guest',
        ],
        'messages' => [
            'sent' => 'Prepared guest messages',
        ],
        'package' => [
            'purchased' => 'Purchased package',
        ],
        'moderation' => [
            'blocked' => 'Publish blocked by content check',
        ],
    ],

];
