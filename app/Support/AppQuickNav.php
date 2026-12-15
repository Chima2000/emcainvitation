<?php

namespace App\Support;

use App\Models\Event;
use App\Models\User;

final class AppQuickNav
{
    /**
     * @return list<array{label: string, href: string, icon: string, group: string, keywords: string}>
     */
    public static function for(?User $user, ?Event $event = null): array
    {
        if ($user === null) {
            return [];
        }

        return $user->isSuperAdmin()
            ? self::adminItems()
            : self::hostItems($user, $event);
    }

    /**
     * @return list<array{label: string, href: string, icon: string, group: string, keywords: string}>
     */
    private static function hostItems(User $user, ?Event $event): array
    {
        $items = [
            self::item(__('Overview'), route('dashboard'), 'fi-rr-apps', __('Go to'), 'dashboard home overview dashibodi nyumbani'),
            self::item(__('Events'), route('events.index'), 'fi-rr-calendar', __('Go to'), 'events list matukio orodha guests wageni analytics takwimu settings mipangilio'),
            self::item(__('New event'), route('events.index', ['new' => 1]), 'fi-rr-plus', __('Quick actions'), 'create new event wizard tukio jipya ongeza'),
            self::item(__('Contact book'), route('contacts.index'), 'fi-rr-address-book', __('Go to'), 'contacts people phonebook anwani simu watu'),
            self::item(__('Templates'), route('template-library.index'), 'fi-rr-picture', __('Go to'), 'cards templates invitation kadi vielelezo mwaliko'),
            self::item(__('Profile details'), route('profile.edit'), 'fi-rr-user', __('Go to'), 'profile account settings wasifu akaunti'),
        ];

        if (! $user->isLead()) {
            $items[] = self::item(__('Messages'), route('messages.index'), 'fi-rr-paper-plane', __('Go to'), 'messages sms whatsapp ujumbe');
            $items[] = self::item(__('Wallet'), route('wallet.index'), 'fi-rr-wallet', __('Money'), 'wallet balance topup pochi salio ongeza');
            $items[] = self::item(__('Subscription'), route('subscription.index'), 'fi-rr-calendar-clock', __('Money'), 'subscription plan usajili');
        } else {
            $items[] = self::item(__('Become a host'), route('become-host.create'), 'fi-rr-user-add', __('Quick actions'), 'become host upgrade kuwa mwenyeji');
        }

        if ($event instanceof Event) {
            $items = [
                ...$items,
                ...self::eventWorkspaceItems($event),
            ];
        }

        return $items;
    }

    /**
     * @return list<array{label: string, href: string, icon: string, group: string, keywords: string}>
     */
    private static function eventWorkspaceItems(Event $event): array
    {
        $title = $event->title;
        $group = __('This event');
        $items = [
            self::item(__('Event overview'), route('events.show', $event), 'fi-rr-apps', $group, "overview muhtasari {$title}"),
            self::item(__('Edit invitation'), route('events.design.edit', $event), 'fi-rr-palette', $group, "design invitation card hariri mwaliko kadi {$title}"),
            self::item(__('Guests'), route('events.guests.index', $event), 'fi-rr-users', $group, "guests list import wageni orodha {$title}"),
            self::item(__('Analytics'), route('events.analytics', $event), 'fi-rr-chart-histogram', $group, "analytics rates takwimu {$title}"),
            self::item(__('Settings'), route('events.settings', $event), 'fi-rr-settings', $group, "settings rsvp mipangilio {$title}"),
            self::item(__('Package and wallet'), route('events.billing', $event), 'fi-rr-wallet', $group, "billing package kifurushi pochi {$title}"),
        ];

        if ($event->moduleEnabled('check_in')) {
            $items[] = self::item(__('Door'), route('events.door', $event), 'fi-rr-qrcode', $group, "door check-in mlango skani qr {$title}");
        }
        if ($event->moduleEnabled('committees')) {
            $items[] = self::item(__('Committees'), route('events.committees.index', $event), 'fi-rr-users-alt', $group, "committees kamati {$title}");
        }
        if ($event->moduleEnabled('messages')) {
            $items[] = self::item(__('Event messages'), route('events.messages.index', $event), 'fi-rr-paper-plane', $group, "messages invitations ujumbe {$title}");
        }
        if ($event->moduleEnabled('pledges')) {
            $items[] = self::item(__('Pledges'), route('events.pledges.index', $event), 'fi-rr-hand-holding-heart', $group, "pledges contributions ahadi michango {$title}");
        }
        if ($event->moduleEnabled('budget')) {
            $items[] = self::item(__('Budget'), route('events.budget.index', $event), 'fi-rr-calculator', $group, "budget money bajeti {$title}");
        }
        if ($event->moduleEnabled('seating')) {
            $items[] = self::item(__('Seating'), route('events.guests.index', ['event' => $event, 'modal' => 'seating']), 'fi-rr-apps', $group, "seating tables meza seats {$title}");
        }

        if ($event->moduleEnabled('guest_gala')) {
            $items[] = self::item(__('Guest Gala'), route('events.guests.index', ['event' => $event, 'modal' => 'guest-gala']), 'fi-rr-picture', $group, "guest gala gallery photos picha {$title}");
        }

        if ($event->moduleEnabled('guestbook')) {
            $items[] = self::item(__('Guestbook'), route('events.guests.index', ['event' => $event, 'modal' => 'guestbook']), 'fi-rr-comment', $group, "guestbook wishes messages salamu {$title}");
        }

        if ($event->moduleEnabled('gift_registry')) {
            $items[] = self::item(__('Gift registry'), route('events.guests.index', ['event' => $event, 'modal' => 'gift-registry']), 'fi-rr-gift', $group, "gift registry zawadi presents {$title}");
        }
        if ($event->moduleEnabled('tasks')) {
            $items[] = self::item(__('Tasks'), route('events.tasks.index', $event), 'fi-rr-checkbox', $group, "tasks todo kazi {$title}");
        }
        if ($event->moduleEnabled('vendors')) {
            $items[] = self::item(__('Vendors'), route('events.vendors.index', $event), 'fi-rr-shop', $group, "vendors suppliers wauzaji {$title}");
        }

        return $items;
    }

