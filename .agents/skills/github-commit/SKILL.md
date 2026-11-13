---
name: github-commit
description: Git version control and GitHub commit conventions, staging discipline, and Conventional Commit message formatting for the voting app.
---

# GitHub Commit Skill

## Purpose

This skill defines how changes should be prepared and committed to Git/GitHub.

The objective is to produce a clean, meaningful and reviewable Git history.

GitHub describes commits as records of changes to files in a branch, identified by a unique SHA, and requires a commit message describing the change. Prefer small groups of meaningful changes rather than arbitrary collections of edits.

---

# 1. Core Principle

A commit should represent one logical change.

Prefer:

```text
feat: add duplicate-vote guard
```

over a single commit containing:

```text
- duplicate-vote guard
- unrelated UI redesign
- composer update
- refactoring
- README changes
- random bug fixes
```

Separate unrelated work into separate commits.

---

# 2. Inspect Before Committing

Before creating a commit, inspect:

```bash
git status
git diff
git diff --cached
```

Understand exactly what will be committed.

Never commit blindly.

---

# 3. Check for Unrelated Changes

The working tree may contain changes created by:

- The current feature.
- Previous work.
- Another task.
- Generated files.
- IDE changes.
- Debugging.
- Temporary experiments.

Do not automatically commit everything.

Stage only the files belonging to the logical change.

---

# 4. Never Commit Secrets

Before committing, check for:

- `.env`
- API keys.
- Passwords.
- Tokens.
- Private keys.
- Certificates.
- Credentials.
- Local configuration containing secrets.

Do not commit secrets even if they appear in the working tree.

If a secret is already tracked, stop and address the exposure rather than simply committing it again.

---

# 5. Conventional Commits

Use Conventional Commits unless the repository explicitly defines another commit convention.

The standard format is:

```text
<type>[optional scope]: <description>

[optional body]

[optional footer]
```

Examples:

```text
feat: add duplicate-vote guard
fix: scope candidates to the selected election
refactor: simplify member index queries
test: cover vote-sync rollback
docs: document election setup
chore: update development dependencies
```

Conventional Commits defines `feat` for new features and `fix` for bug fixes, with optional scopes and optional breaking-change notation.

---

# 6. Recommended Commit Types

Use the type that best describes the primary purpose of the commit.

Common types:

```text
feat      New functionality
fix       Bug fix
refactor  Internal restructuring without intended behavior change
test      Tests
docs      Documentation
style     Formatting/style-only changes
perf      Performance improvement
build     Build/dependency changes
ci        CI/CD changes
chore     Maintenance work
revert    Revert a previous change
```

Do not use `feat` merely because files were added.

---

# 7. Scope

Use a scope when it adds useful context.

Examples:

```text
feat(elections): add position vacancy sync
fix(votes): prevent duplicate votes per position
test(members): cover bulk password reset
refactor(members): simplify index queries
```

Do not force a scope when it makes the message less clear.

Scopes should normally correspond to meaningful application areas.

---

# 8. Commit Subject

The subject should be:

- Short.
- Clear.
- Specific.
- Imperative/present tense.
- Written without a trailing period.

Prefer:

```text
feat(elections): add position vacancy sync
```

Avoid:

```text
Added election vacancy sync.
```

A useful mental test is:

> "This commit will \_\_\_."

For example:

```text
This commit will add election vacancy sync.
```

---

# 9. Subject Length

Keep the first line concise.

A practical target is:

```text
< 72 characters
```

If the change needs more explanation, use the commit body rather than making the subject excessively long.

---

# 10. Commit Body

Use a body when the change requires context.

Explain:

- Why the change was necessary.
- Important implementation decisions.
- Relevant behavior changes.
- Important constraints.

Example:

```text
feat(votes): add duplicate-vote guard

Reject a second vote for the same position in the same election and
return the existing notification message instead of inserting a row.
```

Do not use the body to reproduce the entire implementation.

---

# 11. Breaking Changes

For a breaking change, make the breaking nature explicit.

For example:

```text
feat(api)!: replace legacy results endpoint

BREAKING CHANGE: the legacy results endpoint has been removed.
```

Do not label ordinary internal refactoring as breaking.

---

# 12. Atomic Commits

Prefer commits that are independently understandable and reviewable.

Good:

```text
feat(elections): add position vacancy sync
test(elections): cover position sync rollback
```

Potentially bad:

```text
feat(elections): add position vacancy sync, redesign election UI, update dependencies
```

If tests are an inseparable part of the feature and the project prefers one commit, they may remain together. Use the project's workflow.

---

# 13. Do Not Manufacture Commits

Do not create artificial commits solely to produce a longer history.

For example, avoid:

```text
feat: add feature
fix: fix typo in feature
fix: fix another typo
chore: format feature
```

when these changes naturally belong to one logical change before review.

---

# 14. Before Commit Verification

Before committing a feature:

1. Run relevant tests.
2. Run relevant type checks/linting.
3. Inspect `git diff`.
4. Inspect `git status`.
5. Confirm no secrets are included.
6. Confirm no unrelated files are staged.
7. Confirm migrations and required files are included.

---

# 15. Staging

Prefer explicit staging for important changes.

Example:

```bash
git add app/Http/Controllers/ElectionController.php
git add app/Http/Controllers/VoteController.php
git add resources/js/Pages/Elections/Index.vue
git add tests/Feature/Models/ElectionTest.php
```

Then inspect:

```bash
git diff --cached
```

Do not assume:

```bash
git add .
```

is always safe.

---

# 16. Commit Message Generation

When asked to create a commit message:

First inspect the actual diff.

Do not invent the commit message from the user's original feature description if the implementation differs.

The commit message should describe what was actually changed.

---

# 17. AI-Assisted Commit Safety

AI agents must not commit changes merely because they have finished editing files.

Before committing:

```text
Implementation
    ↓
Tests
    ↓
Review
    ↓
git status
    ↓
git diff
    ↓
Stage intended files
    ↓
git diff --cached
    ↓
Commit
```

If the repository has project-specific Git instructions, follow them.

---

# 18. Push Safety

Do not automatically push to a remote unless explicitly requested or the established workflow clearly authorizes it.

Before pushing, verify:

- Correct branch.
- Correct remote.
- Correct commits.
- No secrets.
- Tests pass.
- Working tree is understood.

Never force-push unless explicitly authorized.

Be especially cautious with:

```bash
git push --force
git push --force-with-lease
```

---

# 19. Git History Quality

The purpose of commit conventions is to make project history understandable.

A useful history should allow someone to understand:

```text
What changed?
Why did it change?
Which feature/fix did it belong to?
```

Good commit history also makes debugging, reverting and release management easier.

---

# 20. Completion Checklist

Before creating a commit:

```text
[ ] Requirement implemented
[ ] Tests/checks completed
[ ] git status reviewed
[ ] git diff reviewed
[ ] Unrelated changes excluded
[ ] Secrets excluded
[ ] Correct files staged
[ ] git diff --cached reviewed
[ ] Conventional Commit format used
[ ] Commit describes actual change
[ ] No unnecessary files included
```

The goal is a clean, meaningful and reviewable history—not simply a successful `git commit`.
