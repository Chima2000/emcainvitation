# Event module – Phase 1 architecture & integration plan

**Status:** **APPROVED** (2026-12-04).

**Strategy:** Extend Emca. Reuse layouts, models, templates, guests, RSVP/QR, wallet packages. Do **not** invent a parallel event system or redesign the shell.

Evidence base: [`00-discovery.md`](00-discovery.md).

---

## Owner decisions (locked for this plan)

| Topic | Decision |
|-------|----------|
| Payment | **Hybrid.** Keep manual wallet top-up + admin `ReviewTopUp`. Keep/ harden `payment_intents` + webhook verification. Named third-party SDK is **not** required for Phases 2–6; Phase 7 adds a `PaymentGateway` interface with `manual` + `simulated` implementations first. Real provider plug-in later without changing hosts’ UX contract. |
| Currency / timezone / languages | **TZS**; default event timezone **`Africa/Dar_es_Salaam`**; **sw** + **en**. |
| Packages | **Reuse** seeded catalog (not a new Basic/Standard/Premium rename unless marketing asks later): |
| | **Family Starter** — TZS 120 000, 100 guests, 0 reminder rounds, no thanks/pledges package flags |
| | **Wedding Standard** — TZS 260 000, 200 guests, 1 reminder round |
| | **Wedding Plus** — TZS 390 000, 300 guests, 2 reminder rounds, thanks + pledges |
| | QR check-in / analytics / templates: available to hosts via modules + existing tools; **package guest limit + message allowances** are the paid gates. Co-hosts: **not** sold in v1. |
| Draft guests | Guests may be added while draft. **Lead** cap: existing `Event::TrialGuestLimit` (10). **Host** draft soft-cap: `config('events.draft_guest_cap')` (default 500). **Package guest_limit** enforced at **send** and when purchasing/upgrading; publish remains admin content verify. |
| WhatsApp / SMS | WhatsApp: **wa.me only**. SMS: existing `config/services.php` provider. |
| Edit date/venue after publish | Show banner on workspace; host sends update manually (no auto-notify in v1). |
| Guest data retention | Anonymize/delete personal fields **90 days** after `ends_at` (or `event_date` if no end), via scheduled command (Phase 2 skeleton, Phase 10 harden). |
| Check-in offline | Not in v1; check-in endpoints stay **idempotent** (existing unique/lock patterns). |
| Co-host / check-in_staff | **Out of v1.** Owner-only `EventPolicy` + existing committee door assignment. Revisit later. |
| Wizard UX | Keep **Bootstrap create modal** five steps (already remapped). No dedicated wizard page routes in v1. |
| Categories | Keep **`event_categories`** Tanzanian registry. |
| Invitation instance | **No** `event_invitations` table. Instance = `events.invitation_template_id` + `events.card_design` (+ event wording columns). |
| `payment_status` | **Add** additive nullable/defaulted column on `events` (see §3). Money amounts remain integers (TZS). |

Correct any row above before approving.

---

## 1. Integration architecture

| Concern | Approach | Reuse | New |
|---------|----------|-------|-----|
| Layout / theme | Host pages extend `layouts.dashboard`; tokens from `emca-admin.css` | Layouts, components, icons | Module-only CSS under `.jp-event` / create-modal inline styles if needed — **never** global theme rewrite |
| Nav | Events already in menu | `layouts/partials/admin-menu.blade.php` | Section anchors only (Settings/Analytics already planned on show) |
| Auth | Session auth; `full-host` for wallet/SMS/door | Middleware, User roles | No new auth package |
| Templates / designer | Catalog + event overlay | `InvitationTemplate`, `EventDesignController`, Canva flows | Adapter discipline: host saves never touch catalog masters |
| Payments | Wallet + intents + admin verify | `TopUpRequest`, `ReviewTopUp`, `PurchasePackage`, `PaymentIntent` | `PaymentGateway` interface (Phase 7); optional `events.payment_status` |
| Messaging | SMS jobs + wa.me | `SendGuestSms`, `OutboundMessageController` | Entitlement checks via one service |
| Create UX | Modal wizard | `create-modal` + field partials | Polish/guards only |
| Workspace | Single show page | `events/show.blade.php` | Overview/analytics/settings sections (many already on branch) |

