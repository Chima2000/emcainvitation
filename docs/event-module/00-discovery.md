# Event module – Phase 0 discovery

Branch: `feature/event-module`. Evidence paths are relative to the Emca / Jumuika Pass Laravel app root. This document is discovery only; it does not propose a new design.

---

## 1. Versions and packages

| Area | Finding | Evidence |
|------|---------|----------|
| PHP | `^8.3` (runtime in use is PHP 8.4 per project guidelines) | `composer.json` |
| Laravel | `^13.17` | `composer.json` |
| Auth | Custom session auth — **not** Breeze / Jetstream / Fortify | `app/Http/Controllers/Auth/SessionController.php`, `RegisteredUserController.php`, `PhoneVerificationController.php` |
| Frontend | Blade + Vite; no Livewire / Inertia / Vue / React SPA | `resources/views/**`, `package.json`, `vite.config.js` (Vite) |
| CSS | Host/admin: Bootstrap-based Emca theme; marketing also Tailwind v4 via Vite | `public/admin/assets/css/emca-admin.css`, `package.json` (`tailwindcss` ^4, `@tailwindcss/vite`) |
| Spreadsheet / CSV | No Composer Excel package; custom CSV import | `app/Actions/ImportGuests.php`, `GuestController::import` |
| QR | Client-side: `jsqr` + QRCode.js on invitation/door UIs | `package.json` (`jsqr`), `resources/views/invitations/show.blade.php`, check-in scanner partials |
| Payment SDKs | None. Manual mobile-money / bank references + newer intent webhook stub | `composer.json` (no gateway SDK), `config/emca.php` `payments`, `app/Models/PaymentIntent.php` |
| SMS | HTTP API (Beem-style messaging-service.co.tz) | `config/services.php` `sms.*`, `app/Jobs/SendGuestSms.php` |
| WhatsApp | `wa.me` deep links only (no Cloud API) | `app/Models/Guest.php` `whatsAppUrl()` |
| Mail | Laravel mailers (default env SMTP/log) | `config/mail.php` |
| Queue | Default `database` | `config/queue.php`, `composer.json` `dev` script listens `sms-urgent,messages,default` |
| Cache | Default `database` | `config/cache.php` |
| Session | Default `database` | `config/session.php` |
| Model IDs | bigint auto-increment PKs; events also have ULID `public_id` for route keys; guests have random `token` / `serial` | `database/migrations/2026_10_21_140240_create_events_table.php`, `app/Models/Event.php` `getRouteKeyName()`, `database/migrations/2026_10_21_140241_create_guests_table.php` |

Dev tooling: Pest ^5, Pint, Laravel Boost (`composer.json` `require-dev`).

---

## 2. Theme

| Piece | Path / notes |
|-------|----------------|
| Host layout | `resources/views/layouts/dashboard.blade.php` |
| Marketing layout | `resources/views/layouts/marketing.blade.php` |
| Admin layout | `resources/views/layouts/admin.blade.php` (super-admin) |
| Global host CSS | `public/admin/assets/css/emca-admin.css` |
| Host JS | `public/admin/assets/js/emca-admin.js` |
| Invitation card CSS | `public/css/invitation-card.css` |
| Vite CSS entry | `resources/css/app.css` (Tailwind) |
| Icons | Flaticon (`fi`), Lucide, Font Awesome — loaded from admin asset libs in dashboard layout |
| Blade components | `resources/views/components/` — e.g. `button`, `field`, `input`, `toggle`, `flash`, `invitation-card`, `password-input`, `payment-method-options` |
| Patterns | Bootstrap cards, `form-control` / `form-select`, `nav-pills`, SweetAlert2 confirms (`data-emca-confirm`), empty copy in card bodies |

### Best visual references for new Host pages

1. `resources/views/events/show.blade.php` — full workspace: stats, pills, cards, forms, door, guests.
2. `resources/views/events/index.blade.php` — event list + create modal entry.
3. `resources/views/contacts/index.blade.php` — list/import Host pattern.

Do **not** redesign shells; extend these patterns and tokens only.

---

## 3. Host area

### Routes and middleware

