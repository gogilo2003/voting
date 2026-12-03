# AGENTS.md

Laravel 10 + Jetstream/Fortify + Inertia 0.6 + Vue 3 (`<script setup>`) voting app for club/union elections.

## Domain model

- `Election` ← many-to-many → `Position` via `election_position`; each `Position` has many `Candidate`s; a `Vote` is one row per (user, election, position, candidate).
- A `Candidate` is a `User` row. **`App\Models\Member` is a model over the `users` table** (`protected $table = 'users'`) — there is no `members` table. Auth uses `User`; "member" means voter.
- Vote totals are computed by counting `votes` rows (`Candidate::voteCount`, `Position::totalVotes`, `Election::getTotalVotersAttribute`). Duplicate votes per position are prevented only in `VoteController@store`; there is no DB unique constraint.
- Responses are shaped in `app/Support/ElectionTrait` (`mapElection`, `mapPosition`, `mapCandidate`, `mapMember`). It is shared by the public results page, dashboard, elections, candidates, and PDF results — changes ripple across all of them.

## Commands

```bash
composer install
cp .env.example .env && php artisan key:generate
# MySQL database `voting` must already exist (.env.example: 127.0.0.1/voting)
php artisan migrate

npm install
php artisan serve        # plus `npm run dev` in a second terminal
npm run build

php artisan test                                   # Pest 2 + PHPUnit
php artisan test --filter='example'                # single test by name
php artisan test tests/Feature/Models/VoteTest.php # single file
vendor/bin/pint                                    # PHP format; no pint.json → Laravel preset
```

No ESLint/Prettier/vue-tsc are installed and `tsconfig.json` is empty, so there is no TypeScript check command (the `.agents` rules mentioning `npm run tsc` are wrong for this repo).

## Setup and testing gotchas

- `phpunit.xml` leaves `DB_CONNECTION`/`DB_DATABASE` commented out, so tests use the MySQL database configured in `.env` and `RefreshDatabase` wipes it. Point `DB_DATABASE` at a throwaway schema before running tests.
- The suite is largely stock Jetstream scaffolding plus placeholder `tests/Feature/Models/*` that `GET /`; `WelcomeController@index` assumes an `Election` exists. Factories are also stubs (`ElectionFactory::definition()` returns `[]`, `UserFactory` sets `email`/`phone` to null). Do not assume a green `php artisan test` is a meaningful regression signal until the suite is fixed.
- `DatabaseSeeder` runs only `MockCandidatesSeeder`, which needs an existing `Election::first()` and positions with IDs 1–4; `UserSeeder` is commented out. `migrate --seed` on an empty database fails.
- There is no public registration (Fortify registration disabled). For local admin access, create a user with `is_admin = 1`, `email_verified_at` set, and `first_login_completed = 1`; the whole `/dashboard` group is behind `auth:sanctum`, `verified`, `first-login-completed` (the last redirects to `profile.show`).
- Write endpoints authorize in `FormRequest::authorize()` via `request()->user()->is_admin`. `app/Policies` exists but is not registered in `AuthServiceProvider` — keep using the FormRequest pattern.
- Route names are built by concatenating prefixes, e.g. `dashboard-elections-update`, `dashboard-members-photo`, `dashboard-vote`. Use `php artisan route:list` rather than guessing.
- The results PDF route `/elections/{electionId}/results` uses Snappy/wkhtmltopdf (`config/snappy.php`, default `/usr/local/bin/wkhtmltopdf`); the member list uses dompdf. The results route fails without the wkhtmltopdf binary.
- SMS (`app/Support/SMSSender.php`) writes to `storage/logs/sms_log.txt` unless `SMS_LIVE` is set, so member create/password-reset works without a provider.

## Frontend notes

- Flash messages arrive as a `notification` prop (`success`/`warning`/`danger`/`info`, shared by `HandleInertiaRequests`), not `flash`; user feedback is shown with SweetAlert2 (`Swal.fire`).
- UI components are stock Jetstream (`PrimaryButton`, `Modal`, etc., styling is `gray`/`indigo`). They have no `size`/`outline` props, there is no PrimeVue, no `@/helpers`, no `StatusBadge`, and no BaseButton.
- Most pages import relatively (`../Components/...`) and `vite.config.js` declares no `@` alias even though `jsconfig.json` does; only some stock Profile partials use `@/...`. Match the relative style for new code.
- `resources/js/app.js` imports Ziggy from `../../vendor/tightenco/ziggy/dist/vue.m`, so `composer install` must run before `npm run build`.

## Documentation and workflow documents

| Stage | Folder | Naming | Versioned |
|---|---|---|---|
| Report | `docs/reports/` | `RPT_###_<topic>-report-v<major>.<minor>.md` | Yes |
| Discussion | `docs/discussions/` | `DISC_###_<topic>-discussion-v<major>.<minor>.md` | Yes |
| Decision | `docs/decisions/` | `ADR_###_<topic>-decision.md` | No |
| Plan | `docs/plans/<status>/` | `PLN_###_<topic>-plan.md` | No |

- Examples: `docs/reports/RPT_001_ui-conformance-report-v1.0.md`, `docs/discussions/DISC_001_ui-conformance-discussion-v1.0.md`, `docs/decisions/ADR_001_ui-conformance-decision.md`, `docs/plans/draft/PLN_001_ui-conformance-plan.md`.
- `###` is the next unused zero-padded serial for that document type (`001`, `002`, …).
- Reports and discussions are versioned. Keep the same `RPT_###`/`DISC_###` serial across versions, create a new file for each version, and retain the earlier versions. Use `v1.0` initially, minor versions (`v1.1`, `v1.2`, …) for clarifications or additions that do not change the core conclusions, and major versions (`v2.0`, …) when conclusions or the architecture materially change.
- Decisions and plans are single-instance documents with no version suffix. An `ADR_###` or `PLN_###` is immutable once approved; do not edit it into a new version. A changed decision gets a new `ADR_###`, and a changed plan gets a new `PLN_###`.
- Plan status folders:
  - `docs/plans/draft/`: the plan is being drafted or is waiting for approval.
  - `docs/plans/pending/`: the plan is approved and is waiting for implementation or is being implemented.
  - `docs/plans/implemented/`: implementation of the plan is complete.
  - `docs/plans/archived/`: the plan was drafted but not implemented, and its implementation has been overtaken by events or shelved in favour of another approach.
- Move a plan between status folders as its status changes; do not rename its `PLN_###` serial.
- To change an approved or implemented plan: move the existing plan to `docs/plans/archived/`, create a new version of the relevant discussion, and after approval create a new `ADR_###`. Once the new decision is reviewed and approved, create a new `PLN_###` plan in `docs/plans/draft/` and cross-reference the archived plan and superseded decision.
- Each stage requires explicit user approval before the next document is created.
- Do not start implementation until the plan is approved and in `docs/plans/pending/`.
- Cross-reference related documents by path and filename (for example, the plan links back to its report, discussion and decision).
- Do not create other documentation trees or parallel naming conventions.

## Unrelated instruction sources

`.agents/` is untracked and was copied from another project (VTCIMS). Its rules/skills reference PrimeVue, `@/helpers`, services/repositories, and a student/fee domain that do not exist here, and their documentation guidance only partially applies. Do not apply them wholesale — verify against this codebase first; where they conflict with the documentation convention above, `AGENTS.md` wins. Only generic guidance (thin controllers, test after changes, commit style) carries over.
