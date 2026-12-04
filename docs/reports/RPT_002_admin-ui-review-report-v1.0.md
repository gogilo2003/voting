# Admin UI Review Report

**Report ID:** `RPT_002`
**Version:** `v1.0`
**Type:** Report
**Status:** Draft
**Date:** 2026-12-04
**Area:** Administration screens under `/dashboard/*` (excluding the voter ballot)
**Related documents:**
[`RPT_001`](RPT_001_ui-conformance-report-v1.0.md) ·
[`DISC_001 v1.1`](../discussions/DISC_001_ui-conformance-discussion-v1.1.md) ·
[`ADR_001`](../decisions/ADR_001_ui-conformance-decision.md) ·
[`PLN_001`](../plans/implemented/PLN_001_ui-conformance-plan.md)

---

## 1. Purpose

This report answers a single question raised after the public/voting redesign shipped:

> The admin pages seem to have been forgotten. Were they, and what is their current state?

It records what the admin area looks like today, why it was not part of the completed UI work, what defects and risks exist, and what a follow-up admin redesign would need to cover. It does **not** make design decisions; those belong in a discussion and a new ADR.

---

## 2. Short answer

The admin area was **not accidentally missed**. It was **explicitly excluded** from the public/voting phase in both the approved plan and the ADR, which deferred "the 31 administration frames" to a later phase. However:

1. No follow-up discussion, decision, or plan exists for that deferred work.
2. Every admin page is still the pre-redesign 2023 implementation — unchanged since the repository's initial commit.
3. The deferral left the admin area outside the new design system while the public area, auth screens and ballot were fully restyled.
4. The investigation also found **access-control gaps in the admin routes** that are independent of the visual redesign and should be treated as a security issue, not a styling issue.

So the accurate description is: **deliberately deferred, never scheduled, and now visibly divergent.**

---

## 3. Scope and method

### In scope

- Admin route surface under `/dashboard/*`.
- Admin layouts and navigation (`AppLayout`, `Navbar`).
- Page components: Elections, Election detail, Members, Positions, Candidates.
- Shared feedback patterns used by those pages (SweetAlert2, modals, native controls).
- Authorization behaviour on admin routes discovered during the review.

### Out of scope

- The voter ballot (`resources/js/Pages/Dashboard.vue`) and public results.
- PDF report design and generator internals.
- Database schema changes, vote counting, and email/SMS delivery.
- Final visual direction for the admin area (that is a decision-stage output).

### Method

- Static inspection of routes, controllers, form requests, layouts and page components.
- Git history for the admin files.
- Comparison against the design tokens introduced by `3448f49` / `305cee9` and against the scope statements in `PLN_001` and `ADR_001`.
- `php artisan route:list --path=dashboard` to enumerate the live admin surface.

### Limitations

- No browser walkthrough was performed; findings are based on source inspection.
- The Figma file was not re-opened for this review. The only linked reference set in the repo is the 55-frame public/voting list in `docs/resources/figma-design-links.md`.
- No automated frontend or visual-regression tooling exists in this repo, so visual conclusions are qualitative.
- This report does not attempt an exhaustive functional test of every admin action.

---

## 4. Was the admin area forgotten?

### 4.1 The deferral is explicit

| Source | Statement |
|---|---|
| `PLN_001` §2, *Out of scope* | "Administration screens and admin navigation/layout." |
| `PLN_001` §5, *Deferred and out of scope* | "Election administration screens and the 31 administration frames." / "Admin navigation/layout restyling." |
| `ADR_001` §4, rejected alternatives | Redesigning stock Jetstream components globally was rejected because it "would ripple into admin screens outside this phase." |
| `ADR_001` §5, *Deferred and out of scope* | "Election administration screens and the 31 administration frames." / "Admin navigation/layout restyling." |
| `RPT_001` scope | "Public results, sign-in, ballot, review and confirmation (the 55 frames linked in the reference list)." |

The exclusion was coherent: the phase was scoped to the public/voting journey, and the ADR deliberately protected admin screens from global component changes.

### 4.2 But the deferral has no follow-up vehicle

There is no `DISC_002`, `ADR_002` or `PLN_002`, and `docs/reports/` previously contained only `RPT_001`. The 31 administration frames are referenced but not linked in `docs/resources/figma-design-links.md`, which contains only the 55 public/voting links. The deferred work therefore has no owner, no agreed target and no acceptance criteria.

### 4.3 The admin code predates the redesign

The admin pages and layouts were last touched by the initial commit:

```
5a1dc0f 2023-08-13 innitial commit
  resources/js/Pages/Elections/Index.vue
  resources/js/Pages/Elections/Show.vue
  resources/js/Pages/Members/Index.vue
  resources/js/Pages/Positions/Index.vue
  resources/js/Pages/Candidates/Index.vue
  resources/js/Layouts/AppLayout.vue
  resources/js/Layouts/Navbar.vue
```

No UI-conformance commit (`3448f49` onward) changed any of them.

---

## 5. Current admin surface

### 5.1 Routes

All admin routes sit inside the same authenticated group as the voter ballot (`routes/web.php:30-77`):

```php
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
    'first-login-completed',
])->group(function () {
    // dashboard, vote, elections, candidates, positions, members
});
```

There is **no admin-specific middleware**. Admin links are hidden from the navigation for non-admins (`resources/js/Layouts/Navbar.vue:36-59`), but hiding a link is not authorization.

Live surface (25 routes):

| Area | Routes |
|---|---|
| Ballot | `GET /dashboard`, `POST /dashboard/vote` |
| Elections | `GET /dashboard/elections`, `POST`, `PATCH edit/{election}`, `GET show/{election}`, `PATCH vacancies`, `DELETE {election}` |
| Candidates | `GET`, `POST`, `PATCH edit/{candidate}`, `DELETE delete/{candidate}` |
| Positions | `GET`, `POST`, `PATCH edit/{position}`, `DELETE {position}` |
| Members | `GET`, `POST`, `PATCH edit/{member}`, `POST upload`, `POST photo`, `GET download`, `DELETE {member}`, `PATCH password/{member}`, `PATCH passwords` |

### 5.2 Pages

| Page | File | Lines | Layout | What it does today |
|---|---|---:|---|---|
| Elections | `resources/js/Pages/Elections/Index.vue` | 207 | `AppLayout` | Create/edit election form beside a list; position checkboxes; datepicker; edit routing to detail page |
| Election detail | `resources/js/Pages/Elections/Show.vue` | 187 | `AppLayout` | Vacancy list, candidate add modal with member search, candidate delete |
| Members | `resources/js/Pages/Members/Index.vue` | 347 | `AppLayout` | Member create/edit, member file upload, photo upload modal, search/list, pagination, mass password reset, PDF download |
| Positions | `resources/js/Pages/Positions/Index.vue` | 139 | `AppLayout` | Create/edit position form beside a list |
| Candidates | `resources/js/Pages/Candidates/Index.vue` | 40 | `AppLayout` | Read-only gallery of candidates grouped by election and position |
| Admin shell | `resources/js/Layouts/AppLayout.vue` | 35 | — | Stock Jetstream layout: banner, navbar, optional header, `bg-gray-100` body |
| Admin nav | `resources/js/Layouts/Navbar.vue` | 314 | — | Stock Jetstream navbar with team/API/profile dropdowns and admin links |

For comparison, the redesigned public surface uses `PublicLayout` plus `AppButton`, `StatusBadge`, `Avatar`, `BallotProgress` and `CandidateOption`. **None of the admin pages import a `Components/Public/*` component.**

---

## 6. Findings

### 6.1 Design-system divergence — High

The new semantic tokens (`brand`, `ink`, `muted`, `canvas`, `surface`, `navy`, `line`, `subtle`, `caution`, `critical`, `notice`, `4xl` radius) exist in `tailwind.config.js`, but the admin area does not use them. It relies on stock Tailwind palettes and Jetstream defaults:

- 23 occurrences of hardcoded `stone` / `blue` / `green` / `red` / `lime` utilities across the five admin pages.
- 82 occurrences of raw `gray` / `indigo` utilities across the five admin pages, `AppLayout.vue` and `Navbar.vue`.
- Mixed visual language: red `bg-red-50` index chips, green "Edit" links, lime-700 position headings, blue form focus rings, `shadow-xl` cards, native `<button>` and `<Link>` elements.

The result is a visibly different product from the public pages: different radii, shadows, colours, spacing rhythm and control styling. `Inter`/`Figtree` is inherited globally from `resources/views/app.blade.php`, so the typeface is the one shared foundation; little else is shared.

### 6.2 Layout and navigation — High

- `AppLayout` is the stock Jetstream shell: `bg-gray-100`, white shadow header, no admin identity, no section navigation beyond the top navbar.
- `Navbar` still carries Jetstream team switching, API tokens, profile and "manage account" UI that is unrelated to election administration. The team block is guarded by `jetstream.hasTeamFeatures`, but the code remains.
- Admin navigation is a flat list of top-level links (`Results`, `Vote`, `Elections`, `Positions`, `Members`, `Candidates`) with no grouping, no active-section context and no mobile-specific admin treatment.
- The public area has a purpose-built `PublicLayout`/`PublicNav`; the admin area has no equivalent.

