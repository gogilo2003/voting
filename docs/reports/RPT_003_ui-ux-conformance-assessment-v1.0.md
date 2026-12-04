# UI/UX Conformance Assessment — Whole Application

**Report ID:** `RPT_003`
**Version:** `v1.0`
**Type:** Report
**Status:** Draft
**Date:** 2026-12-04
**Area:** All Inertia/Vue screens: public results, sign-in, ballot, review, confirmation, password recovery, administration, and the remaining Jetstream screens
**Related documents:**
[`RPT_001`](RPT_001_ui-conformance-report-v1.0.md) ·
[`RPT_002`](RPT_002_admin-ui-review-report-v1.0.md) ·
[`DISC_001 v1.1`](../discussions/DISC_001_ui-conformance-discussion-v1.1.md) ·
[`ADR_001`](../decisions/ADR_001_ui-conformance-decision.md) ·
[`PLN_001`](../plans/implemented/PLN_001_ui-conformance-plan.md)
**Reference set:** [`docs/resources/figma-design-links.md`](../resources/figma-design-links.md) (55 public/voting frames + 31 administration frames)

---

## 1. Purpose

After the public/voting redesign shipped, and again while preparing the admin phase, a mismatch was observed between the Figma file and the running application.

This report answers one question:

> How consistent is the **entire** UI/UX in the codebase with the Figma designs, and where exactly does it diverge?

It is a **read-only assessment**. It does not change application code and does not re-open the approved decisions in `ADR_001`. Where the evidence contradicts a previous "implemented" status, that is stated as a finding for a new discussion, not as a unilateral reversal.

---

## 2. Short answer

The application is **not a frame-level reproduction of the Figma designs**.

It is a *related reinterpretation* built on the correct design tokens and a small set of shared components:

- The semantic palette in `tailwind.config.js` matches the Figma design-system swatches exactly (`brand` `#087A55`, `navy` `#142F29`, `canvas` `#F5F7F6`, `surface` `#FFFFFF`, `ink` `#182B28`, `muted` `#637570`, amber/caution `#8A580C`, red/critical `#B53232`).
- `AppButton`, `StatusBadge`, `Avatar`, `CandidateOption`, `BallotProgress` and `PublicNav` implement recognisable pieces of the system.
- The public pages are responsive and use the house palette, radii and typography.

But on **every public screen**, the authoritative frame differs from the implementation in one or more of:

1. **Page headline and eyebrow copy** — the frames use editorial headlines; the app uses functional titles.
2. **Composition** — the frames have a fixed information hierarchy (summary card, stat row, page-level notice, position header, card grid, footer); the app reorganises it.
3. **Supporting content** — voter-journey steps, election-closes line, registration-help box, privacy lock line, "Results by position" header, candidate percentage layout, confirmation badge, review subtitle.
4. **Missing states** — page-level "no votes yet" notice, populated leader treatment, review subtitle ("4 of 4 positions selected"), footer disclaimer.

The administration area is worse: it is **still the 2023 Jetstream implementation** and does not use any of the admin frames (see `RPT_002`).

The remaining Jetstream screens (profile, API tokens, teams, registration, e-mail verification, two-factor, confirm-password, privacy/terms) have **no Figma reference at all** and remain stock.

**Accurate status:** token-level alignment achieved; **frame-level conformance not achieved**; admin phase not started; stock Jetstream surfaces undocumented in the design file.

---

## 3. Scope and method

### 3.1 In scope

- Public results (desktop, tablet, mobile; empty and populated).
- Sign-in (default, error, password-visible, mobile).
- Ballot (four positions; desktop/tablet/mobile; selected and review variants).
- Review and confirmation.
- Password recovery and recovery confirmation.
- Administration pages, navigation and dialogs (31 frames).
- Shared layout and component vocabulary.
- Remaining Inertia screens without a Figma frame.

### 3.2 Out of scope

- PDF result design and the Snappy/dompdf generators.
- Database schema, vote counting and messaging delivery.
- Pixel-level colour measurement on rendered pages.
- Writing the remediation code (this report precedes discussion → decision → plan).

### 3.3 Method

- Opened the Figma file `tWlUAgtSn4CU32Fspv6vW1` through the Figma MCP.
- Enumerated every top-level frame on `01 · Public & voting` (55), `02 · Administration` (31) and `00 · Design system` (1).
- Extracted the full metadata tree (frame names, layer names, text content, positions, sizes) for all 86 screens.
- Downloaded reference screenshots for the results and sign-in desktop frames to confirm the metadata reading.
- Inspected every public/admin Vue page, layout and shared component in the repository.
- Compared frame copy and structure against rendered markup, line by line.
- Compared the Figma design-system swatches, type scale and breakpoints against `tailwind.config.js`.

