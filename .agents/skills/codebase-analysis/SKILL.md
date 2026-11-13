---
name: codebase-analysis
description: >
  Provides a systematic methodology for investigating, understanding,
  tracing, and documenting an existing software codebase. Use when a task
  requires more than inspecting an isolated file and requires understanding
  relationships, architecture, data flow, business logic, dependencies,
  or implementation behaviour.
---

# Codebase Analysis Skill

## Purpose

This skill defines how to investigate an existing codebase before making
technical conclusions.

The objective is to produce evidence-based understanding rather than
guessing from isolated files.

Investigations are reported in the session. This repo has no `docs/reports/` knowledge base; do not create one unless the user asks.

---

# 1. When to Use This Skill

Use this skill when the task requires understanding how multiple parts of
the codebase work together.

Typical triggers include:

- investigate
- inspect
- understand
- explain how
- explain why
- trace
- analyse
- analyze
- find where
- determine why
- diagnose
- architecture
- relationship
- data flow
- request flow
- business logic
- dependency behaviour
- "where does this come from?"
- "what happens when?"
- "why is this implemented this way?"

Do NOT perform a full investigation for simple questions that can be
answered reliably from the provided code alone.

---

# 2. Core Principle

## Understand before concluding.

Never make an architectural or behavioural conclusion based solely on the
first file encountered.

Follow the relevant chain through the codebase.

For example:

```
Model
  ↓
Migration
  ↓
Relationship
  ↓
Controller
  ↓
Eloquent query / ElectionTrait
  ↓
Query
  ↓
Frontend
  ↓
User-visible behaviour
```

Only inspect components relevant to the investigation.

---

# 3. Investigation Process

Follow these stages.

## Stage 1 — Understand the Question

Determine:

1. What exactly is being asked?
2. What component is involved?
3. What behaviour needs to be understood?
4. What surrounding components could affect the answer?
5. Is this likely covered by an existing report?

Do not start editing code during this stage.

---

## Stage 2 — Check for Prior Context

This repo has no stored reports. Check `AGENTS.md`, recent commits, and the session context for prior conclusions instead of searching `docs/reports/`.

If prior findings exist, verify them against the current code rather than trusting them blindly.

---

## Stage 3 — Establish the Codebase Context

Identify the relevant:

- models
- migrations
- database tables
- relationships
- controllers
- Form Requests
- `ElectionTrait` / support traits
- middleware
- routes
- Vue pages/components
- `resources/js/types.ts`
- tests
- configuration (`config/`, `.env.example`)
- configuration
- third-party packages

Do not inspect everything indiscriminately.

Follow evidence.

---

## Stage 4 — Trace the Behaviour

Trace the relevant execution or data path.

For a database question, investigate:

```
migration
    ↓
model
    ↓
relationship
    ↓
query
    ↓
consuming code
```

For an HTTP request:

```
Route
  ↓
Middleware
  ↓
Controller
  ↓
Request validation
  ↓
Controller
  ↓
Model / Query
  ↓
Resource / Response
  ↓
Vue / Inertia
```

For a business process:

```
Trigger
  ↓
Business rule
  ↓
Calculation
  ↓
Persistence
  ↓
Side effects
  ↓
UI / notification
```

---

# 4. Evidence Rules

Every significant conclusion must be supported by codebase evidence.

Prefer references such as:

```
app/Models/Election.php
database/migrations/...
app/Support/ElectionTrait.php
resources/js/Pages/...
```

Distinguish clearly between:

### Confirmed

Directly demonstrated by the current codebase.

### Inferred

Strongly suggested by multiple pieces of evidence but not explicitly
implemented.

### Assumption

Required to explain the behaviour but not confirmed.

Never present an assumption as fact.

---

# 5. Relationship Analysis

When investigating Eloquent relationships, inspect both sides.

For example:

```
Allocation
    ↓
belongsToMany
    ↓
intake_staff_subject
    ↓
Intake
    ↓
hasMany
    ↓
StudentEnrollment
```

Inspect:

- relationship declarations
- foreign keys
- pivot tables
- pivot columns
- migrations
- indexes
- unique constraints
- model scopes
- casts
- query usage

Do not infer relationship semantics from the method name alone.

---

# 6. Database Analysis

When database structure is relevant, inspect migrations before drawing
conclusions.