```mermaid
flowchart TB
  subgraph host [Host authenticated]
    Index[events.index]
    Modal[create-modal 5 steps]
    Show[events.show workspace]
    Design[events.design]
    Wallet[wallet.index]
  end
  subgraph public [Public]
    Invite["/i/token"]
    Join["/join/token"]
    Webhook["/payments/webhook"]
  end
  subgraph admin [Super admin]
    Verify[admin.events.verify]
    TopUp[admin top-up approve]
  end
  Index --> Modal
  Modal --> Show
  Show --> Design
  Show --> Wallet
  Invite --> RSVP[Guest RSVP]
  Join --> Reg[Self registration]
  Wallet --> Intent[payment_intents]
  Intent --> Webhook
  Webhook --> Credit[wallet / package]
  Show --> Submit[pending_review]
  Submit --> Verify
  Verify --> Published[published]
```

---

## 2. Data model (additive only)

### Reuse as-is (no parallel tables)

`events`, `guests`, `guest_groups`, `invitation_templates`, `event_categories`, `packages`, `wallet_transactions`, `top_up_requests`, `payment_intents`, `outbound_messages`, pledges/budget/committees/tasks/vendors, `contacts`.

### Additive migrations (ordered)

1. **`add_event_payment_status_and_timezone`** (if not already present after inventory)
   - `events.payment_status` string, default `unpaid`, index with `status`
   - `events.timezone` string, default `Africa/Dar_es_Salaam`
   - Do **not** drop `event_date`; keep syncing with `starts_at` as today

2. **`add_guest_invite_meta`** (only if gaps remain after branch inventory)
   - Prefer existing: `is_vip`, `token`, `rsvp_status`, `party_size`, `sent_at`, `opened_at`, `checked_in_at`
   - Optional additive: `view_count` unsigned int default 0; `invitation_status` string nullable (`pending`/`sent`/`opened`) **or** derive from `sent_at`/`opened_at` — **prefer derive** to avoid duplicate state

3. **No** `event_members` / co-host table in v1  
4. **No** `event_invitations` table  
5. **No** `event_rsvps` table — RSVP stays on `guests`  
6. `payment_intents` already exists — extend columns only if gateway needs them (additive)

### Already on branch (treat as done for Phase 2 inventory, do not re-migrate)

From discovery / current branch: description, starts_at/ends_at, address, maps, lat/lng, cover_path, rsvp_deadline, allow_plus_ones, max_plus_ones, max_attendance, special_instructions, meal_preferences_enabled, gift_registry_url, guest `is_vip`, expanded `EventStatus`, `payment_intents`, `EventStatusTransition`.

### Mass assignment

Never fillable from request: `status`, `payment_status`, `admin_verified_*`, `package_*` snapshot fields, `paid` timestamps, prices. Host Form Requests whitelist only.

### Soft deletes

Not required on `events`/`guests` for v1 if not already present; prefer `cancelled` / `archived` statuses. Do not add soft deletes unless a gap forces it.

---

## 3. Status model

### `events.status` (`App\EventStatus`)

| Value | Meaning |
|-------|---------|
| `draft` | Editable draft |
| `pending_payment` | Waiting on money path when required |
| `pending_review` | Legacy only (no longer set by hosts) |
| `published` | Live (host publish + content moderation) |
| `completed` | Host or lifecycle may set; also derivable |
| `cancelled` | Cancelled |
| `archived` | Read-only archive |

**Derived (not stored as user-set “ongoing”):**  
`isOngoing()` = `published` AND now ∈ [starts_at\|event_date, ends_at\|∞) in event timezone.  
`isCompletedDerived()` = published/completed AND now after ends_at (scheduler may flip to `completed`).

### Transitions (single class: `App\Support\EventStatusTransition`)

Align with existing class; document:

| From | To | Trigger |
|------|-----|---------|
| draft | pending_payment | Host needs paid package before submit (optional path) |
| draft | published | Host publish (content moderation must pass) |
| draft | pending_review | Legacy rows only |
| draft | cancelled / archived | Host settings |
| pending_payment | draft / pending_review / published / cancelled | Pay success → publish, or abandon |
| pending_review | draft | Legacy withdraw |
| pending_review | published | Legacy migration path |
| pending_review | cancelled | Host/admin |
| published | completed / cancelled / archived | Host or scheduler |
| completed | archived | Host |
| cancelled | draft / archived | Restore or archive |
| archived | — | Terminal |

Invalid transitions throw domain exception.

### `events.payment_status` (new additive)

Enum values: `unpaid`, `pending`, `paid`, `failed`, `refunded`.

| Transition | Trigger |
|------------|---------|
| unpaid → pending | PaymentIntent / top-up created for package path |
| pending → paid | Gateway verify **or** wallet package purchase success |
| pending → failed | Gateway failure |
| paid → refunded | Admin refund path (later; stub only) |