### 3.4 Limitations

- No browser walkthrough or automated visual-regression run was performed. Conclusions are based on source and frame metadata.
- The assessment environment cannot display images to the model, so screenshots were used only to confirm that metadata positions and text correspond to real visual output; they are not embedded in this report.
- The Figma Starter plan MCP quota was reached partway through the admin frame inspection. All 31 admin top-level frames and all text layers were captured; some nested visual styling of admin frames was not toggled layer by layer.
- The design system page was captured at component-group level, not every nested variant.
- Figma frames themselves contain defects (see §7.4), so "match the frame" is not always the correct instruction.

---

## 4. Reference inventory

### 4.1 Design system (`00 · Design system`, frame `15:58`)

| Element | Figma | Codebase |
|---|---|---|
| Brand | `#087A55` | `brand.DEFAULT` ✅ |
| Navy | `#142F29` | `navy` ✅ |
| Canvas | `#F5F7F6` | `canvas` ✅ |
| Surface | `#FFFFFF` | `surface` ✅ |
| Ink | `#182B28` | `ink` ✅ |
| Muted | `#637570` | `muted` ✅ |
| Amber / caution | `#8A580C` | `caution.DEFAULT` ✅ |
| Red / critical | `#B53232` | `critical.DEFAULT` ✅ |
| Type scale | `Aa 32`, `Heading 24`, `Section 18`, `Body 14`, `Caption 12` | Mixed Tailwind scale (see §9.2) ⚠️ |
| Breakpoints | Desktop 1440, Tablet 834, Mobile 390 | Tailwind breakpoints, not named by these widths ⚠️ |
| Spacing | 4 / 8 / 12 / 16 / 24 / 32 / 40 / 48 / 64 | Tailwind default ✅ |
| Component groups | Buttons, navigation states, forms, status badges, alerts, ballot candidate, populated candidate | Partial: `AppButton`, `StatusBadge`, `CandidateOption`, `Avatar`, `BallotProgress`, `PublicNav` ⚠️ |

The token layer is the strongest part of the implementation. It is also the reason a remediation is cheaper than a rewrite: the visual vocabulary is already correct.

### 4.2 Public and voting frames (55)

| Group | Frames |
|---|---|
| Public results | Desktop `15:334`, Tablet `15:358`, Mobile `15:361`, Populated `15:5853` |
| Sign in | Desktop `15:337`, Tablet `15:364`, Mobile `15:367`, Error `15:6135`, Error + visible `15:6194`, Error mobile `15:6253`, Error mobile + visible `15:6290` |
| Ballot | Chairperson `15:340`, Vice Chairperson `15:343`, Treasurer `15:346`, Secretary `15:349`; tablet `15:379` and mobile `15:370`; variations for the other three positions |
| Selected states | `15:2983`, `15:3115`, `15:3247`, `15:3379` (desktop); mobile `15:3500`–`15:3830`; tablet `15:3951`–`15:4347` |
| Review | Desktop `15:352`, Tablet `15:4416`, Mobile `15:373`; per-position review states `15:6396`–`15:7153` |
| Confirmed | Desktop `15:355`, Tablet `15:4419`, Mobile `15:376` |
| Recovery | `15:7218` (request), `15:7229` (confirmation) |

### 4.3 Administration frames (31)

See Appendix B. The set contains desktop pages, tablet/mobile overviews and member list, create/edit variants, six confirmation/success dialogs, and mobile/tablet navigation.

### 4.4 Screens with no Figma frame

These remain stock Jetstream and are not represented in the design file:

- `Profile/Show.vue` and its five partials.
- `API/Index.vue` and `API/Partials/ApiTokenManager.vue`.
- Team management screens (feature may be disabled).
- `Auth/Register.vue`, `Auth/VerifyEmail.vue`, `Auth/TwoFactorChallenge.vue`, `Auth/ConfirmPassword.vue`.
- `PrivacyPolicy.vue`, `TermsOfService.vue`.
- `Components/Banner.vue`, `Dropdown`, `Modal`, `ConfirmationModal`, `NavLink`, buttons and form primitives.

---

## 5. Conformance scale

| Status | Meaning |
|---|---|
| ✅ Conformant | Structure, copy and component treatment match the frame. |
| 🟡 Partial | Same components/tokens, but copy, hierarchy or a state differs. |
| 🔴 Divergent | Different composition and/or copy; a user would see a different page. |
| ⬜ Undesigned | No Figma frame exists; stock implementation. |
| ⛔ Missing | Frame exists but no implementation at all. |

---

## 6. Findings — public and voting flow

