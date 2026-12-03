---
name: feature-development
description: End-to-end workflow guidelines for researching, designing, implementing, verifying, and reviewing features in the voting app.
---

# Feature Development Skill

## Purpose

This skill defines the standard workflow for implementing features in the application.

It describes HOW an AI coding agent should approach a feature request from initial understanding through implementation and verification.

This skill does not replace:

- `laravel-architecture/SKILL.md`
- `inertia-vue-architecture/SKILL.md`
- `testing/SKILL.md`
- `code-review/SKILL.md`
- `rules/backend-rules.md`
- `rules/ui-conventions.md`

Those documents define the detailed architectural and implementation rules.

This skill defines the workflow for applying them.

---

# 1. Core Principle

Do not immediately start writing code when given a feature request.

First understand:

1. What the user is asking for.
2. How the existing application currently works.
3. Which existing architectural patterns apply.
4. Which existing components and abstractions can be reused.
5. What database and business rules are affected.
6. What tests need to exist or change.

The default workflow is:

```text
Understand
    ↓
Explore
    ↓
Identify affected areas
    ↓
Check existing decisions
    ↓
Plan
    ↓
Implement
    ↓
Test
    ↓
Review
    ↓
Verify
```

Avoid speculative implementation.

---

# 2. Understand the Requirement

Before modifying code, translate the request into a concrete feature description.

Identify:

- User/persona affected.
- Business problem.
- Desired behavior.
- Expected UI behavior.
- Expected backend behavior.
- Data involved.
- Validation requirements.
- Authorization requirements.
- Success behavior.
- Failure/error behavior.

If the requirement is ambiguous, do not silently invent important business rules.

Ask for clarification when the ambiguity could materially change:

- Database structure.
- Business logic.
- Vote/aggregate behavior.
- Authorization.
- User workflow.
- Existing application behavior.

For minor implementation details, use existing project conventions rather than asking unnecessary questions.

---

# 3. Explore Before Implementing

Before creating or modifying files, inspect the existing implementation.

Search for:

- Related routes.
- Related controllers.
- Related Form Requests.
- Related models.
- Related migrations.
- Related Vue pages.
- Related Vue components.
- Related tests.
- Similar features.

The objective is to understand how the application already solves similar problems.

Prefer extending an existing implementation over creating a parallel implementation.

---

# 4. Search Before Creating

Before creating ANY new class, component, helper, or other abstraction:

Search the codebase.

Do not create an equivalent implementation if an existing one can be reused, extended, composed, or appropriately adapted.

---

# 5. Check Project Knowledge

Before implementing a feature that affects architecture, business rules, database structure, or an established workflow, inspect `AGENTS.md` and the existing implementation.

Workflow documents use type-specific folders and prefixes: versioned reports (`docs/reports/RPT_###_<topic>-report-v<major>.<minor>.md`), versioned discussions (`docs/discussions/DISC_###_<topic>-discussion-v<major>.<minor>.md`), and single-instance decisions (`docs/decisions/ADR_###_<topic>-decision.md`) and plans (`docs/plans/<status>/PLN_###_<topic>-plan.md`). Use the next unused serial for the relevant document type. If a change conflicts with a documented convention in `AGENTS.md`, surface the conflict before implementing a substantial change.

---

# 6. Identify the Feature Boundary

Determine which parts of the application are actually affected.

Typical areas include:

```text
Database
    ↓
Model
    ↓
Form Request
    ↓
Controller
    ↓
Route
    ↓
Inertia Page
    ↓
Vue Components
    ↓
Tests
```

Not every feature requires every layer.

Do not create unnecessary layers just to satisfy a diagram.

---

# 7. Determine the Backend Changes

For backend changes, identify:

### Routes

- What route is required?
- Is an existing route being modified?
- Should the route return an Inertia response?
- Is JSON genuinely necessary?

### Controller

- Which controller owns the operation?
- Does an existing controller method already handle the use case?
- Does it reuse `ElectionTrait` for response shaping?
- Does it need a transaction for multiple writes?

### Form Request

Determine whether:

- New validation is required.
- Existing validation can be reused.
- Authorization (`is_admin`) belongs in the request.

### Models & Support

Determine:

- What business operation is being performed?
- Does an existing model method or `ElectionTrait` mapper own it?
- Does the operation span multiple tables?
- Does it require a transaction?

### Model

Determine:

- Are new relationships required?
- Are casts required?
- Are scopes required?
- Are model changes actually necessary?

Follow `laravel-architecture/SKILL.md` for detailed backend architecture.

---

# 8. Determine the Frontend Changes

For frontend changes, identify:

- Which Inertia page is affected.
- Whether the page already exists.
- Which layout it uses.
- Which existing components can be reused.
- Whether the page already has a similar pattern.
- Whether a type in `resources/js/types.ts` already covers the data.
- Whether native elements/Tailwind are sufficient.

Authenticated pages must use:

```text
AppLayout.vue
```

Follow `inertia-vue-architecture/SKILL.md` for detailed frontend architecture.