- Public + auth routes: `routes/web.php`.
- Host event/workspace group: authenticated users; paid messaging / wallet / check-in under middleware alias `full-host` → `EnsureUserIsFullHost` (`bootstrap/app.php`).
- Super-admin: `admin.*` prefix with admin middleware.

### Sidebar / nav (add items here only)

- Host (and shared) menu: `resources/views/layouts/partials/admin-menu.blade.php`.
- Events submenu already includes All events, New event (`x-new-event`), and per-event section anchors when an event is in the route.
- Public marketing menu: `resources/views/layouts/partials/public-menu`.

### Dashboard

- Controller: `app/Http/Controllers/DashboardController.php`
- View: `resources/views/dashboard/index.blade.php`

---

## 4. Auth and roles

### Roles

Enum `app/UserRole.php`: `super_admin`, `host`, `lead`.

Helpers on `app/Models/User.php`: `isSuperAdmin()`, `isLead()`, subscription helpers, `wallet_balance`.

| Role | Meaning in product |
|------|-------------------|
| `host` | Paying / full host (wallet, packages, SMS after `full-host`) |
| `lead` | Trial / limited host (guest caps, no publish to public list the same way) |
| `super_admin` | Back office |

### Policies / authorization

- `app/Policies/EventPolicy.php` — owner-only `view` / `update` / `delete` via `user_id`.
- `app/Policies/UserPolicy.php`
- Controllers also use `ManagesOwnedEvent` / similar ownership checks; **no** co-host or check-in-staff membership tables.

---

## 5. Invitation templates

### Storage

- Table / model: `invitation_templates` / `app/Models/InvitationTemplate.php`.
- Categories: `event_categories` + template `category` slug; Tanzanian-oriented registry (wedding, sendoff, kitchen_party, etc.), not a fixed generic 10-item list.
- Catalog templates: `user_id` null (`scope catalog`).
- Host-owned cards: `user_id` set; `host_only` flag; Canva design ids on templates and users.

### Designer data format

- Template `design()` builds palette (`paper` / `ink` / `accent`), font, layout, background/portrait URLs, optional `text_slots` JSON (`app/Support/CardTextSlots.php`).
- Not a free-form HTML canvas editor for all hosts; Blade `x-invitation-card` + CSS scenes; Canva import/edit flows for eligible hosts (`app/Http/Controllers/CanvaController.php`, `EventDesignController`).

### Preview and save

- Library: `TemplateLibraryController`, views under `resources/views/templates/`.
- Event design: `EventDesignController` + `resources/views/events/design.blade.php` → updates **event** `card_design` / wording columns.
- Create wizard live preview: `resources/views/events/partials/create-modal.blade.php`.

### Event-specific copy without mutating master

**Today:** selecting a template sets `events.invitation_template_id`. Host customizations live on `events.card_design` (and event text fields). `Event::cardDesign()` merges template `design()` with event overlay — master row is not updated by normal host design save.

**Safe extension:** keep writing only to the event row (and event media under `storage`). Never `update` catalog `invitation_templates` from host wizard/design. Watch Canva/host-card paths that intentionally mutate **user-owned** template rows (`user_id` = host), which are not catalog masters.

---

## 6. Database (related tables)

### Conventions

- Timestamped migrations under `database/migrations/`.
- Prefer additive migrations (new tables / nullable columns); project rules forbid editing old migrations or destructive column changes.

### Tables relevant to the event module

| Domain | Tables (representative) |
|--------|-------------------------|
| Events | `events` (+ many additive columns: modules, package snapshot, `card_design`, verification, schedule/RSVP/cover/maps, etc.) |
| Guests | `guests`, `guest_groups` (+ pivot), `contacts` |
| Templates | `invitation_templates`, `event_categories` |
| Money | `packages`, `wallet_transactions`, `top_up_requests`, `payment_intents`, `service_rates`, `subscriptions`, `subscription_plans` |
| Messaging | `outbound_messages` |
| Workspace extras | `pledges`, `budget_items`, `committees` (+ pivots), `event_tasks`, `vendors` |
| Platform | `users`, `settings`, `demo_requests`, jobs/cache/sessions |

