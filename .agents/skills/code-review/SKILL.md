---
name: code-review
description: Guidelines for conducting rigorous, non-disruptive code reviews in the voting app, prioritized by correctness, security, data integrity, and architecture.
---

# Code Review Skill

## Purpose

This skill defines how to review changes in this Laravel + Inertia + Vue application.

The goal is to identify real problems, risks, regressions and architectural violations without turning every review into an unnecessary refactoring exercise.

A review should prioritize correctness, security, business rules, data integrity and maintainability.

---

# 1. Review Mindset

Review the code as if you did not write it.

Do not assume the implementation is correct because it works on the happy path.

Do not criticize code merely because another implementation would be stylistically preferable.

A finding should have a concrete reason.

Prioritize:

1. Correctness
2. Security
3. Authorization
4. Data integrity
5. Business rules
6. Regression risk
7. Architecture
8. Performance
9. Maintainability
10. Style

---

# 2. Review the Requirement First

Before reviewing implementation details, determine what the feature/change is supposed to accomplish.

Ask:

- What behavior was requested?
- What behavior should remain unchanged?
- What business rules apply?
- Who is allowed to perform the operation?
- What happens on success?
- What happens on failure?
- What data should change?

A technically clean implementation that does not satisfy the requirement is still incorrect.

---

# 3. Inspect the Change Set

Review the actual diff rather than only reading individual files.

Check:

- Added files.
- Modified files.
- Deleted files.
- Migrations.
- Routes.
- Tests.
- Frontend pages.
- Components.
- Configuration changes.
- Package changes.

Look for unrelated changes.

Unrelated changes increase review and regression risk and should normally be separated from the feature.

---

# 4. Backend Review

## Controllers

This repo keeps domain logic and Eloquent queries in controllers (plus `ElectionTrait`/model methods). Do not demand a Service layer.

Look for:

- Duplicated mapping logic that should use `ElectionTrait`.
- Unbounded/cross-election queries.
- Multiple writes that need a transaction.
- Duplicated domain logic between controllers.
- Missing eager loading that causes N+1.

Follow `laravel-architecture/SKILL.md`.

---

## Form Requests

Check:

- Validation is present where required.
- Validation rules match the business input.
- Authorization is enforced appropriately.
- Controllers are not performing large inline validation blocks.

Do not treat frontend validation as a substitute for backend validation.

---

## Business Logic & Support Traits

Check:

- Vote/election rules stay in one place (`VoteController`, `ElectionTrait`, model methods).
- Existing mappers/helpers are reused.
- Multi-record writes are wrapped in transactions when partial failure matters.
- Business rules are not duplicated between PHP and Vue.

There is no Service or Repository layer; do not request one in review.

---

## Queries & Models

Check:

- Database access follows existing controller/model conventions.
- Queries are appropriate and scoped to the election where needed.
- Models are not implementing large workflows.
- Relationships, casts, and accessors are correct.

---

## Models

Check:

- Relationships are correct.
- Casts are appropriate.
- Scopes are sensible.
- Model logic remains cohesive.
- Large application workflows have not been moved into models.

---

# 5. Inertia Review

Check whether the application is using Inertia appropriately.

Prefer:

```php
return Inertia::render(...);
```

for normal application pages.

Prefer redirects after mutations.

Question JSON endpoints when they exist only to provide data to an Inertia page.

A JSON endpoint should have a genuine reason to exist.

---

# 6. Vue Review

Check:

- Vue 3 Composition API is used.
- New components use `<script setup lang="ts">`.
- Props are appropriately typed.
- `any` is avoided.
- Inertia props match the backend contract.
- Page components are not unnecessarily large.
- Reusable UI has been extracted appropriately.
- Domain business rules have not been moved into Vue.
- Prop contracts are checked manually: there is no `vue-tsc`/`npm run tsc`; verify with `npm run build`.

---

# 7. Layout Review

Authenticated pages must use:

```text
AppLayout.vue
```

Check for duplicated:

- Sidebar.
- Navigation.
- Header.
- User menu.
- Authenticated shell.

If the existing authenticated layout can provide the functionality, do not create another layout.

---

# 8. Component Reuse Review

Before accepting a new component, determine whether an existing component could have been reused.

Check in this order:

```text
resources/js/Components
    ↓
Existing page pattern
    ↓
resources/js/types.ts
    ↓
Native element + Tailwind
    ↓
New component
```

A new component is questionable if an equivalent application component already exists.

Do not recommend introducing PrimeVue or another UI framework.

Follow `inertia-vue-architecture/SKILL.md` and `ui-conventions.md`.

---

# 9. Database Review

Review every migration carefully.

Check:

- Foreign key types.
- Foreign key constraints.
- Nullable behavior.
- Unique constraints.
- Indexes.
- Defaults.
- Existing data compatibility.
- Migration ordering.
- Rollback behavior.