### 6.3 Page-level UI/UX — High

| Page | Issues |
|---|---|
| `Elections/Index.vue` | Form and list compete in a two-column grid; list rows are dense with `whitespace-nowrap`; "View/Edit" are plain text links; no empty state when no elections exist; datepicker is visually disconnected from the form; no destructive-action handling on the page itself |
| `Elections/Show.vue` | Vacancy list is a stack of clickable `div`s with no keyboard semantics; "Add" is an unstyled native button; candidate delete is an unstyled link with no confirmation; modal close is a bare `x`; image `src` has no fallback |
| `Members/Index.vue` | 347-line page mixing five workflows; header says "Dashboard"; create panel says "Create/Edit Election"; "Mass Password Reset", "Create" and "Download" are unstyled text controls; search input has no visible label or placeholder; member list is a custom div table rather than a semantic table; pagination is minimal |
| `Positions/Index.vue` | List heading says "Elections"; numbering chips use `bg-red-50`; delete link has no confirmation; create/edit form is visually identical to the elections form |
| `Candidates/Index.vue` | Read-only gallery only; no create, edit, delete or search UI even though routes/controllers exist; candidate cards use large images with no aspect-ratio guard and an overlay caption |

### 6.4 Copy and content defects — Medium

- `Members/Index.vue:200` sets the layout title to `"Dashboard"`, and `:213` labels the member form `"Create/Edit Election"`. These are copy-paste leftovers.
- `Positions/Index.vue:111` labels the position list `"Elections"`.
- `Elections/Show.vue:68` and `Members/Index.vue:59/68`-style success dialogs use the generic title `"Voting Notification"` for non-voting actions.
- `Positions/Index.vue:24` names the edit handler `editElection` for a position.
- `Members/Index.vue:281` renders the search field with `id="name"`, duplicating the create form's `id="name"`; duplicate IDs break label/input association.

### 6.5 Feedback and dialog patterns — Medium

- Admin pages call `Swal.fire` directly (13 call sites) instead of using the shared `notification` prop and inline feedback. The public flow moved away from SweetAlert; the admin flow did not.
- `Elections/Show.vue:60-74` shows the success dialog in `onFinish`, so it fires even when the request fails validation. `props.notification.success` can then be `undefined`, producing an empty success dialog.
- `Elections/Index.vue`, `Positions/Index.vue` and `Members/Index.vue` mix `onSuccess` and `onFinish`, so feedback timing differs per page.
- Field-level errors use `InputError`, but there are no page-level error summaries, no loading states beyond button opacity, and no empty states on any admin page (grep for empty-state copy returned nothing).

### 6.6 Accessibility and responsiveness — Medium

- Clickable `div`s are used as list items and vacancy selectors (`Elections/Show.vue:146-149`) without `role`, `tabindex` or keyboard handlers.
- Unstyled native buttons and links lack visible focus styling consistent with the public components.
- Modals rely on the stock Jetstream `Modal`; the candidate picker close control is a bare `x` with no accessible name.
- Admin pages use `dark:` variants sporadically (for example `Members/Index.vue:251-262`, `Elections/Show.vue:99-114`) even though the admin shell has no coherent dark theme. Under an OS dark preference, form controls can flip dark while cards and headers stay light.
- `v-html` is used to render election dates in `Elections/Show.vue:141-142` and `Elections/Index.vue` list rows; the source is server-generated, but the pattern is unnecessary and should be avoided in new code.
- The member list does not expose table semantics (`table`/`th`/`td`), so screen-reader navigation of a 10-row page is weaker than it should be.

### 6.7 Functional correctness — Medium

- `Elections/Index.vue:99-108` formats dates with `d.getMonth()` instead of `d.getMonth() + 1`, so displayed months are off by one.
- `Elections/Index.vue:89-94` replaces the datepicker model with a hardcoded `"2023-07-04 07:39:33 ~ 2023-08-22 07:39:33"` string. The watcher then overwrites the datepicker value when `form.start`/`form.end` change, which can desynchronise the picker from the form.
- `UpdateCandidateRequest::authorize()` returns `false` (`app/Http/Requests/UpdateCandidateRequest.php:14`), so the candidate update route is permanently forbidden, and `CandidateController@update()` is empty anyway.
- `ElectionController@destroy()` is empty (`app/Http/Controllers/ElectionController.php:97`), so the delete route silently does nothing.
- `Candidates/Index` has no management UI despite the controller supporting create/delete; the page is a gallery, not an admin tool.

