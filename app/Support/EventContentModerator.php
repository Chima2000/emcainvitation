<?php

namespace App\Support;

use App\Actions\RecordActivity;
use App\Contracts\ContentModerator;
use App\Models\Event;
use App\Models\User;
use Illuminate\Validation\Validator;

class EventContentModerator
{
    /**
     * Invitation / event text fields moderated on publish.
     *
     * @var list<string>
     */
    public const Fields = [
        'title',
        'host_name',
        'organization_name',
        'partner_name',
        'hosts_line',
        'kicker',
        'headline',
        'invite_line',
        'guest_title_line',
        'message',
        'closing_line',
        'contact_line',
        'description',
        'special_instructions',
        'venue',
        'address',
        'bride_name',
        'groom_name',
        'bride_family',
        'groom_family',
        'dress_code',
    ];

    public function __construct(
        private ContentModerator $moderator,
        private RecordActivity $recordActivity,
    ) {}

    /**
     * @param  array<string, mixed>  $input
     */
    public function validateSubmit(Validator $validator, array $input, ?User $user = null, ?Event $event = null): void
    {
        if (($input['intent'] ?? null) !== 'submit' || $user?->isLead()) {
            return;
        }

        $fields = $this->extractFields($input);
        $result = $this->moderator->check($fields);

        if ($result->allowed) {
            return;
        }

        $field = $result->hits[0]['field'] ?? 'message';
        $validator->errors()->add($field, $result->firstMessage());

        if ($user instanceof User) {
            $this->recordActivity->handle($user, 'moderation.blocked', $event, [
                'categories' => array_values(array_unique(array_column($result->hits, 'category'))),
                'fields' => array_values(array_unique(array_column($result->hits, 'field'))),
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    public function extractFields(array $input): array
    {
        $fields = [];

        foreach (self::Fields as $key) {
            $value = $input[$key] ?? null;

            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            $fields[$key] = $value;
        }

        return $fields;
    }
}
