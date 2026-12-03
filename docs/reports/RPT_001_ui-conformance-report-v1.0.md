# UI Conformance Report — Public & Voting Flow

**Report ID:** `RPT_001`
**Version:** `v1.0`
**Type:** Report
**Status:** Approved
**Date:** 2026-12-03
**Figma file:** `Voting UI/UX` — `tWlUAgtSn4CU32Fspv6vW1`
**Reference list:** [`docs/resources/figma-design-links.md`](../resources/figma-design-links.md)
**Scope of this phase:** Public results, sign-in, ballot, review and confirmation (the 55 frames linked in the reference list).

---

## 1. Purpose

This report records the current state of the public/voting UI, the target Figma design, and the gaps between them. It is the input to the discussion and decision stages; it does **not** record final implementation decisions.

The goal is to restyle the existing Laravel 10 + Inertia + Vue 3 app to match the Figma designs while preserving the existing backend contracts and project conventions.

---

## 2. Sources and method

| Source | What was used |
|---|---|
| `docs/resources/figma-design-links.md` | 55 linked frames from the `01 · Public & voting` page (desktop, tablet, mobile and state variants). |
| Figma page `0:1` (Public & voting) | 55 top-level frames; metadata used to map IDs, names and dimensions. |
| Figma page `15:4` (Design system) | Foundations frame `15:58`; colour/type tokens read with `get_variable_defs` and `get_design_context`. |
| Figma page `15:5` (Administration) | 31 frames exist but are **not** in the linked reference list and are out of scope for this phase. |
| `get_design_context` | Public results, sign-in, vote, selected, review, confirmation and error frames. |
| Repository | `routes/web.php`, controllers, `ElectionTrait`, `Result.vue`, `Dashboard.vue`, `Auth/Login.vue`, layouts, components, Tailwind and Vite config. |

> The design system page was inspected for tokens only. The administration page was inventoried but not analysed in detail.

---

## 3. Design language

### 3.1 Colour tokens

| Token | Value | Intended use |
|---|---|---|
| `brand` | `#087A55` | Primary actions, active states, links |
| `brandHover` | `#056343` | Primary hover |
| `brandSoft` | `#EAF5EF` | Selected cards, badges, success marks |
| `navy` | `#142F29` | Summary panels, sign-in welcome panel |
| `canvas` | `#F5F7F6` | Page background |
| `surface` | `#FFFFFF` | Cards, nav, inputs |
| `ink` | `#182B28` | Primary text |
| `muted` | `#637570` | Secondary text, placeholders |
| `border` | `#DFE7E3` | Card and input borders |
| `subtle` | `#F0F3F1` | Disabled buttons |
| `amber` / `amberSoft` | `#8A580C` / `#FFF5DE` | Final-submission warning |
| `red` / `redSoft` | `#B53232` / `#FFF0EF` | Errors, destructive states |
| `blue` / `blueSoft` | `#2B63A0` / `#EDF4FC` | Informational notices |

### 3.2 Typography

- Family: **Inter**, weights 400 / 500 / 600.
- Observed sizes: 11, 12, 13, 14, 16, 17, 18, 20, 24, 26, 32, 36, 40, 48.
- Observed line heights: 15, 17, 18, 19, 20, 22, 23, 24, 25, 26, 29, 35, 36, 45, 46, 50, 58, 67.
- Current app loads **Figtree** only; Inter is not loaded.

### 3.3 Spacing, radius and layout

- Spacing scale in use: 4, 8, 12, 16, 20, 24, 32, 40, 48.
- Radius scale: 8, 12, 16, 20, 48.
- Desktop canvas: 1440 px, content 1200 px, gutters 120 px.
- Sign-in and review content: 704 px centred; sign-in form column: 432 px.
- Tablet frames: 834 px wide. Mobile frames: 390 px wide.

### 3.4 Recurring components

- Public navigation (brand, optional centre label, right-side actions).
- Soft-square ballot brand mark.
- Primary, secondary, disabled and text buttons.
- Status badges (`Active`, submission status).
- Navy election summary panel.
- Stat cards (label, large value, caption).
- Candidate option card: default and selected states.
- Ballot progress steps (4 positions).
- Review row (position label, candidate name, photo, “Change”).
- Notice boxes (info, warning, error).
- Confirmation panel with success mark.

---

## 4. Screen inventory

All 55 linked frames are on the public page. Grouped by flow:

| Group | Frames | Variants |
|---|---|---|
| Public results | 4 | Desktop `15:334`, tablet `15:358`, mobile `15:361`, populated desktop `15:5853` |
| Sign in | 7 | Desktop `15:337`, tablet `15:364`, mobile `15:367`; error desktop `15:6135`, error desktop password-visible `15:6194`; error mobile `15:6253`, error mobile password-visible `15:6290` |
| Vote (default) | 12 | Chairperson `15:340`, Vice Chairperson `15:343`, Treasurer `15:346`, Secretary `15:349`; desktop/tablet/mobile variants per position (`15:370`, `15:379`, `15:2902`, `15:2905`, `15:2908`, `15:2911`, `15:2914`, `15:2917`) |
| Selected state | 12 | Chairperson `15:2983`, Vice Chairperson `15:3115`, Treasurer `15:3247`, Secretary `15:3379`; mobile `15:3500`–`15:3830`; tablet `15:3951`–`15:4347` |
| Review selection | 12 | Chairperson `15:6396`, Vice Chairperson `15:6467`, Treasurer `15:6532`, Secretary `15:6603`; mobile and tablet variants |
| Review your ballot | 3 | Desktop `15:352`, mobile `15:373`, tablet `15:4416` |
| Vote confirmed | 3 | Desktop `15:355`, mobile `15:376`, tablet `15:4419` |
| Password recovery | 2 | `15:7218`, `15:7229` |

The design system page adds one foundations frame (`15:58`, 1440×2360). The administration page contains 31 further frames (`15:1111`–`15:7453`) but is not part of the supplied link list.

---

## 5. Current implementation map

| Screen | Route / page | Controller | Current behaviour |
|---|---|---|---|
| Public results | `GET /` (`welcome`) | `WelcomeController@index` | Latest election whose `start_at` is in the past; eager-loads positions, candidates and votes; renders `Result.vue`. |
| Public results (specific) | `GET /results/{election}` (`results`) | `WelcomeController@results` | Same `Result.vue` for a selected election. |
| Results PDF | `GET /elections/{electionId}/results` (`results-pdf`) | `ElectionResultsController@showResults` | Snappy/wkhtmltopdf; binary required. |
| Sign in | Fortify `GET /login` (`login`) | Fortify | Stock Jetstream `AuthenticationCard`; posts `phone` + `password` + `remember`. |
| Password reset | Fortify routes | Fortify | Standard email-based reset flow. |
| Ballot | `GET /dashboard` (`dashboard`) | `DashboardController` | Active election (started, not ended); renders `Dashboard.vue`. |
| Submit votes | `POST /dashboard/vote` (`dashboard-vote`) | `VoteController@store` | Loops `votes[]`, inserts missing rows, redirects back with a flash message. |
| Confirmation | — | — | No route or page; success is a SweetAlert in `Dashboard.vue`. |
| Review ballot | — | — | No route, page or backend state. |

### 5.1 Response shape

`app/Support/ElectionTrait.php` shapes the data used by results, dashboard and PDFs:

- Election: `id`, `title`, `description`, `start`, `end`, `status`, `total_voted`, `total_voters`, `positions[]`.
- Position: `id`, `name`, `description`, `total_votes`, `candidates[]`.
- Candidate: `id`, `name`, `phone`, `photo`, `selected` (always `false`), `vote_count`.

Relevant implementation details:

- `total_voters` is `Member::all()->count() - env('MINUS_VOTERS')`; `MINUS_VOTERS` may be unset.
- `total_voted` is `Election::getTotalVotersAttribute` (distinct voter count).
- `Candidate::voteCount()` and `Position::totalVotes()` count `votes` rows.
- There is no database unique constraint on `(user_id, election_id, position_id)`.
- `VoteController@store` detects duplicates per position but does not wrap the loop in a transaction.

### 5.2 Existing frontend

- `Result.vue`: gray/red card layout, three stat tiles, 4-column candidate grid, dark-mode classes, inline `Link` nav.
- `Dashboard.vue`: one long page listing every position; candidate click handlers mutate a `positions` ref; `form.votes[indexP]`; success/error handled with SweetAlert on the flash `notification` prop.
- `Auth/Login.vue`: stock Jetstream card, phone-only field.
- `Layouts/AppLayout.vue` + `Navbar.vue`: admin/authenticated shell; not suitable for the public pages.
- Jetstream components (`PrimaryButton`, `TextInput`, etc.) are stock gray/indigo and have no public design variants.

---

## 6. Gap analysis

### 6.1 Public results

| Area | Current | Figma target |
|---|---|---|
| Page shell | Card-on-gray, no public nav | Surface nav, canvas background, 120 px gutters |
| Header | Title + description | Brand eyebrow, 32 px title, download action |
| Election summary | Plain heading | Navy panel with status badge, title, description, open/close dates |
| Stats | 3 icon tiles (turnout, votes cast, voters) | 4 bordered stat cards (registered voters, votes cast, turnout, positions) |
| Positions | Candidate grid with photos and vote counts | Section per position with leading candidate, count/percentage bar, compact rows |
| Empty state | None | “No votes yet” notice |
| States | Dark-mode variants | Single light theme |

### 6.2 Sign in

| Area | Current | Figma target |
|---|---|---|
| Layout | Small centred card | Split layout: navy welcome panel + 432 px form |
| Branding | Jetstream logo card | Public nav with ballot mark and “Back to results” |
| Identifier | Phone only (`phone`) | “Email or phone number” |
| Password | Plain input | Show/hide control |
| Feedback | Inline errors, status text | Error box matching `redSoft` / `red` tokens |
| Supporting copy | Minimal | Journey steps, closing date, “Need access?”, privacy line |
| Responsive | Single centred card | Tablet/mobile layouts with stacked hero |

