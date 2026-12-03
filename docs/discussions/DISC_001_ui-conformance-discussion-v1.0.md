# UI Conformance Discussion — Public & Voting Flow

**Discussion ID:** `DISC_001`
**Version:** `v1.0`
**Type:** Discussion
**Status:** Superseded
**Date:** 2026-12-03
**Related report:** [`RPT_001_ui-conformance-report-v1.0.md`](../reports/RPT_001_ui-conformance-report-v1.0.md)
**Superseded by:** [`DISC_001_ui-conformance-discussion-v1.1.md`](./DISC_001_ui-conformance-discussion-v1.1.md)
**Scope:** Public results, sign-in, ballot, review, confirmation, and the linked password-recovery screens.

---

## 1. Purpose

This document discusses the implementation choices for matching the public and voting flow to the Figma designs. It records confirmed inputs, compares viable approaches, and recommends a direction for each open question.

It is **not** the decision record. The recommendations below become binding only after this discussion is approved and the next document, `ADR_001`, is created.

---

## 2. Confirmed inputs

These were agreed before this discussion and are treated as fixed:

1. The ballot uses a client-side stepper in a single Inertia page, with a review step and a confirmation state.
2. Confirmation is server-derived via a `hasVoted`-style prop, and a successful submission redirects back to the dashboard so a reload does not show the ballot again.
3. Sign-in supports **email or phone**, not phone only.
4. Desktop, tablet and mobile layouts are all in scope, using the 1440, 834 and 390 Figma frames.
5. Administration screens and the 31 administration frames remain out of scope for this phase.

The rest of this document refines those inputs and resolves the remaining questions.

---

## 3. Current implementation constraints

### 3.1 Authentication

- Fortify is configured with `'username' => 'phone'` in `config/fortify.php`.
- Jetstream supplies the Inertia login view; the login form posts `phone`, `password` and `remember`.
- Fortify supports a custom authentication callback via `Fortify::authenticateUsing()`. The callback is also used by the two-factor pipeline, so it can preserve two-factor authentication.
- Password reset remains email-based: `PasswordResetLinkController` validates `email` and the broker sends an email link. The `users.email` column is nullable, so some members may not have an email address.
- `User` normalises phone numbers on assignment with `Propaganistas\LaravelPhone`, but lookups by phone are not currently normalised.

### 3.2 Ballot and vote persistence

- `DashboardController` passes the active election and its positions/candidates to `Dashboard.vue`.
- `Dashboard.vue` currently renders every position on one page, keeps selections in a `form.votes` array, and submits all rows in one POST to `dashboard-vote`.
- `VoteController@store` loops the rows, inserts a vote when no vote exists for that user/election/position, and redirects back with a flash message.
- `StoreVoteRequest` accepts `voter`, `election` and `votes[]`, but does not verify that the candidate belongs to the position or election, and does not bind `voter` to the authenticated user.
- There is no database unique constraint on `(user_id, election_id, position_id)`. Duplicate prevention is controller-only, and the insert loop is not wrapped in a transaction.
- `Election::positions()` is a `belongsToMany` relation with no explicit ordering.
- The current dashboard reads `props.notification.danger` without checking that `notification` exists.

### 3.3 Public results

- `WelcomeController@index` calls `$election->load(...)` without checking for `null`; an empty database therefore produces an error.
- `ElectionTrait` supplies `total_voted`, `total_voters`, positions, candidates and `vote_count`.
- `total_voters` is `Member::all()->count() - env('MINUS_VOTERS')`; the value can be misleading if `MINUS_VOTERS` is unset or larger than the member count.
- The current page sorts candidates client-side by `vote_count`, but has no leading-candidate treatment, no tie handling and no empty state.
- The results PDF route depends on `wkhtmltopdf`; it remains outside this UI phase.

### 3.4 Frontend

- The app uses Tailwind and stock Jetstream components. There is no Inter font, no public component set and no icon set matching the design.
- Figma asset URLs from MCP expire after seven days, so icons must be recreated locally.
- There is no frontend lint, type-check or visual-regression command. Verification is `npm run build` plus manual browser review.
- `php artisan test` uses the configured MySQL database and `RefreshDatabase` wipes it; automated tests need a throwaway schema.

---

## 4. Discussion areas and recommendations

### D1 — Ballot step architecture

**Options**