### 6.1 Public results — 🔴 Divergent

Frames: `15:334` (desktop), `15:358` (tablet), `15:361` (mobile), `15:5853` (populated).
Implementation: `resources/js/Pages/Result.vue`.

| Area | Figma frame | Implementation |
|---|---|---|
| Page eyebrow | `PUBLIC RESULTS` | `Election results` |
| Page headline | `Every vote, clearly counted.` | The election title (`2026 Club Elections`) |
| Election summary | Light surface card: `2026 ELECTION` eyebrow, title, description, `Opens …` / `Closes …` | Navy `Live summary` card with a generic paragraph; no election eyebrow and no open/close dates in the card |
| Participation stats | Four light cards: `Registered voters` / `Eligible to participate`; `Votes cast` / `Ballots submitted`; `Voter turnout` / `0 of 10 voters`; `Election positions` / `10 candidates in total` | Navy tiles: `Eligible voters`, `Votes cast`, `Turnout`, `Positions`; sublabels dropped, labels renamed, order changed |
| Empty state | Page-level notice: `Voting is in progress. No votes have been cast yet` + explanatory line, with info icon | Per-position banner `No votes yet for this position.`; no page-level notice |
| Section header | `Results by position` + `4 positions · 10 candidates` | Absent |
| Position header | Position name + `3 candidates` | `Position` eyebrow + name + `N votes` |
| Candidate layout | Three-up cards (389×148 desktop) with photo, name, `Leading candidate` badge, vote count and percentage | Full-width list rows with avatar, name, `Leading`/`Tied` badge, vote count, percentage and a progress bar |
| Footer | `Election Management System` + `Results are provisional until voting closes.` | Absent |
| Navigation | `Election results` link + `Voter sign in` button | Only `Go to ballot` / `Sign in` in the nav slot |

The candidate *data* is correct (including the `Tied` handling added by `ADR_001`), but the **presentation is a different page**.

### 6.2 Sign in — 🔴 Divergent

Frames: `15:337`, `15:364`, `15:367`, `15:6135`, `15:6194`, `15:6253`, `15:6290`.
Implementation: `resources/js/Pages/Auth/Login.vue`.

| Area | Figma frame | Implementation |
|---|---|---|
| Left eyebrow | `2026 CLUB ELECTIONS` | `Secure voting` |
| Left headline | `Your community. Your choice.` (two lines) | `Sign in to cast your ballot` |
| Left body | "A simpler way to take part in the decisions that shape your club." | Different copy about privacy and confirmation |
| Voter journey | `01` / `02` / `03` numbering: `Sign in`, `Make your choices`, `Review & submit` | Circular `1`/`2`/`3` badges: `Sign in`, `Choose candidates`, `Review and confirm` |
| Closing line | `Election closes 01 Jan 2027 · 12:53 PM` | Absent |
| Form eyebrow | `WELCOME BACK` | `Member sign in` |
| Form heading | `Sign in to participate` | `Welcome back` |
| Form body | `Use the contact details registered with your club.` | `Enter your account details to continue to the ballot.` |
| Registration help | Boxed `Need access?` + `Contact your election administrator to register or …` | Plain `Need access? Contact your club administrator.` |
| Privacy line | Lock icon + `Your ballot choices stay private.` | Text sentence `Your vote is private. Only your submission status is recorded.` |
| Extra content | None | Helper line under the identifier field; privacy sentence inside the form |
| Error state | Inline `That password doesn't match this account. Try again.` | Renders `form.errors.identifier` (server wording), positioned above the form |
| Password toggle | Present | Present (matches) |
| Field labels | `Email or phone number`, `Password` | Match |

### 6.3 Ballot — 🔴 Divergent

Frames: `15:340`, `15:343`, `15:346`, `15:349`; tablet `15:379`; mobile `15:370`; selected/review variants.
Implementation: `resources/js/Pages/Dashboard.vue`, `BallotProgress.vue`, `CandidateOption.vue`.

| Area | Figma frame | Implementation |
|---|---|---|
| Eyebrow | `YOUR BALLOT / 2026 CLUB ELECTIONS` | `Ballot` |
| Headline | `Make your voice count.` | The election title |
| Intro | `Select one candidate for each position. Review all …` | Similar but reworded |
| Step header | `Choose your chairperson` + `Choose 1 of 3 candidates` | `Step 1 of 4` + position name + description |
| Progress | Four equal tiles with number + position | `BallotProgress` tiles; current step uses `brand-soft` (visually close) |
| Guidance | Bar: `Select a candidate to continue.` | Absent; the Continue button is simply disabled |
| Privacy aside | Lock icon, `Your choice is private`, `Your vote is final only after you review and submit it.` | Info icon, `Your vote is private`, longer browser-storage explanation |
| Candidate card | Ballot-candidate specimen: photo, name, radio indicator | Photo, name, check/radio, `Select candidate` / `Selected candidate` / `Recorded vote` |
| Navigation | `Back to results` / `Previous` + `Continue` / `Review ballot` | Matches at a high level |
| Mobile | `Step 1 of 4` label | `Step 1 of 4` label (matches) |