Primary create migration for events: `database/migrations/2026_10_21_140240_create_events_table.php`. Guests: `..._create_guests_table.php`. Recent additive: `2026_12_04_095341_add_full_scale_event_management_columns.php`, `2026_12_04_095342_create_payment_intents_table.php`.

---

## 7. Payments

### Current flows

1. **Wallet top-up (primary today):** Host submits amount + method + reference (`WalletController`, `StoreTopUpRequest`) → `top_up_requests` → admin approve/reject (`Admin\TopUpController`, `app/Actions/ReviewTopUp.php`) → `RecordWalletEntry` credits wallet.
2. **Package purchase:** Wallet debit via `app/Actions/PurchasePackage.php` / `EventPackageController`; package limits snapshotted onto `events` (`package_*` columns).
3. **Payment intents (newer):** `payment_intents` linked to top-up (and optionally package); `POST /payments/webhook` (`PaymentIntentController`); optional simulate checkout when `config('emca.payments.provider') === 'simulated'`. Verification action: `app/Actions/VerifyPaymentIntent.php`. **No third-party gateway SDK** yet — provider is `manual` / `simulated` in `config/emca.php`.

### Publish vs money

- Hosts submit for admin verification (`EventStatus::PendingReview`); admins publish (`Admin\EventController`).
- Hybrid intent: gateway can verify money; **content publish still admin-gated**. There is no separate `payment_status` column on `events` matching the prompt’s dual-status model; money state lives in wallet / top-ups / intents / package columns.

---

## 8. Messaging

| Channel | Implementation | Evidence |
|---------|----------------|----------|
| SMS | Queued job + HTTP API | `app/Jobs/SendGuestSms.php`, `SendVerificationSms.php`, `config/services.php` |
| WhatsApp | Prefill `wa.me` links | `Guest::whatsAppUrl()` |
| Email invitations | Not a first-class event blast channel in the same way as SMS/WA | Mail used for platform (e.g. verification/admin); event distribution centers on SMS/WA + invitation URL |
| Logging | `outbound_messages` with purpose/channel/package coverage | `OutboundMessage` model, `OutboundMessageController` |

Queue connection default: database; composer `dev` runs a queue worker for SMS/message queues.

---

## 9. i18n

- Locales: `sw`, `en` — `config/emca.php` `locales`, switch via `LocaleController`.
- Files: `lang/sw.json`, `lang/en.json` (if present), `lang/en/*.php`, `lang/sw/*.php` (e.g. `labels.php`).
- UI strings should go through `__()` / lang files (project rule); host and public UIs already mix translated Blade strings.

---

## 10. Tests

| Item | Detail |
|------|--------|
| Framework | Pest 5 + `pestphp/pest-plugin-laravel` |
| Bootstrap | `tests/Pest.php` |
| Suites | `tests/Feature`, `tests/Unit` |
| Factories | `database/factories/*` |

### Critical: testing database isolation

[`phpunit.xml`](../../phpunit.xml) sets:

- `DB_CONNECTION=sqlite`
- `DB_DATABASE=:memory:`
- Also forces `QUEUE_CONNECTION=sync`, `CACHE_STORE=array`, `SESSION_DRIVER=array`, `MAIL_MAILER=array`

**No `.env.testing` file** was found in the repo. PHPUnit `<env>` overrides apply for `php artisan test` / Pest, so the **test DB is separate** from Herd/dev MySQL in `.env`. Safe for `RefreshDatabase` against in-memory SQLite — confirm before any migrate against a named MySQL testing DB if one is introduced later.

---

## 11. Overlap with the planned module

