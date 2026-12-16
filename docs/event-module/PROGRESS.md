# Event module – progress

Branch: `feature/event-module`  
Rules: `.cursor/rules/jumuika-pass.mdc`  
Discovery: [`00-discovery.md`](00-discovery.md)  
Architecture: [`01-architecture.md`](01-architecture.md) — **APPROVED** (2026-12-04)

## Phase checklist

| Phase | Title | Status |
|-------|-------|--------|
| 0 | Discovery | **Done** (2026-12-04) |
| 1 | Architecture & integration plan | **APPROVED** (2026-12-04) |
| 2 | Database, models, policies, status machine | **Done** (2026-12-04) |
| 3 | Wizard shell + Step 1 (event information) + drafts | **Done** (2026-12-04) |
| 4 | Step 2 template library / event-specific invitation | **Done** (2026-12-04) |
| 5 | Step 3 guest management | **Done** (2026-12-04) |
| 6 | Step 4 RSVP config + public RSVP | **Done** (2026-12-04) |
| 7 | Step 5 preview, package, payment, publish | **Done** (2026-12-04) |
| 8 | Event management workspace | **Done** (2026-12-04) |
| 9 | Distribution, analytics, QR check-in | **Done** (2026-12-04) |
| 10 | Hardening, regression, final acceptance | **Done** (2026-12-04) |

## Decisions & assumptions

| Topic | Decision |
|-------|----------|
| Strategy | Extend Emca; no parallel app |
| Theme | Existing dashboard + `emca-admin.css` + Blade components only |
| Publish / money | Host publishes directly; content moderation blocks unsafe text; payment stays separate (gateway/manual) |
| Admin host access | No host workspace / impersonation — admin uses `admin/*` + activity logs only (2026-12-11) |
| Content moderation | `ContentModerator` + `WordListContentModerator` (SW/EN); swappable for Python later (2026-12-11) |
| Activity log | `activity_logs` for host actions; shown on admin event/user show (2026-12-11) |
| Currency / timezone / i18n | TZS; `Africa/Dar_es_Salaam`; sw + en |
| Packages | Reuse seeded Family Starter / Wedding Standard / Wedding Plus |
| Wizard | Bootstrap create **modal**, 4 steps (Info → Template → RSVP → Submit); Guests + full preview live in workspace; live preview pane stays in modal (2026-12-10) |
| Categories | Keep `event_categories` registry |
| Invitation instance | `invitation_template_id` + `card_design` (no `event_invitations` table) |
| Co-hosts / checkin_staff | Out of v1 |
| WhatsApp / SMS | wa.me; existing SMS HTTP config |
| Retention | 90 days after event end (`config/events.php`) |
| `payment_status` | Additive on `events`; not mass-assignable via fillable |
| Testing DB | `phpunit.xml` → SQLite `:memory:` (separate from Herd MySQL `emcainvitation`) |
| Forms vs pages | List on module page; create/edit in Bootstrap modal; one-field toggles inline (2026-12-10) |
| Committees | Kamati kuu (chair/secretary/treasurer/members) + nested sub-committees; door = sub only; budget owned by kuu with sub allocations; vikao with attendance (2026-12-10) |
| Settings | Editable RSVP/visibility on Settings; Cancel/Archive stay confirm-only; signup link copy + Guests deep-link (2026-12-10) |
| Analytics | Snapshot / funnel / breakdown + host-dashboard Chart.js/Apex stack (replies doughnut, check-in/capacity gauges, funnel bar); deep-links to Guests (2026-12-10) |
| App header | System-wide quick module/action search + live date/time; existing nav/wallet/locale/theme kept (2026-12-10) |
| URL keys | Route-bound models use opaque `public_id` ULIDs (not numeric ids); Event already did; guests/contacts/committees/tasks/… follow (2026-12-11) |

## Phase 2 summary

### Testing DB confirmation
- App default connection: MySQL database `emcainvitation` (Herd).
- Automated tests: `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` via `phpunit.xml`.
- Migration rollback verified on isolated SQLite file `storage/app/phase2_test.sqlite` (created, migrated, rolled back step 1, re-migrated, deleted).
- **Host must run** `php artisan migrate` on the Herd DB so `payment_status` / `timezone` exist locally (additive only).

### Files touched (Phase 2)
- `database/migrations/2026_12_04_104111_add_payment_status_and_timezone_to_events_table.php`
- `app/PaymentStatus.php`
- `app/Support/EventEntitlements.php`
- `app/Models/Event.php` (casts, defaults, `isOngoing` / `isCompletedDerived`, `entitlements()`, removed admin verify from fillable)
- `app/Actions/PurchasePackage.php` (sets `payment_status=paid`)
- `app/Policies/EventPolicy.php` (`checkIn`, `manageBilling`)
- `app/Console/Commands/EventsLifecycleCommand.php`
- `app/Console/Commands/EventsRetainGuestDataCommand.php`
- `config/events.php`
- `routes/console.php` (schedule)
- `database/factories/EventFactory.php` / `UserFactory.php` (`lead`, draft/paid/published/cancelled)
- `lang/en/labels.php`, `lang/sw/labels.php`
- Tests: `EventDataLayerTest`, `EventEntitlementsTest`, `EventStatusTransitionTest`, `EventPolicyMatrixTest`
- Docs: this file + architecture marked APPROVED

### Theme check
No global theme / layout / `emca-admin.css` changes in Phase 2.

### Manual verification
1. `php artisan migrate` on Herd (pending additive migration).
2. `php artisan test --compact tests/Feature/EventDataLayerTest.php tests/Feature/EventEntitlementsTest.php tests/Feature/EventStatusTransitionTest.php tests/Feature/EventPolicyMatrixTest.php` (15 passed).
3. `php artisan events:lifecycle --dry-run` / `php artisan events:retain-guest-data --dry-run`.
4. Confirm another host still gets 404 on `events.show`.

### Known gaps / open questions
- Co-host policies deferred (v1 owner-only).
- Real payment gateway brand still TBD (Phase 7).
- `status` remains fillable for factories/controllers; Form Requests must not accept it (same as before). `payment_status` is **not** fillable.
- Full suite not run here — please run `php artisan test --compact` when convenient.

## Phase 3 summary

### Scope (modal polish — no new wizard routes)
- Soft draft create: title required; missing type/venue/date filled with safe defaults (`other`, “To be confirmed”, +1 week).
- Strict rules when `intent=submit` (and on updates without draft intent).
- Google Maps-only `maps_url` (reject iframe / non-Google hosts); cover mime + `config('events.cover_max_kilobytes')`.
- Timezone field on basics (default `Africa/Dar_es_Salaam`); persisted on store/update.
- Create modal autosave stamp (`data-event-draft-saved` + sessionStorage debounce in `app.js`).
- Events index: “Continue editing” on draft tiles; empty state CTA opens create modal.

### Files touched (Phase 3)
- `app/Http/Requests/StoreEventRequest.php`
- `app/Http/Controllers/EventController.php` (timezone on store/update)
- `resources/views/events/partials/fields.blade.php` / `fields/basics.blade.php`
- `resources/views/events/partials/create-modal.blade.php`
- `resources/views/events/index.blade.php`
- `resources/js/app.js`
- `tests/Feature/EventWizardStep1Test.php`
- `tests/Feature/EventWorkspaceTest.php` (submit intent for failed create; inactive `muslim_wedding`; create-preview placeholders; design venue assert)
- Docs: this file

### Theme check
No global theme / layout / `emca-admin.css` / Tailwind config changes. Module Blade + `app.js` only.

### Manual verification
1. `npm run build` (or `npm run dev`) so the draft “Saved at …” indicator ships.
2. Open Events → New event: step 1 shows Timezone; type a title and wait — “Saved at HH:MM” appears.
3. Save draft with title only → event created with placeholders; list shows **Continue editing**.
4. Submit without venue/date → validation errors stay in create modal (`?new=1`).
5. Paste an `<iframe>` maps embed → rejected; `maps.app.goo.gl` / Google Maps URL accepted.
6. `php artisan test --compact tests/Feature/EventWizardStep1Test.php` (7 passed).

### Known gaps / open questions
- Client autosave is sessionStorage only (no early server POST mid-wizard) — first server draft is still final modal submit with `intent=draft`.
- Cover upload UX on edit show workspace unchanged beyond create/update request rules.
- Full suite not run here — please run `php artisan test --compact` when convenient.

## Phase 4 summary

### Scope (template library / event-only invitation)
- Catalog master proof: customize on event writes `card_design` only; catalog row fingerprint unchanged.
- Step 2 + design handoff copy: masters untouched; edits belong to this event; fine-tune via Edit invitation.
- Confirm before replacing a customized design (design editor radios, create-modal slot moves, library “Use on this invitation”).
- GET host-card apply with `?event=` no longer silently overwrites a customized invitation (redirect to library + confirm via POST).

### Files touched (Phase 4)
- `app/Models/Event.php` (`hasCustomCardDesign()`)
- `app/Http/Controllers/TemplateLibraryController.php`
- `resources/views/events/partials/fields.blade.php` / `template-picker.blade.php`
- `resources/views/events/design.blade.php`
- `resources/views/templates/partials/library-card.blade.php` / `canva-edit.blade.php`
- `resources/js/app.js`
- `tests/Feature/EventTemplateCatalogTest.php`
- Docs: this file

### Theme check
No global theme / layout / `emca-admin.css` / Tailwind config changes.

### Manual verification
1. `npm run build` (or `npm run dev`) for create-modal template confirm.
2. New event → step 2 shows master-template handoff copy.
3. Edit invitation with custom accent → switching cards prompts confirm; Cancel keeps the previous card.
4. Template library with `?event=` on a customized invitation → “Use on this invitation” shows confirm modal.
5. `php artisan test --compact tests/Feature/EventTemplateCatalogTest.php` (5 passed).

### Known gaps / open questions
- Host-owned Canva cards may still be edited via host-card flows (documented exception); catalog rows must stay read-only for hosts.
- Full suite not run here — please run `php artisan test --compact` when convenient.

## Phase 5 summary

### Scope (guest management)
- VIP filter kept open on guest list; wizard step 3 mentions VIP + CSV on event page.
- Import: queued `ImportEventGuestsJob`, soft guest cap (`draft_guest_cap` / trial), `is_vip` column, per-row error report in session.
- Regenerate invitation token (invalidates old link, clears `opened_at`) with confirm UI.
- RSVP CSV export guarded against formula injection (`CsvSafe`).

### Files touched (Phase 5)
- `app/Support/CsvSafe.php`
- `app/Actions/ImportGuests.php` / `RegenerateGuestToken.php`
- `app/Jobs/ImportEventGuestsJob.php`
- `app/Models/Event.php` (`guestSlotsRemaining`, `guestsListedCount`)
- `app/Http/Controllers/GuestController.php` / `EventController.php` (export)
- `app/Http/Requests/StoreGuestRequest.php`
- `routes/web.php`
- `resources/views/events/show.blade.php` / `partials/fields/guests-draft.blade.php`
- `tests/Feature/EventGuestManagementTest.php`
- Docs: this file

### Theme check
No global theme / layout / `emca-admin.css` / Tailwind config changes.

### Manual verification
1. Event show → VIP only filter shows VIP rows; guest list opens.
2. Import CSV with a blank name / bad gender → status + “Some rows need a fix”.
3. Guest menu → Renew invitation link → old `/i/{token}` is 404; new link works.
4. Export RSVP CSV for a guest named `=SUM(1+1)` → cell prefixed with `'`.
5. `php artisan test --compact tests/Feature/EventGuestManagementTest.php` (5 passed).

### Known gaps / open questions
- Async queue (non-sync) only flashes “import started”; host must refresh for counts (Herd often uses sync/database worker).
- Full suite not run here — please run `php artisan test --compact` when convenient.

## Phase 6 summary

### Scope (RSVP config + public RSVP)
- Cancelled / archived / pending-payment invitation URLs → uniform **404** (same as bad token).
- Draft / pending-review remain previewable; **RSVP only when Published** (`rsvpIsOpen`).
- Public join (`/join/{token}`) **Published only**.
- Honeypot (`website`) on RSVP + join forms; filled honeypot fakes success without writing.
- Meal preference: additive `guests.meal_preference`; UI when `meal_preferences_enabled`; wizard help copy.
- RSVP POST rate-limited via `throttle:invitations-rsvp` + `config/events.php`.