The interaction model is sound; the **editorial shell and guidance** do not match.

### 6.4 Review — 🔴 Divergent

Frames: `15:352`, `15:4416`, `15:373`, `15:6396`–`15:7153`.
Implementation: `Dashboard.vue` review branch.

| Area | Figma frame | Implementation |
|---|---|---|
| Composition | Centred 704px single card | Two-column main + aside |
| Eyebrow | `REVIEW & SUBMIT` | `Review` |
| Headline | `One last look at your choices.` | `Review your ballot` |
| Subtitle | `2026 Club Elections · 4 of 4 positions selected` | Absent |
| Selection rows | Photo, position, candidate name, `Change` | No photo; position, name, `Recorded vote` / `No selection`, `Change` / `Locked` |
| Warning | `Your vote is final once submitted. Check each choice above. You won't be able to edit …` | Similar but reworded |
| Actions | `Back to ballot` / `Confirm & submit vote` | `Back` / `Confirm & submit` |
| Side panel | None | `Before you submit` checklist |

### 6.5 Confirmation — 🟡 Partial

Frames: `15:355`, `15:4419`, `15:376`.
Implementation: `Dashboard.vue` confirmed branch.

| Area | Figma frame | Implementation |
|---|---|---|
| Success mark | 80px circle + check | 56px circle + check |
| Headline | `Your vote is in.` | `Your vote is in.` ✅ |
| Status | `Ballot successfully submitted` | `Ballot recorded` + `N positions completed` |
| Privacy line | `Your selections remain private. You can now sign out.` | Absent |
| Primary action | `View election results` | `View results` |
| Sign out | Present | Present ✅ |

This is the closest public screen, but the badge, secondary line and button label still differ.

### 6.6 Password recovery — 🔴 Divergent and functionally conflicting

Frames: `15:7218` (request), `15:7229` (confirmation).
Implementation: `Auth/ForgotPassword.vue`, `Auth/ResetPassword.vue`.

| Area | Figma frame | Implementation |
|---|---|---|
| Form | Compact 350px `Reset your password` with `Enter your registered phone or email. Your administrator can help …` | Full-page 560px card: `Forgot your password?` + `Enter the email address on your account …` |
| Field | Phone **or** email | Email only |
| Confirmation | Separate `Check your registered contact` state: `If the contact matches an account, recovery instructions will be sent.` | No separate confirmation state; Laravel returns a status message on the same page |
| Reset screen | Not designed | `Choose a new password` with email + new password + confirmation |

There is also a **decision conflict**: `DISC_001` D5 / `ADR_001` chose email-based recovery, while frame `15:7218` explicitly says "registered phone or email". This needs an explicit decision rather than a silent implementation choice.

---

## 7. Findings — administration

### 7.1 Overall — 🔴 Unconverted

`RPT_002` remains accurate. All five admin pages and both layouts are unchanged since the initial commit `5a1dc0f` (2023-08-13). None of the 31 administration frames is implemented:

| Frame group | Required screen | Current state |
|---|---|---|
| `15:1111`, `15:4653`, `15:4742` | Overview (desktop/tablet/mobile) | ⛔ Missing — admins land on the voter ballot |
| `15:1182` | Elections list | 🔴 Legacy two-column form + list |
| `15:1466`, `15:5221` | Create/edit election | 🔴 Legacy form; date defects |
| `15:1253`, `15:1537`, `15:5347` | Positions list / create / edit | 🔴 Legacy form + list |
| `15:1324`, `15:4801`, `15:5031` | Members list | 🔴 347-line legacy page, copy-paste headings |
| `15:1608`, `15:5617`, `15:5656`, `15:5429` | Member profile / add member | 🔴 Legacy inline form |
| `15:1679` | Member import | 🔴 Legacy upload |
| `15:1395` | Candidates list | 🔴 Read-only 40-line gallery |
| `15:1750`, `15:5530` | Register/edit candidate | 🔴 No UI |
| `15:5805`, `15:5813`, `15:5821`, `15:5829`, `15:5837` | Confirmation / success dialogs | ⛔ Missing |
| `15:5845`, `15:7453` | Mobile/tablet navigation | ⛔ Missing |

