# Documentation Map

Use this document to find the right ChoreStrike documentation quickly.

## Using ChoreStrike

- [`user-guide.md`](user-guide.md) — for households: roles, first start, Today, planning the week, optional features, privacy and troubleshooting
- [`screenshots/`](screenshots/) — README and user-guide images, reproduced by `npm run docs:screenshots` ([how](engineering/development.md#recapturing-the-documentation-screenshots))
- [`brand/`](brand/) — brand mark and mascot sources ([rules](standards/guidelines/design.md#4-brand-assets))

## Start Here

- [`../AGENTS.md`](../AGENTS.md) — required bootstrap for AI agents and coding assistants
- [`engineering/development.md`](engineering/development.md) — local setup, commands, and contributor workflow
- [`engineering/architecture.md`](engineering/architecture.md) — system boundaries, layers, and responsibilities
- [`engineering/testing.md`](engineering/testing.md) — active suites, release-gate coverage, and test strategy
- [`engineering/deployment.md`](engineering/deployment.md) - deployment prerequisites, recovery and explicit retained-baseline adoption; adapt generic commands to the actual server/AIO setup
- [`api/README.md`](api/README.md) and [`api/`](api/) — API contracts and feature-specific API notes

## Community & Meta

Hosted here (this directory) so GitHub auto-detects them; linked from the root `README.md`:

- [`CONTRIBUTING.md`](CONTRIBUTING.md) — contribution guide
- [`CODE_OF_CONDUCT.md`](CODE_OF_CONDUCT.md) — contributor covenant
- [`SECURITY.md`](SECURITY.md) — vulnerability reporting policy
- [`THIRD_PARTY.md`](THIRD_PARTY.md) — vendored third-party libraries and licences

## Standards & Guidelines

- [`standards/README.md`](standards/README.md) — engineering standards index
- [`standards/ai/rules/project-rules.md`](standards/ai/rules/project-rules.md) — canonical rule set
- [`standards/ai/skills/`](standards/ai/skills/) — load-on-demand AI skills
- [`standards/guidelines/`](standards/guidelines/README.md) — coding conventions, testing, security, i18n, logging, design, external-asset licensing, AI guidance, agent spawning

## Workflow, Review & Plans

- [Current-stable test baseline and data preservation](plans/done/cs-plan-082-current-stable-test-baseline-and-data-preservation.md) - delivered (CS-PLAN-082, final Full `PASS-WITH-FIXES` 2026-10-06): NC35/PHP8.4/PostgreSQL18.6 canonical and CI baseline, named NC34 AIO row, complete provider and populated preservation/recovery proofs, coherent canonical persistence and renewed final browser pair. TECH-RUNTIME-001 archived; no deployment/adoption.
- [Pre-WP9 hardening and retained-data readiness](plans/done/cs-plan-081-pre-wp9-hardening-and-retained-data-readiness.md) - delivered preparation (CS-PLAN-081, final Full `PASS-WITH-FIXES` 2026-10-05): bounded hardening and a future retained-data boundary/recovery contract; H6-05 evidence-bound disposition accepted, H7/H-T11 explicitly user-rescoped, not passed. WP9 matrix/browser-pair/human evidence, deployment and baseline adoption remain subsequent work; later reporting contact (BUG-SEC-001) and possible GitHub move (TECH-REPO-001) stay in the [backlog](backlog/backlog.md).
- [`backlog/ACTIVE_TASKS.md`](backlog/ACTIVE_TASKS.md) — live task coordination
- [`backlog/README.md`](backlog/README.md) — backlog structure and update workflow
- [`plans/`](plans/README.md) — implementation plans (`new/`, `active/`, `onhold/`, `done/`); temporary working docs — durable outcomes are integrated into `concepts/`, `adr/`, `engineering/`, `api/`, `standards/`
- [`engineering/review-playbook.md`](engineering/review-playbook.md) — reusable review workflow and checklist

## Testing, Release & Operations

- [`engineering/deployment.md`](engineering/deployment.md) — installation, deployment, and rollback guide
- [`testing/release-test-plan.md`](testing/release-test-plan.md) — authoritative manual release test plan + per-release sign-off record (release gate)
- [`testing/install-preparation-2026-10-08.md`](testing/install-preparation-2026-10-08.md) - scoped asset/dependency candidate identity, audit disposition and separate NC34/NC35 evidence; not production or retained-baseline approval
- [`release/release-strategy.md`](release/release-strategy.md) — release and versioning strategy
- [`release/roadmap.md`](release/roadmap.md) — project roadmap
- [`operations/realtime-updates.md`](operations/realtime-updates.md) — realtime update mechanism notes

## Product and Concept Context

- [WP9 cross-database verification and family evidence](plans/done/cs-plan-080-wp9-cross-db-and-family-evidence.md) - closed 2026-12-22 (final Standard B `PASS-WITH-FIXES`), the last plan of the CS-PLAN-070 program: NC31 isolated provider matrix and consecutive browser gates passed 2026-10-05; CS-PLAN-082 NC35 primary backend/browser qualification is complete and the canonical test baseline was promoted 2026-10-06; `0.8.0-alpha.1` was deployed and adopted as the first retained baseline 2026-10-17; `0.8.0-alpha.2` (2026-10-19), `0.8.0-alpha.3` (2026-10-29) and `0.8.0-alpha.4` (2026-11-05) followed as app updates without a migration, and the family trial ran on them until its close on 2026-11-09; `0.8.0-alpha.5` (2026-11-24, the simplified core) followed with the first five migration steps on the baseline and `0.8.0-alpha.6` (2026-12-19) with three more. The real-device run passed except the screen reader check, and comprehension and everyday use closed on the operator's summary.

- [`concepts/product-vision.md`](concepts/product-vision.md) — product intent and positioning
- [Family rhythm and reward clarification](plans/done/cs-plan-070-family-rhythm-and-reward-clarification.md) - closed 2026-10-18 (final Standard B `PASS-WITH-FIXES`); WP0-WP8 delivered; the family evidence closed with CS-PLAN-080 on 2026-12-22. [WP1 occurrence timeline](plans/done/cs-plan-072-wp1-occurrence-timeline.md) and [WP2 agreements/capacity/pauses](plans/done/cs-plan-073-wp2-agreements-capacity-pauses.md) supply the foundation; later packages are listed below.
- [WP3 work accounting and replay](plans/done/cs-plan-074-wp3-work-accounting-and-replay.md) - **delivered** (final Standard B re-review `PASS-WITH-FIXES` 2026-09-27, plan in `done/`; ADR-014, CR-SVC-63 closed): actual shares, exact minor-unit Coins, targeted correction, room journal/replay and minimal client cutover.
- [WP4 rhythm, goals and ranking](plans/done/cs-plan-075-wp4-rhythm-goals-and-ranking.md) - **delivered** (final Standard B `PASS-WITH-FIXES` 2026-09-29, plan in `done/`; ADR-015): rhythm/goal read contract, consent-filtered ranking, single-series retained recognition and retired-mechanic removal. Review record: [CODE_REVIEW_2026-09-29.md](backlog/archive/CODE_REVIEW_2026-09-29.md).
- [WP5 preferences and digest delivery](plans/done/cs-plan-076-wp5-preferences-and-digest-delivery.md) - **delivered** (final Standard B `PASS-WITH-FIXES` 2026-09-30): self-only preferences, DST-aware quiet schedule, transactional organizational queue and one bounded daily digest; pressure notifications retired (ADR-016). Durable docs: [`engineering/notifications.md`](engineering/notifications.md), [`api/notifications.md`](api/notifications.md), [`concepts/notifications.md`](concepts/notifications.md). [Review record](backlog/archive/CODE_REVIEW_2026-09-30.md).
- [WP6 calm core UI](plans/done/cs-plan-077-wp6-calm-core-ui.md) - **delivered** (final Standard B `PASS-WITH-FIXES` 2026-10-01): all-age My Day landing, preference-gated calm feedback, full notification/optional-area preferences, pause UI, occurrence agreement entry points, shared-device store reset and no-Coin UI closure (T9/T10 presentation). Durable docs: [`concepts/calm-core-ux.md`](concepts/calm-core-ux.md). [Review record](backlog/archive/CODE_REVIEW_2026-10-01.md).
- [WP7 catalog and request backend](plans/done/cs-plan-078-wp7-catalog-and-request-backend.md) - **delivered** (final Standard B `PASS-WITH-FIXES` 2026-10-01): optional catalog, exact reservations/settlements/refunds, current-role request lifecycle, private reads, departure/rejoin/erasure and transactional digest integration (ADR-017); UI stays WP8, final evidence WP9.
- [WP8 reward UI and onboarding](plans/done/cs-plan-079-wp8-reward-ui-and-onboarding.md) - **delivered** (final Standard B `PASS-WITH-FIXES` 2026-10-02): catalog/admin and persistent request surfaces behind two independent gates, exact decimal prices, current-role C4 attestations, uncertain-command same-key replay, conflict-safe drafts, shared-device reset and essential onboarding/help (T11 `family-rewards.spec.ts`); FEAT-UX-026 closed, final evidence stays WP9. [Review record](backlog/archive/CODE_REVIEW_2026-10-02.md).
- [`concepts/notifications.md`](concepts/notifications.md) — notification product intent (one opt-in daily summary, quiet by default)
- [`concepts/design.md`](concepts/design.md) — foundational concept & UX design document
- [`concepts/ui-use-cases.md`](concepts/ui-use-cases.md) — use-case/workflow inventory of required GUI elements & actions (with endpoint + status mapping)
- [`concepts/gamification-and-rewards.md`](concepts/gamification-and-rewards.md) — reward model and motivation design
- [`concepts/energy-and-balancing.md`](concepts/energy-and-balancing.md) — balancing principles and energy model
- [`concepts/task-model-and-sync.md`](concepts/task-model-and-sync.md) — task data model and synchronization ideas
- [`concepts/simplified-core.md`](concepts/simplified-core.md) — target picture after the family trial, confirmed 2026-11-10: derived due windows, trust-based rights, a live scheduler suggestion (CONCEPT-002; shipped with `0.8.0-alpha.5`, extended with `0.8.0-alpha.6`)
- [`concepts/house-setup-and-templates.md`](concepts/house-setup-and-templates.md) — first-run setup wizard & room-type cleaning template catalog (CS-PLAN-027), topics and the level switch of the picker (CS-PLAN-092)
- [`concepts/household-statistics.md`](concepts/household-statistics.md) — which tasks get done regularly: the definitions of the first evaluations (FEAT-UX-058, CS-PLAN-092)
- [`concepts/i18n-and-content-policy.md`](concepts/i18n-and-content-policy.md) — wording and content policy context
- [`adr/README.md`](adr/README.md) — architecture decision records index

## Rule of Thumb

Read only the documents relevant to your current task. `AGENTS.md` is the only mandatory bootstrap document.