Publish does **not** require `payment_status=paid` for all events (trial/lead may differ); **sending SMS/package-gated features** require paid package snapshot via entitlements.

---

## 4. Event-specific invitation instance

1. Host selects template → set `invitation_template_id` only (catalog or own host card).
2. Customization → `card_design` JSON + event wording columns via `EventDesignController` / create modal text slots.
3. Runtime merge: `Event::cardDesign()` overlays template `design()`.
4. **Proof master untouched:** tests hash catalog template row before/after select+customize; assert unchanged. Host-owned templates (`user_id`) may change only via explicit Canva/host-card flows (document as exception).
5. Changing template after customize → confirm dialog (Phase 4 UI).

---

## 5. Entitlements matrix & snapshot

### Snapshot at purchase (`PurchasePackage` already)

`package_id`, `package_guest_limit`, `package_reminder_rounds`, `package_includes_thanks`, `package_price_paid`, `package_purchased_at` (+ pledges flag if present).

### `App\Support\EventEntitlements` (Phase 2 — single gate)

| Capability | Source |
|------------|--------|
| max guests for send | snapshot `package_guest_limit` or trial limit |
| invitation SMS/WA sends | `packageAllowanceLeft(Invitation)` |
| reminder rounds | snapshot × guest limit |
| thanks | snapshot `package_includes_thanks` |
| check-in UI | `EventModules` + host `full-host` |
| pledges module | modules + package includes_pledges where applicable |
| analytics | always for owner on show (no separate paid flag in v1) |
| co-hosts | denied in v1 |

Later package catalog edits must **not** change purchased snapshots.

---

## 6. Roles & permission matrix (v1)

| Action | Owner host | Lead | Other host | Guest (token) | Anonymous | Super admin |
|--------|------------|------|------------|---------------|-----------|-------------|
| Create/edit own draft | Y | Y (limits) | N | N | N | — |
| Submit for review | Y | N / limited | N | N | N | — |
| Publish | N | N | N | N | N | Y (verify) |
| Manage guests | Y | Y (cap) | N | N | N | view admin |
| RSVP own invite | — | — | — | Y | N | — |
| Register via join link | — | — | — | — | Y (token) | — |
| Check-in door | Y (+ committee door) | N | N | N | N | — |
| Wallet / buy package | Y | N | N | N | N | adjust |
| Cancel/archive | Y | Y | N | N | N | Y |

All host routes: policy or `ownedEvent` — never trust foreign event/guest ids.

---

## 7. Route map (names — existing unless noted)

| Name | URL | Middleware | Notes |
|------|-----|------------|-------|
| `events.index` | `/events` | auth | List + modal |
| `events.store` | POST `/events` | auth | Create |
| `events.show` | `/events/{event}` | auth | Workspace (`public_id`) |
| `events.update` | PUT `/events/{event}` | auth | |
| `events.design.*` | `/events/{event}/design` | auth | Instance designer |
| `events.guests.*` | … | auth | CRUD/import |
| `events.rsvp.export` | … | auth | CSV |
| `events.status.update` | … | auth | cancel/archive |
| `events.package.store` | … | auth+full-host | Wallet purchase |
| `wallet.*` / `payments.webhook` | … | auth / public+throttle | Money |
| `invitations.show/rsvp` | `/i/{token}` | web+throttle on POST | Public |
| `events.register.*` | `/join/{token}` | throttle store | Public |
| `events.check-ins.store` | … | full-host | Door |
| `admin.events.verify/reject` | admin | admin | Publish gate |

Phase 3 does **not** add `/events/wizard/*` routes in v1.

---

## 8. Token & QR design

| Token | Format | Storage | Rules |
|-------|--------|---------|-------|
| Guest invitation | `Str::random(40)` (existing) | `guests.token` unique | Uniform 404; rate-limit RSVP |
| Registration | `Str::random(40)` | `events.registration_token` | Rotatable |
| Event public id | ULID | `events.public_id` | Route key — not secret |
| Door / QR | Encode invitation URL or opaque token — **never** raw guest id | Existing scanner + `guestMatchingCode` | One-time check-in; atomic update |

Rotation: regenerate guest token action (Phase 5 if missing). Enumeration: no existence oracle beyond 404.

---

## 9. Payment sequence

