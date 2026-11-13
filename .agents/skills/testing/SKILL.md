---
name: testing
description: Testing standards, PHPUnit/Pest patterns, and verification principles for election/vote logic, permissions, and regressions in the voting app.
---

# Testing Skill

## Purpose

This skill defines how testing should be approached in the Laravel + Inertia + Vue application.

The objective is to test meaningful application behavior, business rules and regressions without creating brittle tests that merely duplicate implementation details.

---

# 1. Testing Principles

Tests should provide confidence that the application behaves correctly.

Prioritize:

1. Business-critical behavior.
2. Authorization.
3. Data integrity.
4. Validation.
5. Important user workflows.
6. Regression prevention.
7. Edge cases.

Do not write tests merely to increase coverage numbers.

---

# 2. Test Behavior, Not Implementation

Prefer tests that describe what the application should do.

Use the pattern:

```text
Given
When
Then
```

Example:

```text
Given an election is active and a member has not voted for a position
When the member submits a vote for a candidate in that position
Then the vote is recorded
And the candidate's vote count increases by one
```

Avoid tests that depend unnecessarily on:

- Private implementation details.
- Exact internal method calls.
- Specific query construction.
- Internal variable names.

Refactoring implementation should not require rewriting behavior tests unless behavior changes.

---

# 3. Test Pyramid

Use the lowest appropriate test level.

```text
             E2E / Browser
                  ▲
                  │
             Feature Tests
                  ▲
                  │
              Unit Tests
```

Use unit tests for isolated logic.

Use feature tests for Laravel application behavior.

Use browser tests only for workflows where browser-level verification provides meaningful value and the project has browser testing configured.

---

# 4. Unit Tests

Use unit tests for isolated logic such as:

- Calculations.
- Formatting logic.
- Domain utilities.
- Small model methods where isolation is valuable.
- Pure functions.

Do not force every model method into a unit test if its behavior is better verified through a feature test.

---

# 5. Feature Tests

Feature tests should be the primary test type for important Laravel application behavior.

Use them for:

- HTTP endpoints.
- Inertia responses.
- Validation.
- Authorization.
- Database changes.
- Controller workflows.
- CRUD behavior.
- Business operations.

Examples:

```text
Member creation
Election creation + position sync
Voting (including duplicate rejection)
Candidate assignment
Election results / vote counts
User authorization
```

---

# 6. Inertia Testing

When testing an Inertia page response, verify:

- Correct page component.
- Required props.
- Important prop values.
- Authorization behavior.
- Redirect behavior after mutations.

Do not assert every incidental prop unless it is part of the contract.

---

# 7. Validation Tests

For important forms, test:

- Required fields.
- Invalid values.
- Boundary values.
- Relationships.
- Duplicate values where uniqueness applies.
- Invalid state transitions.

Example:

```text
Given an invalid candidate_id (or one from another election)
When the vote is submitted
Then validation fails
And no vote record is created
```

---

# 8. Authorization Tests

Authorization should be explicitly tested for protected operations.

Test at least:

```text
Authorized user → allowed
Unauthorized user → denied
Unauthenticated user → redirected/rejected appropriately
```

Do not rely on frontend visibility as proof of authorization.

---

# 9. Database Tests

When a feature changes database state, verify the important resulting state.

Examples:

```text
assertDatabaseHas(...)
assertDatabaseMissing(...)
```

Also test relationships and state changes where they matter.

Do not test every column when only a few fields define the behavior being tested.

---

# 10. Transaction Tests

For operations that must be atomic, test failure behavior.

Example:

```text
Given a multi-step write (election save + position sync)
When one step fails
Then earlier changes are rolled back
```

This is especially important for:

- Election create/update with `positions()->sync()`.
- Bulk candidate assignment.
- Bulk member password resets.
- Vote submission loops.

---

# 11. Vote & Election Testing

Election/vote logic requires stronger testing.

For:

- Vote submission.
- Duplicate-vote rejection.
- Vote counts per candidate/position.
- Voter turnout (`total_voters` minus `MINUS_VOTERS`).
- Election/position/candidate scoping.
- Election open/closed status.

Test:

1. Normal operation.
2. Empty vote collections.
3. Invalid/cross-election position or candidate IDs.
4. Duplicate votes for the same position.
5. Partial failure (one vote in the loop fails).
6. Transaction rollback where writes are wrapped.
7. Correct totals.
8. Correct affected records.
9. Authorization (admin vs member).
10. Active vs ended election behavior.

Never assume a successful HTTP response proves that vote counts are correct.

---

# 12. Edge Cases

Identify meaningful edge cases before implementation is considered complete.

Common examples:

```text
Empty collection
Null value
Zero amount
Duplicate record
Missing relationship
Inactive record
Unauthorized user
Deleted/archived record
Boundary date
Large dataset
Concurrent/duplicate operation
```

Only test edge cases that are relevant to the feature.

---

# 13. Test Naming

Test names should describe behavior.

Prefer:

```php
it('prevents a member from voting twice for the same position', function () {
    //
});
```

over:

```php
it('calls the controller correctly', function () {
    //
});
```

If the project uses PHPUnit instead of Pest, follow the project's established convention.

Do not introduce a second testing framework merely for a new feature.

---

# 14. Existing Tests First

Before writing new tests:

1. Search for tests covering similar behavior.
2. Reuse existing factories.
3. Reuse existing helpers.
4. Follow existing naming conventions.
5. Extend existing test patterns.

Do not create duplicate factories or testing utilities unnecessarily.

---

# 15. Factories and Test Data

Prefer existing model factories, but note that most are stubs in this repo: `ElectionFactory::definition()` returns `[]`, and `UserFactory` sets `email`/`phone` to `null`. Fill the factory attributes you need (or create records explicitly) before relying on them.

Test data should be:

- Minimal.
- Readable.
- Relevant to the behavior being tested.

Avoid enormous setup blocks when a factory state can express the scenario clearly.

---

# 16. Test Isolation

Tests should not depend on execution order.

A test should:

- Establish its own required state.
- Clean up through the project's configured test isolation mechanism.
- Avoid relying on another test's database records.
- Avoid shared mutable state.

---

# 17. Running Tests

During development, prefer focused tests first.

Examples:

```bash
php artisan test --filter='example'
```

or:

```bash
php artisan test tests/Feature/Models/VoteTest.php
```

After the feature is stable, run the broader suite:

```bash
php artisan test
```

**Database warning**: `phpunit.xml` does not override the connection, so tests use MySQL from `.env` and `RefreshDatabase` wipes that database. Point `DB_DATABASE` at a disposable schema before running the suite.

Use the commands actually supported by the project.

---

# 18. Frontend Testing

If the project has frontend testing configured, use the existing framework and conventions.

Test meaningful:

- Component behavior.
- Form interactions.
- Important composables.
- Critical UI state.
- User workflows.

Do not introduce a new frontend testing framework for one feature unless there is a clear project-level reason.

---

# 19. Build Verification

Testing is not limited to automated test suites.

This repo has no configured linter, static analyzer, or TypeScript checker. Verify:

```text
php artisan test    # backend
npm run build       # frontend compilation
```

There is **no `npm run tsc`** and `vue-tsc` is not installed. Do not claim a type check passed.

Use only the `package.json` scripts and PHP tooling actually configured by the project. Do not assume a specific command exists.

---

# 20. Test Failures

When a test fails:

1. Read the complete failure.
2. Determine whether the failure is caused by the change.
3. Check whether the test expectation is still valid.
4. Check whether the implementation is wrong.
5. Do not weaken a test merely to make it pass.
6. Do not change unrelated behavior to satisfy a failing test.

If the intended behavior has changed, update the test deliberately.

---

# 21. Regression Testing

When fixing a bug:

```text
Reproduce
    ↓
Write failing regression test
    ↓
Fix
    ↓
Run regression test
    ↓
Run related tests
    ↓
Run full suite
```

The regression test should prevent the same bug from silently returning.

---

# 22. Definition of Done

A feature should normally have:

```text
[ ] Primary behavior tested
[ ] Validation tested where relevant
[ ] Authorization tested where relevant
[ ] Important database state tested
[ ] Important edge cases tested
[ ] Vote/election invariants tested where relevant
[ ] Transaction rollback tested where relevant
[ ] Regression test added for bug fixes
[ ] Existing relevant tests still pass
[ ] Full test suite passes when practical
[ ] Frontend checks pass where configured
```

The goal is confidence in behavior, not maximum test count.