### 7.2 Navigation and shell — ⛔ Missing

The frames define a fixed 232px sidebar (`15:1112`) with brand, workspace identity, `WORKSPACE` navigation, guidance card and administrator account; a 350px mobile/tablet drawer (`15:5845`, `15:7453`); and a breadcrumb bar with an `ADMIN` badge. The app uses the stock Jetstream top navbar with hidden admin links.

### 7.3 Feedback and destructive actions — ⛔ Missing

The frames define six dialogs, all of which are required behaviour:

- `Reset member password?` (`15:5805`) and mobile (`15:7435`).
- `Reset all member passwords?` (`15:5813`).
- `Password reset requested` (`15:5821`) and mobile (`15:7443`).
- `This position is in use` (`15:5829`).
- `Remove Juma Calisto?` (`15:5837`).

The app uses `Swal.fire` for some actions and has no confirmation for destructive ones.

### 7.4 Design-file defects to resolve before copying

Blind fidelity would copy real mistakes in the source file:

1. `Edit election · Desktop` (`15:5221`) reuses the `Create election` heading and copy.
2. `Edit position · Desktop` (`15:5347`) reuses the `Create position` heading and copy.
3. `Add member · Desktop` (`15:5429`) reuses the `Member profile` heading.
4. `Members · Desktop` (`15:1324`) shows a column header `Text` that does not correspond to a visible column.
5. `Public results · Populated example` (`15:5853`) shows real vote counts **and** the "no votes have been cast yet" notice.
6. The design-system "Aa · 32" maximum type size is smaller than the 36–48px headlines used in several frames.

These are **frame defects**, not implementation bugs. The discussion must decide how to resolve them (correct the frame or deviate deliberately).

---

## 8. Findings — screens with no frame

The following are reachable but undesigned:

- Profile and account management (`Profile/Show.vue`, five partials) — stock Jetstream, `gray`/`indigo` palette, SweetAlert feedback, separate from both the public and admin systems.
- API tokens (`API/Index.vue`, `ApiTokenManager.vue`).
- Team screens (if enabled).
- Registration, e-mail verification, two-factor challenge, confirm-password.
- Privacy policy and terms.
- Generic components: `Banner`, `Dropdown`, `Modal`, `ConfirmationModal`, `NavLink`, `PrimaryButton`, `SecondaryButton`, `DangerButton`, `TextInput`, `InputLabel`, `InputError`.

A whole-app consistency claim cannot be made while these remain stock. The discussion must decide whether to (a) bring them into the design system, (b) hide/disable them, or (c) explicitly declare them out of scope.

---

## 9. Cross-cutting findings

### 9.1 Colour tokens — ✅ Conformant

`tailwind.config.js` defines the same semantic palette as the design-system frame. Public components use the tokens. This foundation should be kept.

### 9.2 Typography scale — ⚠️ Drift

The design system documents `Aa 32`, `Heading 24`, `Section 18`, `Body 14`, `Caption 12`. The public pages use `text-4xl` (36px) and `sm:text-5xl` (48px) for page headlines, `text-3xl` (30px) for section headings, and add uppercase tracking eyebrows that are not represented in the type scale. The result looks deliberate but is not the documented scale.

Either the design system's type scale should be extended to include the display sizes used in the frames, or the pages should be reduced to 32/24/18/14/12. This is a decision, not a bug.

### 9.3 Component vocabulary — ⚠️ Incomplete

Present: `AppButton` (primary/secondary/ghost), `StatusBadge` (brand/caution/critical/notice/neutral), `Avatar` (sm/md/lg with fallback), `CandidateOption`, `BallotProgress`, `PublicNav`.

Missing versus the frames:

- Generic text field / label / hint / error wrapper.
- Notice/alert banner with icon variants.
- `PageHeader` (eyebrow + headline + supporting line + actions).
- `StatCard`.
- `DataTable` with semantic table markup.
- `EmptyState`.
- `ConfirmDialog` / `Modal` in the house style.
- Admin `Sidebar`/`AdminLayout`.
- Toast/inline feedback region.

### 9.4 Copy voice — ⚠️ Systematic divergence

The frames use an editorial, second-person voice (`Every vote, clearly counted.`, `Your community. Your choice.`, `Make your voice count.`, `One last look at your choices.`). The app uses functional labels (`Election results`, `Ballot`, `Review your ballot`, `Welcome back`). This is consistent across all screens, so it reads as a deliberate alternative, but it is not the design.

### 9.5 Feedback — ⚠️ Inconsistent