| Concept | Verdict | Why |
|---------|---------|-----|
| Events model + Host CRUD | **REUSE** | `Event`, `EventController`, index/show/design already exist |
| Create wizard | **REUSE** (shape differs) | Modal multi-step in `create-modal.blade.php` + field partials — not separate wizard routes/pages |
| Categories | **REUSE** / mild **CONFLICT** | DB `event_categories` (TZ registry) vs prompt’s fixed 10 English labels |
| Template library + designer | **REUSE** | Catalog + event `card_design` overlay; do not fork a second library |
| Guests + import + tokens | **REUSE** | `Guest`, `IssueGuestPass`, `ImportGuests`, public `/i/{token}` |
| RSVP | **REUSE** | Status on `guests.rsvp_status`; deadline/plus-ones/caps columns + enforcement present on branch |
| Registration link | **REUSE** | `/join/{token}`, `EventRegistrationController` |
| Check-in / QR door | **REUSE** | `CheckInController`, scanner partial, module flag `check_in` |
| Packages + wallet | **REUSE** | `Package`, `PurchasePackage`, wallet ledger |
| Payment gateway verification | **REUSE** (incomplete vs prompt) | `payment_intents` + webhook exist; real gateway SDK / publish-on-pay not fully as Phase 7 prompt |
| Event workspace dashboard | **REUSE** | Single `events/show.blade.php` with sections/pills |
| Co-host / check-in staff ACL | **CONFLICT** (missing) | Owner-only policy; door can use committee door role, not prompt’s `checkin_staff` |
| Dual `status` + `payment_status` | **CONFLICT** (shape) | Rich `EventStatus` enum; no dedicated `payment_status` on events |
| `EventEntitlements` single service | **CONFLICT** (shape) | Package snapshot columns + `EventModules` + allowance helpers — not one named entitlements service |
| Dedicated `event_invitations` table | **CONFLICT** (optional) | Event overlay on template is the current instance model |
| WaveSend-style Campaign entity | **N/A / avoid** | Out of scope; do not invent |

---

## Reuse list

- Layouts, `emca-admin.css`, Blade components, SweetAlert2 patterns.
- `admin-menu` Events navigation.
- `InvitationTemplate` catalog + Canva/host cards; event `card_design`.
- Guests, groups, contacts, import CSV, invitation tokens, RSVP, registration, check-in.
- Packages, wallet, top-ups, admin verify publish, outbound SMS/WA messaging.
- Pest factories and `:memory:` SQLite testing.
- Existing create-modal wizard shell and event show workspace (extend, don’t replace).

---

## Conflicts and risks

1. **Greenfield vs extend:** Prompt phases describe new wizard pages, roles, and tables. Emca already implements most flows. Building a parallel system would violate theme/architecture rules and duplicate data.
2. **Master templates:** Any designer change that writes catalog rows is a hard regression risk. Prefer event-scoped writes only.
3. **Payments:** Manual admin top-up verification is production reality; gateway webhook is young (`manual`/`simulated`). Choosing a real gateway is an owner decision before Phase 7-style hardening.
4. **Roles:** Introducing co-host/check-in staff requires new tables/policies; door today is owner (and committee door assignment).
5. **Theme:** `public/admin/assets/css/emca-admin.css` and global layouts must stay untouched for module work; module-specific CSS only if unavoidable under a wrapper.
6. **Branch state:** `feature/event-module` already contains substantial uncommitted Emca event work (full-scale columns, wizard remap, VIP, intents). Phase 1+ must inventory that against the architecture plan rather than re-scaffolding blindly.
7. **Destructive DB commands:** Forbidden (`migrate:fresh`, etc.) against real data; tests use SQLite memory only via `phpunit.xml`.

---

## Open questions for the owner

1. **Payment gateway:** Reuse manual top-up + admin approve only, finish `PaymentIntent` against a named provider, or both (hybrid as currently assumed)?
2. **Package matrix:** Confirm Basic/Standard/Premium (or keep existing `packages` table rows) — prices, guest limits, SMS credits, QR, analytics, co-hosts, templates.
3. **SMS provider:** Confirm current `config/services.php` SMS endpoint credentials/provider as the v1 provider.
4. **Co-hosts / check-in staff:** In scope for v1, or explicitly out (owner-only + existing door tools)?
5. **Wizard UX:** Keep Bootstrap create **modal** five steps, or migrate to dedicated wizard **pages** as Phase 3 prompt describes?
6. **Categories:** Keep Tanzanian `event_categories` registry, or force-map to the prompt’s 10 labels?
7. **`payment_status` on events:** Add additive column, or continue deriving money state from wallet/package/intents?
8. **Data retention:** Confirm anonymize/delete guests N days after event (prompt default N=90)?

---

*Phase 0 complete. No application code was changed for this document.*
