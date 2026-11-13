# Decision & Planning Notes

This repository has no `docs/discussions/`, `docs/decisions/`, or `docs/plans/` tree, and no `ADR`/`DISC` numbering convention exists.

## Rules

1. Do not create those directories, numbered discussions, ADRs, or plan files unless the user explicitly asks for them.
2. For non-trivial changes, state the approach and trade-offs in the session before editing, then record the final rationale in the commit body.
3. Durable repository-wide conventions belong in `AGENTS.md`; do not scatter new instruction files.
4. Planning/discussion agents must not reference nonexistent paths or invent a documentation lifecycle for this repo.
5. If a change alters the architecture described in `AGENTS.md`, update `AGENTS.md` in the same change.
