# ADR 001 — UI Conformance for the Public & Voting Flow

**ADR ID:** `ADR_001`
**Type:** Decision
**Status:** Draft for approval
**Date:** 2026-12-03
**Related report:** [`RPT_001_ui-conformance-report-v1.0.md`](../reports/RPT_001_ui-conformance-report-v1.0.md)
**Related discussion:** [`DISC_001_ui-conformance-discussion-v1.1.md`](../discussions/DISC_001_ui-conformance-discussion-v1.1.md)

---

## 1. Context

The app must conform to the 55 linked Figma frames for the public and voting flow while preserving the Laravel 10 / Jetstream / Inertia 0.6 / Vue 3 stack.

The report identified gaps in public results, sign-in, ballot, review and confirmation. The discussion compared options and recorded the user's approvals and amendments on 2026-12-03.

This ADR records the resulting decisions. It is a single-instance document: it is not versioned. If a later change is needed, the existing plan will be archived, a new discussion version will be created, and a new ADR will be produced before a new plan.

---

## 2. Decision

1. Implement the ballot as a client-side stepper in one Inertia dashboard page: position steps → review → confirmation.
2. Persist unsubmitted ballot selections and the current step in browser `localStorage`. Reset/restart is an explicit action, and the draft is cleared after successful submission.
3. Derive ballot completion from votes for **every** active position. Partial voters complete only missing positions; existing votes are shown as recorded/locked.
4. On successful submission, redirect to `route('dashboard')`; the dashboard renders confirmation from server-derived state.
5. Use the authenticated user and active election server-side for vote submission. Validate candidate/position/election relationships and wrap inserts in a transaction.
6. Defer a database unique constraint on votes to a separate data-integrity task.
7. Rename the Fortify username field to `identifier` and support email-or-phone login through one field using a custom `authenticateUsing` callback. Password reset remains email-based.
8. Redesign the two linked password-recovery frames in this phase.
9. Redesign public results using existing data: derive stats, show a single leader only for a unique highest non-zero count, mark all tied leaders with a neutral `Tied` badge, and add a safe empty state.
10. Keep the existing PDF download action unchanged. PDF tooling and report redesign require a separate discussion.
11. Extend the existing Tailwind theme with semantic tokens and Inter, and add a small public component/icon set rather than changing stock Jetstream components globally.
12. Load positions in a deterministic `positions.id` order for both ballot and results. Defer an explicit ordering column.
13. Replace the success SweetAlert with the confirmation panel; keep recoverable failures on the ballot and guard all shared notification reads.
14. Implement desktop, tablet and mobile layouts together, with a manual accessibility and viewport audit.

---

## 3. Consequences by area

### 3.1 Ballot interaction and draft persistence

- `Dashboard.vue` remains the single page for the ballot.
- State is keyed by position ID, not array index.
- `localStorage` stores the current step and the position → candidate selections, keyed by election and user.
- A **Reset / Start over** control clears the draft and returns to step 1.
- The draft is cleared on successful submission, explicit reset, and when the stored election/user no longer matches the current page.
- `localStorage` is a convenience only. It is client-controlled and must never be used to determine completion, validate votes or authorize access.
- The number of steps comes from the active election's positions; four is the expected Figma case, not a hard-coded assumption.

### 3.2 Completion, partial votes and confirmation

- `DashboardController` passes whether the authenticated user has votes for every active position, plus the existing position → candidate map.
- Complete ballot → confirmation panel.
- Partial ballot → recorded positions are locked; the user chooses candidates only for missing positions.
- The review step shows both existing and new choices, with existing rows read-only.
- The final POST submits only missing position/candidate rows.
- A successful POST redirects to `dashboard`; the server-derived completion state then renders confirmation. Reloading does not re-show the ballot.
- This prevents partial historical rows from permanently blocking a voter.

### 3.3 Vote submission and integrity

- `VoteController@store` uses `$request->user()->id` and the server-resolved active election. Client-supplied `voter`/`election` values are not trusted.
- `StoreVoteRequest` and controller checks verify that each candidate belongs to the submitted position and that the position belongs to the active election.
- Inserts are wrapped in a transaction so an unexpected failure cannot leave a partially written ballot.
- The existing duplicate check remains as defence in depth.
- The database unique constraint is deferred: it needs a migration and a decision about existing duplicate rows. Until then, duplicate protection is application-level.
- Double-submit is also guarded in the UI by disabling the button while `form.processing` is true.

### 3.4 Authentication

- `config/fortify.php` changes `'username'` from `phone` to `identifier`.
- The login form posts `identifier`, `password` and `remember`.
- `FortifyServiceProvider` registers `Fortify::authenticateUsing()`.
- The callback:
  1. trims the identifier;
  2. looks up by `email` if it contains `@`;
  3. otherwise normalises it as a Kenyan phone number and looks it up by `phone`, with a fallback for legacy values;
  4. verifies the password with `Hash::check` and returns the user or `null`.
- The login rate limiter remains keyed on `Fortify::username()`.
- Two-factor authentication remains in the standard Fortify pipeline; the custom callback is already used by `RedirectIfTwoFactorAuthenticatable`.
- Password reset remains email-based. Members without an email address cannot self-service reset; that is an account-data issue, not a login-format change.
- The redesigned sign-in page links to the redesigned forgot-password page.

### 3.5 Public results