- Public: inline `border-critical/20 bg-critical-soft` banners and `StatusBadge`.
- Admin: `Swal.fire` at 13 call sites, mixed `onSuccess`/`onFinish`, and the known false-success dialog in `Elections/Show.vue`.
- Profile: `Swal.fire` with the generic title `Voting Notification`.
- The frames define house-style alerts and dialogs that are not implemented.

### 9.6 Responsive treatment — 🟡 Partial

Frames exist at 1440 / 834 / 390 for results, sign-in, ballot, review and confirmation, and for admin overview/member list/navigation. Public pages use responsive Tailwind classes and generally stack correctly, but the *compositions* at tablet/mobile are not the frame compositions. Admin responsiveness is incidental (see `RPT_002`).

### 9.7 Accessibility — 🟡 Mixed

- Public: semantic headings, `role="radiogroup"`, focus rings, labelled inputs and a password toggle with `aria-label`. Good baseline.
- Admin: clickable `div`s, unlabeled modal close, no table semantics, inconsistent focus styles, stray `dark:` variants (see `RPT_002` §6.6).
- No automated accessibility or visual regression tooling exists.

---

## 10. Conformance matrix

| Surface | Frames | Status | Primary gap |
|---|---|---:|---|
| Public results (empty) | 3 + populated | 🔴 | Headline, summary card, stats, notice, position header, cards, footer |
| Public results (populated) | 1 | 🔴 | Leader treatment, card composition |
| Sign in | 7 | 🔴 | Headline, journey, closing line, help box, privacy line |
| Sign-in error / visible | 4 | 🟡 | Toggle matches; error copy/placement differs |
| Ballot (4 positions × 3 widths) | 12+ | 🔴 | Headline, step header, guidance, privacy aside |
| Ballot selected / review states | 16 | 🟡 | States exist; composition differs |
| Review | 3 + 8 | 🔴 | Centred layout, headline, subtitle, rows |
| Confirmation | 3 | 🟡 | Badge, privacy line, CTA label |
| Password recovery | 2 | 🔴 | Copy, layout, phone/email conflict, confirmation state |
| Admin overview | 3 | ⛔ | No page |
| Admin elections | 3 | 🔴 | Legacy layout and defects |
| Admin positions | 3 | 🔴 | Legacy layout and defects |
| Admin members | 4 | 🔴 | Legacy 347-line page |
| Admin candidates | 3 | 🔴 | Read-only gallery |
| Admin dialogs | 6 | ⛔ | Missing |
| Admin navigation | 3 | ⛔ | Top navbar only |
| Profile / API / Teams | — | ⬜ | Stock Jetstream |
| Register / verify / 2FA / confirm | — | ⬜ | Stock Jetstream |
| Privacy / terms | — | ⬜ | Stock Jetstream |

---

## 11. Relationship to prior documents

`PLN_001` is marked implemented and `ADR_001` is approved. Those documents remain historically accurate about the **decisions** they recorded, but this assessment shows the phase delivered **token and component alignment plus functional flows**, not frame-level visual conformance.

This is not a reason to edit the approved ADR or the completed plan. It is a reason to:

1. Record the true baseline in a new discussion.
2. Decide explicitly whether frame fidelity is required, and to what degree.
3. Create a new plan with per-screen acceptance criteria.

The good news is that remediation is mostly composition and copy, not infrastructure. The palette, fonts, badge/button/avatar patterns and Inertia wiring are reusable.

---

## 12. Risk assessment

| Risk | Severity | Likelihood | Notes |
|---|---|---:|---|
| Whole-app UI is presumed conformant when it is not | High | High | Prior status language overstates fidelity |
| Admin security gaps remain exploitable | Critical | High | Carried from `RPT_002`; unrelated to visuals |
| Public redesign is reworked twice | High | Medium | Define frame fidelity before editing |
| Copy churn breaks tests/screenshots | Medium | Medium | There are few UI tests today |
| Design-file defects are copied verbatim | Medium | High | See §7.4 |
| Undesigned Jetstream screens remain inconsistent | Medium | High | Profile/API/teams are reachable |
| Visual QA stays subjective | Medium | High | No visual regression tooling |

---

## 13. Recommendations

### 13.1 Decide the fidelity standard first

Before any code changes, agree on one of:

- **Strict fidelity** — reproduce frame structure and copy; dynamic values are injected into the frame's copy slots.
- **Guided fidelity** — keep the frame hierarchy and components, allow wording adjustments for real data and accessibility.
- **System fidelity** — tokens/components must match; page composition may differ.

The current code is closest to *system fidelity*, while the documents read as if *strict fidelity* was delivered.

### 13.2 Complete the design-system layer

Promote the shared pieces the frames require into `Components/Public` (or a neutral `Components/UI`):