    /**
     * @return list<array{label: string, href: string, icon: string, group: string, keywords: string}>
     */
    private static function adminItems(): array
    {
        return [
            self::item(__('Overview'), route('admin.dashboard'), 'fi-rr-apps', __('Administration'), 'dashboard overview dashibodi'),
            self::item(__('Search records'), route('admin.search'), 'fi-rr-search', __('Administration'), 'search hosts events references tafuta rekodi'),
            self::item(__('Users'), route('admin.users.index'), 'fi-rr-users', __('Customers'), 'users accounts watumiaji akaunti hosts wenyeji'),
            self::item(__('Leads'), route('admin.leads.index'), 'fi-rr-user', __('Customers'), 'leads wanaotarajiwa'),
            self::item(__('Demo requests'), route('demos.index'), 'fi-rr-comment', __('Customers'), 'demos inbox maombi'),
            self::item(__('All events'), route('admin.events.index'), 'fi-rr-calendar', __('Events'), 'events matukio'),
            self::item(__('Message log'), route('admin.messages.index'), 'fi-rr-paper-plane', __('Events'), 'messages log ujumbe'),
            self::item(__('Top-ups'), route('admin.top-ups.index'), 'fi-rr-wallet', __('Finance'), 'topups wallet ongeza salio pochi'),
            self::item(__('Subscriptions'), route('admin.subscriptions.index'), 'fi-rr-calendar-clock', __('Finance'), 'subscriptions usajili'),
            self::item(__('Transactions'), route('admin.transactions.index'), 'fi-rr-receipt', __('Finance'), 'transactions miamala'),
            self::item(__('Packages'), route('admin.packages.index'), 'fi-rr-box-open', __('Catalog'), 'packages vifurushi'),
            self::item(__('Pricing'), route('admin.pricing.edit'), 'fi-rr-tags', __('Catalog'), 'pricing bei'),
            self::item(__('Card templates'), route('admin.templates.index'), 'fi-rr-picture', __('Catalog'), 'templates cards kadi'),
            self::item(__('Event categories'), route('admin.event-categories.index'), 'fi-rr-apps', __('Catalog'), 'categories aina'),
            self::item(__('SMS & security'), route('admin.settings.edit'), 'fi-rr-settings', __('System'), 'sms settings security mipangilio'),
        ];
    }

    /**
     * @return array{label: string, href: string, icon: string, group: string, keywords: string}
     */
    private static function item(string $label, string $href, string $icon, string $group, string $keywords): array
    {
        return [
            'label' => $label,
            'href' => $href,
            'icon' => $icon,
            'group' => $group,
            'keywords' => mb_strtolower($label.' '.$keywords.' '.$group),
        ];
    }
}