---

# 9. Component Reuse Is Mandatory

When implementing frontend functionality, use this order:

```text
Existing resources/js/Components
        ↓
Existing page pattern
        ↓
Existing types in resources/js/types.ts
        ↓
Native element + Tailwind
        ↓
New application component
```

Do not create a new component before checking existing components.

Do not introduce PrimeVue or another UI framework.

Follow `ui-conventions.md` for detailed UI rules.

---

# 10. Database Impact Analysis

Before changing the database, determine:

- Which tables are affected?
- Which existing records are affected?
- What relationships exist?
- Which foreign keys are affected?
- Are indexes required?
- Are unique constraints required?
- Are nullable semantics correct?
- Could existing data violate the new constraint?
- Is a migration required?
- Does the change require data migration?
- Does rollback need special handling?

Inspect existing migrations and models before creating new migrations.

Follow `backend-rules.md` for database-specific conventions.

---

# 11. Vote-Integrity and High-Risk Features

Features involving votes, election state, or member credentials require additional caution.

Examples:

```text
Vote submission / duplicate prevention
Vote counts and turnout
Election position sync
Candidate assignment
Member creation / password reset / bulk import
Admin-only mutations
```

Before implementing:

1. Identify the source operation.
2. Identify affected records (`votes`, `candidates`, `election_position`, `users`).
3. Identify invariants (one vote per user/election/position; candidates belong to the election).
4. Determine what must happen atomically.
5. Determine whether a database transaction is required.
6. Identify duplicate-operation risks.
7. Identify correction behavior for bad data.
8. Identify authorization requirements (`is_admin`, middleware).
9. Identify audit/log requirements (SMS log, logs).
10. Identify tests for failure scenarios.

Do not implement vote/credential behavior as naive CRUD when the domain requires more care.

---

# 12. Plan Before Complex Implementation

For non-trivial features, create an implementation plan before making substantial changes.

A plan should identify:

1. Requirement.
2. Existing implementation.
3. Files/classes affected.
4. Database changes.
5. Backend changes.
6. Frontend changes.
7. Tests.
8. Risks.
9. Verification.

For substantial architectural changes, create the required report (`RPT_###`, versioned), discussion (`DISC_###`, versioned), decision (`ADR_###`, single-instance), and plan (`PLN_###`, single-instance) documents in the documented folders, following the report → discussion → decision → plan sequence and pausing for user approval at each stage. Plans start in `docs/plans/draft/` and move to `pending`, `implemented`, or `archived` as their status changes. To change an approved plan, archive it and create a new discussion version, decision, and plan.

---

# 13. Implement in Dependency Order

When a feature spans multiple layers, generally implement in an order that follows the application dependency flow:

```text
Database
    ↓
Models
    ↓
Form Requests
    ↓
Controllers
    ↓
Routes
    ↓
Inertia Props
    ↓
Vue Page
    ↓
Components
    ↓
Tests
```

Do not blindly follow this order. Use the sequence that provides the fastest reliable feedback.

---

# 14. Keep the Backend Authoritative

Business rules must remain on the backend.

Vue may provide:

- UI state.
- Form state.
- Presentation logic.
- Client-side interaction.
- Optimistic UI where appropriate.

Laravel remains authoritative for:

- Business rules.
- Authorization (`is_admin`).
- Election windows.
- Duplicate-vote prevention.
- Vote counts and turnout.
- Database consistency.

Never rely on the frontend to enforce a business rule.

---

# 15. Keep Controllers Focused

Controllers in this repo contain domain logic and Eloquent queries; there is no Service/Repository layer. Keep methods focused and:

```text
Controller
    ↓
Form Request + Eloquent Model / ElectionTrait
```

Put reusable mapping/query logic in `ElectionTrait`, model methods, or support traits. Do not introduce `app/Services` or `app/Repositories`.

Follow `laravel-architecture/SKILL.md`.

---

# 16. Prefer Inertia

For normal application page interactions:

```text
Laravel
    ↓
Inertia
    ↓
Vue
```

is preferred over:

```text
Laravel
    ↓
JSON API
    ↓
fetch/axios
    ↓
Vue
```

Do not create a JSON endpoint merely because it is technically possible.

Use JSON only where there is a genuine requirement.

---

# 17. Implement the Smallest Complete Change

Do not over-engineer the feature.

Avoid:

- Unnecessary abstractions.
- Unused interfaces.
- Unnecessary DTOs.
- Unnecessary API endpoints.
- Duplicate components.
- Premature optimization.
- Broad refactoring unrelated to the feature.

The goal is:

> The smallest change that completely and correctly implements the requirement while preserving the application's architecture.

If unrelated technical debt is discovered, record it separately rather than expanding the feature scope unless it blocks correct implementation.

---

# 18. Test During Development

Do not wait until the entire feature is finished before testing.

After meaningful backend changes, run the project's relevant tests.

For Laravel applications, this will commonly include:

```bash
php artisan test
```

Prefer focused tests first, then the broader test suite after the feature is stable.

