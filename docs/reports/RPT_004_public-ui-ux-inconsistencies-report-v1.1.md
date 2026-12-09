# Public UI/UX Inconsistencies Report — Implemented Flow vs Figma

**Report ID:** `RPT_004`
**Version:** `v1.1`
**Type:** Report
**Status:** Draft
**Date:** 2026-12-09
**Figma file:** `Voting UI/UX` — `tWlUAgtSn4CU32Fspv6vW1`
**Reference list:** [`docs/resources/figma-design-links.md`](../resources/figma-design-links.md)
**Related reports:** [`RPT_001_ui-conformance-report-v1.0.md`](./RPT_001_ui-conformance-report-v1.0.md), [`RPT_003_ui-ux-conformance-assessment-v1.0.md`](./RPT_003_ui-ux-conformance-assessment-v1.0.md)
**Related decision:** [`ADR_001_ui-conformance-decision.md`](../decisions/ADR_001_ui-conformance-decision.md)
**Scope:** Public results, sign-in, ballot, review, confirmation, and the two linked password-recovery screens.
**Revision (v1.1):** Captured screenshots were moved from the ephemeral `/tmp/opencode/figma-review/` path into `docs/resources/figma-review/`; evidence references were updated accordingly. Findings, severity and conclusions are unchanged.

---

## 1. Purpose

This report records UI/UX and layout inconsistencies found in the implemented public/voting flow after the UI-conformance work landed. It is an investigation artifact: it identifies mismatches and verification gaps, but it does not approve fixes or implementation changes.

---

## 2. Method

| Source | What was used |
|---|---|
| Figma reference list | 55 public/voting frames from `docs/resources/figma-design-links.md`. |
| Figma MCP | Created a read session for file `tWlUAgtSn4CU32Fspv6vW1` and captured fresh screenshots for key frames: `15:334` results desktop, `15:358` results tablet, `15:361` results mobile, `15:337` sign-in desktop, `15:340` vote default, `15:2983` vote selected, `15:6396` review, `15:352` confirmation, `15:7218` forgot password, `15:7229` reset password. Screenshots were downloaded to `docs/resources/figma-review/` for side-by-side comparison. |
| Code audit | Reviewed `resources/js/Pages/Result.vue`, `resources/js/Pages/Dashboard.vue`, `resources/js/Pages/Auth/Login.vue`, `resources/js/Pages/Auth/ForgotPassword.vue`, `resources/js/Pages/Auth/ResetPassword.vue`, `resources/js/Layouts/PublicLayout.vue`, `resources/js/Components/Public/*`, selected icons, `resources/views/app.blade.php`, `tailwind.config.js`, shared Inertia props, Fortify config/provider, and the public/vote controllers/trait. |
| Build check | `npm run build` was previously run after the public design foundation commit (`3448f49`) and passed; no new build was run during this report because no code changed. |

### Constraints

- Figma `get_metadata` / detailed design-context calls hit the Starter-plan MCP tool limit after screenshot capture, so this report combines screenshot capture, existing frame mapping from `RPT_001`, and code evidence.
- The downloaded PNGs could not be rendered in this text session; visual comparisons that depend on pixel measurement are marked as needing manual confirmation against the captured screenshots/Figma frames.
- `opencode.json` is modified in the working tree and was not touched.

---

## 3. Findings

Severity is practical: **High** = visible/user-facing mismatch or likely obvious defect; **Medium** = noticeable inconsistency or flow/layout drift; **Low** = polish/consistency issue.

### F1 — Auth inputs/checkbox are missing the base border class (High, code-confirmed)

The auth forms apply `border-line` but do not apply Tailwind's `border` utility, unlike the rest of the public UI.

| Location | Evidence |
|---|---|
| `resources/js/Pages/Auth/Login.vue:106` | Identifier input classes include `border-line` but no `border`. |
| `resources/js/Pages/Auth/Login.vue:121` | Password input classes include `border-line` but no `border`. |
| `resources/js/Pages/Auth/Login.vue:137-139` | “Remember me” checkbox uses `rounded border-line ...` but no `border`. |
| `resources/js/Pages/Auth/ForgotPassword.vue:48-50` | Email input missing `border`. |
| `resources/js/Pages/Auth/ResetPassword.vue:48-50` | Email input missing `border`. |
| `resources/js/Pages/Auth/ResetPassword.vue:60-62` | New password input missing `border`. |
| `resources/js/Pages/Auth/ResetPassword.vue:78-80` | Confirm-password input missing `border`. |