### 6.3 Ballot

| Area | Current | Figma target |
|---|---|---|
| Structure | One page with all positions | One position per step (4 steps) + progress bar |
| Candidate card | Photo + name only | Photo, radio/check, name, “Select/Selected candidate”, selected border/background |
| Guidance | None | “Select a candidate to continue” and privacy aside |
| Navigation | Single “VOTE” button | Back/Continue per step, disabled continue until selected, “Back to results” |
| Review | None | Summary rows with “Change”, final-submission warning, confirm action |
| Confirmation | SweetAlert only | Dedicated “Your vote is in.” panel |
| Responsive | Basic grid | 3/2/1-column candidate grid; progress and aside adapt |

### 6.4 Auth support

| Area | Current | Figma target |
|---|---|---|
| Identifier | `phone` only | Email or phone |
| Password recovery | Email-based Fortify flow | Password recovery frames exist (`15:7218`, `15:7229`); flow alignment not yet analysed |
| Error states | Inline validation only | Error desktop/mobile and password-visible variants |

---

## 7. Constraints and risks

1. **Auth identifier:** Fortify `username` is `phone`; `email` is nullable and unique. Supporting email-or-phone requires either a lookup against both columns or a custom Fortify authentication callback. Password reset remains email-based unless changed separately.
2. **No unique vote constraint:** duplicate prevention depends on controller logic. The UI must not make double submission easier; any confirmation state derived from stored votes should account for partial historical rows.
3. **Single POST payload:** the ballot is submitted as four `{position, candidate}` rows at once. A step-by-step UI can remain client-side, but the final request shape must stay compatible.
4. **Fetching/pushing after submit:** the current POST redirects back, so a reload after voting would render the ballot again unless the dashboard receives a “already voted” prop or a confirmation route is added.
5. **Fonts:** Inter is not loaded; switching the global font affects every page, including admin.
6. **Figma assets:** SVG/photo URLs from MCP calls expire after 7 days. Icons must be recreated or downloaded locally; candidate photos come from real user data and cannot be copied.
7. **PDF results:** the download action depends on `wkhtmltopdf`, which may be unavailable locally.
8. **No frontend verification tooling:** no ESLint, Prettier, Vue type-check or visual regression tests. Verification is `npm run build` plus manual browser review at 1440/834/390.
9. **Test database:** `php artisan test` uses the database from `.env` and `RefreshDatabase` wipes it. Feature tests must use a throwaway schema.
10. **Stock components:** Jetstream `PrimaryButton`, `TextInput`, `InputLabel` and `InputError` are used across admin pages. Changing them globally would ripple beyond this phase.
11. **Results nullability:** `WelcomeController@index` assumes an election exists (`$election->load(...)`), so an empty database can 500. A safe empty state is a possible small fix.
12. **Position ordering:** the Figma order is Chairperson, Vice Chairperson, Treasurer, Secretary. The relation currently has no explicit `orderBy`; ordering must be checked.

---

## 8. Assumptions to validate

- The 55 linked frames are the complete scope of this phase; the 31 administration frames are deferred.
- The public results page (`/`) and the specific-election results page (`/results/{election}`) should share the same redesigned `Result.vue`.
- The four `Review selection` frames and the `Review your ballot` frames represent the same review step with different interaction states (for example, an open “Change” control), not separate routes.
- Password recovery frames are optional for this phase unless the discussion extends scope to them.
- Real candidate photos should be used; Figma photos are placeholders.
- The light theme is the only theme required; the existing dark-mode classes can be dropped from these public screens.

---

## 9. Open questions for the discussion stage

1. **Ballot model:** client-side stepper in one page, separate routes per position, or keep the single long form?
2. **Confirmation:** derive from stored votes and redirect after submit, use client-only state, or add a dedicated confirmation route?
3. **Login identifier:** keep phone-only and adjust copy, or support email-or-phone (with the Fortify/backend impact)?
4. **Styling approach:** extend the existing Tailwind theme with semantic tokens, or introduce plain CSS variables/classes?
5. **Responsive depth:** implement desktop, tablet and mobile now, or desktop first?
6. **Password recovery:** include the two linked frames in this phase or defer?
7. **Leading candidate / ties:** how should the results page present equal top scores?
8. **Flash messages:** keep SweetAlert for server errors, replace success with the confirmation screen, or move all feedback inline?

---

## 10. Out of scope for this phase

- Administration screens (`02 · Administration`, 31 frames).
- Email verification and registration (registration is disabled).
- Changes to vote counting, PDF generation or database schema.
- Admin navigation/layout restyling.

---

## 11. Next step

Approved on 2026-12-03. The next document is [`DISC_001_ui-conformance-discussion-v1.0.md`](../discussions/DISC_001_ui-conformance-discussion-v1.0.md), covering the options, trade-offs and recommendations for the open questions above. No application code will be changed until the decision and plan are approved.
