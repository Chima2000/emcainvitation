<?php

namespace App\Support;

use App\Models\EventCategory;
use App\Services\EventMessageService;
use Illuminate\Support\Collection;

/**
 * Example invitation wording that changes with the event category.
 * The card lines and the hosts line come from the per-category examples in
 * `config/event_messages.php`; title, venue and dress code come from the family below.
 *
 * @phpstan-type Wording array{
 *     kicker: string,
 *     hosts_line: string,
 *     headline: string,
 *     invite_line: string,
 *     guest_title_line: string,
 *     message: string,
 *     closing_line: string,
 *     contact_line: string,
 *     title: string,
 *     venue: string,
 *     dress_code: string
 * }
 */
final class CategoryCardWording
{
    /**
     * @return Wording
     */
    public static function for(?string $slug): array
    {
        return array_merge(
            self::families()[self::familyFor($slug)],
            app(EventMessageService::class)->examplesFor($slug),
        );
    }

    /**
     * @param  Collection<int, EventCategory>|iterable<EventCategory>  $categories
     * @return array<string, Wording>
     */
    public static function mapFor(iterable $categories): array
    {
        $map = [];

        foreach ($categories as $category) {
            $map[$category->slug] = self::for($category->slug);
        }

        return $map;
    }

    public static function familyFor(?string $slug): string
    {
        $slug = (string) $slug;

        return match (true) {
            in_array($slug, ['wedding', 'muslim_wedding'], true) => 'wedding',
            in_array($slug, ['sendoff', 'bridal_shower', 'bridesmaid', 'groomsman', 'rehearsal_dinner'], true) => 'sendoff',
            $slug === 'kitchen_party' => 'kitchen_party',
            in_array($slug, ['birthday', 'sweet_sixteen', 'quinceanera', 'sleepover'], true) => 'birthday',
            $slug === 'contribution' => 'contribution',
            in_array($slug, ['corporate', 'awards', 'black_tie', 'exhibition'], true) => 'corporate',
            in_array($slug, ['church', 'baptism', 'first_communion'], true) => 'church',
            in_array($slug, ['funeral', 'celebration_of_life'], true) => 'funeral',
            in_array($slug, ['ramadan', 'eid'], true) => 'ramadan',
            in_array($slug, ['anniversary', 'valentines'], true) => 'anniversary',
            in_array($slug, ['gala_dinner', 'banquet', 'brunch', 'luncheon', 'breakfast', 'cookout', 'picnic', 'wine_tasting'], true) => 'dinner',
            in_array($slug, ['baby_shower', 'gender_reveal'], true) => 'baby',
            in_array($slug, ['housewarming', 'open_house'], true) => 'housewarming',
            $slug === 'save_the_date' => 'save_the_date',
            default => 'celebration',
        };
    }

