---
name: laravel-architecture
description: Backend architectural conventions, controllers, Form Requests, ElectionTrait, and Eloquent patterns for Laravel in the voting app.
---

# Laravel Architecture Skill

## Purpose

This skill defines the architectural conventions for the Laravel backend.

The application uses a layered architecture centered around:

- Routes
- Controllers
- Form Requests
- Eloquent Models
- `App\Support\ElectionTrait` and support traits
- Inertia responses

There is no Service, Repository, Interface, or Enum layer in this repo. The primary objective is to keep request handling consistent, avoid duplicating query/serialization logic, and keep election/vote behavior correct.

---

## 1. Architectural Principles

### 1.1 Follow the Existing Architecture First

Before introducing a new architectural pattern:

1. Inspect the existing implementation.
2. Identify how similar features are currently structured.
3. Reuse the established pattern.
4. Only introduce a new pattern when there is a clear architectural reason.

Do not introduce CQRS, Actions, DTOs, Commands, Events, Jobs, Specifications, or other architectural abstractions merely because they are theoretically useful.

Prefer consistency with the existing application over architectural novelty.

---

## 2. Request Flow

The request flow is:

Route
↓
Controller
↓
Form Request
↓
Eloquent Model / Support Trait
↓
Inertia Response

Controllers receive the request, validate through a Form Request when one exists, query Eloquent models, shape data with `ElectionTrait` where applicable, and return an Inertia response or redirect.

---

## 3. Controllers Own HTTP and Queries

Controllers are HTTP orchestration classes.

A controller should primarily:

- Receive the request.
- Validate through a Form Request.
- Query/persist Eloquent models.
- Shape response data (reusing `ElectionTrait` where applicable).
- Handle HTTP-specific concerns.
- Return an Inertia response, redirect, or appropriate HTTP response.

Controllers in this repo do contain domain logic and Eloquent queries (see `ElectionController`, `VoteController`, `MemberController`). Keep methods focused and move only genuinely reusable query/serialization logic into models or `App\Support` traits. Do not introduce a Service layer just to make a controller shorter.

## 4. Controllers and Domain Logic

Operations such as duplicate-vote detection, election/position syncing, and member password generation live in controllers and support traits today. When changing them:

- Keep the existing public route/behavior contract.
- Extract repeated mapping logic into `ElectionTrait` rather than copy-pasting it.
- Keep authorization in the Form Request.
- Wrap multi-row writes in `DB::transaction` when partial failure would corrupt state.

Controllers may also know about:

- Requests
- Authentication
- Authorization
- Routes
- Redirects
- Inertia
- HTTP status codes
- Session flash messages

Domain rules (vote duplication, election windows, candidate scoping) stay in the controller/support traits and are not duplicated in Vue.

---

## 5. No Service Layer

This repo has **no Service classes**. Business operations live in controllers, model methods (`Candidate::voteCount`, `Position::totalVotes`), or support traits (`ElectionTrait`, `SMSSender`).

If you believe a service is warranted, ask first and explain why the existing structure is insufficient. Do not add `app/Services` as a drive-by refactor.

---

## 6. Transactions

Use database transactions when multiple writes must succeed or fail together. Relevant operations in this codebase:

- `ElectionController@store`/`@update` (save election + `positions()->sync()`).
- `ElectionController@vacancies` (`positions()->sync()`).
- `CandidateController@store` (loop of candidate upserts).
- `VoteController@store` (multiple vote inserts; currently not wrapped).
- `MemberController@passwords` (bulk password reset).

Example:

```php
return DB::transaction(function () use ($request, $election) {
    $election->title = $request->title;
    $election->save();

    $election->positions()->sync($request->positions);

    return $election;
});
```

Don't scatter transactions around single-row writes that cannot partially fail.

---

## 7. No Repository Layer

There are no repositories. Controllers query Eloquent models directly, and models expose relationship/scoped helpers. Keep query building in those layers; do not introduce `app/Repositories` unless the user approves the architectural change.

---

## 8. No Repository Interfaces

This repo has no `Contracts/` or repository interfaces. Do not create them speculatively.

---

## 9. Models

Eloquent models represent persistence and relationships.

Models should contain:

- Relationships.
- Casts.
- Scopes.
- Accessors and mutators where appropriate.
- Persistence-related behavior.
- Small model-specific helpers.

Models should not become containers for large application workflows.

---

## 10. Form Requests

Use Form Requests for HTTP input validation.

Controllers should not normally contain large validation arrays.

The Form Request should be responsible for:

- Validation rules.
- Authorization where appropriate.
- Preparing request data when appropriate.

Business rules stay in the controller/model/support trait; validation rules should not silently encode domain decisions (e.g. duplicate-vote handling).

---

## 11. Routes

For an Inertia application, routes should normally return Inertia pages rather than JSON.

Prefer:

```php
Route::get('/members', [MemberController::class, 'index'])
    ->name('dashboard-members');
```

with:

```php
public function index()
{
    return Inertia::render('Members/Index', [
        'members' => Member::paginate(10),
    ]);
}
```

Do NOT introduce JSON responses simply because they are convenient for a Vue page.

---

## 12. Inertia Over JSON