### 6.8 Access control — Critical

The admin *write* actions that use form requests are protected by `authorize() { return request()->user()->is_admin; }`. Several admin actions are **not** protected:

| Location | Exposure |
|---|---|
| `routes/web.php:43-75` | Admin GET pages are available to any authenticated, verified, first-login-complete user, not only admins |
| `MemberController@download()` (`:119`) | Full member PII PDF can be downloaded by any authenticated user |
| `MemberController@password()` (`:132`) | Any authenticated user can reset any member's password |
| `MemberController@passwords()` (`:145`) | Any authenticated user can mass-reset every non-admin member's password |
| `MemberController@destroy()` (`:161`) | Any authenticated user can delete a member |
| `PositionController@destroy()` (`:79`) | Any authenticated user can delete a position |
| `CandidateController@destroy()` (`:91`) | Any authenticated user can delete a candidate |

Hiding the links in `Navbar.vue` does not mitigate this. A voter who knows or guesses the URL can reach the page or call the endpoint with their own session. The mass password reset is especially damaging because it locks members out and triggers SMS traffic.

This is a backend authorization defect, but it is part of the admin area and should be fixed before or alongside any redesign.

### 6.9 Missing admin capabilities — Medium

- No admin dashboard/overview page: admins land on the voter ballot (`/dashboard`), not on an administration home.
- No candidate edit UI; `Candidates/Index` is read-only.
- No election delete behaviour (`destroy` is empty).
- No confirmation dialogs for destructive actions (positions, candidates, members).
- No audit trail or status feedback for imports/password resets beyond SweetAlert.
- No empty states, no loading skeletons, no error boundaries.

---

## 7. Gap analysis against the public design system

| Foundation element | Public area | Admin area |
|---|---|---|
| Layout | `PublicLayout` with nav slot, canvas background, centered content | Stock `AppLayout`, `bg-gray-100`, generic header |
| Buttons | `AppButton` variants (`primary`, `secondary`, `ghost`) | `PrimaryButton`/`SecondaryButton`/native `<button>`/text links |
| Badges | `StatusBadge` | Ad-hoc coloured text and chips |
| Avatars | `Avatar` with fallback | Raw `<img>` with empty `src` fallback |
| Colours | Semantic tokens (`brand`, `ink`, `muted`, `line`, `canvas`, `surface`) | Raw `gray`/`stone`/`blue`/`green`/`red`/`lime` |
| Radius/shadow | `rounded-4xl`, restrained shadows | `rounded-md`/`rounded-xl`, `shadow-xl` |
| Feedback | `notification` prop + inline messages | SweetAlert2 |
| Typography | Inter/Figtree | Inter/Figtree (shared globally) |
| Mobile | Explicit 390/834/1440 treatment | Incidental responsive classes |

---

## 8. Risk assessment

| Risk | Severity | Likelihood | Notes |
|---|---|---|---|
| Non-admin users can download member PII | Critical | High | `download` route has no admin check |
| Non-admin users can reset member passwords | Critical | High | `password`/`passwords` routes have no admin check |
| Non-admin users can delete members/positions/candidates | High | High | `destroy` methods lack authorization |
| Admin UI diverges further as public design evolves | High | High | No admin tokens or components; deferred with no plan |
| Copy-paste defects mislead administrators | Medium | High | Mislabeled headers/forms |
| Date entry is unreliable | Medium | Medium | Off-by-one month and hardcoded datepicker value |
| Accessibility gaps block keyboard/screen-reader admins | Medium | High | Clickable divs, unlabeled modal close, no table semantics |
| Admin work is repeatedly deferred | Medium | High | No follow-up document or owner |

---

## 9. Recommendations

### 9.1 Immediate, independent of the redesign

1. Add an `is_admin` route middleware (or a registered gate/policy) to the entire administration route group, not just form requests.
2. Add explicit authorization to `MemberController@download`, `@password`, `@passwords`, `@destroy`; `PositionController@destroy`; and `CandidateController@destroy`.
3. Fix `UpdateCandidateRequest::authorize()` or remove the dead update route.
4. Fix the `getMonth()` off-by-one and remove the hardcoded datepicker value.
5. Correct the mislabeled page/form headings and duplicate DOM ids.
6. Add regression tests for non-admin access to every admin route. Tests must run against a throwaway database, per `AGENTS.md`.