### Files touched (Phase 6)
- `database/migrations/2026_12_04_114633_add_meal_preference_to_guests_table.php`
- `app/Models/Event.php` / `Guest.php`
- `app/Http/Controllers/InvitationController.php` / `EventRegistrationController.php`
- `app/Http/Requests/RsvpRequest.php` / `StoreEventRegistrationRequest.php` / `StoreGuestRequest.php`
- `app/Providers/AppServiceProvider.php` (rate limiter)
- `routes/web.php`
- `resources/views/invitations/show.blade.php` / `events/register.blade.php` / `rsvp-config` / guest edit + show
- `tests/Feature/EventPublicRsvpTest.php` (+ registration/guest test status fixes)
- Docs: this file

### Theme check
No global theme / layout / `emca-admin.css` / Tailwind config changes (module-scoped honeypot CSS on invitation page only).

### Manual verification
1. `php artisan migrate` (additive `meal_preference`).
2. Cancelled event guest link → 404.
3. Published event with meal prefs on → invitation shows meal select; save attending stores preference.
4. Fill honeypot `website` on RSVP → flash success, guest unchanged.
5. Draft join link → 404; published join link OK.
6. `php artisan test --compact tests/Feature/EventPublicRsvpTest.php` (5 passed).

### Known gaps / open questions
- Draft invitation preview still allowed (host QA); strict “any unpublished = 404” would break host preview — recorded as intentional.
- Full suite not run here — please run `php artisan test --compact` when convenient.

## Phase 7 summary

### Scope (preview / package / payment / publish)
- `PaymentGateway` contract with `ManualPaymentGateway` + `SimulatedPaymentGateway` (bound from `emca.payments.provider`).
- Webhooks require a valid signature (`403` if forged/missing); verified payloads compared for amount, currency, and reference.
- `InitiatePaymentIntent::forPackage` sets `events.payment_status` to **pending**; paid package path → **paid**; failed package webhook → **failed**.
- Step 5 completeness checklist (`EventPublishChecklist`) on create-wizard publish panel.
- `payments:reverify-pending` Artisan command (hourly schedule) logs stale pending intents (manual/simulated cannot auto-confirm).

### Decisions & assumptions
- Wallet package purchase remains the primary host path; gateway package pay is available via `InitiatePaymentIntent::forPackage` + signed webhook (simulated checkout URL when provider=`simulated`).
- Unsigned webhooks never mutate intents (hardening vs earlier “status alone” behaviour).
- Real commercial gateway brand still open — plug in later behind the same interface.

### Files touched (Phase 7)
- `app/Payments/PaymentGateway.php` / `GatewayWebhookResult.php` / `ManualPaymentGateway.php` / `SimulatedPaymentGateway.php`
- `app/Actions/InitiatePaymentIntent.php` / `VerifyPaymentIntent.php`
- `app/Http/Controllers/PaymentIntentController.php`
- `app/Providers/AppServiceProvider.php` (gateway binding)
- `app/Support/EventPublishChecklist.php`
- `app/Console/Commands/PaymentsReverifyPendingCommand.php`
- `resources/views/events/partials/fields/publish.blade.php`
- `routes/console.php`
- `tests/Feature/EventPaymentGatewayTest.php` (+ `FullScaleEventManagementTest` unpaid-webhook assertion update)
- Docs: this file

### Theme check
No global theme / layout / `emca-admin.css` / Tailwind config changes for Phase 7 (checklist uses existing Bootstrap list-group / badges).

### Manual verification
1. Open create-event modal → step 5 → see “Before you submit” checklist (required items Missing until form filled).
2. With `EMCA_PAYMENT_PROVIDER=manual`, POST `/payments/webhook` without signature → 403.
3. Valid signature + matching amount/currency → intent paid; replay same payload → still OK, balance not double-credited.
4. Package intent: `InitiatePaymentIntent::forPackage` → event `payment_status=pending`; signed paid webhook → package snapshot + `payment_status=paid`.
5. `php artisan payments:reverify-pending --hours=24` lists stale pending intents.
6. `php artisan test --compact tests/Feature/EventPaymentGatewayTest.php` (10 passed; FullScale + package suite also green in this run).

### Known gaps / open questions
- Named production gateway SDK / credentials still TBD.
- Checklist on step 5 is server-rendered from `old()` / saved event — does not live-update from sessionStorage draft fields until refresh/validation.
- Full suite not run here — please run `php artisan test --compact` when convenient.

## Phase 8 summary

### Scope (workspace overview / settings / analytics)
- Overview: event timezone display, payment + package badges, derived Ongoing/Completed badges.
- Analytics: empty state when no guests; open / RSVP / check-in rates when guests exist.
- Settings: status, payment, timezone, meal prefs; links to edit invitation / messages; cancel/archive unchanged.
- Post-publish date/venue change → persistent warning banner (`schedule_change_notice_at`); host dismisses manually (no auto-notify).

### Decisions & assumptions
- Banner fires on published events when `venue`, `address`, `maps_url`, or `event_date` change (design update + event update).
- Guests are never auto-notified in v1; banner points host to Messages when that module is on.
- Times on overview/settings use `$event->scheduleTimezone()` (not app timezone).

### Files touched (Phase 8)
- `database/migrations/2026_12_04_115945_add_schedule_change_notice_at_to_events_table.php`
- `app/Support/EventScheduleChangeNotice.php`
- `app/Models/Event.php` (cast + `needsScheduleChangeNotice()`)
- `app/Http/Controllers/EventController.php` / `EventDesignController.php` / `EventSettingsController.php`
- `routes/web.php` (`events.schedule-notice.dismiss`)
- `resources/views/events/show.blade.php`
- `tests/Feature/EventWorkspacePhase8Test.php`
- Docs: this file

### Theme check
No global theme / layout / Tailwind / `emca-admin.css` changes (existing Bootstrap alert / badges / cards only).

### Manual verification
1. `php artisan migrate` (additive `schedule_change_notice_at`).
2. Published event → Edit invitation → change venue → save → open workspace → warning banner visible.
3. Dismiss → banner gone; `schedule_change_notice_at` null.
4. Draft venue change → no banner.
5. Event with 0 guests → analytics empty copy; with guests → rates row.
6. `php artisan test --compact tests/Feature/EventWorkspacePhase8Test.php` (6 passed).

### Known gaps / open questions
- Full suite not run here — please run `php artisan test --compact` when convenient.

## Phase 9 summary

### Scope (distribution / analytics / QR check-in)
- Entitlement gates on send: `EventEntitlements::assertCanSend` wired into `DispatchGuestMessages` + `OutboundMessageController` (leads blocked; full hosts keep pay-as-you-go).
- `EventAnalytics` aggregates (counts + open/RSVP/check-in rates + attending seats) used by workspace Analytics section.
- Check-in idempotency hardened with `lockForUpdate` transaction; bare numeric guest IDs rejected; policy `checkIn` enforced on door store; QR continues to encode opaque invitation token URL.
- Check-in staff / co-host ACL remains **out of v1** (deferred per architecture).

### Decisions & assumptions
- Pay-as-you-go without a package stays allowed for full hosts (existing MessageBilling behaviour). Package snapshots only change free allowance. Leads cannot send (middleware + entitlements).
- Staff-scope door roles stay deferred; committee door token path unchanged.

### Files touched (Phase 9)
- `app/Support/EventEntitlements.php` / `EventAnalytics.php`
- `app/Actions/DispatchGuestMessages.php` / `CheckInGuest.php`
- `app/Http/Controllers/OutboundMessageController.php` / `CheckInController.php` / `DoorController.php` / `EventController.php`
- `app/Models/Event.php` (`guestMatchingCode` rejects digit-only IDs)
- `resources/views/events/show.blade.php` (analytics via `$analytics`)
- `tests/Feature/EventDistributionPhase9Test.php` / `EventEntitlementsTest.php`
- Docs: this file

### Theme check
No global theme / layout / Tailwind / `emca-admin.css` changes.

### Manual verification
1. Full host without package can still send invitations if wallet covers (pay-as-you-go).
2. Lead posting invitations → redirected to become-host.
3. Workspace Analytics shows rates + attending seats when guests exist.
4. Scan / check-in twice → second denied; typing guest database id → denied.
5. Public invitation page QR `data-qr` is the `/i/{token}` URL.
6. `php artisan test --compact tests/Feature/EventDistributionPhase9Test.php` (+ related suites green in this run: 38 passed).

### Known gaps / open questions
- Co-host / check-in_staff ACL still out of v1.

## Phase 10 summary

### Scope (hardening / acceptance)
- Wrote [`02-security-review.md`](02-security-review.md) and [`03-final-report.md`](03-final-report.md).
- Full suite green: **532 passed**.
- Theme/global CSS/Tailwind unchanged; `resources/js/app.js` only has prior wizard helpers (template confirm + draft saved label).
- Regression fixes for `public_id` route-key eager loads, admin verify `forceFill`, webhook CSRF except + signature, and drifted Pest expectations (signup/subscription/Canva/logos).

### Files touched (Phase 10)
- `docs/event-module/02-security-review.md`, `03-final-report.md`, this file
- `app/Http/Controllers/Admin/EventController.php` (verify/reject forceFill)
- `app/Http/Controllers/MessageReportController.php`, `WalletController.php`, `DashboardController.php`, `Admin/MessageController.php`, `Admin/TransactionController.php`, `Admin/UserController.php` (`public_id` in eager loads)
- `bootstrap/app.php` (CSRF except `payments/webhook`)
- Tests: `AuthenticationTest`, `AdminBackOfficeTest`, `CanvaIntegrationTest`, `CardDesignTest`, `HostMessageReportTest`

### Theme check
- No `emca-admin.css` / Tailwind / global CSS edits.
- `resources/js/app.js`: event-wizard behaviour only (not a theme redesign).

### Manual verification
1. Read `02-security-review.md` + `03-final-report.md`.
2. `php artisan migrate` on Herd (additive columns from phases 2–8).
3. `php artisan test --compact` → 532 passed (confirmed this run).
4. Smoke list in `03-final-report.md` §5.

### Known gaps / open questions
- Real payment gateway brand/credentials.
- Co-host / check-in_staff if needed later.
- Optional: drop `status` from Event fillable after auditing writers.

## UI refresh (post Phase 10) — **Reverted** (2026-12-04)

Owner rejected the visual refresh. Removed `jp-event.css`, dashboard link, and chrome changes on wizard / list / workspace. Surfaces are back to native Emca cards, badges, nav-pills, and create-modal step badges. Phase 0–10 behaviour unchanged.

## Create modal two floating panels (2026-12-04) — **Done**

### Decision
Owner clarified: **no shared grey/white parent card**. Only two floating cards on the modal backdrop (grid gap 32px). Modal `.modal-content` is transparent.

### Structure
- Left card: title, close, steps, fields (scroll), actions
- Right card: live preview only (inner stage `#f5f7fb`)
- Both: white, 24px radius, soft shadow; float independently
- Desktop grid: `minmax(700px,1fr) 460px` (from 1200px); mobile stacks

### Files
- `resources/views/events/partials/create-modal.blade.php`
- `resources/views/events/index.blade.php` (draft “Continue editing”)
- `lang/sw.json`, tests, this file

### Manual verification
Hard-refresh → **New event**: two separate white cards over dimmed page; no big grey box around both.

## Create preview: floating card + flip (2026-12-04) — **Done**

### Decision
Live preview no longer sits in a white/grey box. Invitation card floats on the backdrop. **Show back / Show front** flips the card (UI-only sample back with QR placeholder + serial).

### Files
- `resources/views/events/partials/create-modal.blade.php`
- `lang/sw.json`
- `tests/Feature/FullScaleEventManagementTest.php`
- this file

### Manual verification
1. Hard-refresh → **New event**
2. Right side: invitation only (no panel behind it)
3. **Show back** / **Show front** flips the card on its **center axis** (not book-hinge)
4. Card height matches the left form panel height

## Create preview toolbar + sample lines (2026-12-04) — **Done**

- Live preview controls moved **below** the floating card.
- Removed sample card copy (`Familia ya…`, titles line, closing/contact, default headline) until the host types those fields. Form input placeholders unchanged.

## Global type size (2026-12-04) — **Done**

Owner asked for slightly smaller text across the system. Set `html` / `html[data-admin-theme="emca"]` to `font-size: 93.75%` so rem-based Host/Admin/Door/auth UI scales down a little. Guest invitation card CSS left alone.

### Files
- `public/admin/assets/css/emca-admin.css`
- `resources/views/layouts/auth.blade.php`
- `public/invitationtemplate/insectra-html/css/emca-brand.css` (marketing)
- this file

