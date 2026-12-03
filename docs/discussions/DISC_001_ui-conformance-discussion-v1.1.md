# UI Conformance Discussion — Public & Voting Flow

**Discussion ID:** `DISC_001`
**Version:** `v1.1`
**Type:** Discussion
**Status:** Approved
**Date:** 2026-12-03
**Related report:** [`RPT_001_ui-conformance-report-v1.0.md`](../reports/RPT_001_ui-conformance-report-v1.0.md)
**Supersedes:** [`DISC_001_ui-conformance-discussion-v1.0.md`](./DISC_001_ui-conformance-discussion-v1.0.md)
**Scope:** Public results, sign-in, ballot, review, confirmation, and the linked password-recovery screens.

---

## 1. Purpose

This document discusses the implementation choices for matching the public and voting flow to the Figma designs. It records confirmed inputs, compares viable approaches, and the agreed direction for each question.

This version incorporates the approvals and amendments given on 2026-12-03. The resulting choices are formalised in [`ADR_001_ui-conformance-decision.md`](../decisions/ADR_001_ui-conformance-decision.md), which is awaiting review.

---

## 2. Confirmed inputs

These were agreed before this discussion and are treated as fixed:

1. The ballot uses a client-side stepper in a single Inertia page, with a review step and a confirmation state.
2. Confirmation is server-derived via a `hasVoted`-style prop, and a successful submission redirects back to the dashboard so a reload does not show the ballot again.
3. Sign-in supports **email or phone**, not phone only.
4. Desktop, tablet and mobile layouts are all in scope, using the 1440, 834 and 390 Figma frames.
5. Administration screens and the 31 administration frames remain out of scope for this phase.
6. Unsubmitted ballot selections and the current step persist in browser `localStorage`; reset/restart is an explicit action, and the draft is cleared after a successful submission.
7. The two linked password-recovery frames are included in this phase.
8. PDF tooling and the look/feel of rendered PDF reports require a separate discussion. The existing PDF download action remains unchanged here.
9. An explicit position-order column is deferred; `positions.id` is the deterministic order for this phase.

The rest of this document records the refinements and resolved questions.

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
| A. Client-side stepper in `Dashboard.vue` (recommended, amended) | Matches the four “Vote · Position” frames and the review frame; one route; simplest state model | A refresh before submission would lose unsaved selections — mitigated by browser draft persistence |
| B. Separate route per position | Durable URLs and refresh-safe drafts | Needs shared draft state, more routes, more failure modes and cleanup |
| C. Keep the single long form | Least work | Does not match the design or the step-by-step interaction |

**Recommendation:** Option A.

- Keep `GET /dashboard` as the only page.
- Represent the flow as `position steps → review → submitted/confirmation`.
- Extract child components so the page stays maintainable: ballot shell, progress strip, candidate option, review list, confirmation panel.
- Store selections in component state keyed by position ID, not by array index. This avoids bugs when positions are reordered or the list changes.
- Use the actual number of positions in the active election, not a hard-coded four; the Figma four-position layout is the expected case.
- Persist unsubmitted selections **and the current step** in browser `localStorage`, keyed by election and user, so a crash or browser restart does not force the voter to start again.
- Provide an explicit **Reset / Start over** action that clears the local draft and returns to step 1. Do not clear the draft implicitly on navigation or refresh.
- Clear the draft on successful submission, on explicit reset, and when the stored election/user no longer matches the current page.
- Treat `localStorage` as a convenience only. It is client-controlled and must never be used as an authority for vote validation or confirmation; the server-derived ballot state still governs which positions are recorded.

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

**Agreed outcome:** Option B is approved for this phase. The database unique constraint is deferred to a separate data-integrity task and is not part of this decision.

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
  - If two or more candidates share the highest count, mark all of them as tied leaders with a neutral `Tied` badge. Do not arbitrarily pick one.
  - If every count is zero, show the “No votes yet” notice rather than a leader.
- Clamp turnout to `0–100` and guard against a zero/negative eligible-voter count.
- Add a safe empty state for the case where there is no election. `WelcomeController@index` should not call `load()` on `null`.
- Keep the PDF download action unchanged in this phase.
- PDF tooling and PDF report design are explicitly deferred to a separate discussion. That discussion will assess the possible move from Snappy/wkhtmltopdf to dompdf and the redesign of the rendered report’s look and feel.

**Agreed tie treatment:** candidates sharing the highest non-zero count are all marked as leaders with a neutral `Tied` badge.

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

## 5. Agreed direction

1. One Inertia dashboard page with a client-side position stepper, review step and confirmation state; selections keyed by position ID.
2. Unsubmitted selections and the current step persist in browser `localStorage`; reset/restart is explicit, and the draft is cleared on successful submission.
3. Completion is derived from votes for every active position. Partial voters can finish missing positions; already-recorded positions are shown as locked. Successful submission redirects to `dashboard`.
4. `VoteController` uses the authenticated user and active election, validates the candidate/position/election relationship, and wraps inserts in a transaction. A database unique constraint is deferred to a separate task.
5. Fortify username becomes `identifier`; a custom `authenticateUsing` callback resolves email or normalised phone, verifies the password and preserves two-factor authentication. Password reset remains email-based.
6. The two linked password-recovery screens are included as a small milestone.
7. Results derive their stats from existing props, show a leading candidate only for a unique highest non-zero count, mark all tied leaders with a neutral `Tied` badge, and render a safe empty state.
8. The existing PDF download action is unchanged. PDF tooling and report redesign require a separate discussion.
9. Styling uses the existing Tailwind setup extended with semantic tokens and Inter, plus a small public component/icon set. Stock Jetstream components are left alone.
10. Positions are loaded in a deterministic order (`positions.id`) across the ballot and results; an explicit order column is deferred.
11. Success uses the confirmation panel; recoverable errors stay on the ballot; shared notification reads are guarded.
12. Desktop, tablet and mobile layouts are implemented together, with a manual accessibility and viewport audit.

---

## 6. Confirmed decisions

1. **Partial votes:** accepted the “complete only when every position has a vote” model, with locked existing selections and submission of missing rows.
2. **Vote hardening:** proceed with D3 Option B — server-side voter/election binding, candidate relationship validation and a transaction. The database unique constraint is deferred to another task upon further assessment.
3. **Password recovery:** include the two linked recovery frames now.
4. **Login field name:** rename the Fortify username field to `identifier`, supporting both email and phone through one field.
5. **Ties:** show all tied leaders with a neutral `Tied` badge.
6. **Position order:** accept `positions.id` as the deterministic order for this phase; defer the ordering column and revisit later.
7. **Ballot drafts:** persist selections and current step in `localStorage`; clear on success or explicit reset.
8. **PDF reports:** keep the current PDF action; open a separate discussion for dompdf/Snappy choice and PDF redesign.

---

## 7. Next step

This discussion is approved. The next document is [`ADR_001_ui-conformance-decision.md`](../decisions/ADR_001_ui-conformance-decision.md), recording the final choices and their consequences. No application code will be changed before the decision and plan are approved.