    /**
     * @return array<string, Wording>
     */
    private static function families(): array
    {
        $titles = __('NDG / BW&BI / MWL / DR / MCH');
        $contacts = __('Mawasiliano: 07XX XXX XXX');

        return [
            'wedding' => [
                'kicker' => __('Mwaliko wa Harusi'),
                'headline' => __('Wanayofuraha kukualika'),
                'invite_line' => __('Familia ya … wanayofuraha kukualika'),
                'guest_title_line' => $titles,
                'message' => __('For example: Kwenye sherehe ya harusi ya vijana wao wapendwa…'),
                'closing_line' => __('Kufika kwako ndio mafanikio ya harusi hii.'),
                'contact_line' => $contacts,
                'title' => __('For example: Asha and Juma’s wedding'),
                'venue' => __('For example: Serena Hotel, Arusha'),
                'dress_code' => __('For example: Formal or traditional attire'),
            ],
            'muslim_wedding' => [
                'kicker' => __('Mwaliko wa Harusi'),
                'headline' => __('Karibuni kushiriki furaha yetu'),
                'invite_line' => __('Familia ya … wanayofuraha kukualika'),
                'guest_title_line' => $titles,
                'message' => __('For example: Kwenye sherehe ya ndoa ya vijana wao wapendwa…'),
                'closing_line' => __('Uwepo wako ni baraka kwetu.'),
                'contact_line' => $contacts,
                'title' => __('For example: Harusi ya Amina na Juma'),
                'venue' => __('For example: Ukumbi wa …'),
                'dress_code' => __('For example: Mavazi ya heshima'),
            ],
            'sendoff' => [
                'kicker' => __('Mwaliko wa Send off'),
                'headline' => __('Wanayofuraha kukualika'),
                'invite_line' => __('Familia ya Bw & Bi. … wanayofuraha kukualika'),
                'guest_title_line' => $titles,
                'message' => __('For example: Kwenye send off ya binti / kijana wao…'),
                'closing_line' => __('Kufika kwako ndio mafanikio ya sherehe hii.'),
                'contact_line' => $contacts,
                'title' => __('For example: Send off ya Immaculate'),
                'venue' => __('For example: Makuti Hall, Bariadi'),
                'dress_code' => __('For example: Green, orange, black and white'),
            ],
            'kitchen_party' => [
                'kicker' => __('Mwaliko wa Kitchen Party'),
                'headline' => __('Karibu kushiriki'),
                'invite_line' => __('Marafiki na familia wanayofuraha kukualika'),
                'guest_title_line' => __('Bi / Miss / Mrs / Ndg'),
                'message' => __('For example: Kwenye kitchen party ya…'),
                'closing_line' => __('Uwepo wako utafanya siku iwe kamili.'),
                'contact_line' => $contacts,
                'title' => __('For example: Kitchen party ya Neema'),
                'venue' => __('For example: Nyumbani kwa…'),
                'dress_code' => __('For example: Rangi za sherehe'),
            ],
            'birthday' => [
                'kicker' => __('Mwaliko wa Siku ya Kuzaliwa'),
                'headline' => __('Karibu kusherehekea'),
                'invite_line' => __('Familia / marafiki wa … wanayofuraha kukualika'),
                'guest_title_line' => $titles,
                'message' => __('For example: Kwenye sherehe ya siku ya kuzaliwa ya…'),
                'closing_line' => __('Uwepo wako ni zawadi kubwa.'),
                'contact_line' => $contacts,
                'title' => __('For example: Birthday ya Baraka'),
                'venue' => __('For example: Garden Venue, Dar'),
                'dress_code' => __('For example: Casual chic'),
            ],
            'contribution' => [
                'kicker' => __('Mwaliko wa Kikao cha Michango'),
                'headline' => __('Wanayofuraha kukualika'),
                'invite_line' => __('Familia ya Bw. na Bi. … wanayofuraha kukualika'),
                'guest_title_line' => __('Mr&Mrs / Mr / Mwl. / Dr. / Prof. / Mh. / Miss'),
                'message' => __('For example: Kwenye kikao cha kwanza cha maandalizi ya harusi / sherehe…'),
                'closing_line' => __('Uwepo wako ni muhimu kwa mafanikio ya kikao hiki.'),
                'contact_line' => $contacts,
                'title' => __('For example: Kikao cha kamati ya harusi'),
                'venue' => __('For example: Ukumbi wa Tughimbe'),
                'dress_code' => __('For example: Smart casual'),
            ],
            'corporate' => [
                'kicker' => __('Invitation'),
                'headline' => __('You are invited'),
                'invite_line' => __('Management of … cordially invites you'),
                'guest_title_line' => __('Hon / Prof / Dr / Eng / Mr & Mrs'),
                'message' => __('For example: To join us for our corporate event…'),
                'closing_line' => __('Your presence will honour the occasion.'),
                'contact_line' => __('RSVP: 07XX XXX XXX'),
                'title' => __('For example: Annual awards dinner'),
                'venue' => __('For example: Hyatt Regency, Dar'),
                'dress_code' => __('For example: Business formal'),
            ],
            'church' => [
                'kicker' => __('Mwaliko wa Ibada'),
                'headline' => __('Karibuni kuabudu pamoja'),
                'invite_line' => __('Familia ya … wanayofuraha kuwakaribisha'),
                'guest_title_line' => __('Mha / Dkt / Prof / Mr & Mrs / Mch'),
                'message' => __('For example: Katika ibada / sherehe ya…'),
                'closing_line' => __('“Nimrudishie Bwana nini…”'),
                'contact_line' => $contacts,
                'title' => __('For example: Mwaliko wa Kipaimara'),
                'venue' => __('For example: Kanisani KKKT …'),
                'dress_code' => __('For example: Mavazi ya kanisa'),
            ],
            'funeral' => [
                'kicker' => __('Tangazo la Mazishi'),
                'headline' => __('Tunawaalika'),
                'invite_line' => __('Familia ya … inawaalika kwa heshima'),
                'guest_title_line' => $titles,
                'message' => __('For example: Kwenye ibada ya mazishi / maadhimisho ya maisha ya…'),
                'closing_line' => __('Mungu awape faraja.'),
                'contact_line' => $contacts,
                'title' => __('For example: Mazishi ya…'),
                'venue' => __('For example: Kanisa / nyumbani…'),
                'dress_code' => __('For example: Nyeusi au rangi za familia'),
            ],
            'ramadan' => [
                'kicker' => __('Mwaliko wa Iftari'),
                'headline' => __('Karibu kuvunja saa'),
                'invite_line' => __('Familia ya Bi & Bw. … inayo furaha kukualika'),
                'guest_title_line' => __('Ndg. / Bw. / Bi.'),
                'message' => __('For example: Iftari ya Ramadhan…'),
                'closing_line' => __('Baraka za Ramadhani ziwe nanyi.'),
                'contact_line' => $contacts,
                'title' => __('For example: Iftari ya Ramadhan'),
                'venue' => __('For example: Masaki, Dar es Salaam'),
                'dress_code' => __('For example: Modest attire'),
            ],
            'anniversary' => [
                'kicker' => __('Mwaliko wa Maadhimisho'),
                'headline' => __('Karibu kusherehekea pamoja'),
                'invite_line' => __('Familia ya … wanayofuraha kukualika'),
                'guest_title_line' => $titles,
                'message' => __('For example: Kwenye maadhimisho ya miaka … ya ndoa / urafiki…'),
                'closing_line' => __('Uwepo wako utakamilisha furaha yetu.'),
                'contact_line' => $contacts,
                'title' => __('For example: Anniversary ya miaka 25'),
                'venue' => __('For example: Lakeside venue'),
                'dress_code' => __('For example: Cocktail attire'),
            ],
            'dinner' => [
                'kicker' => __('Mwaliko wa Karamu'),
                'headline' => __('You are invited to dine with us'),
                'invite_line' => __('Hosted by …'),
                'guest_title_line' => __('Hon / Dr / Mr & Mrs'),
                'message' => __('For example: Join us for dinner / banquet…'),
                'closing_line' => __('We look forward to sharing the table with you.'),
                'contact_line' => __('RSVP: 07XX XXX XXX'),
                'title' => __('For example: Gala dinner 2026'),
                'venue' => __('For example: Banquet hall, Dar'),
                'dress_code' => __('For example: Evening formal'),
            ],
            'baby' => [
                'kicker' => __('Mwaliko wa Baby Shower'),
                'headline' => __('Karibu kusherehekea uzima mpya'),
                'invite_line' => __('Familia / marafiki wa … wanayofuraha kukualika'),
                'guest_title_line' => __('Bi / Miss / Mrs / Ndg'),
                'message' => __('For example: Kwenye baby shower / gender reveal ya…'),
                'closing_line' => __('Uwepo wako ni baraka.'),
                'contact_line' => $contacts,
                'title' => __('For example: Baby shower ya Asha'),
                'venue' => __('For example: Garden at…'),
                'dress_code' => __('For example: Soft pastels'),
            ],
            'housewarming' => [
                'kicker' => __('Mwaliko wa Kuingia Nyumba'),
                'headline' => __('Karibu nyumbani kwetu'),
                'invite_line' => __('Familia ya … wanayofuraha kukualika'),
                'guest_title_line' => $titles,
                'message' => __('For example: Kwenye sherehe ya kuingia nyumba mpya…'),
                'closing_line' => __('Uwepo wako utabariki nyumba hii.'),
                'contact_line' => $contacts,
                'title' => __('For example: Housewarming ya familia…'),
                'venue' => __('For example: Nyumba No. …'),
                'dress_code' => __('For example: Casual'),
            ],
            'save_the_date' => [
                'kicker' => __('Save the Date'),
                'headline' => __('Weka tarehe'),
                'invite_line' => __('With joy, …'),
                'guest_title_line' => $titles,
                'message' => __('For example: Please save the date for our celebration…'),
                'closing_line' => __('Formal invitation to follow.'),
                'contact_line' => $contacts,
                'title' => __('For example: Daudi & Asma — Save the Date'),
                'venue' => __('For example: To be announced'),
                'dress_code' => __('For example: To be shared later'),
            ],
            'celebration' => [
                'kicker' => __('Mwaliko'),
                'headline' => __('Wanayofuraha kukualika'),
                'invite_line' => __('Familia / wenyeji wa … wanayofuraha kukualika'),
                'guest_title_line' => $titles,
                'message' => __('For example: Kwenye sherehe / tukio la…'),
                'closing_line' => __('Kufika kwako ndio mafanikio ya sherehe hii.'),
                'contact_line' => $contacts,
                'title' => __('For example: Sherehe ya…'),
                'venue' => __('For example: Ukumbi / nyumbani…'),
                'dress_code' => __('For example: Smart casual'),
            ],
        ];
    }
}
