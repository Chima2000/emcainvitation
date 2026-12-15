# Event module – security review (Phase 10)

Branch: `feature/event-module`  
Date: 2026-12-04  
Scope: Host event wizard/workspace, guests, public RSVP/join, payments intents, check-in/QR, outbound messages.

Legend: **Pass** · **Partial** · **Fail**

---

## 1. Authorization

**Pass**

- Host event routes use `ManagesOwnedEvent` / policies (`view`, `update`, `checkIn`, `manageBilling`).
- Other hosts receive **404** (not resource enumeration) on foreign events in covered Pest tests (guests, packages, check-in, schedule notice dismiss).
- Messaging and check-in sit behind `full-host`; leads redirected to become-host.
- Admin verify/reject use `forceFill` for `admin_verified_*` (not mass-assignable via fillable).

**Residual**

- Co-host / `checkin_staff` ACL still **out of v1**; committee door token remains the only non-owner door path.

---

## 2. Validation & mass assignment

**Pass / Partial**

- Form Requests used for store/update event, guests, RSVP, design, package purchase.
- `payment_status`, `admin_verified_at`, `admin_verified_by`, package snapshot columns are **not** in `Event` fillable; tests prove `payment_status` cannot be filled from user input.
- Controllers set `status` from intent/`statusForHostSave`, not raw request status for publish.

**Residual**

- `status` remains fillable for internal updates; host requests must keep excluding it (current controllers do). Prefer removing from fillable in a later hardening pass if safe for all call sites.

---

## 3. Invitation tokens & public routes

**Pass**

- Guest `token` column: unique, length 64 in migration; factories/issuance use `Str::random(40)` (≥ 32).
- `serial` unique; door `door_token` unique when used.
- Public RSVP: `throttle:invitations-rsvp`; join `throttle:20,1`; door store `throttle:30,1`.
- Unpublished/cancelled/archived invitation URLs → uniform **404** (Phase 6).
- Honeypot on RSVP/join.

---

## 4. QR & check-in

**Pass**

- Invitation QR encodes `route('invitations.show', $guest->token)` (opaque token URL), not guest id.
- Door matching: invitation path token or card serial only; **digit-only codes rejected** (no admit-by-id).
- Check-in uses DB transaction + `lockForUpdate` so concurrent scans cannot both succeed.
- Policy `checkIn` enforced on host door store.

---

## 5. Payments

**Pass**

- `PaymentGateway` authenticates webhooks via shared secret (`hash_equals`); unsigned/forged → **403**.
- Verified payloads compared for amount, currency, and provider reference; mismatch → failed intent + **422**.
- Paid path idempotent by intent status / `lockForUpdate`.
- CSRF exempt **only** for `payments/webhook` (`bootstrap/app.php`), with signature verification required.
- Package/wallet side effects only after verification; return/simulate URLs do not mark paid without server path.

**Residual**

- Production third-party gateway brand/SDK still TBD (`manual` / `simulated` providers).
- `payments:reverify-pending` reports stale intents; cannot auto-confirm without a real provider API.

---

## 6. Uploads

**Pass (existing patterns)**

- Cover / card background / portrait go through Form Requests + `store(..., 'public')` with storage paths under event/card folders (random Laravel filenames).
- SVG not introduced as a new accept path in this module.

---

## 7. Imports / exports

**Pass**

- Guest CSV import: size/header/row validation, queued job, per-row error report (Phase 5).
- RSVP export uses `CsvSafe` against spreadsheet formula injection.

---

## 8. Personal data

**Pass / Partial**

- Invitation/join URLs use tokens, not phone/email.
- Public invitation shows the invited guest’s own name/details; host lists stay auth-scoped.
- Message report eager-loads guest phone for the owning host only.

**Residual**

- Avoid logging raw phone/email in application logs on future features; current payment logs use intent references/amounts only.

---

## 9. Output escaping & CSRF

**Pass**

- Blade uses `{{ }}` for user content on reviewed invitation/workspace surfaces.
- State-changing web routes use CSRF; webhook exempt with signature gate.

---

## Summary

| Area | Result |
|------|--------|
| Authorization | Pass |
| Validation / mass assignment | Partial (status still fillable) |
| Tokens / public rate limits | Pass |
| QR / check-in | Pass |
| Payments | Pass (provider brand open) |
| Uploads | Pass |
| Import / export | Pass |
| PII | Pass / Partial |
| Escaping / CSRF | Pass |

No **Fail** items blocking Phase 10 acceptance. Open product decisions (real gateway, co-host staff) remain documented in `PROGRESS.md`.
