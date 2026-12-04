# PLN 001 — UI Conformance Implementation Plan

**Plan ID:** `PLN_001`
**Type:** Plan
**Status:** Draft for approval
**Date:** 2026-12-04
**Related report:** [`RPT_001_ui-conformance-report-v1.0.md`](../../reports/RPT_001_ui-conformance-report-v1.0.md)
**Related discussion:** [`DISC_001_ui-conformance-discussion-v1.1.md`](../../discussions/DISC_001_ui-conformance-discussion-v1.1.md)
**Related decision:** [`ADR_001_ui-conformance-decision.md`](../../decisions/ADR_001_ui-conformance-decision.md)

---

## 1. Goal

Bring the public results, sign-in, password recovery and voting flow into conformance with the linked Figma frames while preserving the existing Laravel 10 / Jetstream / Inertia 0.6 / Vue 3 stack.

Implementation authority comes from `ADR_001`. Where this plan and the earlier in-session milestone sketch disagree, the ADR wins: login becomes `identifier` (email or phone), password recovery is in scope, ballot drafts persist in `localStorage`, and vote submission is hardened server-side.

---

## 2. Scope

### In scope

- Semantic Tailwind tokens, Inter with Figtree fallback, public icons and public components.
- Sign-in, forgot-password and reset-password screens.
- The single-page voting stepper: position steps → review → confirmation.
- Public results, including empty, tie and zero-vote states.
- Email-or-phone login through one `identifier` field.
- Desktop, tablet and mobile layouts at 1440, 834 and 390 widths.
- Accessibility basics and manual verification.

### Out of scope

- Administration screens and admin navigation/layout.
- Registration and email verification.
- Password-reset delivery changes (reset stays email-based).
- A database unique constraint on votes.
- PDF generator choice or PDF report redesign; the existing download link remains.
- An explicit position-ordering column; `positions.id` is the deterministic order.
- Vote-counting or schema changes.

---

## 3. Baseline

### 3.1 Milestone 1 — Design foundation (already committed)

The foundation was implemented ahead of this plan and is recorded here so later milestones build on a known base.

| Task | Deliverable | State |
|---|---|---|
| T1.1 | Semantic colour/radius tokens in `tailwind.config.js`, `Inter` primary with `Figtree` fallback | Done — `3448f49` |
| T1.2 | `resources/views/app.blade.php` loads Inter and Figtree | Done — `305cee9` |
| T1.3 | Inline icons (`ArrowLeft`, `Ballot`, `Check`, `Eye`, `EyeOff`, `Info`, `Lock`, `Radio`) using `currentColor` | Done — `3448f49` |
| T1.4 | `PublicLayout`, `PublicNav`, `AppButton`, `StatusBadge`, `Avatar`, `BallotProgress`, `CandidateOption` | Done — `3448f49`, `305cee9` |
| T1.5 | `npm run build` green; components not yet wired into pages | Done |

Corrections already applied during review: Figtree fallback loaded, stepper columns derive from position count, and a disabled `href` renders as a non-interactive element.

### 3.2 Current code touchpoints

- `config/fortify.php` still uses `'username' => 'phone'`.
- `resources/js/Pages/Auth/Login.vue` posts `phone` through Jetstream `AuthenticationCard`.
- `DashboardController` does not pass completion state; `Dashboard.vue` is a single long form that posts `voter` and `election`.
- `VoteController@store` trusts `voter`/`election`, saves row by row without a transaction, and redirects back with a SweetAlert payload.
- `WelcomeController@index` dereferences a possibly null `Election`.
- `Result.vue` assumes `election.positions`, derives only three stats, and does not handle ties or empty states.
- `ElectionTrait::mapElection` can produce a non-positive `total_voters` via `env('MINUS_VOTERS')`.

---

## 4. Milestones

### Dependency order

```text
M1 Foundation (done)
   ↓
M2 Authentication & recovery
   ↓
M3 Ballot flow
   ↓
M4 Public results
   ↓
M5 Cross-cutting verification
```

Each milestone is independently verifiable and ends with a commit. `npm run build` must pass at every milestone boundary.

---

### M2 — Authentication and account recovery

| Task | Deliverable | Acceptance |
|---|---|---|
| T2.1 | `config/fortify.php`: `'username' => 'identifier'`. `FortifyServiceProvider` registers `Fortify::authenticateUsing()`: trim; look up by `email` when the value contains `@`; otherwise normalise as a Kenyan phone with a fallback for legacy stored values; verify with `Hash::check`; return the user or `null`. Login limiter stays keyed on `Fortify::username()`. Two-factor flow unchanged. | Email and phone both authenticate; wrong credentials return the generic failed-login response; limiter still applies per identifier + IP. |
| T2.2 | Redesign `Auth/Login.vue` with `PublicLayout`/`PublicNav`: navy welcome panel (journey steps, closing date) and a 432px form; `identifier`, password with `Eye`/`EyeOff` show-hide, remember, forgot link, primary submit; retained Fortify contract (`identifier`, `password`, `remember`). | Posts the fields Fortify expects; inline errors; error box uses `role="alert"`; no unguarded `notification` reads. |
| T2.3 | Restyle `Auth/ForgotPassword.vue` and `Auth/ResetPassword.vue` to the two linked frames; keep existing Fortify endpoints and email-based delivery. | Request and reset flows still work; validation errors display; links from sign-in resolve. |
| T2.4 | Tablet/mobile layouts for all three auth screens. | No horizontal scroll or clipped controls at 834 and 390. |

**Commit:** `feat(auth): support identifier login and redesign recovery screens`

---

### M3 — Ballot flow