| Option | Advantages | Disadvantages |
|---|---|---|
| A. Client-side stepper in `Dashboard.vue` (recommended) | Matches the four “Vote · Position” frames and the review frame; one route; no draft storage; simplest state model | A refresh before submission loses unsaved selections |
| B. Separate route per position | Durable URLs and refresh-safe drafts | Needs shared draft state, more routes, more failure modes and cleanup |
| C. Keep the single long form | Least work | Does not match the design or the step-by-step interaction |

**Recommendation:** Option A.

- Keep `GET /dashboard` as the only page.
- Represent the flow as `position steps → review → submitted/confirmation`.
- Extract child components so the page stays maintainable: ballot shell, progress strip, candidate option, review list, confirmation panel.
- Store selections in component state keyed by position ID, not by array index. This avoids bugs when positions are reordered or the list changes.
- Use the actual number of positions in the active election, not a hard-coded four; the Figma four-position layout is the expected case.
- Do not persist drafts in `sessionStorage` or the database for this phase. Selections are only committed on final submit, and a refresh before submission can safely restart the ballot.

**Open point:** if losing selections on refresh becomes a usability problem, a later iteration can add session-backed draft state. That is not required for conformance.

---

### D2 — Completion, confirmation and partial historical votes

**Options**

| Option | Advantages | Disadvantages |
|---|---|---|
| A. Treat any existing vote as “already voted” | Simple; one `hasVoted` boolean | A member with partial historical votes can never complete the remaining positions through the UI |
| B. Treat the ballot as complete only when every active position has a vote (recommended) | Handles partial rows correctly; preserves the “one completed ballot” idea | Needs a small `votedPositions`/`existingVotes` prop and locked selections in the UI |
| C. Add a dedicated confirmation route | Explicit URL for confirmation | More routing and state for little benefit; reload behaviour is already solved by a server-derived prop |

**Recommendation:** Option B.

- `DashboardController` passes whether the authenticated user has voted in **all** positions of the active election, plus the existing selections (position ID → candidate ID).
- If complete, render the confirmation panel immediately.
- If partial, render the ballot with the already-voted positions marked as recorded/locked, and allow the member to complete only the missing positions.
- Submit only the missing position/candidate rows. The review step shows both existing and new selections, with existing rows read-only.
- On success, redirect to `route('dashboard')`. The dashboard then re-renders as confirmation because the completion check is now true.
- On failure, keep the member on the ballot and preserve choices where possible.

This is more robust than a single “any vote exists” flag and avoids stranding members who have partial rows from earlier data.

**Impact:** small controller change, a slightly richer dashboard prop, and a review/step UI that can show recorded positions. No schema change required.

---

### D3 — Vote submission security and integrity

**Options**

| Option | Advantages | Disadvantages |
|---|---|---|
| A. Keep the current payload contract | No backend change | Client controls `voter` and `election`; a tampered request can vote as another user or against another election |
| B. Derive voter and election server-side and validate the candidate relationship (recommended) | Closes the obvious trust gap; keeps the existing vote table | Small controller/request changes; needs careful error responses |
| C. Add a database unique constraint as well | Strongest duplicate protection | Schema change, migration and handling of existing duplicate data; outside a UI-conformance phase |

**Recommendation:** Option B.

- Use `$request->user()->id` for `user_id`; ignore or remove the client-supplied `voter`.
- Resolve the active election on the server and reject a submission that does not target it; do not trust the posted `election` ID.
- Validate that each candidate belongs to the submitted position and that the position belongs to the active election.
- Wrap the vote inserts in a database transaction so an unexpected failure cannot leave a partially written ballot.
- Keep the existing “already voted” check for defence in depth.
- Defer the database unique constraint to a separate data-integrity task, because it needs a migration and a decision about existing duplicate rows.

**Open point:** if the team wants this phase to be strictly visual, Option A can be retained and the security gap tracked separately. That is not recommended because the vote endpoint is directly part of the flow being redesigned.

---

### D4 — Sign-in identifier: email or phone

**Options**

| Option | Advantages | Disadvantages |
|---|---|---|
| A. Keep `phone` as the posted field and accept an email or phone value (minimal change) | No `fortify.username` change; existing error key and form field stay | Field name is misleading; the frontend still talks about “phone” internally |
| B. Rename the Fortify username field to `identifier` (recommended) | Clear semantics; errors and validation use the same name as the UI | Requires config, form and rate-limiter alignment |
| C. Separate email and phone inputs or tabs | Explicit to the user | More UI and more validation paths; does not match the single-field Figma design |