Check:

- primary keys
- foreign keys
- nullable fields
- unique constraints
- indexes
- cascading behaviour
- pivot tables
- timestamps
- soft deletes

When useful, produce a simple relationship diagram in the report.

---

# 7. Frontend Analysis

For Laravel/Vue applications, do not assume backend behaviour is the
complete application behaviour.

When relevant, trace:

```
Controller
   ↓
Inertia props / API response
   ↓
Vue page
   ↓
composable
   ↓
component
   ↓
user interaction
```

Pay particular attention to:

- TypeScript interfaces
- form submission
- route generation
- Inertia forms
- emitted events
- watchers
- computed values
- API calls

---

# 8. Third-party Dependencies

When behaviour depends on a package:

1. Identify the package.
2. Check its configuration.
3. Inspect application usage.
4. Inspect installed version where necessary.
5. Do not assume behaviour from a different package version.

Examples:

- Laravel
- Inertia
- Vue
- Stancl Tenancy
- Sanctum
- Passport
- PrimeVue

---

# 9. Report Management

All substantial investigations must be documented in:

```
docs/reports/
```

Reports use this naming convention:

```
RPT_NNN-topic-vX.Y.md
```

Example:

```
RPT_001-authentication-v1.0.md
```

---

# 10. Report Identification

Use the lowest available sequential report number.

Before creating a report:

1. Read `docs/reports/README.md`.
2. Check existing report filenames.
3. Determine whether the subject already exists.

Never create duplicate reports for the same logical subject.

---

# 11. Report Versioning

Use semantic-style versions.

### v1.0

Initial investigation.

### v1.1

Additional findings, clarification, or small corrections.

### v1.2

Further investigation without changing the fundamental understanding.

### v2.0

Material change in understanding, architecture, behaviour, or conclusions.

Create a new major version when the previous report's core conclusions are
no longer sufficient or materially change.

Never overwrite a previous version.

---

# 12. Follow-up Classification

For every follow-up investigation, determine whether it is:

### Related

The question extends or clarifies an existing report.

Update the existing report with a new version.

### Adjacent

The question concerns a closely related subsystem but has an independent
purpose.

Create a new report and reference the related report.

### Unrelated

Create a new report.

---

# 13. Report Structure

Use this structure unless another structure is more appropriate:

```markdown
# <Title>

**Report ID:** RPT_NNN
**Version:** v1.0
**Status:** Active
**Date:** YYYY-MM-DD

## 1. Investigation Objective

## 2. Scope

## 3. Executive Summary

## 4. Relevant Architecture

## 5. Detailed Findings

## 6. Data Flow / Execution Flow

## 7. Important Components

## 8. Database Structure

## 9. Frontend Behaviour

## 10. Findings and Conclusions

## 11. Assumptions

## 12. Open Questions

## 13. Risks / Observations

## 14. Related Reports

## 15. Evidence

## 16. Revision History
```

Only include sections that are relevant.

---

# 14. Report Quality

A report should allow another developer to understand the investigation
without repeating the entire investigation.

Avoid:

- unsupported conclusions
- generic explanations
- copying large amounts of source code
- documenting irrelevant files
- speculative architecture
- pretending missing information is known

Prefer:

- concise explanations
- actual file paths
- relationships
- execution flows
- diagrams where useful
- concrete examples
- confirmed vs inferred distinctions

---

# 15. Report Index

Maintain:

```
docs/reports/README.md
```

Example:

```markdown
# Codebase Investigation Reports

| ID      | Subject                 | Version | Status | Updated    |
| ------- | ----------------------- | ------- | ------ | ---------- |
| RPT_001 | Authentication          | v1.2    | Active | 2026-09-05 |
| RPT_002 | Enrollment Architecture | v1.0    | Active | 2026-09-05 |
```

When a report is created or versioned, update the index.

---

# 16. Code Changes

This skill is primarily for understanding and documentation.

Do not modify application code unless the user explicitly asks for an
implementation change.

If a defect is discovered, document it as a finding and explain the
recommended correction.

---

# 17. Final Response

After completing an investigation:

1. State the conclusion.
2. Summarize the important findings.
3. State important uncertainties.
4. Identify the report created or updated.
5. Give the report path.

The report itself should contain the detailed investigation.