## Dynamic invitation messages by category (2026-12-04) — **Done**

### Decision
Group-based message templates in `config/event_messages.php` (6 menu groups + 8 category overrides). Primary subject is `{celebrant_names}` (bride/groom), not the organiser. Live create/edit preview auto-fills `message` when untouched; custom edits are preserved (`messageCustomized`). Existing vanilla preview JS kept (no Alpine).

### Files
- `config/event_messages.php`
- `app/Services/EventMessageService.php`
- `app/Http/Controllers/EventController.php` (`previewMessage` + empty-message fill on store)
- `routes/web.php` (`events.message-preview`)
- `resources/views/events/partials/create-modal.blade.php`
- `resources/views/events/edit.blade.php`
- `resources/views/events/partials/fields/card-wording.blade.php`
- `resources/js/app.js`
- `tests/Feature/EventMessageServiceTest.php`, `tests/Feature/EventWizardStep1Test.php`
- this file

### Manual verification
1. Hard-refresh → **New event**
2. Change **Type** → Message on the card auto-fills and live preview updates
3. Edit the message manually → changing type/title no longer overwrites it
4. Clear the message → auto-fill resumes
5. Wedding: fill bride + groom → message uses celebrant names

### Known gaps
- Celebrant fields beyond bride/groom (birthday honoree, graduate, etc.) still TBD — empty celebrant is cleaned from the sentence.
- Overrides cover 8 priority categories only; others inherit group text.

## Card type density for multi-line wording (2026-12-04) — **Done**

Compared physical sendoff sample (many stacked lines) with other event families. Reduced invitation card font sizes + vertical gaps in `public/css/invitation-card.css` and create-modal preview overrides so more wording fits without overflowing.

## Multi-line card wording (sendoff-style) (2026-12-04) — **Done**

### Decision
`config/event_messages.php` now holds stacked lines (kicker, invite, family/titles, message, headline, closing, contact) per group + category overrides. `hosts_source=family` uses bride/groom family lines on the card instead of the organiser. Family/celebrant fields panel opens for wedding, sendoff, birthday, graduation, baby_shower, funeral. Per-field customize flags still protect manual edits.

### Manual verification
1. Hard-refresh → New event → Type **Sendoff**
2. Expect auto: kicker `Mwaliko Wa SEND-OFF`, invite `wanayo furaha kukualika`, purpose message
3. Fill Bride’s family / Groom’s family / Bride’s name → hosts, second family line, headline update on preview
4. Edit invite manually → family/title changes do not overwrite that line

## Stacked lines for remaining categories (2026-12-07) — **Done**

Every active occasion now has its own kicker, invite line, purpose message, and closing. Family events (`hosts_source=family`) open the family/celebrant fields; hosted events keep the organiser name. `other` still uses the group fallback.

### Manual verification
1. Hard-refresh → New event
2. Switch Type through Kitchen party, Baptism, Christmas, Housewarming, Picnic, Corporate
3. Kicker and message change with the type
4. Family fields appear for housewarming and kitchen party, and stay hidden for picnic and corporate

## Next

Module phases **0–10 complete** + stacked invitation lines for all active categories on `feature/event-module`.

## "Who is this for?" names block (2026-12-07)

- Names are now typed in step 1, right after **Type**, in a block that changes by category (`config/event_messages.php` → `people_sets` + `people`; `EventMessageService::peopleFor()`). Categories that invite by organiser (corporate, picnic, ...) show no block.
- No migration: celebrant → `bride_name`, partner → `groom_name`, family one → `bride_family`, family two → `groom_family`. Hidden inputs are disabled, so they are neither submitted nor used in the preview.
- Card hosts line: `Event::cardHostsLabel()` prints `Familia ya {family_one}` for family categories when family one is typed; otherwise falls back to the account host (existing behaviour). The five card views and canva-edit use it; page titles, lists and messages still use `hostsLabel()`.
- `Event::weddingCardLines()` no longer repeats names already printed in the hosts, headline or guest-title lines (existing `HostWorkflowTest` assertion updated accordingly).
- Wedding `guest_title_line` default is now `Familia ya {family_two}`; the old titles text remains editable.
- Known gap: in the create preview an empty family shows the faded placeholder, while a saved card with no family falls back to the account host name.

## Card order, language and removed settings (2026-12-07)