Follow `testing/SKILL.md` for detailed testing practices.

---

# 19. Test the Behavior, Not the Implementation

Tests should primarily verify observable behavior and business rules.

Prefer:

```text
Given
When
Then
```

Example:

```text
Given a member is eligible and has not voted for a position
When a valid vote is submitted for that position
Then the vote exists
And the candidate's vote count reflects it
And the correct voteheads are affected
```

Avoid tests that are tightly coupled to irrelevant implementation details.

---

# 20. Frontend Verification

After frontend changes, verify:

- Page renders correctly.
- Inertia props are correctly typed.
- Forms submit correctly.
- Validation errors appear correctly.
- Loading states behave correctly.
- Existing components are reused appropriately.
- Authenticated layout is used.
- No unnecessary JSON requests were introduced.
- No duplicate UI components were created.

Run the project's configured frontend checks, such as build, lint, or type checking commands defined by `package.json`.

For type checking, run:

```bash
npm run build
```

There is no `npm run tsc`/`vue-tsc` in this repo. `npm run build` runs Vite only; do not claim a type check passed.

Do not invent commands that the project does not provide.

---

# 21. Review Before Completion

Before declaring a feature complete, perform a review.

### Backend

- Controller methods stay focused and reuse `ElectionTrait` for mapping.
- Business logic lives in controllers/models/support traits (no Service layer).
- Validation uses Form Requests.
- Authorization (`is_admin`, middleware) is enforced.
- Transactions are used for multi-row writes where required.
- Inertia responses are used appropriately.

### Frontend

- Authenticated pages use `AppLayout`.
- Existing components were reused.
- No PrimeVue/other UI framework was added.
- Types are appropriate and reuse `resources/js/types.ts`.
- No unnecessary API calls exist.
- Business logic has not moved into Vue.

### Database

- Migrations are safe.
- Foreign keys are correct.
- Indexes are appropriate.
- Existing data has been considered.
- Transactions protect multi-record operations where required.

### Tests

- New behavior is covered.
- Existing tests still pass.
- Important failure scenarios are covered.

Follow `code-review/SKILL.md` for the detailed review process.

---

# 22. Verify the Final Change

A feature is not complete merely because the code has been written.

Before completion:

1. Run relevant tests.
2. Run relevant static analysis/type checking where configured (this repo: none; use `npm run build`).
3. Run frontend build/lint checks where applicable.
4. Inspect the final diff.
5. Check for accidental changes.
6. Check for debugging code.
7. Check for unused imports/classes.
8. Check for temporary files.
9. Check that migrations are included.
10. Confirm that the requested behavior is actually implemented.

---

# 23. Final Diff Review

Inspect the final change as a reviewer rather than as the author.

Ask:

```text
Did I change anything unrelated?

Did I create something that already existed?

Did I bypass an existing architectural rule?

Did I introduce a new pattern unnecessarily?

Did I accidentally duplicate business logic?

Did I accidentally expose sensitive data?

Did I introduce a JSON endpoint unnecessarily?

Did I bypass AppLayout?

Did I introduce a new UI component unnecessarily?

Did I forget tests?

Did I leave debugging code behind?
```

---

# 24. Completion Criteria

A feature is complete only when:

- The requested behavior is implemented.
- Existing architecture is respected.
- Existing components are reused where appropriate.
- Backend business rules remain authoritative.
- Authorization is enforced.
- Database changes are safe.
- Tests have been added or updated where appropriate.
- Relevant tests pass.
- Frontend checks pass where applicable.
- No unnecessary API layer has been introduced.
- No unnecessary architectural abstractions have been introduced.
- The final diff has been reviewed.

---

# 25. When to Stop and Ask

Stop implementation and ask the user when:

- A business rule is ambiguous and materially affects behavior.
- Two existing architectural decisions conflict.
- A database migration could cause destructive data changes.
- A vote/election rule has unclear semantics (duplicate votes, cross-election candidates).
- Authorization requirements are unclear.
- The requested behavior contradicts an existing explicit project decision.
- A major architectural change appears necessary.
- The implementation would require breaking an established application convention.

Do not guess in these situations.

---

# 26. Definition of Done

Use the following checklist before reporting completion:

```text
[ ] Requirement understood
[ ] Existing implementation explored
[ ] Existing components/classes searched
[ ] Relevant project decisions checked
[ ] Database impact considered
[ ] Backend architecture respected
[ ] Frontend architecture respected
[ ] Authenticated pages use AppLayout
[ ] Existing components reused
[ ] Inertia used instead of unnecessary JSON
[ ] Business rules remain server-side
[ ] Authorization considered
[ ] Tests added/updated
[ ] Relevant tests pass
[ ] `npm run build` passes for frontend changes
[ ] `AGENTS.md` updated if a durable convention changed
[ ] Final diff reviewed
[ ] No debugging/temporary code remains
[ ] No unrelated changes introduced
```

The objective is not merely to make the requested code work.

The objective is to add the feature as though it had always belonged in the existing application.