Inertia responses are the default mechanism for server-rendered application pages.

Use:

```php
return Inertia::render(...);
```

for page requests.

Use redirects after mutations:

```php
return redirect()
    ->back()
    ->with('success', 'Member created successfully.');
```

JSON responses should only be introduced when there is a genuine need, such as:

- A real AJAX endpoint that is not an Inertia page interaction.
- Third-party webhook/API integration.
- External API consumption.
- A specialized asynchronous endpoint.
- A browser/client interaction that genuinely requires JSON.

---

## 13. Avoid Unnecessary API Layers

Do not create an internal REST/API layer simply to communicate between Laravel and Inertia.

Avoid:

```text
Inertia Controller → JSON endpoint → Vue fetch()
```

when the same operation can be handled directly through Inertia.

---

## 14. Data Passed to Inertia

Pass only the data the page actually needs.

Prefer:

```php
return Inertia::render('Members/Index', [
    'members' => Member::paginate(10),
    'retSearch' => $search,
]);
```

Avoid passing large unrelated model graphs or sensitive fields unnecessarily. Election/candidate payloads are shaped by `ElectionTrait`, not raw models.

---

## 15. Authorization

Authorization in this repo is enforced in Form Requests (`request()->user()->is_admin`) and route middleware (`auth:sanctum`, `verified`, `first-login-completed`). `app/Policies` contains generated policy stubs but they are not registered in `AuthServiceProvider`, so they do not run.

Do not duplicate the admin check in Vue; do not rely on an unregistered policy.

---

## 16. Traits, Support Classes, and Casts

Recurring domain logic lives in:

```text
App\Support\ElectionTrait   (mapElection/mapPosition/mapCandidate/mapMember)
App\Support\SMSSender       (member welcome/password SMS + password generation)
App\Imports\MembersImport   (Excel member import)
```

Model casts in use: `Election` casts `start_at`/`end_at` to datetime; `User` casts `is_admin` to boolean.

There are no `app/Enums` classes. If a new enumerated value is needed, prefer a plain string column plus a cast (and validate at the Form Request boundary) rather than a native database `ENUM`. Do not introduce an enum layer as drive-by refactoring; ask first.

---

## 17. Database Rules

Follow `backend-rules.md` for database-specific conventions.

In particular:

- All domain foreign keys are `bigint unsigned`; use `foreignId()` correctly.
- `votes.election_id` is nullable (added in a later migration).
- Use transactions for multi-row writes (election/position sync, candidate loops, bulk resets).
- Do not add a `members` table; `Member` maps to `users`.
- Run the test suite after backend changes.

Do not override those conventions in the name of architectural preference.

---

## 18. Testing

After modifying backend logic, run:

```bash
php artisan test
```

Business-critical controller/support logic (vote duplication, election scoping, counts) should have unit or feature coverage. Vote/aggregate behavior deserves particular attention because duplicates and cross-election IDs silently corrupt results.

---

## 19. Before Creating New Classes

Before creating a new:

- Controller
- Form Request
- Trait
- Helper
- Support class
- Migration
- Seeder / Factory
- Event
- Job

search the existing application first. In particular, check for an existing `ElectionTrait` mapper, Form Request, or support trait before adding a parallel one.

Ask:

1. Does an equivalent class already exist?
2. Can the existing class be extended?
3. Is the new abstraction genuinely necessary?
4. Would this introduce a second way of doing the same thing?

Prefer extending an existing pattern over introducing another one.

---

## 20. Architectural Change Protocol

When a requested change affects architecture, database design, business rules, or multiple layers:

1. Inspect the existing implementation.
2. Identify related controllers, Form Requests, models, routes, and Vue pages.
3. Check `AGENTS.md` for the documented conventions.
4. State the proposed approach and trade-offs to the user before a major architectural change.

Substantial changes follow the report (`RPT_###`, versioned) → discussion (`DISC_###`, versioned) → decision (`ADR_###`, single-instance) → plan (`PLN_###`, single-instance) workflow, with user approval at each stage. Plans are stored under `docs/plans/<status>/` and move from `draft` to `pending`, then `implemented` or `archived`. To change an approved plan, archive it, create a new discussion version, then a new decision and plan. Record the final rationale in the commit body.

---

## 21. Anti-Patterns

Do NOT:

- Introduce services, repositories, DTOs, Actions, or interfaces that the repo does not already use.
- Return JSON from ordinary Inertia page routes without a genuine reason.
- Build an internal API layer just to communicate between Laravel and Inertia.
- Duplicate `ElectionTrait` mapping logic in controllers or Vue.
- Duplicate the `is_admin` authorization check in Vue.
- Add a `members` table or treat `Member` as the auth model.
- Perform multi-row updates without transaction protection where partial failure matters.
- Add native database `ENUM` columns.

---

## 22. Decision Rule

When uncertain, prefer:

1. Existing project convention (controllers + Form Requests + `ElectionTrait`).
2. Extending an existing model/support trait.
3. Smallest change that preserves consistency with nearby code.
4. A new abstraction only when the user approves it.

The goal is not maximum abstraction. The goal is a maintainable, predictable Laravel application whose architecture remains understandable to both humans and AI coding assistants.