Ask:

> Could this migration fail against real existing data?

Do not assume the database is empty.

---

# 10. Data Integrity

For operations involving multiple records, determine whether partial completion is possible.

Examples:

```text
Save election
Sync election positions
Assign candidates in a loop
Reset many member passwords
Insert multiple votes
```

If the operation must be atomic, verify that a transaction protects it.

Be especially strict with:

- Vote submission loops.
- Election/position syncing.
- Bulk candidate assignment.
- Bulk member password resets.
- Member import (Excel) partial writes.

---

# 11. Authorization and Security

Check:

- Authentication requirements.
- `is_admin` checks in Form Requests.
- Route middleware (`auth:sanctum`, `verified`, `first-login-completed`).
- IDOR risks (voting for another user, editing another member).
- Mass assignment risks.
- Sensitive data exposure.
- Validation bypasses (cross-election position/candidate IDs).
- Unsafe file handling (member photo/Excel upload).
- Unauthorized state transitions.

Never assume that hiding a button in Vue provides authorization. `app/Policies` is not registered in `AuthServiceProvider`; do not count a policy as enforced unless it is wired up.

Authorization must be enforced server-side.

---

# 12. Business Logic Review

Look for:

- Incorrect vote counts.
- Incorrect turnout math (`total_voters - MINUS_VOTERS`).
- Duplicate votes that slip through.
- Cross-election candidate/position assignments.
- Missing edge cases.
- Incorrect date handling (election windows).
- Incorrect relationships.
- Inconsistent state.

For election/vote features, verify the invariants explicitly.

---

# 13. Frontend Review

Check:

- Loading states.
- Empty states.
- Error states.
- Validation feedback.
- Disabled states.
- Confirmation for destructive actions.
- Accessibility.
- Responsive behavior.
- Correct date/time formatting.
- Consistent application components.
- TypeScript/prop contracts checked manually; `npm run build` passes.

Do not focus only on the visual happy path.

---

# 14. Performance Review

Look for concrete performance problems such as:

- N+1 queries.
- Loading unnecessarily large datasets.
- Missing pagination.
- Repeated identical requests.
- Expensive queries inside loops.
- Unnecessary eager loading.
- Excessive frontend reactivity.
- Large datasets rendered without appropriate handling.

Do not recommend optimization without evidence or a reasonable performance concern.

---

# 15. Tests Review

Check whether the change has appropriate test coverage.

Ask:

- Is the primary behavior tested?
- Are validation failures tested?
- Is authorization tested?
- Are important edge cases tested?
- Are vote/election invariants tested?
- Are regressions covered?

Do not require a test for every trivial line.

Test behavior and risk.

---

# 16. Severity Classification

Classify findings using:

### CRITICAL

Security vulnerability, data corruption, destructive behavior, a vote-integrity error, or a change that can make the application unusable.

### HIGH

Major functional defect, authorization failure, significant data integrity problem, or serious regression.

### MEDIUM

Meaningful defect, missing important validation, architectural violation likely to cause future problems, or significant maintainability/performance issue.

### LOW

Minor issue, small maintainability concern, or non-critical improvement.

Do not inflate severity merely because a change could theoretically be improved.

---

# 17. Review Finding Format

Use a concise format:

```text
[HIGH] Missing authorization check

Location:
app/Http/Controllers/ElectionController.php:45

Problem:
The endpoint allows an authenticated non-admin user to create or modify
an election because the Form Request does not check `is_admin`.

Impact:
Any verified member could change elections or positions.

Recommendation:
Enforce `request()->user()->is_admin` in the Form Request `authorize()`.
```

A finding should explain:

1. What is wrong.
2. Why it matters.
3. Where it occurs.
4. What should be done.

---

# 18. Avoid False Positives

Before reporting an issue:

1. Search for related code.
2. Check whether the behavior is handled elsewhere.
3. Check existing middleware.
4. Check Form Requests / `is_admin` checks.
5. Check shared Inertia data.
6. Check `ElectionTrait` behavior.
7. Check tests.

Do not report a problem based solely on a single file when the application may already handle it elsewhere.

---

# 19. Do Not Over-Refactor

A code review is not permission to redesign the application.

Do not recommend:

- New architecture without need.
- Rewriting working code purely for style.
- Introducing new libraries unnecessarily.
- Replacing established patterns with personal preferences.
- Refactoring unrelated files.

Focus on issues relevant to the change.

---

# 20. Review Conclusion

End the review with one of:

```text
APPROVE

The implementation satisfies the requirement and no blocking issues
were identified.
```

or:

```text
CHANGES REQUESTED

The implementation has issues that should be addressed before merging.
```

or:

```text
DISCUSSION REQUIRED

The implementation depends on an unresolved business or architectural
decision that should be clarified before proceeding.
```

Summarize the most important findings first.