`PageHeader`, `StatCard`, `Notice`, `Field` (label + hint + error), `DataTable`, `EmptyState`, `ConfirmDialog`, `Toast/InlineAlert`, and an admin `Sidebar`/`AdminLayout`.

### 13.3 Reconcile the public pages against their frames

In this order, because each reuses the previous primitives:

1. Public results (empty + populated).
2. Sign in (+ error/visible states).
3. Ballot (4 positions; mobile/tablet).
4. Review (+ per-position states).
5. Confirmation.
6. Password recovery, after resolving the e-mail/phone conflict.

### 13.4 Convert the admin area

Follow `RPT_002` and the 31 frames: shell/sidebar → overview → elections → positions → members → candidates → dialogs. Ship the **M0 authorization hardening** first, regardless of visual work.

### 13.5 Decide the fate of undesigned screens

Profile, API, teams, registration, verification, two-factor, confirm-password, privacy and terms need an explicit in/out decision. "Leave stock" is acceptable only if documented.

### 13.6 Add objective verification

At minimum:

- `npm run build` per milestone.
- Manual viewport walkthrough at 1440/834/390 using the frame list as a checklist.
- Authorization tests for every admin route (throwaway database).
- Optional: a lightweight screenshot checklist or Playwright visual checks, since none exists today.

---

## 14. Suggested remediation sequencing (input to the discussion)

| Milestone | Content | Rationale |
|---|---|---|
| **M0** | Admin authorization middleware + correctness fixes + regression tests | Security cannot wait for design |
| **M1** | Design-system completion (primitives, type scale decision, notice/dialog) | Removes duplicate work |
| **M2** | Public results + sign-in to frame fidelity | Highest-traffic public screens |
| **M3** | Ballot + review + confirmation + recovery | Completes the voter journey |
| **M4** | Admin shell/sidebar + overview | Establishes the admin system |
| **M5** | Admin elections + positions | Core election setup |
| **M6** | Admin members + candidates CRUD + dialogs | Highest-risk data screens |
| **M7** | Undesigned Jetstream screens decision + accessibility/responsive audit + docs | Whole-app consistency |

This is a proposal for `DISC_002`; it is not approved and not a plan.

---

## 15. Open questions

1. **Fidelity standard:** strict frames, guided, or system-level?
2. **Copy authority:** is the Figma copy final, or is the current app voice acceptable where it improves clarity?
3. **Type scale:** extend the design system to the 36–48px display sizes, or reduce the pages to 32/24/18/14/12?
4. **Password recovery:** phone-or-email (frame) or email-only (`ADR_001`)?
5. **Design-file defects:** correct the frames, or record deliberate deviations?
6. **Undesigned screens:** restyle, hide, or declare out of scope?
7. **Candidates:** full CRUD (previously chosen) — the frames show a gallery, so define the action placement.
8. **Admin home metrics:** the overview frame implies counts, turnout, status and recent activity; confirm the data source and whether "recent activity" is a real audit trail or static/demo content.
9. **Feedback:** inline notifications (previously chosen) plus house-style confirm dialogs — confirm this replaces SweetAlert everywhere, including Profile.
10. **Verification:** is a screenshot/visual-regression harness in scope, or is a manual checklist sufficient?

---

## Appendix A — Public frame index

| # | Frame | ID | Size |
|---:|---|---|---|
| 1 | Public results · Desktop | `15:334` | 1440×1689 |
| 2 | Sign in · Desktop | `15:337` | 1440×1000 |
| 3–6 | Vote · Chairperson / Vice Chairperson / Treasurer / Secretary | `15:340`, `15:343`, `15:346`, `15:349` | 1440×900 |
| 7 | Review your ballot · Desktop | `15:352` | 1440×900 |
| 8 | Vote confirmed · Desktop | `15:355` | 1440×900 |
| 9–10 | Public results · Tablet / Mobile | `15:358`, `15:361` | 834×1985, 390×2959 |
| 11–12 | Sign in · Tablet / Mobile | `15:364`, `15:367` | 834×900, 390×900 |
| 13 | Vote · Mobile | `15:370` | 390×1311 |
| 14–15 | Review / Confirmed · Mobile | `15:373`, `15:376` | 390×900 |
| 16 | Vote · Tablet | `15:379` | 834×938 |
| 17–22 | Vote variations · Mobile/Tablet | `15:2902`–`15:2917` | 390/834×~1100 |
| 23–26 | Selected · Desktop | `15:2983`, `15:3115`, `15:3247`, `15:3379` | 1440×900 |
| 27–34 | Selected · Mobile/Tablet | `15:3500`–`15:4347` | 390/834×~1300 |
| 35–36 | Review / Confirmed · Tablet | `15:4416`, `15:4419` | 834×900 |
| 37 | Public results · Populated example | `15:5853` | 1440×1689 |
| 38–41 | Sign in · Error variants | `15:6135`, `15:6194`, `15:6253`, `15:6290` | 1440/390×1000/900 |
| 42–53 | Review selection · Desktop/Mobile/Tablet | `15:6396`–`15:7153` | 1440/390/834 |
| 54–55 | Password recovery / confirmation | `15:7218`, `15:7229` | 350×380, 350×254 |