- Card order (non-positioned cards) now follows the printed sample: kicker → hosts → invite line → guest titles / second family → guest name → dotted divider → message → headline (celebrant) → event title → date/venue/dress code/colours → closing line → contacts → QR/serial. Scene cards keep their own CSS `order`; positioned ("placed") templates keep their slots. The card-wording form fields follow the same order.
- Language: card wording config now uses English text as the translation key (like the rest of the app); Swahili lives in `lang/sw.json`. `EventMessageService::getLines()` translates for the current locale, so English UI → English wording, Swahili UI → Swahili. Wording is stored when the event is saved (in the creator's language); the family hosts line (`cardHostsLabel()`) is computed at render time in the viewer's locale.
- Removed from the form (columns kept, no migration): latitude, longitude, "Wedding ceremony details" (`ceremony_place`, `arrive_by`). `StoreEventRequest` keeps stored values for these four unless a client still sends them. Host / Partner / organisation inputs are hidden for categories that invite by family (the names come from "Who is this for?").
- Known gaps: event title still prints under the headline; guests who browse in a different language than the creator see the family line in their language.

## Positioned-card order fix (2026-12-07)

- The create/edit preview uses positioned text blocks (`CardTextSlots`). The invite line and guest-titles line now sit inside the hosts block (`.jp-card__hosts-group`), and the closing and contacts lines sit inside the date/venue block, so they move with those blocks and no longer pile up at the top of the card.
- New default positions follow the printed card: kicker 6%, hosts group 14%, guest 25%, message 34%, headline 42%, details 50%, footer 86%. Cards and templates with saved positions keep theirs.
- Event title is no longer printed on positioned or plain cards (it is still used on dashboards). Only classic scene artwork still shows it. "Event title" was removed from the text-block pickers.

- Default text positions moved down ~14% so the content block sits vertically centred (measured 143px above, 150px below on a 716px preview): kicker 16% (nudged up), hosts group 28%, guest 39%, message 48%, headline 56%, title 62%, details 64%. Saved positions are untouched.


## Host-typed wording with per-type guidance (2026-12-07)

- Replaces the auto-generated wording and the "Who is this for?" block. Nothing is generated or hard-coded into the card any more: the host types every line, and the faded text is only an example for the selected event type.
- New nullable column `events.hosts_line` ("Who is inviting", migration `add_hosts_line_to_events_table`, additive, rolled back by `down()`). `Event::cardHostsLabel()` prints it, and falls back to the account host when empty. Wedding / send-off / rehearsal-dinner examples name both families ("The families of {family_one} and {family_two}"); the guest-titles line is back to titles.
- `config/event_messages.php` now holds per-category *examples* (own wording for every active category, same card order) plus `samples` that fill the placeholders. `EventMessageService::examplesFor()` / `examplesMapFor()` replace `generateLines`, `peopleFor`, `familyHostsLine` and `variablesFromInput`. `CategoryCardWording::for()` merges those examples (hosts line and every card line) so other types no longer inherit wedding wording.
- Removed: `events.message-preview` route and controller method, store-time autofill, people block (`fields/people.blade.php`), host-block hiding, JS auto-generation. Bride/groom/family columns stay for old events (`weddingCardLines()` still prints them).
- Card wording fields (card order): event type on card, **Who is inviting** (new), invitation line, guest titles, message, headline, dress code, closing, contacts. The create/edit preview shows the category example faded for any empty line (`invitation-card` `placeholders` mode); real cards print only what the host typed.
- Tests: `EventMessageServiceTest` rewritten (own wording per type, both families, no leftover tokens, locale), `EventWizardStep1Test` (hosts line field, stored as typed, no generation), `HostWorkflowTest` assertion restored. Full suite: 543 passed.
- Known gaps: a saved card with an empty "Who is inviting" prints the account host, while the preview shows the faded example; examples are static samples (e.g. "Mr & Mrs Mollel"), not translated names.
- Follow-up: the "Event type on the card" line (kicker) no longer falls back to the category/template name. `Event::cardKicker()` returns only what the host typed; the `invitation-card` component hides an empty kicker (faded example only on the create/edit preview). Create, edit and design previews updated; `CardKickerTest` updated. The card headline still falls back to the template/"You are invited" text (unchanged).
- Mixed-language fix: the create form's autosave draft (`sessionStorage`) could restore Swahili text written by the old auto-generator, so the card showed Swahili lines while the UI was English. The draft key is now `emca-event-create-draft-v2`, so stale drafts are ignored. Dev DB checked: no saved event holds generated Swahili wording.
- "Hosted by" credit (2026-12-07): new `events.show_hosted_by` boolean (migration `add_show_hosted_by_to_events_table`, additive, default false so existing cards do not change). Switch "Credit the host on the card (Hosted by)" sits under the host/partner/company fields (default on for new events). `Event::cardHostedBy()` returns host name, "host & partner" or the company name (`hostsLabel()`); the card prints "Hosted by …" as the last line of the details block (after contacts, before QR), also in the create/edit/design live previews. Skipped when it equals the typed "Who is inviting" line. When the switch is on and "Who is inviting" is empty, the top line stays empty instead of repeating the account host (`cardHostsLabel()`); with the switch off the old fallback applies. Decision to confirm: default (on for new, off for existing) and wording/position.
- Fix found on the way: the create-form JS picked the toggle's wrapper `div` (the `x-toggle` copies `data-*` attributes to wrapper and input), so the company-name switch never enabled the organisation field in the preview. It now targets `input[data-organization-host-toggle]`.
- Faded placeholders in event forms: the global admin rule `.form-control::placeholder { color: var(--bs-body-color) }` made example text as dark as typed text. `public/admin/assets/css/emca-admin.css` now sets `[data-event-form]` input and textarea placeholders to `var(--bs-secondary-color)` (theme token, opacity 1). Scoped to event forms only; no other page or global rule changed. Checked in the light theme; dark theme not checked yet.
- Still open: fixed card labels (e.g. "Dress:", "Contacts", "You are invited") follow the viewer's language on the guest page, while typed lines stay in the creator's language.
## Text positions removed from the event form (2026-12-07)

- The numeric "Text positions" panel (block picker, Top/Left/Width/Height, Align, reset) is gone from the create-event form. Text blocks are moved only by dragging them on the live card preview, as before.
- The saved positions still travel in the hidden 	ext_slots field (data-create-slots), so the card keeps the dragged layout on save.
- create-modal.blade.php: removed the panel markup and the unused slot-label list. esources/js/app.js was not changed: its create-slot inputs are looked up with null-safe guards, so drag/select keeps working without them.
- Not changed yet: the Edit invitation designer (events/design.blade.php) and the template editor (	emplates/canva-edit.blade.php) still show their Text positions panels. Decide whether to remove them there too.
- Tests: CardDesignTest now asserts the panel is absent and the drag hooks and hidden field are present. Narrow run (CardDesignTest, EventWizardStep1Test, EventHostedByTest, CardKickerTest): 37 passed.

## Directions link for guests (2026-12-07)

- The existing optional `maps_url` ("Maps link (optional)") now reaches guests: the invitation page shows a "Get directions" link with the location icon (`fa-light fa-location-dot`) under the "This card is for" text, only when the host gave a link. Nothing is shown when it is empty. No new columns; validation is unchanged (Google Maps link or coordinates, still optional).
- `Event::mapsLink()` returns a safe link: web links as typed, plain "latitude, longitude" turned into a Google Maps search link, anything else (for example `javascript:`) returns null. The host's event page uses it too, with the same icon.
- The link is on the page only; it is not printed on the card, so downloaded/printed cards are unchanged.
- Tests: `EventMapsLinkTest` (link shown with icon, hidden when empty, coordinates converted, unsafe values never linked). Narrow run: 32 passed.
- Gap: the link is not added to SMS/WhatsApp invitation messages (cost and wording decision pending).

## Create modal: close button, start again, no autosave (2026-12-07)

- The close "X" in the New event modal is now a round button in the theme's deep red (`--bs-danger`) with a white cross; a round "Start again" (refresh) button sits next to it (`emca-create-event-icon-btn` styles, scoped to `#createEventModal`, icons from the admin icon set).
- "Start again" asks for confirmation, then reloads the page with `?new=1` so the form, preview, step and text positions return to a clean state. Nothing is stored.
- Browser autosave (`sessionStorage`) and the "Saved at" stamp are removed from the create form (no `data-event-draft`). Work is kept only when the host presses "Save draft", which saves a draft event on the server. Profile forms keep their own draft behaviour.
- Fix: the host event page used the marketing icon class for the map link; it now uses the admin icon (`fi fi-rr-marker`).
- Tests: `EventWizardStep1Test` and `EventCreateWizardTest` updated (reset button and red close present, autosave hooks absent). Narrow run: 22 passed. Front end rebuilt.

## Delete an event from the All events list (2026-12-07)

- Each event tile on `/events` has a round trash button (top right of the tile, outside the tile link) that posts to the existing `events.destroy` route after a confirmation naming the event ("Delete ":title" and its guest list? This cannot be undone."). Shown only when `EventPolicy::delete` allows it (owner).
- No backend change: `EventController::destroy` already authorises with the policy (404 for another host) and redirects to the list with "Event deleted.". Guests, pledges, tasks and other child rows are removed by their cascade foreign keys; wallet transactions and payment intents keep their rows with `event_id` set to null.
- Tests: `EventDeleteTest` (button only on own events, owner deletes event and guests, another host gets 404, anonymous redirected). 3 passed.
- Open question: deletion is permanent (no soft delete) and allowed for every status, including published and paid events. Decide whether to block or archive those instead.

## SweetAlert2 for every alert and confirmation (2026-12-07)

- `sweetalert2` was already a dependency (no new package). All alerts now go through one module, `resources/js/emca-swal.js` (own Vite entry, also imported by `app.js`) with its theme in `resources/css/emca-swal.css`. Every rule is under `.emca-swal`; nothing global changed.
- Theme: deep red confirm button (admin `--bs-primary` / public `--theme-color1`, fallback #940000), outlined cancel, theme ink/background tokens (so the admin dark theme follows), rounded popup, icons recoloured to the theme (no stock orange/green/blue).
- API: `window.emcaAlert(options)`, `window.emcaConfirm(options)` (resolves true/false) and `window.emcaSwal` (themed). Default labels come from `window.emcaSwalText` (`layouts/partials/swal-text`, translated, included by `admin-head` and the marketing layout).
- `form[data-emca-confirm]` confirmations (title `data-emca-confirm-title`, buttons `-ok` / `-cancel`) and the flash messages (`data-emca-swal`) are now handled in this module on every layout. The old copies in `emca-admin.js` and `app.js` were removed, and so was the Bootstrap fallback modal.
- Converted browser `confirm()` / `alert()` calls: delete event (list, edit, design), remove guest, start again, switching card (create form and design page; the change is held back from the form until answered), terms-not-accepted alerts (host and auth register), card download failure on the guest page. Sign out is now a confirm on a form instead of a Bootstrap modal (`logout-modal` partial deleted).
- Public pages now load the module, so the success/error flash on public pages (for example after an RSVP) actually shows as an alert; before, those hidden messages had no script to display them.
- Tests: `SweetAlertEverywhereTest` fails if any view or script uses `confirm(` / `alert(`, and checks host and public pages load the alerts; sign-out and back-office assertions updated. Full suite: 558 passed.
- Open question: flash alerts are centred dialogs with an OK button (existing behaviour). Say if you would rather have small toasts for success messages.
- Follow-up: the alert buttons are now the system's Bootstrap buttons (`btn btn-primary` confirm, `btn btn-light` cancel, `buttonsStyling: false`) coloured through Bootstrap's own `--bs-btn-*` variables in `emca-swal.css`, with `reverseButtons` (cancel on the left, confirm on the right). Same look on host and public pages.

- All events on phones (2026-12-07): measured at 360px (no horizontal scroll, tiles 338px wide). Added `text-break` to the title, hosts and venue so long unbroken words cannot push the tile wider, a thumb-sized (41px) delete button on screens under 576px with the first line kept clear of it,. Styles are scoped to `/events` (inline in `events/index.blade.php`). Could not take a screenshot because the Cursor window was minimised; layout was checked through DOM measurements only.
- All events, compact tiles (2026-12-07): tiles are now two per row (`col-6`) on phones and three per row (`col-md-4`) from 768px up. Under 768px the theme's large tile rules are overridden only inside `.emca-events-grid` in `events/index.blade.php`: smaller padding, gap and type, title limited to 3 lines, venue to 2, short date, delete button at the bottom-right. Checked at 360px (tile 161x162px, no horizontal scroll) and 800px (tile 234px wide, 3 per row) with screenshots.
- Template hover shows the real card (2026-12-07): in the New event modal, hovering a template in the step-2 list now shows a scaled copy of the live preview card painted with that template (artwork, font, photo, text positions) and the host's own wording, instead of a colour swatch with the name. The popup stays inside the screen. Pages without a live preview card keep the old swatch. Code: `setupTemplateHoverPreview` in `resources/js/app.js`, `.is-live` style in `events/partials/fields.blade.php`. The hover uses the same rules as the live preview, so what you see on hover is what the preview shows after you pick the template. Large artwork loads on first hover, so the first view can take a moment.
- Edit invitation matches New event (2026-12-07): `events/design.blade.php` now uses the same searchable template list with the real-card hover (the six-tile grid and "View more" are gone; "Browse all cards" stays as a button), the same card wording behaviour (category examples follow the Type field, and the preview now prints the invitation line, guest titles line, closing line and contacts, wedding lines and dress colour swatches), and moves text blocks by dragging on the preview only. The numeric "Text positions" panel was removed; a "Reset positions" button sits above the preview and the `text_slots` hidden field is unchanged, so saving works as before. Kept as they were: Edit card in Canva, Bring picture back, Pick from my templates, colours/font/layout, background and photo uploads, Back to the template look, Delete event, Save draft and Submit for verification. Test changes: the "six templates and View more" test in `CardDesignTest` now checks the searchable list, and the design page test no longer expects "Text positions". Not copied over: the front/back flip of the preview (the edit page keeps its own sticky preview layout).
- Edit invitation card frame now shared with New event (2026-12-07): the card frame (fixed portrait 360:560 fit, front/back flip with "Show back", dense type for long wording, colours copied to the back) moved into one Blade component `components/live-card-preview.blade.php` plus `resources/js/live-card-preview.js`, used by both the New event window and `events/design.blade.php`. This replaces the earlier note that the flip was not copied over. The New event window lost its duplicate CSS and fit/flip script; the markup hooks (`emca-create-event-preview-pane`, `data-preview-flip`, `data-preview-rotor`) are unchanged. On Edit invitation the frame is 34rem high on phones/tablets and fills the screen height (up to 50rem) and stays in view from 1200px up. Checked: New event card 460x716 (ratio 0.64) and flip works; Edit invitation card 456x709 at 1400px and 302x469 at 820px, no horizontal scroll.

- Edit invitation words and layout follow New event (2026-12-07): the Edit invitation card printed the event title over placed cards; it now hides it unless the template is a scene card without placed text, exactly like New event and the guest card. Words were checked field by field with the same data in both screens (same fields, same faded samples). The real difference was layout: events saved before the new standard text layout still carried old positions, so text blocks overlapped (headline over the invitation and guest-title lines). On opening Edit invitation, if text blocks overlap and the template/standard layout overlaps less, the positions are set to the New event layout, a notice says so, and nothing is saved until you press Save (Reset positions still does this on demand). Layouts that do not overlap are left alone. Code: events/design.blade.php, string added to lang/sw.json.

- Guest card: readable, one size, QR and number in a fixed place (2026-12-07): (1) The public site theme was restyling the card's text (grey colour, other font, 16px size), so wording was hard to read on dark templates; the card now resets those (.jp-card :where(p, h2, div, span) in invitation-card.css). (2) Placed cards now size every piece of text, the QR and the gaps as a share of the card's own width (cqi), at a fixed 9:14 shape. Before, the host's preview, the New event window and the guest page each used a different shape (9:14, 9:14 and 3:4.2) and rem text, so a layout that looked right in the preview overlapped on the guest card. The preview's own 'dense type' overrides now skip placed cards. (3) The card number and QR have a fixed spot (bottom centre, inside the border) and are no longer a draggable slot: footer was removed from CardTextSlots keys/defaults and from the Edit saved card list; old saved footer positions are ignored. New event and Edit invitation previews show a sample QR and EM-000000 so the host sees where they go. (4) Standard text layout re-tuned for the new type sizes (details end at about 77%, footer starts at about 78%); Edit invitation checks the footer as well when it looks for overlaps. (5) Kicker and headline lettering use the accent mixed 60/40 with the ink; checked on all 621 templates: ink on paper is at least 6.7:1, accent on paper was below 3:1 on 157 templates and is now at least 3.99:1. (6) Guest page card is at most 26rem wide and centred; print and PDF are unchanged (148mm wide). Events saved before this keep their old text positions until the host opens Edit invitation (the overlap check then offers the standard layout and nothing saves until Save). Test added in CardDesignTest.

## Decisions (host navigation) — 2026-12-08

| Topic | Decision |
|-------|----------|
| New event | Full create flow: Event info → Template → Guests (draft) → RSVP → Preview / pay / submit |
| Edit invitation | Card only (wording, template, colours, positions, Canva, photos). No Guests / RSVP / Messages / Door |
| Workspace | Not one long page. Overview is a hub. Each module has its own page/form |
| Day-to-day finisher | Workspace modules (Guests, Door, Messages, Settings, …), not Edit invitation |

### Phase 11 — Workspace modules as independent pages

| Slice | Scope | Status |
|-------|-------|--------|
| 11.1 | Guests page + Overview link + menu; guest redirects land on Guests | **Done** (2026-12-08) |
| 11.2 | Door + Messages + Settings pages | **Done** (2026-12-08) |
| 11.3 | Analytics + Committees + Package/wallet | **Done** (2026-12-08) |
| 11.4 | Pledges / Budget / Tasks / Vendors (module-gated) | **Done** (2026-12-08) |
| 11.5 | Overview hub only (remove leftover long sections from `show`) | **Done** (2026-12-08) |

### Phase 11.1 done (2026-12-08)
- Guests moved to `GET /events/{event}/guests` (`events.guests.index`).
- Overview keeps a short Guests card + module pill link; full guest forms/list/groups are gone from `events/show`.
- Sidebar Guests item and guest store/update/destroy/import/token/group redirects land on the Guests page.
- Files: `GuestController`, `GuestGroupController`, `EventController@show`, `routes/web.php`, `events/guests.blade.php`, `events/partials/workspace-guests.blade.php`, `events/show.blade.php`, `layouts/partials/admin-menu.blade.php`, `guests/edit.blade.php`, `lang/sw.json`, guest/workspace tests.
- Manual check: open an event → Overview shows Open guests → Guests page has add/import/list/groups → sidebar Guests is active → other host gets 404 on Guests URL.

### Phase 11.2 done (2026-12-08)
- Door → `GET /events/{event}/door` (`events.door`); check-in redirects land there.
- Messages → `GET /events/{event}/messages` (`events.messages.index`); prepare/reminder redirects land there; preview back link updated.
- Settings → `GET /events/{event}/settings` (`events.settings`); cancel/archive redirects land there.
- Overview keeps short Open door / Open messages / Open settings cards + updated module pills and sidebar.
- Files: `CheckInController`, `OutboundMessageController`, `EventSettingsController`, `EventController@reminder`/`rotateRegistration`, routes, `events/door|messages|settings.blade.php`, `events/partials/workspace-*.blade.php`, `events/show.blade.php`, `admin-menu`, `lang/sw.json`, related tests.
- Manual check: Overview → Open door / messages / settings; sidebar links active; other host 404; check-in and prepare message return to their pages.

### Phase 11.3 done (2026-12-08)
- Analytics → `GET /events/{event}/analytics` (`events.analytics`).
- Committees → `GET /events/{event}/committees` (`events.committees.index`); door/add-guest redirects land there.
- Package/wallet → `GET /events/{event}/billing` (`events.billing`); package purchase redirects there.
- Overview keeps Open analytics / Open committees / Open package teasers + pills; sidebar Analytics / Committees / Package and wallet point at the new pages.
- Records (and pledges/budget/tasks/vendors) stay on Overview for now (11.4 / 11.5).
- Files: `EventController@analytics`/`billing`, `EventCommitteeController@index` + redirects, `EventPackageController`, routes, `events/analytics|committees|billing.blade.php`, `events/partials/workspace-{analytics,committees,billing}.blade.php`, `events/show.blade.php`, `admin-menu`, `lang/sw.json`, related tests.
- Manual check: Overview → Open analytics / committees / package; sidebar active; other host 404; buy package returns to billing; door link actions return to Committees.

### Phase 11.4 done (2026-12-08)
- Pledges → `GET /events/{event}/pledges` (`events.pledges.index`); store/update/destroy land there; pledge-note preview back link updated.
- Budget → `GET /events/{event}/budget` (`events.budget.index`); budget-item redirects land there.
- Tasks → `GET /events/{event}/tasks` (`events.tasks.index`); task redirects land there.
- Vendors → `GET /events/{event}/vendors` (`events.vendors.index`); vendor redirects land there.
- Overview keeps Open pledges / budget / tasks / vendors teasers + pills; sidebar links updated. Records stay on Overview (11.5).
- Files: `PledgeController`, `BudgetItemController`, `EventTaskController`, `VendorController`, Store* Form Requests, routes, `events/{pledges,budget,tasks,vendors}.blade.php`, `partials/workspace-*`, `events/show.blade.php`, `admin-menu`, messages preview, dashboard budget link, `lang/sw.json`, related tests, this file.
- Manual check: Overview → Open each module; sidebar active; other host 404; create/edit rows return to the module page.

### Phase 11.5 done (2026-12-08)
- Overview (`events.show`) is hub-only: status/summary, invitation preview, module teasers + pills. No Records section and no module forms.
- Removed sidebar/pill Records anchors. Signup link CTA points to Guests (copy control lives there).
- `EventController@show` no longer loads billing/wallet summary.
- Files: `events/show.blade.php`, `EventController@show`, `admin-menu`, related tests, this file.
- Manual check: open an event → short hub with Open * cards only; no `#records`; Guests still has signup link + copy.
- Phase 11 complete.

### UX polish (2026-12-08) — Back to overview
- Shared `x-event-back` button (arrow + light button) on all workspace module pages, Edit invitation, event edit, guest edit, and message preview.
- Subheading keeps type/status context; the overview return is a proper action button (`Back to overview` / `Rudi kwenye muhtasari`).
- Manual check: open Guests/Door/Messages/… → top-right **Back to overview** returns to that event’s hub.

### Fix (2026-12-08) — Glow show/hide toggles
- Cause: `data-guest-list-toggle` click handler lived only on Guests; after the workspace split, Committees/Pledges/Budget/Tasks/Vendors/Messages/Door had the glowing buttons but no JS.
- Fix: `setupGuestListToggles()` in `resources/js/app.js` (built via Vite). Committee edit-toggle guarded so it only binds once.
- Manual check: hard-refresh, open Committees → **Show committees** expands; same for pledges/budget/tasks/vendors/messages/arrivals.

### UX polish (2026-12-08) — Overview invitation card size
- Overview preview uses the existing `compact` invitation-card mode and a max-width ~phone preview (`22rem`), same idea as Edit event live preview — not full-bleed in a wide column.

### UX polish (2026-12-08) — Overview hub card + module arrangement
- Card column `col-lg-4` (no tiny `22rem` cap) so the invitation matches ~module-box width.
- Beside (`col-lg-8`): Door, Messages, Guests, Settings, Analytics, Package in `col-md-6` — each box ~same width as the card / bottom `col-lg-4` teasers.
- Below: gated modules only (Committees / Pledges / Budget / Tasks / Vendors).
- File: `resources/views/events/show.blade.php`.
- Manual check: Overview → card readable beside a 2-col module grid; boxes not stretched full remaining width.

### UX polish (2026-12-08) — Overview snapshot trim
- Single Overview card: badges + optional cover/description + 4 stat tiles only.
- Removed in-card “Overview” heading, date/timezone/venue (kept in page subheading), Export RSVP / Guest signup (live on Guests), and Waiting/pledges line (RSVP detail stays on Guests teaser).
- Pills kept; switched Overview module nav from washed-out `nav-pills` to existing `emca-filter-pills` so light mode shows bordered chips (same as Admin/Host filters).
- Manual check: Overview top = badges + stats; Guests page still has Export + signup link; light mode pills look like chips with Overview active.

### UX polish (2026-12-08) — Faded placeholders everywhere (Host/Admin/Auth)
- Cause: `styles.css` sets `.form-control::placeholder` to `--bs-body-color` (same as typed text). Only `[data-event-form]` had been corrected earlier.
- Fix: `emca-admin.css` now fades all `.form-control` placeholders under `data-admin-theme="emca"` to `--bs-secondary-color` (dark: rgba white ~55%). Auth card placeholders use `#8a8d93` (same muted tone as marketing `emca-brand.css`).
- Marketing/guest pages already had global `::placeholder { color: #8a8d93 }` in `emca-brand.css`.
- Manual check: Admin search, Guests search, Wallet reference, New event / Edit invitation examples, Login/Register — placeholders lighter than typed text.

### UX polish (2026-12-08) — Guests page list-first redesign
- Header: Back + Export only (no Edit invitation). No duplicate Guests h2.
- Layout: signup strip → RSVP stat tiles → always-open list with search / RSVP pills / VIP + Add guest & Import CSV collapse panels → groups collapsed behind Show groups.
- `GuestController::index`: `paginate(15)->withQueryString()`, `rsvp` filter, times in event timezone; WhatsApp/SMS translated.
- Dropped Show/Hide list and 5-row JS pager.
- Files: `events/guests.blade.php`, `events/partials/workspace-guests.blade.php`, `GuestController.php`, `lang/sw.json`, GuestList/GuestDuplicate/EventGuestManagement tests.
- Manual check: list visible; Add/Import expand; RSVP/VIP/search + page 2 keep query; other host 404.

## Phase — Pledge-gated invitation card (2026-12-08) — **Done (v1 interim)**

### Decisions locked
| Topic | Decision |
|-------|----------|
| Pay channel | Target gateway later; **v1 = off-app pay** |
| Confirm | Host marks pledge **`Received`** |
| Host notify | SMS to host account phone when guest taps “I have paid” |
| Card issue | Only after **`Received`** (`card_issued_at`) |
| Scope | `pledges` module **or** category slug `contribution` |
| Manual / CSV | Same withhold until Received |
| Amounts | Host **`event_pledge_tiers`**; join requires a tier |

### Implementation notes
- Guests still get unique `token`/`serial` rows for uniqueness; public `/i/{token}` and share links stay locked until `card_issued_at`.
- Claim flow: `/claim/{claimToken}` → report paid → host SMS → mark Received → `IssueGuestCard`.
- Existing guests backfilled `card_issued_at` in migration.
- Host Add: tier required only when the event already has tiers; otherwise guest waits without a pledge until host records/Receives one.
- Door check-in rejects codes for guests whose card is not issued.

### Files touched
- Migrations: `event_pledge_tiers`, guests `claim_token`/`card_issued_at`, pledges `pledge_tier_id`/`guest_reported_paid_at`
- Actions: `EventPledgeGate`, `IssueGuestPass`, `IssueGuestCard`, `ConfirmPledgeReceived`, `NotifyHostGuestPledgePaid`
- Controllers/requests/routes: registration, guests, pledges, `GuestPledgeClaimController`, `PledgeTierController`
- Views: `events/register`, `events/pledge-claim`, workspace guests/pledges
- `lang/sw.json`; tests: `PledgeGateTest`, `EventRegistrationLinkTest`, `PledgeTest`
- Docs: this file

### Theme check
No global theme / layout redesign; marketing layout reused for claim page; workspace cards/forms follow existing pledges UI.

### Manual verification
1. `php artisan migrate` (Herd DB) for the three additive migrations.
2. Event with Pledges on → Pledges page → add levels (e.g. VIP 100,000).
3. Open guest signup link → pick tier → land on claim page (no invitation card yet).
4. Tap “I have paid” (host needs phone) → host SMS → mark pledge Received → Open invitation works; Guests list shows Copy link / WhatsApp.
5. Other host → pledge-tier routes 404.
6. `php artisan test --compact tests/Feature/PledgeGateTest.php tests/Feature/EventRegistrationLinkTest.php tests/Feature/PledgeTest.php` (and guest suite as needed).

### Follow-up (2026-12-08) — CSV import tiers + regression
- Template adds `pledge_tier` when the event is gated; import matches label or amount; sole tier fills empty cells.
- Unknown / missing tier (when multiple exist) → per-row import error; cards still withheld until Received.
- Public join limited to **Published** events; tests pointed at Guests/Door pages after Overview split.
- Files: `ImportGuests`, `GuestController`, `EventRegistrationController`, workspace-guests copy, related tests, `sw.json`.
- Manual: download template on a pledges event with levels → fill `pledge_tier` → import → guests show Waiting for payment + pending pledges.

### Follow-up (2026-12-08) — Host pay channels + door link polish
- **A.** Per-event `contribution_pay_accounts` (M-Pesa, Airtel, Mixx by Yas, HaloPesa, CRDB, NMB) edited on Pledges; shown on `/claim/{token}`. Emca still does not collect guest money.
- **B.** Committees door UX: Active door links strip, Copy, WhatsApp, Renew (rotate token), Revoke.
- **C.** Aggregator SDK **not** wired (needs brand + credentials). Channels = host till/bank display; `PaymentGateway` remains manual/simulated for Emca wallet/packages until a provider is chosen (Selcom / AzamPay / ClickPesa / …).
- Files: migration `contribution_pay_accounts`, `EventContributionAccounts`, PledgeController`updateAccounts`, claim + pledges/committees views, `Guest::doorUrl`/`doorWhatsAppUrl`, rotateDoor route, tests, `sw.json`, `config/emca.php` notes.
- Manual: Pledges → save Lipa/CRDB → claim page shows them; Committees → door committee → Give link → Copy/WhatsApp/Renew/Revoke.

### Follow-up (2026-12-08) — Door staff SMS OTP
- `/door/{token}` shows OTP challenge until the staff guest verifies a code sent to their roster phone (session-bound).
- Host cannot Give/Renew door link without a phone; check-in `store` redirects if unverified.
- Files: `DoorController`, `DoorStaffSession`, `SendVerificationCode::DoorStaff`, `doors/verify`, committees copy, `DoorStaffTest`, `sw.json`.
- Manual: Give door link to guest with phone → open link → Send SMS code → enter code → check-in works; forwarded link without OTP cannot check in.

### Follow-up (2026-12-08) — Polish backlog (no aggregator)
Decisions:
| Topic | Decision |
|-------|----------|
| Payment aggregator | Deferred (no brand/credentials yet) |
| Event delete | Draft / unpaid early statuses **hard delete**; published / completed / cancelled / paid pending → **archive** first; second delete on archived removes for good |
| Flash UX | Success → SweetAlert2 **toast** (top-end); errors/warnings/confirms stay centred dialogs |
| Text positions | Removed numeric panel from Canva edit (drag + Reset only), matching New event / Edit invitation |
| Directions in messages | `Guest::invitationMessage()` appends `Directions: {mapsLink}` when set (SMS / WhatsApp / dispatch) |

Files: `EventController@destroy`, `Event::archivesInsteadOfDeleting`, `EventStatusTransition` (pending → archived), `emca-swal.js` / `emca-swal.css`, `canva-edit`, guests message, index/design delete copy, tests, `sw.json`, this file.

Manual:
1. `npm run build` (toast JS/CSS).
2. Delete a draft → gone; delete a published event → archived + toast; delete again → gone.
3. Success flash after save → corner toast; delete confirm still a dialog.
4. Edit saved Canva card → no Top/Left/Width fields; drag + Reset positions.
5. Guest with maps link → WhatsApp/SMS text includes Directions URL.

### Follow-up (2026-12-08) — Canva popup + seed artwork
Decisions:
| Topic | Decision |
|-------|----------|
| Embed Canva in Emca URL | **Not possible** (Canva Connect has no iframe editor) |
| Open UX | Sized **popup** (`data-emca-canva-open`); Emca tab stays; fallback same-tab if blocked |
| Seed into Canva | No `canva_design_id` + Emca PNG → asset upload + `createDesign(asset_id)`; existing design id reopens |
| Return | Return Navigation landing (`canva.returned`) closes popup + refreshes opener; **Bring picture back** kept |

Portal / env:
- Enable Return navigation + Return URL → `/auth/canva/callback`
- Add scope `asset:write` (default `CANVA_SCOPES`); hosts must **reconnect Canva once**
- Optional: `CANVA_RETURN_NAVIGATION=true` after portal is set

Files: `CanvaClient`, `OpenCanvaEditor`, `CanvaController` + `canva/returned`, popup JS in `app.js`, Canva Blade links, `CanvaIntegrationTest`, `.env.example`, this file.

Manual:
1. Reconnect Canva (new scope).
2. Event with card artwork, no design id → Edit in Canva → popup → picture on canvas.
3. Return in Canva → popup closes → design page shows new PNG.
4. Bring picture back still works without Return.

### UX polish (2026-12-08) — Alerts (toast)
- Flash success → green bottom toast; flash error → red bottom toast; slide-up animation.
- Confirm/alert action buttons are text-only (no check/cross icons); other system buttons keep icons.
- Event module Open CTAs (show) and workspace action buttons (guests, settings, pledges, budget, tasks, vendors, committees, door, design, messages, analytics) use Flaticon icons matching the sidebar.
- Timer pauses while the pointer is over the toast, resumes on leave.
- Confirm dialogs keep centred modals; alert/confirm buttons stay text-only.
- Files: `emca-swal.js`, `emca-swal.css`. Manual: save something → green toast bottom-left (raised, pop animation); trigger validation/error → red; hover toast to keep reading.

### UX polish (2026-12-08) — Nested sidebar tree
- Restored original chevron / submenu hover behaviour; tree spine is drawn on the open parent `li` (`::before`) so the line joins main module → submodules, with short ticks on child links.
- Emca tint `#940000` / dark `#ffd6d6`. `main.js` keeps `.open` on both `<a>` and `<li>` so the spine hides when collapsed.
- Manual: hard-refresh → open Transactions/Events → continuous red line from under the parent icon into each child (not dashes alone).

### UX polish (2026-12-08) — Door check-in UI
- Shared body: `events/partials/door-checkin-body.blade.php` used by staff `/door/{token}` and host Door workspace.
- Kept **simple** to match Guests/workspace theme: normal `card` + `card-header` / `card-body`, Bootstrap alerts for admit/deny, same KPI tiles as Guests, plain arrivals list (no nested bubble cards / pills / Live chip / marketing masthead).
- Scanner: compact dark stage (~14×10rem, centred) so it does not dominate the page; Open camera + card number fields use normal buttons/inputs.
- Extra Door CSS stripped back in `emca-admin.css` (functional scanner/OTP only). OTP verify page also uses plain card header.
- Controllers pass `checked_in_count` / `attending_count` / `guests_count`; arrivals include party/table.
- Manual: hard-refresh host Door + staff door → should feel like other event modules, not a separate “AI” skin.

### Follow-up (2026-12-10) — Phone preview flip
- Phone New event flip failed because Vite `public/hot` pointed at `emcainvitation.test:5173` (unreachable on LAN). Use built `/build` assets for phone (`npm run build`, no `public/hot`).
- Live preview: tap card or Show back; Safari `-webkit-` flip prefixes in `live-card-preview` component + `live-card-preview.js`.

### Follow-up (2026-12-10) — Glow / bounce (original targets only)
- Bounce/glow stays on the original surfaces only: `a.card.emca-event-tile` (`emca-event-beat`) and collapsed `[data-guest-list-toggle]` (`emca-guest-beat`). Not applied to every button/card.
- Shared buttons keep normal `waves-effect` ripple (theme default), without the pulse animation.

### Follow-up (2026-12-10) — Responsiveness (phone / tablet / desktop)
- **New event modal:** on ≤991px preview is compact (not full `90vh`); preview stacks first; form actions stack on ≤575px.
- **Edit invitation:** live preview height scales with viewport (`70vw` / `78vw` caps).
- **Door scanner:** stage stays visible after Close camera; grows with `.is-scanning` while camera is open; controls/status stay centred and capped.
- **Vite LAN:** `vite.config.js` binds `host: true` and sets HMR host to LAN IPv4 (or `VITE_DEV_HOST`); for phone testing prefer `npm run build` + no `public/hot`.
- **Camera note:** Safari needs a secure context (HTTPS). Plain `http://IP:8000` can show the page but will refuse `getUserMedia` — type the card number, or use HTTPS (Herd / share).

Manual check: 360 / 768 / desktop — New event flip + steps, Door open/close camera + type code, Edit invitation preview.

### Follow-up (2026-12-10) — Forms vs pages (auditor hybrid UX)
**Decision:** Module **list/browse** stays on dedicated Phase 11 pages; **create/full edit** uses Bootstrap modals (same Emca pattern as New event); **one-field / destructive toggles** stay inline (Mark done, status select, rotate/revoke door link, delete confirms).

| Stay page | Modalized create/edit |
|-----------|------------------------|
| Overview, Door, Analytics, Settings, Messages, Design, Billing purchase | Guests (add/edit/import/group), Tasks, Vendors, Budget lines, Pledges, Committees |

- Guest edit page retired: `events.guests.edit` redirects to Guests index `?edit={id}`; validation reopens via `?modal=` / `?edit=`.
- Door link copy/rotate/revoke remain on committee cards (not inside the edit modal).
- No new endpoints; no global theme changes.

**Files:** workspace + `events/partials/modals/guest-*.blade.php`; Form Request redirect URLs; `GuestController@edit`; tests `GuestDuplicateTest`, `EventCommitteeTest`, `DoorStaffTest`.

**Manual verification**
1. Guests → Add / Import / Groups open modals; Edit opens edit modal; remove still confirms inline.
2. Tasks/Vendors/Budget/Pledges → Add opens modal; Edit via `?edit=`; Mark done / status stay on card.
3. Committees → Create/Edit modals; door copy/renew/revoke still on card after door assign.
4. `php artisan test --compact tests/Feature/GuestDuplicateTest.php tests/Feature/EventCommitteeTest.php tests/Feature/DoorStaffTest.php`

### Follow-up (2026-12-10) — App header search + live clock
- Top bar (host `dashboard` + admin layouts): **quick search** for modules/actions (`AppQuickNav` + client filter) and **live date/time** (timezone from `config('app.timezone')`).
- Existing header items kept (nav links, locale, theme, wallet, user menu; admin record search via Enter → `admin.search`).
- Files: `AppQuickNav`, `app-header-search`, `app-header-clock`, layouts, `emca-admin.css` (scoped), `resources/js/app.js`, `AppHeaderToolsTest`, `lang/sw.json`.
- Manual: type “guests” / “wallet” in header → jump; clock ticks; admin Enter with 2+ chars opens record search; mobile still shows compact search.

### Follow-up (2026-12-10) — Header clock / suggestions / logout confirm
- Clock + search no longer depend on Vite `app.js`: classic `public/admin/assets/js/emca-header.js` on host + admin layouts (ticks every 1s; focus/input shows suggestions).
- `AppQuickNav` keywords expanded (EN + SW: wageni, pochi, matukio, …) so typing system terms jumps to the right place.
- Host + admin Sign out share `layouts.partials.sign-out-form`: button `data-emca-sign-out` closes the user dropdown, then calls the same `window.emcaConfirm` (admin SweetAlert) on `document.body`, then native form submit (bypasses submit-listener race).
- Host top-nav Overview/Events/Templates remain removed (sidebar + search only).
- Files: `emca-header.js`, `sign-out-form`, layouts, `emca-ajax.js`, `emca-swal.js`, `AppQuickNav`, `AppHeaderToolsTest`.
- Manual: hard-refresh → seconds tick; search suggestions; host Sign out → same SweetAlert as admin.

### Follow-up (2026-12-10) — Admin 404 on phone (`artisan serve`)
- Cause: theme folder `public/admin/` + `index.php` made PHP’s built-in server set `SCRIPT_NAME=/admin/index.php` and `PATH_INFO=/users` (etc.), so Laravel saw `/users` instead of `/admin/users` → custom 404 (“not on the guest list”).
- Fix: project `server.php` serves only real files (`is_file`) and forces `/index.php`; moved theme `public/admin/index.php` / `index.html` aside to `storage/app/theme-admin-bak/`. Asset URLs `admin/assets/...` unchanged.
- Manual: restart `php artisan serve --host=0.0.0.0 --port=8000` → phone open `/admin/users`, `/admin/search`, `/admin/events` (login redirect if signed out; pages load when signed in as admin).

### Follow-up (2026-12-10) — Toast titles Successful / Denied
- Success flash title: **Successful** (was Saved). Error/denied flash title: **Denied** (was Something went wrong / Not saved).
- Applies host `x-flash`, marketing session flashes; SW: Imefanikiwa / Imekataliwa.
- Colours: success toast = green (`#1b7f3a`); denied/error toast = clear red (`#c62828`, not brand maroon) — border, bg, icon, title, timer.
- Files: `flash.blade.php`, `marketing.blade.php`, `emca-swal.css`, `lang/sw.json`, `AppHeaderToolsTest`.
- Manual: success → green “Successful”; reject → red “Denied”.

### Follow-up (2026-12-10) — Mobile top bar priority
- Phone (&lt;768): top bar keeps **menu + search + (host wallet icon / admin alerts) + account**; clock / locale / theme / dividers hidden.
- Tablet (md): clock time returns; wallet amount returns (ellipsis).
- Desktop (lg+): full bar (locale, theme, named account, full search in start).
- Locale + theme remain available on small screens inside the account menu (`app-header-account-extras`).
- Scoped CSS only under `emca-admin.css` (`.emca-header-end`, compact search, wallet chip).
- Manual: 360px → slim bar; 768 → clock+amount; desktop → full controls; Language/Theme in avatar menu on phone.

### Follow-up (2026-12-10) — Slim create wizard
- Wizard steps: **1 Event info → 2 Template → 3 RSVP → 4 Submit** (removed Guests + Preview steps).
- Live preview pane remains beside the form; Guests managed on workspace Guests page; card polish on Edit invitation.
- After create: redirect to `events.guests.index?modal=add` with status toast.
- Backend still accepts optional `draft_guests` if posted (no wizard UI).
- Files: `fields.blade.php`, `create-modal`, `publish`, `EventController@store`, `EventPublishChecklist`, wizard/full-scale/category tests, `lang/sw.json`.
- Manual: New event → 4 step badges; no Guests/Preview badges; save draft → Guests page with Add modal; live card still flips on the right.

### Follow-up (2026-12-10) — Analytics polish
- Analytics = **charts first**: RSVP doughnut, check-in gauge, capacity gauge (when max set), compact funnel bar. Dropped redundant rate/funnel/breakdown tiles; VIP + meal replies stay as compact links.
- Reuses host dashboard stack (`chart.js` + `apexcharts` + `emca-dashboard.js`); funnel uses `data-emca-style="compact"` (180px). No new package.
- Empty state CTAs to Add guest / Open guests; RSVP legend deep-links to Guests filters.
- `EventAnalytics` gains `maxAttendance`, `mealsAnswered`, `capacityLabel()`, `capacityPercent()`, `chart()`.
- Files: `EventAnalytics`, `EventController@analytics`, `workspace-analytics`, `analytics.blade`, `emca-dashboard.js` (compact bar), Phase8/Phase9 tests, `lang/sw.json`.
- Manual: guests → charts only (no rate tile grid); funnel shorter; VIP/meals line when relevant; empty → CTAs only.

### Follow-up (2026-12-10) — Settings polish
- Settings is no longer a read-only dump: editable **RSVP + visibility** (timezone, deadline, plus-ones, capacity, meals, public list) via `PUT events.settings.update`.
- Cleaned duplicate page H2 / invitation CTAs; signup card with Copy + link to Guests; Cancel/Archive stay in Danger zone with confirm.
- Files: `UpdateEventSettingsRequest`, `EventSettingsController@update`, `workspace-settings`, `EventSettingsTest`, route.
- Manual: Settings → change RSVP/public → Save → toast; other host 404; Cancel still confirms.

### Follow-up (2026-12-10) — Kamati kuu / ndogondogo / budget / vikao
- **Schema:** `committees.parent_id`; `committee_guest.role`; `committee_meetings` + `committee_meeting_guest` (soft deletes).
- **Backfill:** existing flat committees get a new root “Kamati kuu”; former peers become children; leaders → `chair`.
- **UX:** Committees page shows main officers, nested subs, door only on door sub-card; Record meeting modal with attendance.
- **Budget:** copy that kuu owns the budget; committee select labels Main / Sub.
- **Door:** assign/create door only for non-root (`parent_id` set); one door sub per event.
- Out of scope: member self-login, co-host ACL for officers, SMS meeting reminders.
- Tests: `CommitteeStructureTest`, updated `EventCommitteeTest` / `DoorStaffTest`.
- Manual: create Kamati kuu with officers → add Chakula + Door subs → budget line on sub → record kikao → door Give/Copy/Renew.

### Follow-up (2026-12-10) — Admin event review (P0–P2)
- Admin event **show**: payment status, enabled modules, timezone beside local time, SweetAlert confirms on verify/return-to-draft, transitions via `EventStatusTransition` (reject invalid).
- Admin event **list**: payment column + filter; **Pending review** filter pill.
- **Host workspace** link from admin show; super-admin may `view` an event (policy) and open host workspace read-only; mutating host Form Requests / `ManagesOwnedEvent` → 403. `EnsureUserIsHost` no longer redirects admins away.
- Host layout shows one **Back to admin** on the page head (right, under the top bar); with an event in the route it returns to `admin.events.show`, otherwise `admin.dashboard`.
- Files: `Admin\EventController`, `admin/events/show|index`, `EventPolicy`, `EnsureUserIsHost`, `ManagesOwnedEvent`, `AuthorizesOwnedEvent`, `layouts/dashboard.blade.php`, `EventPublishVerificationTest`, `EventPolicyMatrixTest`, `lang/sw.json`.
- Theme check: no global theme / Tailwind / layout redesign — admin Blade + existing confirm attrs only.
- Manual: Admin → Events → Pending review → open event → see Payment / Modules / timezone → confirm Verify; open Host workspace (GET ok) → **Back to admin**; attempt edit/save as admin → Denied/403.

### Follow-up (2026-12-10) — Admin edit host/lead → modal
**Auditor rule:** list on page; create/full edit in Bootstrap modal; Pricing / SMS / Subscriptions / Canva stay pages.

- Host/lead **Edit** on show opens `#editHostModal` (fields + location); index Edit → `show?edit=1`.
- `GET admin.users.edit` redirects to `admin.users.show?edit=1`; dedicated `edit.blade.php` removed.
- `UpdateHostRequest` uses `errorBag=hostEdit` and redirects failed updates to show `?edit=1`.
- Successful update returns to show (not index).
- Files: `UserController@edit|update`, `UpdateHostRequest`, `admin/users/edit-modal|fields|show|index`, `password-input` + `profile-location-fields` (`bag`), `AdminUserManagementTest`.
- Theme check: no global theme / Tailwind / layout redesign.

**Manual verification**
1. Admin → Hosts → open host → **Edit host** → modal → save → stay on show with toast.
2. Submit invalid phone/email → redirect to show with modal open (`data-emca-open`).
3. Hosts list **Edit** icon → show with modal open; Leads same for **Edit lead**.
4. `php artisan test --compact tests/Feature/AdminUserManagementTest.php`

### Follow-up (2026-12-10) — Admin event show polish
- Admin event **show** aligned with host-profile desk pattern: summary identity card, pending-review alert with actions, host account card, compact **invitation preview**, coloured payment/RSVP badges, billing empty state, guest count badge.
- Charges list capped at 8 latest rows (controller).
- Files: `admin/events/show.blade.php`, `Admin\EventController@show`, `lang/sw.json`, `EventPublishVerificationTest`.
- Theme check: no global theme / Tailwind / layout CSS — existing Emca cards/KPIs/`x-invitation-card` only.

### Follow-up (2026-12-10) — Sign-out SweetAlert reliability
- Sign-out no longer falls back to the browser `confirm` box when Vite is slow/missing.
- Classic scripts always load before `emca-ajax.js`: SweetAlert2 + `emca-swal-runtime.js` + `emca-swal.css`.
- Dropdown closes, then ~180ms delay, then SweetAlert opens on `body` (avoids vanishing with the menu).
- Files: `layouts/partials/ajax-script.blade.php`, `public/admin/assets/js/emca-swal-runtime.js`, `emca-ajax.js`, copied Swal assets, `AppHeaderToolsTest`.
- Manual: hard-refresh → Sign out → Emca SweetAlert every time; Stay signed in cancels; Sign out posts logout.

### Follow-up (2026-12-10) — Emca doodle backgrounds
- Doodle tiles the **page background** (`body` / `.app-wrapper`); cards and form fields stay solid white on top.
- Asset: `admin/assets/images/patterns/emca-doodle-bg.png` via `emca-admin.css`. Dark mode: no doodle.
- Covers host dashboard, admin, and door (`data-admin-theme="emca"`).
- Manual: hard-refresh → doodles behind white boxes; boxes themselves plain.

### Follow-up (2026-12-10) — Hero + wallet gradient cards
- Doodle strip (`background-image: none` on `.card`) was wiping custom gradients (higher specificity).
- Fix: exclude `.emca-hero-card` and `.emca-wallet-card` from the strip; use `.card.emca-hero-card` / `.card.emca-wallet-card` with explicit gradient `background-image`.
- Hero = maroon `#940000` → `#5c0000` + white text; wallet = black → maroon.
- Other cards stay solid white; doodle stays on page background only.
- Manual: hard-refresh → Admin dashboard Review top-ups card maroon; Host Wallet card black→maroon.

### Follow-up (2026-12-10) — Admin KPI tiles mobile (2-up)
- Admin KPI tiles use host-style 2-column mobile grid (`col-6` + CSS for ≤767px), matching host `emca-stat-tile` arrangement.
- Pages: event show, hosts, messages, top-ups, transactions, subscriptions; dashboard stats already had mobile 2-up.
- Files: those Blade views, `emca-admin.css` (scoped under `data-admin-theme="emca"`).
- Manual: phone width → tiles 2 across; tablet/desktop unchanged.

### Follow-up (2026-12-10) — Admin event show tables
- Guest / billing / messages on admin event show use the same `table table-hover align-middle` pattern as hosts, events list, and messages index (avatars on guests; billing + messages no longer list-groups).
- Layout: KPIs → details | billing → guests → messages; invitation preview removed.
- Files: `admin/events/show.blade.php`, this file.
- Manual: Admin → event show → review band beside card, then tables.

### Follow-up (2026-12-10) — Admin confirm copy + dedupe
- Status machine unchanged: host submit → `pending_review` → admin → `published`.
- Admin event show: **Confirm event** / **Return to draft** only in page actions; pending alert is text-only; host opens via Host account card only (no duplicate name button).
- Copy: Confirm event / Confirm this event? / Yes, confirm; flash **Event confirmed and published.**
- Host workspace shows waiting-for-admin-confirmation banner when `PendingReview`.
- Files: `admin/events/show`, `events/show`, `Admin\EventController@verify`, `lang/sw.json`, `EventPublishVerificationTest`, this file.
- Theme check: no global theme CSS.

**Manual verification**
1. Admin → pending event → one Confirm + one Return in header; alert has no buttons; Host account **Open** once.
2. Confirm → toast “Event confirmed and published.”; status Published.
3. Host workspace on pending event → yellow waiting banner.
4. `php artisan test --compact tests/Feature/EventPublishVerificationTest.php`

## Marketing templates gallery (2026-12-11) — **Done**

- Public `/templates` shows real `x-invitation-card` samples inside a matte cardstock sleeve (paper fiber, soft silk ribbon, arched rim — no cartoon foil); hover slides the card out slightly.
- Gallery “All” interleaves categories (round-robin); Christmas/birthday/Easter/gala… rotate; Signature/lead and wedding-ring trail within each category.
- Files: `templates/partials/card.blade.php`, `emca-brand.css` (`.emca-envelope`), `InvitationTemplate::scopeOrderedForGallery`, `CardDesignTest`.

## Marketing polish (2026-12-11) — Before/after + occasion accordion — **Done**

- Home only (`.emca-home`): printed-vs-phone **before/after** slider in “Why hosts switch”; **image accordion** for occasions.
- CSS scoped in `emca-brand.css` (marketing). No host/admin theme changes. No new packages.
- Files: `pages/partials/before-after.blade.php`, `occasion-accordion.blade.php`, `pages/home.blade.php`, `lang/sw.json`.
- Manual: hard-refresh `/` → drag compare; tap occasion panels; check 360px stack.

## Admin audit remediation (2026-12-11) — **Done**

### Decisions locked
| Topic | Decision |
|-------|----------|
| Host workspace | Removed — admin stays on `admin/*` |
| Publish | Host `intent=submit` → `published` (no admin Confirm) |
| Payment | Not a publish gate |
| Moderation | Laravel word-list V1 (SW+EN); block publish on fail; interface for Python later |
| Logs | `activity_logs` on admin event/user show |

### Files (high level)
- Policy / middleware: `EventPolicy`, `EnsureUserIsHost`, `ManagesOwnedEvent`, `AuthorizesOwnedEvent`
- Publish: `Event::statusForHostSave`, `EventStatusTransition`, host/admin controllers + Blade copy
- Moderation: `ContentModerator`, `WordListContentModerator`, `EventContentModerator`, `config/content_moderation.php`
- Activity: migration `activity_logs`, `ActivityLog`, `RecordActivity`, admin show views
- Tests: `EventPublishVerificationTest`, `EventStatusTransitionTest`, `EventPolicyMatrixTest`, `HostActivityLogTest`, `AdminUserManagementTest`

### Manual verification
1. `php artisan migrate` (additive `activity_logs`).
2. Admin → event show: no Host workspace / Confirm; Activity section present.
3. Host → Publish clean event → Published; Publish with blocked word → validation error, stays unpublished.
4. Admin → host show → Recent activity lists create/publish.
5. `php artisan test --compact tests/Feature/EventPublishVerificationTest.php tests/Feature/EventStatusTransitionTest.php tests/Feature/EventPolicyMatrixTest.php tests/Feature/HostActivityLogTest.php tests/Feature/AdminUserManagementTest.php`

### Known gaps / open questions
- Live **payment aggregator** brand + credentials still TBD (auto `Received` later).
- Soft rule only: preferring kuu members when picking sub members (not hard DB lock).
- Co-host ACL still out of v1.
- Admin Pricing / SMS / Subscriptions / Canva remain full pages (by design this phase).
- Python moderation adapter not wired yet (interface only).
- Legacy `pending_review` rows and `admin_verified_*` columns retained.

## Wave A Phase 1 — Seat plan + headcount (2026-12-11) — **Done**

### Decisions & assumptions
| Topic | Decision |
|-------|----------|
| Tables | Reuse `guests.table_name` (string); no `event_tables` in v1 |
| Headcount | `party_size` via presets Single=1, Couple=2, Group/Wakwe=custom 2–30 |
| Wakwe | Label alias for Group on wedding-related **slugs** only (not full legacy `menu_group=weddings`, which includes birthday); no new column |
| Module | Optional `seating` in `EventModules` (same gate as pledges/budget) |

### Files
- `app/Support/EventModules.php`, `GuestTicketPresets.php`
- `app/Http/Controllers/SeatingController.php`
- `app/Http/Requests/AssignGuestSeatRequest.php`, `RenameEventTableRequest.php`, `StoreGuestRequest.php` (ticket_preset)
- `StoreEventRequest` / `UpdateEventDesignRequest` module rules
- Routes + nav: `routes/web.php`, `admin-menu`, `AppQuickNav`, event show teasers
- Views: `events/seating.blade.php`, `seating-print.blade.php`, `partials/workspace-seating.blade.php`, `guest-ticket-preset.blade.php`, guest add/edit/import copy
- `lang/sw.json`
- Tests: `SeatingTest`, updates to `EventModulesCustomizationTest`, `EventGuestManagementTest`

### Theme check
No global theme / layout / `emca-admin.css` / brand CSS changes.

### Manual verification
1. Host with seating on → Seating → assign table names, rename, print cards.
2. Birthday (or non-wedding) guest modal: Single/Couple/Group only (no Wakwe).
3. Wedding category guest modal: Wakwe available; sets `party_size`.
4. Other host → seating routes 404; seating module off → 404.
5. `php artisan test --compact tests/Feature/SeatingTest.php tests/Feature/EventModulesCustomizationTest.php tests/Feature/EventGuestManagementTest.php`

### Known gaps / open questions (Wave A)
- ~~Rich public event page~~ → Phase 2 below.
- Guest Gala / gift registry / crew scanner codes still out of scope.

## Wave A Phase 2 — Rich public event page (2026-12-11) — **Done**

### Decisions & assumptions
| Topic | Decision |
|-------|----------|
| Surface | Enrich `/i/{token}` invitation page (+ light register header); no new anonymous `/e/{public_id}` URL |
| Schedule | No agenda table/JSON in v1 — show When from `starts_at`/`event_date`/`ends_at` + wedding card lines when present |
| Countdown | Client-side to `scheduleMoment()`; labels for happening now |
| Map | Link-only via `mapsLink()`; fallback to `latitude`/`longitude` when `maps_url` empty; no embed/API key |
| Timezone | Guest blades use `scheduleTimezone()` / `formatSchedule()` (not `config('app.timezone')`) |
| Dress / about | Page-level panels for dress (+ hex swatches) and `description`; keep card art as-is |
| Category | Pass `categorySlug` into `x-invitation-card` on guest page |

### Files
- `app/Models/Event.php` — `scheduleMoment()`, `formatSchedule()`, `mapsLink()` lat/lng fallback
- `resources/views/invitations/partials/event-details.blade.php`
- `resources/views/invitations/show.blade.php`, `events/register.blade.php`
- `lang/sw.json`
- Tests: `PublicEventPageTest`, `EventMapsLinkTest`

### Theme check
Scoped `.jp-event*` styles only inside invitation `@push('head')`. No `emca-admin.css` / brand token changes for this phase.

### Manual verification
1. Open a guest invitation with future `starts_at`, description, address, maps link, dress code → countdown + When/About/Where/Dress panels.
2. Confirm clock matches event timezone (e.g. Africa/Dar_es_Salaam), not server UTC.
3. Event with only lat/lng (no maps_url) → Get directions still appears.
4. `php artisan test --compact tests/Feature/PublicEventPageTest.php tests/Feature/EventMapsLinkTest.php tests/Feature/InvitationOpenTest.php`

### Known gaps / open questions
- Multi-slot **programme/agenda** editor (ordered time slots) still TBD if hosts need more than description + start/end.
- Anonymous public event URL for `/upcoming` cards still TBD.
- Embedded map (Google static/API) deferred — link-only for now.
- ~~Guest Gala~~ → Wave B Phase 1 below.
- Guestbook / full gift registry / crew scanner remain later waves.

## Wave B Phase 1 — Guest Gala (2026-12-11) — **Done**

### Decisions & assumptions
| Topic | Decision |
|-------|----------|
| Module | Optional `guest_gala` in `EventModules` |
| Media | Photos only (jpg/jpeg/png/webp); no video |
| Who uploads | Same gates as invitation show (`acceptsPublicInvites` + `invitationIsPublic`) |
| Visibility | Host gallery only in v1 — no cross-guest public collage on `/i/{token}` |
| Caps | Config: 5/guest, 200/event, 4096 KB; rate limit 10/min per IP+token |
| Storage | `public` disk `guest-gala/{event_id}/`; hashed names; softDeletes + file delete on host remove |
| Re-encode | Best-effort PHP GD strip/re-save when available; otherwise store original (no new package) |

### Files
- Migration `guest_gala_photos`, model/factory, `StoreGuestGalaPhoto` action
- `InvitationGalaPhotoController`, `GuestGalaController`, `StoreGuestGalaPhotoRequest`
- Routes, `EventModules`, form-request module rules, `config/events.php`, RateLimiter
- Views: invitation upload partial, `events/guest-gala.blade.php`, show/nav/quick-nav
- Tests: `GuestGalaTest`, `EventModulesCustomizationTest`
- `lang/sw.json`, this file

### Theme check
Host page uses existing dashboard cards/buttons. Guest upload uses existing `emca-panel` / `emca-form`. No global theme CSS edits.

### Manual verification
1. `php artisan migrate` (additive `guest_gala_photos`).
2. Module on → invitation shows Guest Gala upload → photo appears on host Guest Gala page.
3. Host can remove photo; other host → 404; module off → 404 / no upload UI.
4. `php artisan test --compact tests/Feature/GuestGalaTest.php tests/Feature/EventModulesCustomizationTest.php`

### Known gaps / open questions
- Public guest-facing collage / approval workflow TBD.
- Video, NSFW scanning, retention cleanup of orphaned files with `events:retain-guest-data` TBD.
- ~~Guestbook~~ → Wave B Phase 2 below.
- Full gift registry / crew scanner next.

## Wave B Phase 2 — Guestbook / well wishes (2026-12-11) — **Done**

### Decisions & assumptions
| Topic | Decision |
|-------|----------|
| Module | Optional `guestbook` |
| Content | Text only (3–1000 chars); no voice/video |
| Who posts | Same invitation gates as Gala |
| Visibility | Instant on invitation (latest 20) + host workspace list |
| Moderation | `ContentModerator` word-list on submit |
| Caps | 3/guest, 500/event; rate 10/min per IP+token |
| Delete | Host soft-deletes; guest cannot edit/delete in v1 |

### Files
- Migration `guest_wishes`, model/factory, `StoreGuestWish`
- `InvitationGuestbookController`, `GuestbookController`, `StoreGuestWishRequest`
- Routes, `EventModules`, form requests, `config/events.php`, RateLimiter
- Views: invitation guestbook partial, `events/guestbook.blade.php`, show/nav
- Tests: `GuestbookTest`, `EventModulesCustomizationTest`
- `lang/sw.json`, this file

### Theme check
Existing dashboard + marketing `emca-panel` patterns only. No global theme CSS.

### Manual verification
1. `php artisan migrate` (additive `guest_wishes`).
2. Module on → invitation guestbook form → message shows publicly + on host Guestbook page.
3. Host remove; other host / module off → 404.
4. `php artisan test --compact tests/Feature/GuestbookTest.php tests/Feature/EventModulesCustomizationTest.php`

### Known gaps / open questions
- Guest edit/delete of own wish TBD.
- Host approve-before-publish TBD (v1 is instant after word-list).
- ~~Full gift registry~~ → Wave B Phase 3 below.
- Crew scanner next.

## Wave B Phase 3 — Gift registry (2026-12-11) — **Done**

### Decisions & assumptions
| Topic | Decision |
|-------|----------|
| Module | Optional `gift_registry` |
| Data | `gift_registry_items` + `gift_registry_claims` (unique guest+item) |
| External URL | Keep existing `gift_registry_url` alongside in-app list |
| Claim | Atomic `lockForUpdate`; one claim per guest per item; no guest unclaim in v1 |
| Caps | Max 50 items/event; quantity 1–50 |
| Money | No prices in v1 (avoid payment entanglement) |

### Files
- Migration items+claims, models, factory, `ClaimGiftRegistryItem`
- `GiftRegistryController`, `InvitationGiftRegistryController`, Form Requests
- Routes, `EventModules`, config, invitation + host views, nav
- Tests: `GiftRegistryTest`, `EventModulesCustomizationTest`
- `lang/sw.json`, this file

### Theme check
Dashboard cards/forms + invitation `emca-panel` only. No global theme CSS.

### Manual verification
1. `php artisan migrate` (additive gift registry tables).
2. Host adds gifts → guest reserves on invitation → host sees reserved-by names.
3. Module off / other host → 404.
4. `php artisan test --compact tests/Feature/GiftRegistryTest.php tests/Feature/EventModulesCustomizationTest.php`

### Known gaps / open questions
- Guest unclaim / host override claims TBD.
- Item prices / purchase links checkout TBD.
- ~~Crew door scanner staff codes~~ → Door Crew access modal below.

## Follow-up (2026-12-11) — Guest tools fold into Guests page

Seating, Guest Gala, Guestbook, and Gift registry are **modals on Guests** (not separate sidebar pages). Old index URLs redirect to `events.guests.index?modal=…`. Print seating stays a dedicated print view. Modules toggles unchanged.

## Follow-up (2026-12-11) — Crew access on Door (OTP kept)

- Host **Door** page toolbar → **Crew access** modal (`?modal=crew`).
- Reuses committee door `door_token` + SMS OTP — no shared PIN, no new Crew page.
- Give / Renew / Revoke with `return=door` land on `events.door?modal=crew`.
- Empty state links to Committees when no door sub-committee exists.
- Committees door strip unchanged.

## Follow-up (2026-12-11) — Opaque URL keys (ULID)

- Shared `HasPublicId` trait; additive `public_id` on guests, contacts, committees, meetings, pledges, tiers, budget, tasks, vendors, groups, gift items, gala photos, wishes, invitation templates, users.
- Path segments and `edit` / `meeting` query params use ULIDs (not numeric ids). FKs stay integer.
- FormRequest validation redirects / session edit flashes use `getRouteKey()` so failed edits reopen the correct modal.
- Numeric `?edit=` / `?meeting=` no longer resolve (edit UI stays closed).
- Tests: `OpaqueUrlKeysTest` + guests/committees/gift/seating/admin users/host workflow focused suites green.
- Host must run `php artisan migrate` on Herd MySQL so `public_id` columns exist (additive; backfills existing rows).
- Partial selects that omit `public_id` still generate opaque URLs: `getRouteKey()` loads the stored ULID when the attribute is missing (fixes admin events list `admin.users.show` missing `user`).
- Admin event show: guest list, latest messages, and activity open in Bootstrap modals with GET filter forms; `?modal=` reopens the matching list after search or pagination. Openers are filter pills under the KPI tiles.
- Admin event show tiles reuse host overview `x-dashboard-stat` cards, with space between the tiles and the pills.
- Admin sidebar no longer lists Search; header search and `admin.search` stay available.
- Admin header envelope shows the new demo count, and the bell shows the pending top-up count, only when those counts are above zero.
- SMS that includes `{app}` uses the product name Jumuika Pass (`APP_PRODUCT_NAME`). The site title stays `APP_NAME` (Emca). This covers registration codes, password reset codes, door codes, host onboarding, the test SMS, and the pending top-up text to admins.
- Admin host onboarding generates a temporary password and texts it to the host with the sign-in link during the request, so it does not wait for a queue worker. SMS & security has an editable host onboarding message that must include `{password}` and `{link}`. If SMS is not set up, or the gateway rejects the text (including a 200 response whose status is REJECTED), the host is still created and the admin is shown the temporary password once.
- A host who is already registered cannot be onboarded again. Matching phone numbers, including a stored local `07…` number, and matching emails regardless of letter case are rejected, the existing password stays, and no second onboarding SMS is sent.
- Onboard host actions (Back, Cancel, Continue, Create host) sit together in the modal footer. A failed onboard reopens the modal with the usual error alert, and a successful onboard keeps the usual success alert.
- The onboard modal is account details only. A new host gets the usual success alert. An already registered host gets the usual denial alert, and no second account or SMS.
- Location is collected after the host signs in, but the host is not kept on the profile form. Signing in with the temporary password opens a password modal first. A valid new password shows the success alert and opens the app. An unfinished profile shows a reminder at the top of every host page, with a link to update it. An invalid password shows the denial alert and keeps the temporary password.
- A person who registers herself still chooses her own password. When SMS is set up, a 6-digit code confirms the phone. The account is created without a location, the usual success alert shows, and the same profile reminder appears. A subscription, when required, is paid before the account exists.
- Host must run `php artisan migrate` so `users.must_change_password` exists.
- A successful sign-in shows the usual green success alert with “Successfully logged in.” A failed sign-in does not.
- Admin dashboard tiles stay the same size and stay maroon. Words are white. The revenue bar and the package progress are white so they stay visible, including when the bar is hovered. The bar’s amount tooltip stays black on white. The icon chip is white and the icon is black. Other admin tiles, on User accounts, Leads, an event, Messages, Top-ups, Subscriptions, and Transactions, stay the same size and use the light card with a round maroon or black icon chip and dark words. Package cards and pages without stat tiles stay as they were.
- Host and super admin profiles do not ask for a location or address. The host profile page shows name, phone, and email. The admin edit form for those accounts does not include the location fields, and the account list no longer shows a location for them. A lead profile still has the location and address steps. Signup can still collect a location before the account exists.

## Follow-up (2026-12-11) — Invitation envelope open

- Public `/i/{token}`: light “Tap to open” envelope animation only (no OpusPass-style microsite extras).
- Progressive: sealed only when JS runs; reduced-motion / session revisit skip seal; print shows card.
- Decision: wow animation yes; keep invitation page lean so guests are not overwhelmed.
- Guest-facing marketing chrome: hide host Dashboard / main nav / “Launch platform” on invitation, door, join, pledge-claim routes (logged-in host testing no longer looks like guest can enter the host app).
- Envelope polish: richer flap/wax + soft open chime; optional short intro video (`card_design.intro_video_path`, MP4/WEBM ≤20MB) on Edit invitation → plays after open, then card/RSVP (skip available).
