# Code Review Record — 2026-12-03

## Standard B (closing) - CS-PLAN-091 Simplified Core Releases B and C

**Outcome:** `PASS-WITH-FIXES`. Closing review; the plan moves to `done/`.

### Scope and capture

- Tier: Standard B. The implementation had its final Full review on 2026-11-23 (four
  reviewers, `PASS-WITH-FIXES`), which is the Full review the plan's criteria ask for. Owning
  plan: `docs/plans/active/cs-plan-091-simplified-core-releases-b-and-c.md`, the only active
  plan for this branch.
- Base HEAD `737ee9469206a641b3f1457060fcc072ec7fe449` on branch `feat/simplified-core-bc`, in
  its pinned worktree, clean index and worktree. A clean tree proves nothing about completion,
  so the review covered the whole plan: manifest, tests, criteria, findings, decisions, owning
  backlog items, durable docs and the deployment record.
- Delta after the final Full review's commit `2fe6cc11`: `a66fedef` (qualification record),
  `09cbae85` (export record) and `737ee946` (deployment record), 15 files, nothing under
  `lib/`, `src/`, `appinfo/`, `templates/` or `l10n/`. `2fe6cc11` is on `master` and
  `origin/master`; `master` has not moved since.
- The private exchange was read for the requested deployment report only; no production access.

### Findings

| ID | Severity | Area | Issue | Resolution |
|---|---|---|---|---|
| RF-091-17 | minor | Documentation | The file manifest named none of the files the deployment record changed or created (applied-migration inventory, its spec and loader comment, deployment guide, plans index, concept, December archive) | Fixed: one manifest row for the deployment record and the closing review |
| TECH-TEST-016 | minor | Tests | In every SQLite run of proof P4, Nextcloud 35's schema check after `occ upgrade` names six ChoreStrike columns that differ in their comment and, since `Version1037`, `completed_tasks.coin_factors` by type; no other provider and not production; the proofs do not read the check | Routed to the backlog with the operator's approval; cause not established |

No architecture, authorization, input, logging or i18n finding in the delta: it changes
documentation, the applied-migration inventory and one Jest spec.

### Verification

- Manifest: 407 named paths checked against `HEAD` by script — new and modified files present,
  removed files gone, the rename `RoomTaskServiceDailyTest` → `TodayRowsTest` held. Eight paths
  the script resolved into the wrong directory exist where the manifest means them.
- Tests: every test file section 4 names is present. RF-091-01 to RF-091-17 resolved.
- Decisions D-091-01 to D-091-179 recorded; no question open.
- Routes: 93, none of the retired agreement, catch-up, restart, due-date, last-done, preview,
  apply or cleanliness routes left (comments only).
- ADRs: ADR-021 and ADR-022 accepted 2026-11-16; ADR-009 to ADR-016 and ADR-020 carry their
  notes.
- Migrations: the 31 applied steps are pinned in `tests/migrations/applied-migrations.json` and
  match `lib/Migration/` and the record tables of the deployment guide (Jest).
- Deployment: the operator's sanitized report was verified before its import (plan, deployment
  record). The installation, the snapshots, the queries, the smoke and the server log are
  operator-reported.
- Durable docs: ADR-021, ADR-022, the simplified-core and related concepts, the API
  reference, the architecture overview, the user guide and the deployment guide carry the
  delivered behaviour (D-091-177); the record round named the deployed version in the
  changelog, README, roadmap, documentation map and plans index.

### Questions and decisions

The operator approved routing the SQLite schema notice to the backlog (2026-12-03).
D-091-179 (BUG-UX-014 on the automated evidence) was recorded with the deployment record.

### Gates

Jest 186 suites / 2674 tests, `npm run lint`, `l10n:check-keys` (1306 keys), `backlog:check`,
`docs:encoding`, `agents:check`, `git diff --check`. The review changed documentation and
tracking only, so PHPUnit on the four rows (matrix `q91a`), proofs P2 to P4, the browser gates
`run-UdgEp5` and `run-AcpTQa` and package smoke `mwtptq3l` of the candidate stay the evidence
and were not rerun.

### Transition

`active/` to `done/`; fourteen owning backlog items archived (FEAT-UX-040, -041, -050, -051,
-052, -059, -068, -069, -070, BUG-UX-015, BUG-UX-017, BUG-SEC-003, TECH-DEV-002 and the umbrella
CONCEPT-002); FEAT-UX-043 keeps its catalog part; RELEASE-002 keeps its later stages with
CS-PLAN-080. The worktree stays while it holds the qualified run and the proof evidence and
serves the canonical stack. One scoped review commit; no merge, push or tag.