**Recommendation:** Option B, with a custom authentication callback.

- Set `fortify.username` to `identifier`.
- Post `identifier`, `password` and `remember` from the redesigned login form.
- Register `Fortify::authenticateUsing()` in `FortifyServiceProvider`:
  1. Trim the identifier.
  2. If it contains `@`, look up the user by email.
  3. Otherwise normalise it as a Kenyan phone number and look up by phone, with a fallback for legacy unnormalised values.
  4. Verify the password with `Hash::check` and return the user or `null`.
- Keep the login rate limiter keyed on `Fortify::username()` so the identifier is throttled correctly.
- Keep two-factor authentication working by using the standard Fortify callback; `RedirectIfTwoFactorAuthenticatable` already invokes the same callback before the challenge.
- Password reset stays email-based. Members without an email address cannot use self-service reset; that is a data/account-support issue, not a reason to weaken login.

**Alternative:** if the team wants the smallest possible backend diff, Option A still works with the same callback and keeps `form.errors.phone`. The UI label can say “Email or phone number” even though the transport field is named `phone`.

---

### D5 — Password recovery scope

**Options**

| Option | Advantages | Disadvantages |
|---|---|---|
| A. Redesign the two linked recovery frames in this phase (recommended) | Completes the public auth path; matches the linked Figma scope | Adds two screens to the phase |
| B. Defer recovery screens; keep the existing functional pages | Keeps focus on results, sign-in and voting | Clicking “Forgot your password?” leaves the redesigned flow for a stock page |
| C. Redesign only the forgot-password request page | Small improvement | The reset form remains visually inconsistent |

**Recommendation:** Option A, as a small milestone after sign-in. The linked frames are `15:7218` and `15:7229`; both are simple forms and the existing Fortify endpoints can be reused.

If the phase must be reduced, Option B is acceptable, but it should be recorded as an explicit scope cut rather than left ambiguous.

---

### D6 — Public results: leaders, ties and empty states

**Recommendation**

- Derive the four stat cards in the page from existing props: eligible voters, votes cast, turnout, and position count. Do not add a new backend endpoint.
- Sort candidates by `vote_count` for display, but treat ties explicitly:
  - If one candidate has the highest non-zero count, show that candidate as leading.
  - If two or more candidates share the highest count, mark all of them as tied leaders, or show a neutral “Tied” state. Do not arbitrarily pick one.
  - If every count is zero, show the “No votes yet” notice rather than a leader.
- Clamp turnout to `0–100` and guard against a zero/negative eligible-voter count.
- Add a safe empty state for the case where there is no election. `WelcomeController@index` should not call `load()` on `null`.
- Keep the PDF download action, but treat a missing `wkhtmltopdf` binary as an environment issue rather than a UI failure.

**Open point:** the exact tie treatment should follow the design system’s badge/notice vocabulary. The important rule is not to falsely claim a single leader.

---

### D7 — Styling, fonts and shared components

**Options**

| Option | Advantages | Disadvantages |
|---|---|---|
| A. Extend the existing Tailwind theme with semantic tokens and load Inter (recommended) | Consistent with the app; readable classes such as `bg-brand`, `text-ink`, `border-line`; keeps Jetstream intact | Requires a theme extension and a small public component set |
| B. Introduce plain CSS variables/classes | Matches a generic “plain CSS” brief | Diverges from the existing Tailwind/Jetstream conventions and creates a second styling system |

**Recommendation:** Option A.

- Add Inter to the root Blade template and set it as the primary sans font, with Figtree as fallback.
- Add semantic colour tokens, radius values and the public type scale to `tailwind.config.js`.
- Add a small public component set instead of changing stock Jetstream components globally:
  - public navigation and page shell
  - buttons and badges
  - ballot progress
  - candidate option card
  - avatar/initials fallback
  - notice/error boxes
  - inline SVG icons for ballot, lock, eye, check, info, radio and arrow-left
- Use real `candidate.photo` values with an initials fallback when a photo is missing.
- Do not rely on the temporary Figma asset URLs.

**Impact:** existing admin and secondary auth pages remain stable until their own phase.

---

### D8 — Position ordering

**Options**

