# Backend & Data Model Conventions for AI Assistants

## 1. Database & Migration Rules

1. **Foreign Keys**: All domain tables (`users`, `elections`, `positions`, `candidates`, `votes`) use `bigint unsigned` ids. Use `$table->foreignId('foo_id')` and declare the reference (`->references('id')->on('foo')` or `->constrained()`), matching the existing migrations. `votes.election_id` was added later and is nullable — account for that when querying.
2. **Schema Shape**:
   - `users`: `name`, unique `phone`, unique nullable `email`, `is_admin` (string column, boolean cast), `first_login_completed`, plus Jetstream columns (`profile_photo_path`, `two_factor_*`, `current_team_id`).
   - `elections`: `title`, `description`, `start_at`, `end_at` (datetimes).
   - `positions`: `name`, `description`.
   - `candidates`: `user_id`, `position_id`, `election_id`, nullable `description`.
   - `votes`: `user_id`, nullable `election_id`, `position_id`, `candidate_id`.
   - `election_position`: pivot enabling `Election::positions()`.
3. **No Unique Vote Constraint**: Duplicate votes per position are prevented only in `VoteController@store`. Do not assume the database will reject duplicates.
4. **`Member` Is `users`**: `App\Models\Member` sets `protected $table = 'users'`. Never create a `members` table or treat `Member` as the authenticated model; authentication uses `User`.
5. **Enums**: There are no `app/Enums` classes. Plain string columns with model casts are the convention; do not introduce native database `enum` columns.

## 2. Query & Response Rules

1. **Reuse `ElectionTrait`**: Inertia payloads for elections/positions/candidates/members are shaped by `App\Support\ElectionTrait` (`mapElection`, `mapPosition`, `mapCandidate`, `mapMember`). Extend it instead of adding a parallel serializer.
2. **Vote Totals Are Query Aggregates**: `Candidate::voteCount()`, `Position::totalVotes()`, and `Election::getTotalVotersAttribute()` count `votes` rows. Eager-load `positions.candidates` / `positions.candidates.votes` as the existing controllers do to avoid N+1.
3. **Avoid Raw `env()`**: `ElectionTrait` and `SMSSender` call `env()` at runtime, which breaks under `php artisan config:cache`. Use `config()` in new code.

## 3. Authorization & Status

1. **Admin Writes**: Write endpoints authorize in `FormRequest::authorize()` via `request()->user()->is_admin`. `app/Policies` exists but is not registered in `AuthServiceProvider`; keep using Form Requests unless you register the policies.
2. **Dashboard Gate**: `/dashboard` routes require `auth:sanctum`, `verified`, and `first-login-completed`. Users need `email_verified_at` and `first_login_completed` set to reach them.

## 4. Testing & Verification

- Run `php artisan test` after backend logic changes.
- `phpunit.xml` leaves the DB connection commented out, so tests use MySQL from `.env` and `RefreshDatabase` wipes it. Point `DB_DATABASE` at a disposable schema first.
- The current suite is mostly Jetstream scaffolding plus placeholder tests; add real coverage instead of assuming it protects your change.