Contrast with components that use the expected pattern: `resources/js/Components/Public/CandidateOption.vue:35-38` (`border` / `border-2` + `border-line`/`border-brand`), `resources/js/Components/Public/PublicNav.vue:12` (`border-b border-line`), and result/review cards.

**Impact:** Inputs may appear borderless or inconsistent with the design system's 1px line treatment, especially on the sign-in and recovery screens.

### F2 — Ballot progress omits review and shows the wrong active step during review (High, code-confirmed)

The ballot flow includes a review step, but the progress component only models position steps.

| Location | Evidence |
|---|---|
| `resources/js/Pages/Dashboard.vue:193-195` | Progress is rendered during the non-confirmation ballot flow and `current` is clamped to `Math.min(step, positions.length - 1)`. |
| `resources/js/Pages/Dashboard.vue:210` | Step label is `Step {{ step + 1 }} of {{ positions.length }}` (positions only). |
| `resources/js/Pages/Dashboard.vue:274-313` | Review is a separate screen (`onReview`) after the last position. |
| `resources/js/Components/Public/BallotProgress.vue:15-24` | Component renders only `positions` and marks active item by `index === current`; there is no review step/state. |

**Impact:** When the user is on “Review your ballot”, the final position remains highlighted as the active step and the UI gives no progress indication for the review stage. This conflicts with the ADR's stepper model (`position steps → review → confirmation`).

### F3 — Sign-in screen contains unverified copy/layout not grounded in the design record (Medium, visual confirmation needed)

The sign-in page implements a bespoke marketing/hero composition and copy that are not described in `RPT_001`/`ADR_001`.

| Location | Evidence |
|---|---|
| `resources/js/Pages/Auth/Login.vue:41-97` | Full split card with navy hero panel, custom copy (“Secure voting”, “Sign in to cast your ballot”, 3-step explainer, “Need access? Contact your club administrator”), and right-side “Welcome back” form panel. |
| `resources/js/Pages/Auth/Login.vue:147-150` | Adds privacy note “Your vote is private. Only your submission status is recorded.” |
| `resources/js/Pages/Auth/Login.vue:43` | Hard-coded layout split `lg:grid-cols-[minmax(0,1fr)_432px]`. |
| Figma frames | `15:337` (desktop), `15:364` (tablet), `15:367` (mobile), plus error/password-visible variants (`15:6135`, `15:6194`, `15:6253`, `15:6290`) are the source of truth. |

**Impact:** Risk of copy, spacing, hierarchy and responsive-layout drift from Figma. The login field contract (`identifier`) is correct, but the visual/content structure needs a deliberate frame-by-frame check.

### F4 — Results page action placement and summary copy diverge from the public-shell pattern (Medium, visual confirmation needed)

The results screen places its primary page action in content, not the nav action slot, and adds summary copy not specified in the decision record.

| Location | Evidence |
|---|---|
| `resources/js/Pages/Result.vue:60-71` | “Download results” is rendered in the content header row as a plain `<a>`. |
| `resources/js/Layouts/PublicLayout.vue:20-26` | Public layout exposes a `nav` slot for right-side actions. |
| `resources/js/Components/Public/PublicNav.vue:28-31` | Nav has a dedicated right-side action container. |
| `resources/js/Pages/Result.vue:75-82` | Summary panel adds a “Live summary” label and the sentence “Results are based on recorded ballots…” which are not specified in `ADR_001`. |
| Figma frames | Compare against `15:334`, `15:358`, `15:361`. |

**Impact:** The page may feel structurally different from the Figma results frames (action hierarchy/nav consistency), and the extra copy can change vertical rhythm.

### F5 — Candidate option cards shift layout on selection and show hover affordance when locked (Medium, code-confirmed)

