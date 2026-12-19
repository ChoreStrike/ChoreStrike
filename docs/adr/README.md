# Architecture Decision Records (ADR)

This directory contains Architecture Decision Records for ChoreStrike.

## What is an ADR?

An Architecture Decision Record (ADR) captures an important architectural decision made along with its context and consequences.

## Format

Each ADR should follow this structure:

```markdown
# ADR-XXX: Title

**Status**: [Proposed | Accepted | Deprecated | Superseded]  
**Date**: YYYY-MM-DD  
**Deciders**: [Names or roles]

## Context

What is the issue we're seeing that is motivating this decision or change?

## Decision

What is the change that we're proposing and/or doing?

## Consequences

What becomes easier or more difficult to do because of this change?

### Positive
- Benefit 1
- Benefit 2

### Negative
- Drawback 1
- Drawback 2

### Neutral
- Other consideration 1

## Alternatives Considered

What other options were considered and why were they rejected?

## References

- Link to related discussions
- Link to relevant documentation
```

## Naming Convention

Files should be named: `ADR-XXX-short-title.md`

Example: `ADR-001-use-vue3-for-frontend.md`

## Current ADRs

1. [ADR-001: Use Vue 3 Composition API](ADR-001-vue3-composition-api.md) - **Accepted** (2026-02-24)
2. [ADR-002: Pinia for State Management](ADR-002-pinia-state-management.md) - **Accepted** (2026-02-24)
3. [ADR-003: Task Scope System (Beyond Rooms)](ADR-003-task-scope-system.md) - **Accepted, annotated 2026-09** (2026-02-24; the five-value scope model never shipped — the current model is the `room`/`floor`/`house` hierarchy per the in-file annotation and ADR-008)
4. [ADR-004: Multi-User Gamification Architecture](ADR-004-multi-user-gamification.md) - **Accepted** (2026-02-24; currency model superseded by the Coins model — see in-file note)
5. [ADR-005: Smart Scheduling](ADR-005-smart-scheduling.md) - **Superseded** (cluster deleted in CS-PLAN-025)
6. [ADR-006: Service-Layer Authorization (Defense in Depth)](ADR-006-service-layer-authorization.md) - **Accepted** (2026-08-12)
7. [ADR-007: Concurrency-Safe Task Completion](ADR-007-concurrency-safe-task-completion.md) - **Accepted** (2026-08-12)
8. [ADR-008: Room-Type Template Materialization (No Floor/House Scope Columns)](ADR-008-room-type-template-materialization.md) - **Accepted** (2026-08-13)
9. [ADR-009: Per-House Timezone for Calendar-Day Semantics](ADR-009-per-house-timezone.md) - **Accepted** (2026-08-30; amended by ADR-021: a zone edit moves the open windows — see in-file note)
10. [ADR-010: Invite-Only House Membership and the Unified Task-Visibility Matrix](ADR-010-invite-only-membership-visibility-matrix.md) - **Accepted** (2026-09-03)
11. [ADR-011: Transactional Completion and Full Undo (Effect Record)](ADR-011-transactional-completion-and-undo.md) - **Accepted** (2026-09-06; completion target amended by ADR-021 — see in-file note)
12. [ADR-012: Actionable Household Scheduling — Preview/Apply Aggregate](ADR-012-actionable-household-scheduling.md) - **Superseded** by ADR-022 (2026-11-16)
13. [ADR-013: Occurrence Agreements and Corrections (Durable Recurrence Timeline)](ADR-013-occurrence-agreements-and-corrections.md) - **Superseded** by ADR-021 (2026-11-16; its pause part was amended by ADR-020)
14. [ADR-014: Work Accounting, Ledger and Replay (Minor Units)](ADR-014-work-accounting-ledger-and-replay.md) - **Accepted** (2026-09-27; supersedes ADR-004's currency model — coins become exact minor units on an immutable ledger, corrections close via exact wallet-union deltas; amended by ADR-021 and ADR-024 — see in-file notes)
15. [ADR-015: Consent-Filtered Household Ranking](ADR-015-ranking-consent-and-privacy.md) - **Accepted** (2026-09-27; opt-in per membership, next-Monday activation generations, exact-rational on-time ratios over public agreed occurrences, server-side filter; amended by ADR-021: cycles instead of agreed occurrences, and on 2026-12-18: periods of 1, 4 or 12 weeks, each member counted from the house-local Monday their consent applied)
16. [ADR-016: Opt-in Daily Digest as the Only Notification Path](ADR-016-opt-in-digest-notifications.md) - **Accepted** (2026-09-29; one `digest` subject, slot-identity daily budget, at-most-once claim, quiet hours gate only, self-only versioned preferences, supersedes the per-event bell model; amended by ADR-021 and ADR-022)
17. [ADR-017: Family Reward Catalog and Requested Redemption (C4)](ADR-017-family-catalog-and-redemption.md) - **Accepted** (2026-10-01; owner-gated catalog with frozen terms, reserve/approve/settle/refund lifecycle with exactly-once money effects, wallet-id identity provenance, derived orthogonal funding hold)
18. [ADR-018: Repository Hosting and Contributor Identity](ADR-018-repository-hosting-and-contributor-identity.md) - **Accepted** (2026-10-16; GitHub organization `ChoreStrike` on `master`, one identity across the rewritten history from the global git config, no identity literals in tracked files, provenance wording allowed, retired orphan root, pre-migration SHAs resolved through a tracked commit map, Docker-free CI automatic and heavy gates manual)
19. [ADR-019: Arcade Unlocks from Completion History](ADR-019-arcade-unlocks-from-completion-history.md) - **Accepted** (2026-10-17, amended 2026-11-14; amends CS-PLAN-070 D7d — games unlock from the count of valid selected work shares, derived and never stored, server-enforced `MINIGAME_LOCKED`, owner-only `arcade_gate_enabled` app-config switch, no Coin/wallet/ranking coupling; the amendment adds owner thresholds from 0 to 500 per game and an owner reset of one member from a start point, with highscores kept)
20. [ADR-020: Absences Without Requests](ADR-020-absences-without-requests.md) - **Accepted** (2026-11-10; amends the pause part of ADR-013 — every role acknowledged directly, deletion as a `cancelled` revision that governs from the next local day, one reading for every cancelled revision, only absences that have not ended can be deleted, no reason asked or shown)
21. [ADR-021: Derived Due Windows](ADR-021-derived-due-windows.md) - **Accepted** (2026-11-16; supersedes ADR-013 except its pause part — one current window per task derived on read, cycle keys, closed cycles in `chorestrike_cycles`, early completion except on the same day, postpone, sleeping and bonus tasks, recording for others, date corrections, coin factors and bonus periods, cutover at `cycles_from`; presentation amended by ADR-023)
22. [ADR-022: Live Suggestion](ADR-022-live-suggestion.md) - **Accepted** (2026-11-16; supersedes ADR-012 — a 14-day placement computed on read with preferred days and a daily snapshot for today, capacity shows overload and never refuses; day rule amended by ADR-023)
23. [ADR-023: The Due Day Is the Target](ADR-023-due-day-as-the-target.md) - **Accepted** (2026-12-08; amends ADR-021 and ADR-022 — the window's centre is shown as the due day and the flex days after it as a buffer, the suggestion fills the days up to the due day first and puts overload on it, the classification stays)
24. [ADR-024: Derived Cleanliness](ADR-024-derived-cleanliness.md) - **Accepted** (2026-12-08; supersedes ADR-014's journal as the source of the displayed cleanliness — 100 % on the day a task is done, 50 % on its next due day, 0 % on the one after, public recurring tasks only, priority-weighted rooms, clean from 50 %, the house reset retired, the journal kept; history amended by ADR-025)
25. [ADR-025: Cleanliness History](ADR-025-cleanliness-history.md) - **Accepted** (2026-12-17; amends ADR-024 — one stored value per room and house-local day, written by the timeline pass while the day runs and never changed afterwards, no backfill, gaps stay, read for the chart of the last 4 or 12 weeks with today as the live value)

---

**Note**: ADRs are immutable once accepted. If a decision changes, create a new ADR that supersedes the old one.