- `Result.vue` is redesigned for desktop, tablet and mobile.
- Stats are derived client-side from existing props: eligible voters, votes cast, turnout and position count.
- Turnout is clamped to `0–100` and guarded against zero/negative eligible voters.
- Candidates are sorted by `vote_count`.
- A unique highest non-zero count produces a leading candidate.
- Equal highest counts produce a neutral `Tied` badge on all tied leaders.
- Zero votes for a position produce a “No votes yet” notice, not a leader.
- `WelcomeController@index` becomes null-safe so an empty database renders an empty state rather than an error.
- The PDF download link remains present and unchanged. Any missing `wkhtmltopdf` binary is an environment concern for this phase.
- Switching PDF generators and redesigning rendered reports are deferred to a separate discussion.

### 3.6 Frontend architecture

- `tailwind.config.js` gains semantic colour tokens, radius tokens and Inter as the primary sans font.
- `resources/views/app.blade.php` loads Inter, with Figtree as fallback.
- Add focused public components rather than modifying Jetstream primitives globally:
  - public navigation/page shell;
  - buttons, badges and notice boxes;
  - ballot progress, candidate option, review row and confirmation panel;
  - avatar with initials fallback;
  - inline SVG icons using `currentColor`.
- Do not use expiring Figma asset URLs at runtime.
- Use real `candidate.photo` values with an initials fallback.
- Relative imports remain the default for new frontend files.

### 3.7 Feedback and errors

- Success no longer shows a SweetAlert; the confirmation panel is the success state.
- Recoverable validation/duplicate problems remain on the ballot as Inertia form errors so selections survive.
- Redirect-with-flash is reserved for unexpected failures.
- All reads of the shared `notification` prop are guarded; missing flash data must not throw.
- Error boxes use `role="alert"`.

### 3.8 Ordering

- Positions are ordered by `positions.id` consistently in the ballot and results.
- An explicit pivot/order-column model is deferred because it would require additional recalculation and migration work.
- The decision will be revisited later if administrators need arbitrary ordering.

### 3.9 Password recovery

- `ForgotPassword.vue` and `ResetPassword.vue` are restyled to the two linked Figma frames.
- Existing Fortify endpoints and email-based reset behaviour are preserved.

### 3.10 Responsive, accessibility and verification

- Every public screen is implemented at 1440, 834 and 390 widths.
- Native radios and labelled groups are used for candidate selection; arrow-key navigation and visible focus rings are preserved.
- Progress steps use `aria-current="step"`.
- Text and status colours are checked for WCAG 2.2 AA contrast.
- No horizontal scrolling or clipped controls at the reference widths.
- Verification is `npm run build` plus a manual flow walk: results → sign-in → vote all positions → review → confirm → reload → results.
- Any feature tests for vote hardening must run against a throwaway database, not the configured development schema.

---

## 4. Alternatives rejected

| Alternative | Reason rejected |
|---|---|
| Separate route per ballot position | Needs shared draft state and more failure modes; one page matches the design |
| Confirmation from client state only | Reload/back-navigation would show the ballot again |
| “Any vote exists” as completion | Partial historical rows would strand voters |
| Keep phone-only login or add two identifier fields | Does not match the design or the user's decision |
| Redesign stock Jetstream components globally | Would ripple into admin screens outside this phase |
| Add a vote uniqueness constraint now | Needs a migration and cleanup decisions; separate task |
| Change PDF tooling/report design now | Requires its own discussion and is not part of UI conformance |
| Add a position ordering column now | Deferred by the user; `positions.id` is sufficient for this phase |

---

## 5. Deferred and out of scope

- Election administration screens and the 31 administration frames.
- Database unique constraint on votes.
- PDF generator choice and redesigned PDF report look/feel.
- Explicit position ordering column.
- Registration, email verification and changes to password-reset delivery.
- Vote counting changes, PDF generation internals and database schema changes.
- Admin navigation/layout restyling.

---

## 6. Risks retained

- `localStorage` can be stale or tampered with; server state remains authoritative.
- Without a DB unique constraint, concurrent duplicate submissions are still possible; the transaction and application check reduce but do not eliminate this risk.
- Partial historical rows where the recorded candidate is no longer a valid candidate need graceful handling in the UI.
- Members with no email address cannot use self-service password reset.
- There is no frontend lint/type-check or visual regression tooling; fidelity is verified manually.
- `php artisan test` wipes the configured MySQL database, so automated tests need a throwaway schema.

---

## 7. Related documents

- [`RPT_001_ui-conformance-report-v1.0.md`](../reports/RPT_001_ui-conformance-report-v1.0.md) — investigation and gap analysis.
- [`DISC_001_ui-conformance-discussion-v1.0.md`](../discussions/DISC_001_ui-conformance-discussion-v1.0.md) — original discussion, superseded.
- [`DISC_001_ui-conformance-discussion-v1.1.md`](../discussions/DISC_001_ui-conformance-discussion-v1.1.md) — approved discussion and amendments.
- Implementation plan: to be created as `docs/plans/draft/PLN_001_ui-conformance-plan.md` after this ADR is approved.

---

## 8. Next step

Review this ADR. On approval, the implementation plan will be drafted in `docs/plans/draft/PLN_001_ui-conformance-plan.md`. Implementation will not start until that plan is approved and moved to `docs/plans/pending/`.