| Location | Evidence |
|---|---|
| `resources/js/Components/Public/CandidateOption.vue:35-38` | Selected state uses `border-2 border-brand`; unselected uses `border border-line`. |
| `resources/js/Components/Public/CandidateOption.vue:31-39` | Hover classes (`hover:border-brand/40 hover:bg-canvas`) are applied whenever the option is not selected, including locked/recorded options; only the input/emit is disabled. |
| `resources/js/Components/Public/CandidateOption.vue:45-51` | Recorded state copy is handled (`Recorded vote`) — good — but visual interactivity still reads as hoverable. |

**Impact:** Selecting a candidate changes border thickness and can cause a 1px layout shift. Locked recorded positions can appear interactive on hover.

### F6 — Public nav is simplified and hides the center label on small screens (Low/Medium, visual confirmation needed)

| Location | Evidence |
|---|---|
| `resources/js/Components/Public/PublicNav.vue:15-26` | Brand is always the text “Club elections”; icon mark is either soft-square+ballot (`mark`) or plain ballot icon. No other brand treatment variants. |
| `resources/js/Components/Public/PublicNav.vue:24-26` | Center label is `hidden ... md:block`. |
| `resources/js/Layouts/PublicLayout.vue:20-22` | Layout always renders `PublicNav` with only `center` and `mark`. |

**Impact:** Potential mismatch with Figma mobile/tablet nav layouts where the election title/center context may need different placement or visibility.

### F7 — Password-recovery screens are structurally plausible but not frame-verified (Medium, visual confirmation needed)

| Location | Evidence |
|---|---|
| `resources/js/Pages/Auth/ForgotPassword.vue:32-60` | Centered max-width card (`max-w-[560px]`) with custom recovery copy. |
| `resources/js/Pages/Auth/ResetPassword.vue:36-98` | Centered max-width card with email + new password + confirmation. |
| Figma frames | Only two linked frames: `15:7218` (forgot password) and `15:7229` (reset password). |

**Impact:** The flow is present, but spacing, heading scale, field/button sizing and copy need manual comparison to the two Figma frames.

### F8 — Confirmation and review contain extra/untested copy and controls (Low/Medium, visual confirmation needed)

| Location | Evidence |
|---|---|
| `resources/js/Pages/Dashboard.vue:147-171` | Confirmation card uses “Vote submitted / Your vote is in. / Thank you…” and CTAs “View results / Sign out”. |
| `resources/js/Pages/Dashboard.vue:185-190` | Ballot header includes a “Reset ballot” ghost action. |
| `resources/js/Pages/Dashboard.vue:274-313` | Review screen includes warning box and a “Before you submit” aside with device-reset note. |
| Figma frames | `15:352` confirmation, `15:6396` review (and related review/selected variants). |

**Impact:** Functionally useful, but not confirmed against the Figma review/confirmation frames; may add visual noise or alter hierarchy.

### F9 — Shared notification flash is not rendered by the redesigned public pages (Medium, code-confirmed)

| Location | Evidence |
|---|---|
| `app/Http/Middleware/HandleInertiaRequests.php:37-44` | Shares `notification.success/warning/danger/info`. |
| `resources/js/Pages/Result.vue` | No notification rendering. |
| `resources/js/Pages/Dashboard.vue` | No notification rendering; errors are shown via `form.errors`. |
| `resources/js/Pages/Auth/Login.vue` | Renders `status` and form errors only. |
| `resources/js/Pages/Auth/ForgotPassword.vue` | Renders `status` and form errors only. |
| `resources/js/Pages/Auth/ResetPassword.vue` | Renders form errors only. |

**Impact:** Any redirect/flash message sent through the shared `notification` prop will be invisible on these screens. Validation errors are still visible because they come from form errors/status props.

### F10 — Minor implementation drift / polish issues (Low, code-confirmed)

| Location | Evidence |
|---|---|
| `resources/js/Pages/Dashboard.vue:15-21` | Declares props `election/elections/hasVoted/voted/auth` but not `canLogin/canRegister`, while `DashboardController` sends them (`app/Http/Controllers/DashboardController.php:73-80`). |
| `resources/js/Pages/Result.vue:65-68` | “Download results” uses a hand-styled `<a>` instead of the shared `AppButton`/button pattern used elsewhere. |
| `app/Support/ElectionTrait.php:14` | Uses `env('MINUS_VOTERS', 0)` directly; this is a config/runtime concern that can also distort the displayed “Eligible voters” stat. |
| `resources/js/Components/Public/AppButton.vue` | Disabled-link handling is safe (`span` when disabled+href) — no issue; noted because it was previously called out and is now resolved. |