## Appendix B — Administration frame index

| # | Frame | ID | Size |
|---:|---|---|---|
| 1 | Overview · Desktop | `15:1111` | 1440×1120 |
| 2 | Elections · Desktop | `15:1182` | 1440×1120 |
| 3 | Positions · Desktop | `15:1253` | 1440×1120 |
| 4 | Members · Desktop | `15:1324` | 1440×1184 |
| 5 | Candidates · Desktop | `15:1395` | 1440×1246 |
| 6 | Create election · Desktop | `15:1466` | 1440×1145 |
| 7 | Create position · Desktop | `15:1537` | 1440×1120 |
| 8 | Member profile · Desktop | `15:1608` | 1440×1120 |
| 9 | Member import · Desktop | `15:1679` | 1440×1120 |
| 10 | Register candidate · Desktop | `15:1750` | 1440×1120 |
| 11 | Overview · Tablet | `15:4653` | 834×1326 |
| 12 | Overview · Mobile | `15:4742` | 390×1320 |
| 13 | Members · Tablet | `15:4801` | 834×2162 |
| 14 | Members · Mobile | `15:5031` | 390×1949 |
| 15 | Edit election · Desktop | `15:5221` | 1440×1145 |
| 16 | Edit position · Desktop | `15:5347` | 1440×1120 |
| 17 | Add member · Desktop | `15:5429` | 1440×1120 |
| 18 | Edit candidate · Desktop | `15:5530` | 1440×1120 |
| 19 | Member profile · Mobile | `15:5617` | 390×955 |
| 20 | Member profile · Tablet | `15:5656` | 834×900 |
| 21 | Create election · Mobile | `15:5695` | 390×1049 |
| 22 | Create election · Tablet | `15:5750` | 834×989 |
| 23 | Reset member password? | `15:5805` | 480×205 |
| 24 | Reset all member passwords? | `15:5813` | 480×205 |
| 25 | Password reset requested | `15:5821` | 480×225 |
| 26 | This position is in use | `15:5829` | 480×205 |
| 27 | Remove Juma Calisto? | `15:5837` | 480×205 |
| 28 | Mobile admin navigation | `15:5845` | 350×256 |
| 29 | Reset member password · Mobile | `15:7435` | 350×225 |
| 30 | Password reset requested · Mobile | `15:7443` | 350×245 |
| 31 | Tablet admin navigation | `15:7453` | 350×256 |

## Appendix C — Evidence index

| Evidence | Location |
|---|---|
| Semantic tokens | `tailwind.config.js:20-52` |
| Public results implementation | `resources/js/Pages/Result.vue:39-44, 61-140` |
| Sign-in implementation | `resources/js/Pages/Auth/Login.vue:43-143` |
| Ballot/review/confirmation | `resources/js/Pages/Dashboard.vue:172-334` |
| Password recovery | `resources/js/Pages/Auth/ForgotPassword.vue`, `ResetPassword.vue` |
| Public components | `resources/js/Components/Public/*` |
| Admin surface | `RPT_002` §5–6 |
| Admin layout | `resources/js/Layouts/AppLayout.vue`, `Navbar.vue` |
| Feedback inconsistency | `Swal.fire` in admin pages and `Profile/Show.vue` |
| Design system frame | `15:58` |
| Frame inventory | `docs/resources/figma-design-links.md` |

## Appendix D — Commands used

```bash
# Figma MCP
get_metadata(fileKey: tWlUAgtSn4CU32Fspv6vW1, nodeId: 0:1)   # 55 public frames
get_metadata(fileKey: tWlUAgtSn4CU32Fspv6vW1, nodeId: 15:5)  # 31 admin frames
get_metadata(fileKey: tWlUAgtSn4CU32Fspv6vW1, nodeId: 15:4)  # design system
get_screenshot(fileKey: tWlUAgtSn4CU32Fspv6vW1, nodeId: 15:334)
get_screenshot(fileKey: tWlUAgtSn4CU32Fspv6vW1, nodeId: 15:337)

# Codebase
find resources/js/Pages -name '*.vue' | sort | xargs wc -l
find resources/js/Components -name '*.vue' | sort | xargs wc -l
```