```mermaid
sequenceDiagram
  participant Host
  participant App
  participant Gateway
  participant Admin
  Host->>App: Top-up or package pay
  App->>App: Create TopUpRequest and/or PaymentIntent pending
  App->>Gateway: Initiate optional checkout
  Gateway->>App: Webhook signed
  App->>App: VerifyPaymentIntent lock row compare amount currency reference
  App->>App: Credit wallet and/or PurchasePackage snapshot
  App->>App: payment_status paid
  Note over Host,Admin: Content publish separate
  Host->>App: Submit pending_review
  Admin->>App: Verify publish
  App->>App: status published
```

Failure: intent `failed`; host retries. Pending stale: scheduled re-verify job (Phase 7). Return URL never marks paid. Idempotent webhooks by `provider_reference` unique.

---

## 10. Queue jobs

| Job / command | Purpose |
|---------------|---------|
| `SendGuestSms` | Existing SMS send |
| `SendVerificationSms` | Auth |
| Import guests | Prefer queued if not already (Phase 5 harden) |
| `payments:reverify-pending` | Stale PaymentIntent (Phase 7) |
| `events:lifecycle` | ongoing/completed derivation / status flip |
| `events:retain-guest-data` | 90-day anonymize |

---

## 11. Wizard state strategy

- **Server:** event row is the draft after first save; create modal currently POSTs once at end — Phase 3 may add early draft save (`intent=draft`) already supported.
- **Client:** `sessionStorage` draft key on create modal (`data-event-draft`) preserves fields across steps/back.
- **Autosave:** debounce indicator on create modal (Phase 3 polish); never writes `status`/`payment_status`/package fields from autosave.
- Resume: events list “continue” opens show or modal with draft event — prefer **show workspace** for existing drafts; modal for brand-new.

Steps (locked):

1. Event information  
2. Template + wording  
3. Guests (lightweight)  
4. RSVP + modules  
5. Preview / package summary / submit  

---

## 12. Risks, open questions, test plan

### Risks

- Branch already has partial Phase 2–8 features — Phase 2 must **inventory then gap-fill**, not recreate.
- Catalog template mutation via Canva.
- Dual money paths (admin top-up vs webhook) need one entitlement reader.
- Modal wizard vs prompt’s page wizard — documented decision; reviewers must not “fix” into pages without approval.

### Still open (non-blocking)

- Named commercial gateway brand/credentials when ready for production intents.
- Whether `pending_payment` is required before every `pending_review` or only when sending paid features.

### Test plan (cross-phase)

- Policy: owner vs other host 403/404  
- Status transition valid/invalid  
- Entitlements unpaid cannot send  
- Template master hash stable  
- RSVP deadline/caps  
- Webhook forge/replay/amount mismatch  
- Check-in duplicate  
- phpunit SQLite memory only  

---

## 13. Expected files per phase (2–10)

### Phase 2 – Data layer

- Migrations: timezone + `payment_status` (gap-fill only)  
- `app/PaymentStatus.php` (or similar enum)  
- Harden `EventStatusTransition`; `Event::isOngoing`  
- `app/Support/EventEntitlements.php`  
- `config/events.php`  
- Factories/states; Pest policy/transition/entitlement tests  
- Command skeletons: lifecycle + retention  

### Phase 3 – Wizard shell + step 1

- Polish `create-modal`, `fields/basics`, validation in `StoreEventRequest`  
- Autosave UX; cover upload  
- Tests for draft/validation/guards  
- **No** new global CSS  

### Phase 4 – Templates

- Step 2 UI already largely present — confirm hash tests; design handoff copy  
- Possibly confirm-on-template-change  

### Phase 5 – Guests

- VIP filters, import job harden, token regenerate, export formula guard  
- `GuestController` / import / Pest  

### Phase 6 – RSVP public

- Already partially enforced — align unpublished → uniform 404; honeypot; meal prefs UI if enabled  

### Phase 7 – Pay / publish

- `PaymentGateway` contract + manual/simulated  
- Webhook hardening tests  
- Wire `payment_status`  
- Completeness checklist on step 5  

### Phase 8 – Workspace

- `events/show` overview/settings/analytics polish  
- Post-publish date/venue banner  

### Phase 9 – Distribution / analytics / QR

- Entitlement gates on send  
- Analytics aggregates  
- Check-in idempotency + staff scope deferred  

### Phase 10 – Hardening

- `02-security-review.md`, `03-final-report.md`  
- Full suite + theme `git diff` check  

---

## Approval

Owner: mark this document **APPROVED** (or list corrections) in [`PROGRESS.md`](PROGRESS.md) before any Phase 2 code.