---

## 4. Frame-to-screen verification checklist

The following checks should be done manually against Figma frames (or the downloaded screenshots in `docs/resources/figma-review/`) at 1440/834/390 where applicable.

| Screen | Figma frames (primary) | Check |
|---|---|---|
| Public results | `15:334`, `15:358`, `15:361` | Nav actions, hero/summary spacing, stat card layout, “Download results” placement/copy, section heading rhythm, zero-vote state, tied/leading badge treatment. |
| Sign in | `15:337`, `15:364`, `15:367`, `15:6135`, `15:6194`, `15:6253`, `15:6290` | Overall composition, left/right panel content, copy, field borders/labels/placeholders, remember/forgot alignment, error state rendering, password visibility icon placement. |
| Ballot default/selected | `15:340/343/346/349` (+ mobile/tablet + selected variants) | Stepper including review state, card spacing, selected border treatment, bottom action bar, sidebar/helper panel presence and copy. |
| Review | `15:6396/6467/6532/6603` (+ mobile/tablet) | Review heading/copy, row layout, change/locked treatment, warning box, submit CTA label/placement, presence of helper aside/reset action. |
| Confirmation | `15:352` (+ responsive variants if present) | Icon, heading/copy, status badge/count, CTA set/order, card width/spacing. |
| Forgot/reset password | `15:7218`, `15:7229` | Card width, typography, field spacing, button label, helper copy, back-link treatment. |

---

## 5. Recommended next steps

1. **Fix code-confirmed UI defects first:** add missing `border` on auth inputs/checkbox (F1); make ballot progress/review state truthful (F2).
2. **Run a visual audit pass** at 1440/834/390 against the Figma frames/screenshots for sign-in, results, review and confirmation (F3, F4, F6, F7, F8).
3. **Adjust selection interaction polish:** avoid selected border width shift and suppress hover styling for locked cards (F5).
4. **Decide notification strategy:** either render shared `notification` flash on public pages or document that these screens intentionally use only form/status errors (F9).
5. **Clean minor drift:** remove unused Dashboard props or consume them; standardize results action component; move `MINUS_VOTERS` to config (F10).

---

## 6. Evidence references

Code reviewed:
- `resources/js/Pages/Result.vue`
- `resources/js/Pages/Dashboard.vue`
- `resources/js/Pages/Auth/Login.vue`
- `resources/js/Pages/Auth/ForgotPassword.vue`
- `resources/js/Pages/Auth/ResetPassword.vue`
- `resources/js/Layouts/PublicLayout.vue`
- `resources/js/Components/Public/AppButton.vue`
- `resources/js/Components/Public/BallotProgress.vue`
- `resources/js/Components/Public/CandidateOption.vue`
- `resources/js/Components/Public/PublicNav.vue`
- `resources/js/Components/Public/StatusBadge.vue`
- `app/Http/Middleware/HandleInertiaRequests.php`
- `app/Http/Controllers/DashboardController.php`
- `app/Http/Controllers/VoteController.php`
- `app/Http/Controllers/WelcomeController.php`
- `app/Http/Requests/StoreVoteRequest.php`
- `app/Support/ElectionTrait.php`
- `config/fortify.php`
- `app/Providers/FortifyServiceProvider.php`

Captured Figma screenshots (ephemeral local path):
- `docs/resources/figma-review/results-desktop.png` (`15:334`)
- `docs/resources/figma-review/results-tablet.png` (`15:358`)
- `docs/resources/figma-review/results-mobile.png` (`15:361`)
- `docs/resources/figma-review/login-desktop.png` (`15:337`)
- `docs/resources/figma-review/vote-default.png` (`15:340`)
- `docs/resources/figma-review/vote-selected.png` (`15:2983`)
- `docs/resources/figma-review/review.png` (`15:6396`)
- `docs/resources/figma-review/confirmation.png` (`15:352`)
- `docs/resources/figma-review/forgot.png` (`15:7218`)
- `docs/resources/figma-review/reset.png` (`15:7229`)
