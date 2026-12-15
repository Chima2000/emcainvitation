# Event module – final report (Phase 10)

Branch: `feature/event-module`  
Date: 2026-12-04  
Sources: [`00-discovery.md`](00-discovery.md), [`01-architecture.md`](01-architecture.md) (APPROVED), [`02-security-review.md`](02-security-review.md), [`PROGRESS.md`](PROGRESS.md)

---

## 1. What shipped (Phases 0–10)

| Phase | Outcome |
|-------|---------|
| 0 | Discovery inventory of Emca stack vs Jumuika Pass event plan |
| 1 | Architecture approved (extend Emca; modal wizard; hybrid publish/pay) |
| 2 | `payment_status`, timezone, entitlements, status transitions, lifecycle/retention commands |
| 3 | Create-modal wizard shell + step 1 polish, draft UX |
| 4 | Template library / catalog hash / change confirm |
| 5 | Guests VIP, import job, token regen, CSV export guard |
| 6 | Public RSVP 404 rules, honeypot, meal preference, rate limit |
| 7 | `PaymentGateway` manual/simulated, webhook harden, publish checklist |
| 8 | Workspace overview/settings/analytics polish; post-publish schedule banner |
| 9 | Send entitlement gates, `EventAnalytics`, check-in lock + QR opacity |
| 10 | Security review doc, this report, full suite green, theme diff check, regression fixes |

---

## 2. Acceptance vs architecture

| Decision | Status |
|----------|--------|
| Extend Emca (no parallel app) | Met |
| Keep Bootstrap create **modal** (5 steps) | Met |
| Hybrid admin publish + gateway/manual payment | Met |
| `EventEntitlements` single gate for sends | Met (pay-as-you-go preserved for full hosts) |
| Package snapshot at purchase | Met |
| Event timezone display | Met |
| Post-publish date/venue banner (no auto-notify) | Met |
| Co-host / checkin_staff | Explicitly **out of v1** |
| Named commercial payment SDK | **Open** (`manual`/`simulated` ready) |

---

## 3. Verification

### Automated

- `php artisan test --compact` → **532 passed** (3315 assertions) on 2026-12-04 Phase 10 run.
- Testing DB: SQLite `:memory:` via `phpunit.xml` (separate from Herd MySQL).

### Theme / global assets

Checked with `git diff` on theme/global paths:

- No changes to `resources/css`, Tailwind config, `emca-admin.css`, or marketing layout CSS.
- `resources/js/app.js` **does** include event-wizard-only behaviour (template-change confirm + draft “Saved” indicator) from earlier phases — not a visual theme redesign.

### Phase 10 regression fixes (suite blockers)

- Eager-load `public_id` wherever `event:id,title` was used for `route('events.show')` / admin show (route key is ULID).
- Admin verify/reject use `forceFill` so `admin_verified_*` persist after fillable hardening.
- CSRF exception for `payments/webhook` with signature verification.
- Tests aligned to current signup/subscription/Canva copy and `public_id` query params.

---

## 4. Known gaps / follow-ups

1. Production payment provider brand, credentials, and server-to-server re-query.
2. Co-host / dedicated check-in staff roles (tables + policies) if product needs them later.
3. Consider removing `status` from `Event` fillable once all writers use `forceFill`/`EventStatusTransition`.
4. Step 5 publish checklist does not live-update from sessionStorage until refresh/validation.
5. Host should run additive migrations on Herd MySQL (`payment_status`, timezone, meal_preference, schedule_change_notice_at, …).

---

## 5. Manual smoke checklist (owner)

1. `php artisan migrate` on Herd DB (additive only).
2. Create event via modal (all 5 steps) → draft save → submit for review.
3. Admin verify → published; guest RSVP + meal pref; honeypot ignored.
4. Buy package / top-up; forged webhook 403; valid webhook credits once.
5. Change venue after publish → workspace banner → dismiss.
6. Send invitations (full host); lead blocked from send.
7. Door scan twice → second denied; QR is `/i/{token}`.

---

## 6. Verdict

**Phase 10 accepted for merge readiness on `feature/event-module`**, subject to owner confirmation of open product questions (gateway brand, co-hosts) and Herd migration apply. Security review: no blocking Fail items.