| Task | Deliverable | Acceptance |
|---|---|---|
| T3.1 | `DashboardController`: load the active election with positions ordered by `positions.id`, pass `hasVoted` (votes exist for **every** active position) and the position → candidate map. `VoteController@store`: use `$request->user()->id` and the server-resolved active election; reject client-supplied voter/election as authority; validate each candidate belongs to the submitted position and the position to the active election; wrap inserts in a transaction; keep the duplicate check; redirect to `route('dashboard')` on success and back with errors on failure. Update `StoreVoteRequest` accordingly. | Cannot vote as another user or into another election; partial insert cannot occur; success redirect renders confirmation on reload; errors still return to the ballot. |
| T3.2 | Ballot shell: public nav with brand, election title and sign out; heading; `BallotProgress` with step count from the real position count; **Reset / Start over** control. | Step labels and active state match the design; `aria-current="step"`; reset clears the draft and returns to step 1. |
| T3.3 | Client state: selections keyed by position ID, not array index; current step and selections stored in `localStorage` keyed by election and user; clear on success, explicit reset, or when the stored election/user no longer matches; drafts never determine completion or authorization. | Refresh restores the draft; server state remains authoritative; stale keys are discarded. |
| T3.4 | `CandidateOption` grid with native radios, real `candidate.photo` plus initials fallback, selected state (brand border/background + check), one selection per position; recorded positions are locked and shown as recorded. | Keyboard and arrow-key operation; no empty `votes` entries; locked rows cannot be changed. |
| T3.5 | Review step: summary rows for existing and new choices, Change buttons, amber “vote is final” warning, Confirm & submit posting only missing rows; double-submit guarded by `form.processing`. | Submits exactly one row per missing position; button disabled while processing. |
| T3.6 | Confirmation state rendered from server-derived `hasVoted`: success mark, “Your vote is in.”, status, results and sign-out actions. | Shown on initial load after voting and after redirect; reload does not re-show the ballot. |
| T3.7 | Error handling: recoverable validation/duplicate errors stay inline as Inertia form errors so selections survive; success SweetAlert replaced by the confirmation panel; all `notification` reads guarded. | No JS exception when flash is absent; no success SweetAlert. |
| T3.8 | Tablet/mobile ballot layouts. | Cards collapse to 2/1 columns; progress and aside fit without overflow at 834 and 390. |

**Commit:** `feat(ballot): rebuild voting flow as a stepper`

---

### M4 — Public results

| Task | Deliverable | Acceptance |
|---|---|---|
| T4.1 | `WelcomeController@index` and `results` become null-safe; the page renders a safe empty state when no election exists rather than erroring. | Empty database renders without a 500. |
| T4.2 | Redesign `Result.vue` with the public shell: eyebrow + title, download action, navy summary panel, four derived stat cards (eligible voters, votes cast, turnout, positions). | Values derive from existing props; no backend change; PDF link unchanged. |
| T4.3 | Result logic: sort candidates by `vote_count`; a unique highest non-zero count is the leader; equal highest counts get a neutral `Tied` badge; zero votes show a “No votes yet” notice; turnout clamped to `0–100` and guarded against zero/negative eligible voters; null photo falls back to initials. | Tie and zero-vote cases render correctly; no division by zero; no false leader. |
| T4.4 | Position result sections and responsive layouts. | Leader highlight, counts and progress read correctly; no overflow at 834 and 390. |

**Commit:** `feat(results): redesign public results and empty states`

---

### M5 — Cross-cutting verification

| Task | Deliverable | Acceptance |
|---|---|---|
| T5.1 | Accessibility pass: heading order, labels, radio-group semantics, `aria-current="step"`, visible focus rings, error `role="alert"`, contrast check. | WCAG 2.2 AA basics satisfied for the touched screens. |
| T5.2 | Responsive audit at 1440, 834 and 390 for sign-in, recovery, ballot, review, confirmation and results. | No horizontal scroll or clipped controls. |
| T5.3 | Build verification after each milestone. | `npm run build` green. |
| T5.4 | Manual walk: results → sign-in → vote all positions → review → confirm → reload → results; plus a partial-vote variant. | Votes persist; confirmation persists; partial voters can finish; no duplicate submission. |
| T5.5 | Optional feature tests for `hasVoted`, identifier authentication and the success redirect, using a throwaway database. | Tests pass without touching the development schema; skip if no safe schema is available. |

**Commit:** `test(auth): cover identifier login and ballot completion` (only if tests are added)

---

## 5. Definition of done

- All M2–M4 screens match the linked Figma frames at 1440, 834 and 390.
- Email or phone login works through the single `identifier` field.
- A voter can submit missing positions, see the confirmation panel, and reload without re-seeing the ballot.
- Results handle empty, tie and zero-vote states.
- `npm run build` passes; `php artisan test` is not treated as a regression gate because the suite wipes the configured database.
- Each milestone is committed separately on `main`.

---

## 6. Risks and mitigations

| Risk | Mitigation |
|---|---|
| `localStorage` stale or tampered | Server state stays authoritative; clear mismatched keys; never use drafts for completion or authorization. |
| Concurrent duplicate votes | Transaction plus application check reduce the window; DB constraint remains deferred. |
| Legacy phone formats fail the new lookup | Normalise Kenyan numbers and fall back to the stored value. |
| `ElectionTrait` yields negative eligible voters | Clamp turnout and guard the denominator in the results page. |
| Partial historical votes reference invalid candidates | Render recorded choices defensively; let the voter finish missing positions. |
| No frontend lint/type-check or visual regression tooling | Build plus manual viewport audit at the three reference widths. |

---

## 7. Change control

This plan is single-instance and not versioned. Once approved it moves to `docs/plans/pending/`. If the approved plan must change, archive it to `docs/plans/archived/`, create a new discussion version, then a new ADR, then a new `PLN_###`. Implementation does not start until this plan is approved and in `docs/plans/pending/`.