These can ship before any visual redesign.

### 9.2 Follow the project's document workflow

The admin redesign is a new phase and needs its own documents:

1. **`DISC_002`** — discuss scope, target frames, component strategy and whether to build an admin design system or extend the public one.
2. **`ADR_002`** — record binding decisions: admin layout/shell, navigation model, token usage, feedback pattern, destructive-action policy, authorization model.
3. **`PLN_002`** — milestone plan with acceptance criteria and change control, in `docs/plans/draft/` until approved.

Do not start admin restyling before `PLN_002` is approved and moved to `docs/plans/pending/`.

### 9.3 Suggested scope for the admin phase

- Admin shell: layout, navigation, page headers, breadcrumbs, responsive behaviour, active state.
- Shared admin primitives built on the existing tokens: buttons, badges, tables, form fields, modals, toasts/inline alerts, empty states, confirmation dialogs.
- Elections index and detail.
- Members index (split into smaller components; semantic table; search; import/export; password reset with confirmation).
- Positions index.
- Candidates index, including the missing edit/delete UI or a decision to keep it read-only.
- Admin overview/dashboard entry point.
- Link the 31 administration frames in `docs/resources/figma-design-links.md` as part of the discussion.

### 9.4 Verification approach

- `npm run build` after each milestone.
- Manual browser walkthrough of each admin page at 1440, 834 and 390 widths.
- Authorization tests for admin and non-admin users on every route.
- Keyboard walkthrough: admin nav, tables/lists, modals, destructive actions.
- No full `php artisan test` against the configured MySQL schema; use a throwaway database.

---

## 10. Open questions

1. Should the admin area reuse the public `PublicLayout`/`AppButton` primitives, or get a dedicated admin component set?
2. Is the intended admin navigation a top navbar (current), a sidebar, or a dashboard-with-cards model?
3. Should `Candidates/Index` remain a read-only gallery, or become full candidate management?
4. Should admin feedback use inline `notification` messages (like the public pages) or keep SweetAlert2?
5. Which of the 31 administration frames are authoritative, and where are they linked?
6. Should authorization be fixed immediately as a patch, or bundled into the admin phase?

---

## Appendix A — Evidence index

| Evidence | Location |
|---|---|
| Admin exclusion from plan | `docs/plans/implemented/PLN_001_ui-conformance-plan.md` §2, §5 |
| Admin deferral in decision | `docs/decisions/ADR_001_ui-conformance-decision.md` §4, §5 |
| Public reference set only | `docs/resources/figma-design-links.md` (55 public/voting links) |
| Admin route group | `routes/web.php:30-77` |
| Unprotected member actions | `app/Http/Controllers/MemberController.php:119,132,145,161` |
| Unprotected position/candidate deletes | `app/Http/Controllers/PositionController.php:79`, `app/Http/Controllers/CandidateController.php:91` |
| Candidate update always forbidden | `app/Http/Requests/UpdateCandidateRequest.php:14` |
| Empty election delete | `app/Http/Controllers/ElectionController.php:97` |
| Admin pages unchanged | `git log -1 -- resources/js/Pages/Elections resources/js/Pages/Members resources/js/Pages/Positions resources/js/Pages/Candidates resources/js/Layouts/AppLayout.vue resources/js/Layouts/Navbar.vue` → `5a1dc0f` (2023-08-13) |
| Mislabeled members page | `resources/js/Pages/Members/Index.vue:200,213` |
| Mislabeled positions list | `resources/js/Pages/Positions/Index.vue:111` |
| Date formatting defects | `resources/js/Pages/Elections/Index.vue:89-108` |
| Success dialog on failure | `resources/js/Pages/Elections/Show.vue:60-74` |
| Read-only candidates page | `resources/js/Pages/Candidates/Index.vue` (40 lines) |
| Semantic tokens | `tailwind.config.js:20-52` |
| Font loading (shared) | `resources/views/app.blade.php` |

## Appendix B — Commands used

```bash
php artisan route:list --path=dashboard
git log -1 --format='%h %ad %s' --date=short -- \
  resources/js/Pages/Elections resources/js/Pages/Members \
  resources/js/Pages/Positions resources/js/Pages/Candidates \
  resources/js/Layouts/AppLayout.vue resources/js/Layouts/Navbar.vue
grep -rn "is_admin" app/Http/Middleware app/Http/Kernel.php app/Providers/RouteServiceProvider.php
grep -rn "Bg-gray-\|text-gray-\|bg-indigo-\|bg-red-\|text-lime-" resources/js/Pages resources/js/Layouts
```