| Option | Advantages | Disadvantages |
|---|---|---|
| A. Order by `positions.id` (recommended for this phase) | Deterministic and matches the seeded/expected Chairperson → Vice Chairperson → Treasurer → Secretary order in this database | Does not encode a user-configurable order |
| B. Order by `election_position.id` | Follows the order positions were attached | Re-syncing an election does not reliably reorder existing pivot rows |
| C. Add an explicit order column to the pivot | Correct long-term model | Schema change outside a UI-conformance phase |

**Recommendation:** Option A, applied consistently wherever positions are loaded for the public flow. Record Option C as a future improvement if election administrators need arbitrary ordering.

The ballot and results must use the same ordering so the progress strip, review rows and results sections do not disagree.

---

### D9 — Feedback and error handling

**Recommendation**

- Replace the success SweetAlert with the confirmation panel. A successful POST redirects to `dashboard`; the server-derived completion state renders the confirmation.
- Keep validation and duplicate-vote failures on the ballot. Prefer a `422` validation response (Inertia form errors) for recoverable problems so the stepper and selections survive; reserve redirect-with-flash for unexpected failures.
- Guard every read of the shared `notification` prop so a missing flash payload cannot throw a JavaScript error.
- Use `role="alert"` for error boxes and keep error text associated with the relevant field or step.
- Disable the submit button while `form.processing` is true. The server transaction and duplicate check provide the second layer of defence.

---

### D10 — Responsive, accessibility and verification

**Recommendation**

- Implement the 1440, 834 and 390 layouts for each screen.
- Use native radio inputs inside a labelled group per position, with keyboard arrow-key behaviour and visible focus rings. Do not simulate radio behaviour with clickable `div`s.
- Use `aria-current="step"` on the active progress item and label the progress list.
- Check contrast for brand, muted text, warning and error states; keep body text and controls at WCAG 2.2 AA contrast.
- Ensure no horizontal scrolling or clipped controls at the three reference widths.
- Verify with `npm run build` after each milestone and manually walk the flow: results → sign-in → vote all positions → review → confirm → reload → results.
- If automated tests are added for the vote hardening, run them against a throwaway database rather than the configured development database.

---

## 5. Proposed direction

If approved, the decision record should state:

1. One Inertia dashboard page with a client-side position stepper, review step and confirmation state; selections keyed by position ID.
2. Completion is derived from votes for every active position. Partial voters can finish missing positions; already-recorded positions are shown as locked. Successful submission redirects to `dashboard`.
3. `VoteController` uses the authenticated user and active election, validates the candidate/position/election relationship, and wraps inserts in a transaction. A database unique constraint is deferred.
4. Fortify username becomes `identifier`; a custom `authenticateUsing` callback resolves email or normalised phone, verifies the password and preserves two-factor authentication. Password reset remains email-based.
5. The two linked password-recovery screens are included as a small milestone, unless the user explicitly defers them.
6. Results derive their stats from existing props, show a leading candidate only for a unique highest non-zero count, treat ties neutrally, and render a safe empty state.
7. Styling uses the existing Tailwind setup extended with semantic tokens and Inter, plus a small public component/icon set. Stock Jetstream components are left alone.
8. Positions are loaded in a deterministic order (`positions.id`) across the ballot and results until an explicit order column exists.
9. Success uses the confirmation panel; recoverable errors stay on the ballot; shared notification reads are guarded.
10. Desktop, tablet and mobile layouts are implemented together, with a manual accessibility and viewport audit.

---

## 6. Questions to confirm before the decision record

1. **Partial votes:** accept the “complete only when every position has a vote” model, with locked existing selections and submission of missing rows? Or keep the simpler “any vote means already voted” behaviour and accept the limitation?
2. **Vote hardening:** is the server-side voter/election binding and candidate validation approved for this phase? If not, it must be recorded as an explicit deferral.
3. **Password recovery:** include the two linked recovery frames now, or defer them and keep the existing functional pages?
4. **Login field name:** rename the Fortify username field to `identifier`, or keep `phone` as the transport field and only change the label/copy?
5. **Ties:** show all tied leaders with a neutral badge, or use a single “Tied” notice per position?
6. **Position order:** accept `positions.id` as the deterministic order for this phase, with a future ordering column noted as out of scope?

---

## 7. Next step

Review and approve or amend this discussion. On approval, the next document will be `docs/decisions/ADR_001_ui-conformance-decision.md`, recording the final choices and their consequences. No application code will be changed before the decision and plan are approved.
