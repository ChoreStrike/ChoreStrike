# CS-PLAN-080: WP9 Cross-Database Verification and Family Evidence

> **Status:** Done - final Standard B `PASS-WITH-FIXES` 2026-12-22 ([Review Outcome](#final-standard-b--2026-12-22--pass-with-fixes)), with G3 and the closure of CONCEPT-001 it had taken over from CS-PLAN-070 on 2026-10-18 ([Consolidation](#consolidation-of-cs-plan-070-2026-10-18)). The technical gates passed on 2026-10-05 and again for every deployed version. The human evidence is the operator's summary of 2026-12-22; the operator accepted the parts that were not checked one by one ([Human Evidence](#human-evidence-and-operator-decisions-2026-12-22)). Drafted 2026-10-02; Standard A `PASS` 2026-10-03
> **Effort:** M, 4-6 engineering days plus 14 calendar days of voluntary everyday use; revise after the portability inventory if repairs exceed this allowance
> **Priority:** P1
> **Depends on:** WP0-WP8 delivered; Standard A before implementation; separately authorized, available consenting family testers before human evidence
> **Related backlog items:** CONCEPT-001 (owned here since 2026-10-18) and TECH-TEST-005 (real-device run), both archived 2026-12-22
> **Parent:** [CS-PLAN-070](../done/cs-plan-070-family-rhythm-and-reward-clarification.md) (closed 2026-10-18), WP9 / T12 / G3 — G3 is owned here since the parent's closure
> **Delivered prerequisites:** [WP0](../done/cs-plan-071-wp0-write-identity-foundation.md), [WP1](../done/cs-plan-072-wp1-occurrence-timeline.md), [WP2](../done/cs-plan-073-wp2-agreements-capacity-pauses.md), [WP3](../done/cs-plan-074-wp3-work-accounting-and-replay.md), [WP4](../done/cs-plan-075-wp4-rhythm-goals-and-ranking.md), [WP5](../done/cs-plan-076-wp5-preferences-and-digest-delivery.md), [WP6](../done/cs-plan-077-wp6-calm-core-ui.md), [WP7](../done/cs-plan-078-wp7-catalog-and-request-backend.md), [WP8](../done/cs-plan-079-wp8-reward-ui-and-onboarding.md)
> **Execution sequencing update (2026-10-05):** user-requested [CS-PLAN-081](../done/cs-plan-081-pre-wp9-hardening-and-retained-data-readiness.md) is delivered (final Full `PASS-WITH-FIXES`, accepted H6-05 evidence-bound disposition; H7/H-T11 user-rescoped, not passed). Refresh this plan's runtime baseline/coverage mapping before technical execution. WP9 remains active and retains the DB matrix, consecutive browser pair and human evidence; no WP9 lifecycle move, implementation or adoption is claimed by preparation completion.

## 1. Problem Summary

**Target-runtime follow-up (2026-10-05):** the NC31 technical passes below remain
historical evidence for their exact runtime. The user subsequently supplied
Nextcloud 34.0.4.1 / PHP 8.4.25 / PostgreSQL 18.6 (AIO Stable 14.2.0) and requested
that the regular local test baseline follow current stable.
[CS-PLAN-082](../done/cs-plan-082-current-stable-test-baseline-and-data-preservation.md)
(delivered, final Full `PASS-WITH-FIXES` 2026-10-06)
owns that infrastructure/compatibility qualification and renewed target evidence.
Its implementation discovery now distinguishes upstream NC35.0.1 from
AIO14.2.0/NC34.0.4; Q-082-02 now selects NC35 primary plus the named NC34 AIO row.
Its final evidence records both runtime rows, full no-skips provider gates,
P1/P2/P3 preservation/recovery and canonical/CI promotion. The post-repair final
PostgreSQL browser pair `run-29nxkD` + `run-Wy1fPg` passes all three pools (288
executions per run, zero skips/failures/flakes). The pre-CS-PLAN-082 runs below
remain historical evidence, not rewritten to the new runtime.
It does not reroute WP9's human gate or adopt retained data. Do not use the prior
runtime's green checkboxes as target-server readiness; qualification must precede
the separate RELEASE-002 deployment/adoption decision. No runtime change is
authorized by drafting the follow-up.

**Sequencing note (2026-10-06, CS-PLAN-082 promotion slice):** CS-PLAN-082 promoted
the verified NC35.0.1/PHP8.4.25/PostgreSQL18.6 candidate into the canonical
default (`docker/compose.test.yml`, Dockerfile defaults and CI); the old
disposable NC31 canonical stack was retired after evidence capture, while the
`cs-wp9-20261005a-*` projects and this plan's recorded NC31 matrix/browser passes
below remain untouched historical evidence. `compose.test-matrix.yml` default DB
images now mirror the frozen inventory, so future WP9 reruns start from the new
baseline; the recorded runs below predate that change and stay valid for their
exact runtime. The renewed target-runtime browser pair runs as CS-PLAN-082's R4
gate; its result is recorded there and linked, not written over this plan's
historical passes.

The implementation packages have passed their individual final reviews. This
does not close the parent's cross-domain evidence gate. The latest WP8 record
contains a full MariaDB backend pass and one combined browser-gate pass, not a
SQLite/PostgreSQL installation matrix, two consecutive final-tree browser passes,
or the voluntary family evidence required by C5j.

Verified drafting baseline:

- `docker/compose.test.yml` uses MariaDB 10.6, fixed container names and port 8080.
- `docker/test-entrypoint.sh` uses MySQL-specific readiness probes and hardcodes
  `maintenance:install --database=mysql`. A compose DB substitution alone cannot
  produce a valid PostgreSQL or SQLite installation.
- `docker/Dockerfile.test` installs `pdo_mysql` and `pdo_pgsql`; verify actual
  SQLite driver availability rather than assuming it from a base image.
- `docker/compose.test-matrix.yml` does not exist. The isolated SQLite acquisition
  case in `HouseMutationConcurrencyTest.php` is not a full migration/service proof.
- Several real two-connection concurrency suites, including
  `RewardConcurrencyTest.php`, explicitly skip non-MySQL providers. Running them
  unchanged cannot satisfy a no-skips cross-DB gate.
- `npm run test:e2e:gate` already combines `chromium`, `chromium-serial-db` and
  `chromium-scheduling-owner`; the runner rejects missing scenarios, skips,
  failures, flaky/interrupted results and uses zero retries.
- Family acceptance rules exist in [UI use cases](../../concepts/ui-use-cases.md#family-acceptance-protocol).
  No family participation, consent or trial result is established by this draft.
- Parent RF-070 entries still include open or partially delivered findings.
  Child delivery is supporting evidence, not automatic whole-item closure.

This drafting round changes documentation only. It does not run runtime gates,
activate the child, contact testers, collect data, commit or close the parent.

## 2. Strategy

Verify the delivered contracts rather than inventing another product slice.
Inventory T0-T12 and parent RF-070-01..17 against actual delivered test paths;
repair only uncovered integration/portability defects with regression tests.
Keep three independent evidence tracks: supported databases, repeated browser
execution, and voluntary family comprehension/everyday use.

Main owns writes, synthesis and evidence integration; an independent reviewer
checks the final result. Internal read-only exploration/review may be delegated.
No visible Agent Manager sessions or independent worktrees are requested.

### Scope and Non-Goals

- In scope: fresh installations, schema/query portability, production-path
  serialization/rollback, cross-domain privacy/erasure, fixture consistency,
  T12 coverage, full gates, durable documentation and C5j evidence.
- No upgrades, old-data backfills, compatibility adapters or new rewards/rhythm rules.
- No CalDAV, local child profiles, Task Pass, cosmetics, general chore approval,
  additional games or completion of the wider FEAT-UX-023 guided-tour remainder.
- TECH-DIGEST-001 and other independent backlog owners are not silently absorbed.
  A defect that blocks this plan's required evidence remains plan-owned until
  resolved or explicitly user-rescoped; unrelated improvements remain outside.
- Technical completion may be recorded separately, but cannot mark WP9, G3 or
  CONCEPT-001 done while required human evidence is absent.

## 3. Backend / Frontend Changes

### 3.1 Isolated Database Matrix

Create `docker/compose.test-matrix.yml` as a self-contained companion to the
canonical compose, reusing its Dockerfile and shared provisioning logic. This
refines the parent's word "override": blindly merging the fixed names,
MySQL dependencies and ports would defeat isolation. Do not replace or reset
the ordinary MariaDB environment.

The companion defines `mysql`, `pgsql` and `sqlite` Compose profiles, each with
a distinct Nextcloud service (`nextcloud-mysql`, `nextcloud-pgsql`,
`nextcloud-sqlite`), matching DB service where required, project-scoped names,
networks and disposable data volumes. No fixed `container_name`, no shared
Nextcloud config/data, no host port unless needed for a documented HTTP check.
Use a unique `-p cs-wp9-<run-id>` project; remove only that owned project after
evidence capture. Never use an unqualified shared-environment `down -v`.

Extend the shared entrypoint with a validated DB selector (canonical default
`mysql`), matching readiness/auth checks and `occ maintenance:install` arguments.
SQLite uses its own on-disk Nextcloud DB, not `:memory:` or a toy PDO schema;
PostgreSQL installs through Nextcloud's supported `pgsql` path. No runtime
external services are introduced. Verify necessary PHP drivers and client tools;
change the test image only where missing. Invalid selectors, incomplete install,
failed app enablement, wrong provider or required seed failure must fail the
matrix gate, not be treated as a ready environment.

For every provider, use the actual app migration chain and `family` fixtures.
Assert installed provider, schema tables/columns/indexes through Nextcloud DB
abstractions, unique command/occurrence/wallet bindings and quiet defaults.
Do not hand-build feature tables or claim an existing-volume start proves a
fresh install. Record Nextcloud/PHP/database versions and image identity.

### 3.2 Portable Integration and Concurrency Proofs

Keep the full canonical MariaDB integration gate. Audit the integration suite
for driver-specific SQL, inserted-ID assumptions, cleanup order and MySQL-only
worker bootstrap/probes. Adapt existing tests where feasible; pin equivalent
production-path assertions when a DB genuinely needs different synchronization.

PostgreSQL races use real independent Nextcloud connections. SQLite races use
separate processes/connections to the same installed on-disk DB and assert
write serialization, not unsupported row locks. Use barriers with bounded waits;
delays must not be the ordering proof. Check both competing results and persisted
effects, including rollback. Removing a skip without exercising the worker is
not coverage. Do not introduce blanket non-MySQL exclusions or newly skipped tests.

Build an explicit provider/scenario coverage table before execution. If a
provider-specific test cannot run unchanged, name its equivalent scenario and
file before accepting any tailored suite. Required cross-domain assertions must
run with `--fail-on-skipped`; an unmapped exclusion blocks acceptance. Aim to
run the full integration suite on all three providers after portable repairs.

Root-cause repairs retain thin controllers, house-first locking, current
authorization under lock, exact integer accounting and Nextcloud queries.
No provider-specific production workaround is added merely to make a test pass.

### 3.3 Fixture and Browser-Gate Reconciliation

Map the parent's T0-T12 to the delivered suite; its 2026-09-18 N/M labels are
historical. Existing `family-rhythm.spec.ts`, `quiet-digest.spec.ts` and reward
specs are modifications only if missing assertions are found, not new files.
Review shared fixture reset boundaries, house clocks, auth identities and
optional-area defaults. Do not seed outcomes that bypass the contract being tested.

Add only missing T12 assertions to existing specs. Update required discovery
and pool ownership together. If discovery changes, regenerate
`tests/e2e/required-scenarios.json` with the existing runner and inspect every
removed/renamed scenario against its replacement; do not lower mandatory counts
to accept a red run.

### 3.4 Family Evidence and Durable Knowledge

Prepare the human protocol and sanitized evidence template in
`docs/testing/release-test-plan.md`, linking the existing C5j rules rather than
creating a competing protocol. Actual participation requires explicit user
authorization/coordination, voluntary adult participation and guardian consent
for the child. Plan activation alone does not authorize recruitment, telemetry,
recording or collection of personal information.

Record only consent-confirmed status and anonymous adult/child role results in
public evidence, never names, age, accounts, household details, medical reasons,
raw quotations or raw notes. Any necessary sensitive material stays in
gitignored `/private/`, subject to separately agreed collection/retention limits.
No automatic analytics or pressure/engagement scoring is added.

Integrate reusable matrix commands/limits into `docs/engineering/testing.md`
and the Docker/testing guidance; integrate manual protocol/results into the
release test plan. Verify ADR-013..017, API and concept docs agree with observed
contracts; repair durable drift where necessary. The child is a temporary
implementation/evidence record, not the only description of how verification works.

## 4. Tests

### 4.1 Required Coverage Matrix

| Gate | Required proof | Primary ownership / files |
|---|---|---|
| DB-01 / T0 | Fresh Nextcloud + full ChoreStrike schema on MariaDB, PostgreSQL and SQLite; exact fields/indexes, provider check, family seed/reset | Matrix compose/entrypoint; new `tests/integration/Db/SupportedDatabaseSchemaTest.php`; existing migration/bootstrap suites |
| DB-02 / T1-T3/T5/T8 | Anchored/interval occurrence selection, saved zones/windows, amendments/pauses, whole-day capacity, chronological rhythm, provisional weeks and consent/privacy | Existing occurrence/agreement/capacity/rhythm/ranking suites; audit and pin exact test identifiers before execution |
| DB-03 / T3/T4/T6 | Equal-share conservation, targeted undo preserving later work/spending, room replay/reset, request fixed terms/underfunding, reserve/settle/refund/departure/role races | Existing completion, room, wallet and reward integration/concurrency suites; provider-equivalent worker assertions |
| DB-04 / T0/T6/T7 | Tombstones and real account erasure across all WP0-WP8 tables, including departed actors, wishes, preferences, queued changes and same-UID non-rebinding | Existing erasure/departure and digest suites; no identifiers resurrected through receipts/history |
| DB-05 / T0/T4/T6/T7 | Competing first wallet/occurrence creation, completion vs correction/reset, fulfillment vs correction/cancel/role/departure, competing digest claims; injected failure after first wallet and room/request writes rolls everything back | Existing house mutation, completion, reward, pause/planner and digest race suites; real two-connection barriers |
| UI-01 / T12 | Owner/member/child My Day; task/date visible; fixed versus relative rhythm; free/paused/pending states; one catch-up card; agreed handover; recorded overload without extra offers | `core-household-journey.spec.ts`, `family-core-ux.spec.ts`, `family-rhythm.spec.ts`, `calm-core-ui.spec.ts` |
| UI-02 / T12 | Stale concurrent drafts/version 409, uncertain-command replay, safe older-completion correction preserving later effects; shared-device reset | `workflow-state-reconciliation.spec.ts`, `family-core-ux.spec.ts`, `family-rewards.spec.ts` |
| UI-03 / T7-T12 | Quiet opt-ins/opt-out, no free/paused task reminders; catalog permanently off core journey; existing requests accessible while browsing hidden; owner/child/adult actions and no foreign details | `quiet-digest.spec.ts`, `ranking-consent.spec.ts`, `family-reward-api.spec.ts`, `family-rewards.spec.ts` |
| UI-04 / T9/T11/T12 | Desktop/mobile layouts, keyboard-only core and request flows, focus/status/error clarity and reduced-motion override | Named UI specs with explicit viewport/keyboard assertions, not merely mobile screenshots |
| HUMAN-01 / C5j | At least one adult and one child understand and operate essential flows without operating help | Sanitized manual record in release test plan; not substitutable by UI automation |
| HUMAN-02 / C5j | Two weeks voluntary everyday use with anonymous pressure/organizing feedback and resolved comprehension/pressure findings | Dated 14-day observation record and final evaluation; missing testers keeps this open |

The DB rows are required on all three providers. A successful isolated SQLite
lock helper or MariaDB-only race is not equivalent to this production-path gate.
The T0-T12 audit must name any missing test and author it before claiming coverage.

### 4.2 Runtime Gate Procedure (After Activation)

1. Freeze the candidate code/fixtures/discovery and record revision plus any
   uncommitted diff identity. Build the production frontend and test image.
2. Validate companion profiles with `docker compose config`; create each owned
   project from empty volumes. Run backend unit and required integration tests
   via `exec -T`, with `--fail-on-skipped`, plus `composer cs:check`.
3. On the canonical MariaDB family environment, coordinate exclusive access;
   seed through the existing `occ chorestrike:test-data:seed --profile=family`
   path and disable AJAX cron via `occ background:cron`. Never overlap integration
   and browser runs on the same DB; use only declared, owned reset boundaries.
4. Run `npm run test:e2e:gate` twice consecutively. Both runs must independently
   discover and execute all three pools with zero retries/skips/failures/flakes.
   A subset rerun cannot erase a failed full gate. A failure or intervening
   runtime/fixture/discovery change restarts the required two-pass sequence.
5. Record run IDs, candidate identity, commands, versions, scope, totals, exit
   statuses and limitations in a sanitized public evidence summary. Raw browser
   reports/traces stay in gitignored `build/e2e-gate/<run-id>/`, never Git/public
   evidence; necessary sensitive human notes stay only in `/private/`.

Proposed matrix command interface (not runnable in this drafting round):

```powershell
docker compose -p cs-wp9-<run-id> -f docker/compose.test-matrix.yml --profile pgsql up -d --build
docker compose -p cs-wp9-<run-id> -f docker/compose.test-matrix.yml exec -T nextcloud-pgsql vendor/bin/phpunit --configuration phpunit.integration.xml --fail-on-skipped
docker compose -p cs-wp9-<run-id> -f docker/compose.test-matrix.yml down -v
```

Replace the placeholders with the owned run identity; repeat with `mysql` /
`nextcloud-mysql` and `sqlite` / `nextcloud-sqlite`. Final validated readiness,
unit, schema and cleanup commands belong in permanent testing documentation.
Use the canonical MariaDB command path unchanged for its ordinary build gate.

Additional gates: `npm test -- --runInBand`, `npm run lint`, `npm run stylelint`,
`npm run test:noise`, `npm run build`, `npm run l10n:check-keys`,
`node scripts/run-e2e-gate.js --self-test`, `npm run docs:encoding`,
`npm run backlog:check` and `git diff --check`. Do not run repository-wide
write-mode formatters over unrelated dirty sources. Add regression tests for
every defect fixed; update l10n together if any user-facing wording changes.

### 4.3 Human Protocol and Evaluation

After technical readiness and separately authorized consent coordination, give
each participant neutral scenario prompts. Guided means presenting the scenario,
not operating the UI or telling them where to click. Record unaided success,
uncertainty, requested assistance or inability honestly.

- Both find their next agreed chore and explain its planned date/window.
- Both explain confirmed/pending rhythm, the weekly milestone and a neutral
  free/paused day without treating neutrality as a penalty or fake success.
- Both disable reminders and optional areas themselves; basic planning remains usable.
- Use synthetic cases for pause, catch-up, owner-recorded agreed handover and
  child request/owner approval/adult fulfillment, including cancellation and
  hidden-catalog request access. Explain effort-only Coins and locked prices.
- Never provoke real missed chores, illness, overload, spending or unwanted
  notifications to obtain evidence. Keep real everyday use voluntary for 14 days;
  withdrawal is permitted and must not be converted into fabricated success.
- At the end, record anonymous feedback on pressure and organizing effort,
  optional-feature choices and comprehension. No activity target or minimum
  number of chores is imposed. Neutral days are valid observed days.

Comprehension failures or pressure problems become plan-owned findings. Resolve
the cause and repeat affected comprehension checks; material behavior changes
require reassessing which observation evidence still represents the final build
and renewing affected technical gates. Missing consent/testers, withdrawal that
leaves the minimum evidence unmet, or an incomplete 14-day period blocks G3.

## 5. File Manifest

Drafting changes: this new child; parent next-child/WP9 links; CONCEPT-001 linkage;
documentation map; live registry. No runtime, schema, tests or l10n changes now.

Implementation manifest below applies only after activation. `M` entries are
bounded by missing coverage/defects, not permission for broad refactoring.

| Kind | Paths | Purpose |
|---|---|---|
| N | `docker/compose.test-matrix.yml` | Isolated supported-provider environments |
| M | `docker/test-entrypoint.sh`, `docker/Dockerfile.test` | DB-selectable real installation/readiness and verified drivers |
| N | `tests/integration/Db/SupportedDatabaseSchemaTest.php` | Real migrated-schema/provider/default/index assertions |
| M | `tests/integration/IntegrationTestCase.php`, existing provider-specific tests/worker bootstraps under `tests/integration/` | Portable fixtures, cleanup and equivalent production-path races; exact touched files pinned by the initial audit |
| N | `tests/integration/Support/{QueryBarrier,QueryBarrierTest}.php` | Bounded real-query/commit barriers, normal worker exit and negative controls |
| N | `tests/integration/Support/FixtureCleanupTest.php` | Full-table before/after isolation checks through real fixture and race-suite teardown |
| M | `tests/integration/FamilyIntegrationTest.php`, `tests/integration/Setup/{HouseSetupIntegrationTest,SetupApplyConcurrencyTest}.php` | Preserve ownership/discovery before cleanup; isolated setup controller routing |
| M | `lib/Service/TestDataService.php`, `lib/Command/TriggerJobs.php`, `tests/fixtures/FamilyTestData.php`, `tests/fixtures/TestDataFixtures.php` | Only verified fixture/clock/seed defects |
| M | `tests/e2e/fixtures/{auth-contexts,database-fixtures,occ-runner,test-house}.ts`, `tests/e2e/fixtures/house-clock.js` | Deterministic identities, reset boundaries and clocks |
| M | `tests/e2e/{core-household-journey,family-core-ux,workflow-state-reconciliation,family-rhythm,quiet-digest,calm-core-ui,ranking-consent,family-reward-api,family-rewards}.spec.ts` | Missing mapped T12/integrated assertions only |
| M | `tests/e2e/required-scenarios.json`, `playwright.config.ts`, `scripts/run-e2e-gate.js` | Required discovery, pool ownership and gate self-test coverage |
| M | `docs/engineering/testing.md`, `docs/testing/release-test-plan.md`, `docs/standards/guidelines/testing.md`, `docs/standards/ai/skills/docker-dev/SKILL.md` | Validated matrix commands, no-skips consistency, human evidence and limits |
| M | This child, CS-PLAN-070, `docs/backlog/{ACTIVE_TASKS,backlog}.md`, `docs/README.md` | Evidence, findings and honest lifecycle/owner status |
| Conditional M | Existing `lib/`, migration, `src/`, unit/integration tests, `l10n/`, concepts/API/ADR files owning an observed defect | Fix root cause with test and durable docs; enumerate exact paths in the finding before editing |
| Completion only | `docs/backlog/archive/YYYY-MM.md`, review record for the actual review date | Completed owner archive and final review evidence, only after all gates pass |

No archive/retirement is planned. No new production schema/table is needed unless
an evidenced defect requires correcting the existing fresh-install chain.

## 6. Implementation Order

1. Standard A reviews this draft, matrix isolation/coverage and family boundary;
   resolve any questions together before the normal `new/ -> active/` transition.
2. Inventory actual T0-T12 tests and RF-070-01..17; record a scenario/provider map,
   exact repair paths and renewed effort estimate if needed (0.5-1 day).
3. Implement isolated DB provisioning/schema checks and portable test workers;
   fix evidenced production defects with regressions; run all provider gates
   (1.5-2.5 days, initial image builds add wall-clock time).
4. Close T12 coverage/discovery gaps, integrate durable technical docs and run
   all quality gates plus two consecutive full browser passes (1-1.5 days).
5. Prepare the human record, then obtain separately authorized coordination and
   consent; run comprehension checks and 14 days voluntary use. If unavailable,
   retain an explicit human-evidence blocker; do not silently pause/move/complete.
6. Resolve findings, evaluate family results and final-build representativeness,
   reconcile remaining parent RF-070 items and durable docs (1-1.5 days).
   The parent RF-070 verdicts were recorded at its closure (2026-10-18).
7. Request final Standard B or Full review for this plan, which carries the
   consolidated parent G3. Only a passing review with all gates complete may move
   it to `done/` and archive CONCEPT-001; broader backlog remainders stay open.

The estimate excludes a major cross-DB redesign. Discovery of one requires an
explicit estimate/scope decision, not a weaker test gate or fictional deadline.

## 7. Risks & Mitigations

| Risk | Likelihood | Mitigation |
|---|---|---|
| Fixed compose names/ports reset another session's DB | High | Independent companion, unique project identity, isolated volumes/networks, owned cleanup only |
| Non-MySQL skips masquerade as portability | High | Provider/scenario map, real Nextcloud installation and worker connections, no unmapped exclusions, fail-on-skipped |
| SQLite toy lock test misses real aggregate failures | High | On-disk installed DB and service-level interleavings, final invariant/rollback assertions |
| Green runs test stale frontend or seeded outcomes | Medium | Build/candidate identity, seed audit, frozen discovery, exclusive DB use and declared reset boundaries |
| Family evidence coerces or identifies a child | High | Separate authorization and guardian consent, voluntary withdrawal, synthetic edge cases, public anonymity and private boundaries |
| Missing family testers silently closes parent | Medium | Distinct technical/human status; leave G3 open unless explicit user rescoping changes the contract |
| Parent historical findings are checked off by inference | High | Item-by-item delivered test/runtime evidence and whole-item final review; no blanket completion |
| Trial observes an obsolete build | Medium | Record build identity; reassess affected observation and rerun technical gates after material fixes |

## 8. Acceptance Criteria

- [x] Standard A passes; all exposed review questions/decisions are recorded.
- [x] T0-T12 and all remaining parent RF-070 items have exact evidence ownership;
  no still-required gap is hidden in another backlog item.
- [x] Fresh full schema/family fixtures and DB-01..05 proofs pass on MariaDB,
  PostgreSQL and SQLite through real Nextcloud connections, with no unmapped
  exclusions or new/unapproved skips; unrelated environments remain intact.
- [x] Required backend/Jest/lint/stylelint/noise/build/l10n/documentation gates pass.
- [x] UI-01..04 are mandatory in discovery and pass; desktop/mobile/keyboard and
  disabled optional-feature core usage are explicitly demonstrated.
- [x] Two consecutive complete three-pool browser gates pass on the same final
  runtime/fixture/discovery candidate, zero retries/skips/failures/flakes.
- [x] The operator's real-device checklist ([release-test-plan §14.1](../../testing/release-test-plan.md#141-real-device-checklist-cs-plan-084-operator):
  Android + iPhone, child and owner, light and dark) is recorded on the deployed
  version: D1 to D9 passed on both phones, D10 (screen reader) skipped and accepted
  by the operator (D-080-01, [record](#real-device-checklist-release-test-plan-141)).
  It ran on `0.8.0-alpha.7`, not before family use as first planned.
- [x] Adult/child comprehension: both use the app in everyday life without operating
  help. Operator summary accepted in place of the itemized scenarios (D-080-02).
- [x] Everyday use far beyond fourteen days, no pressure and no extra organizing effort
  reported. Operator summary accepted in place of a daily record (D-080-03).
- [x] Public evidence contains no identifying/sensitive human data or raw traces;
  artifact locations and final-build applicability are recorded honestly.
- [x] All plan-owned findings (RF-080-01 to RF-080-19) are resolved or explicitly
  user-rescoped; required deferred evidence still blocks completion. The parent's
  whole-item verdicts were recorded at its closure (2026-10-18).
- [x] Durable matrix/protocol/contract outcomes are integrated into permanent docs.
- [x] ~~Tags `v0.8.0-alpha.2` at `fcb65cf` and `v0.8.0-alpha.3` at `0142a38` with their GitHub
  pre-releases~~ - dropped by the operator (D-080-04): both versions are superseded. The
  first tag comes with a future release.
- [x] Final Standard B or Full review passes for complete WP9 and the consolidated
  parent G3; plans/tracking and CONCEPT-001 archive reflect actual completion
  (2026-12-22).

## 9. Review Findings (Plan-Owned)

- [x] **RF-080-14 major (operator feedback, 2026-10-11; closed 2026-10-17 by user decision):** member completion shows the generic failure toast; actual failed request status/code and installed candidate remain unconfirmed. Local investigation passed 35 focused backend cases without reproducing a role-only failure. Fixed a demonstrated dialog validation gap: missing actor identity or excluding the actor from a 100% split now blocks submission with an explanation, preserving correction-mode exemption and backend authorization. This is not proof of the reported incident's root cause. Further completion-path inspection flagged claim confirmation opening the participation dialog and occurrence replacement retaining the prior proposal; validate/fix those paths with dedicated regressions rather than infer incident causality. Obtain sanitized failed POST status/error code (or local STALE_TARGET/no POST) before declaring the production fault fixed. Update 2026-10-13 ([CS-PLAN-084](../done/cs-plan-084-family-trial-ux-baseline.md) round 1): the claim-confirmation path now completes directly with the reviewed sole-participant allocation (Jest + UI E2E regressions), and an agreed handover is no longer recorded as an overdue takeover; failure toasts with the API error code follow in CS-PLAN-084 WP-F. The production incident's cause remains unconfirmed. **Closure 2026-10-17:** not reproduced on the deployed `0.8.0-alpha.1` — the operator's production smoke completed tasks as a regular member on phone and desktop without a failure toast ([Deployment](#deployment-and-retained-baseline-adoption-080-alpha1-2026-10-17)). The root cause stays unconfirmed; the claim-confirmation repair is the closest demonstrated defect. Closed as not reproduced by user decision; a recurrence now names its API error code in the toast and is a new finding.
- [x] **RF-080-15 major (operator feedback, 2026-10-11; resolved 2026-12-22):** task management default/filters, assignment names, action clarity and My Day room links implemented with unit regressions and a desktop/mobile keyboard browser scenario. Optional member-name loading now has a non-blocking error/retry, and visible/accessibility completion labels agree. Focused family browser rerun passed all 11 executions including setup. Full gate `run-t4pJYd` exposed two old takeover tests assuming everyone-by-default (updated to click Everyone and expect the loaded display name), plus two fixture-seed connection closures before family-rhythm assertions. Full-gate requalification and production core-use retest remain open. Optional reward testing stays deferred, not passed. **Update 2026-10-17 (operator decision):** the full gate of the CS-PLAN-084 deployment candidate `0.8.0-alpha.1` counts as this item's full-gate requalification — see [Pre-Deployment Candidate](#pre-deployment-candidate-080-alpha1-2026-10-17); the production core-use retest (together with the real-device checklist) remains open until it runs on the deployed candidate. **Update 2026-10-17 (deployment):** the operator's production smoke on the deployed candidate covered core use on phone and desktop — cold login, My Day, dashboard, settings, the remaining views and member completion — reported as a whole, not itemized ([Deployment](#deployment-and-retained-baseline-adoption-080-alpha1-2026-10-17)). The formal real-device checklist (release-test-plan §14.1) remains open and closes this item. **Resolution 2026-12-22:** the checklist passed on Android and iPhone with `0.8.0-alpha.7`, except D10, which the operator accepted as skipped ([record](#real-device-checklist-release-test-plan-141)). The full gate ran again for every later version, last twice for `0.8.0-alpha.7`.
- [x] **RF-080-16 minor (architecture, interim review 2026-10-12; resolved 2026-10-14 by CS-PLAN-084 WP-D round 7):** `TaskManager.vue` grew to ~818 lines with the WP9 scope/person/floor/room filter surface (guidance ~300 lines/file). The review round extracted `matchesScopeFilter` and the duplicated TodayView assignee-label expressions, but the self-contained presentational filter bar (scope buttons, person/floor/room selects and their styles) remains inline. Extract it (e.g. `components/Tasks/TaskFilterBar.vue`) in the next WP9 UI round together with renewed focused browser evidence. Deferred to keep the review round's diff minimal; no behavior defect — `TodayView.vue`/`RoomDetail.vue` already exceed the guidance, so this is debt reduction, not a shipping blocker. Execution scheduled in [CS-PLAN-084](../done/cs-plan-084-family-trial-ux-baseline.md) WP-D (activated 2026-10-13); close here when delivered. Sequencing: family evidence collection follows CS-PLAN-084. **Resolution:** `components/Tasks/TaskFilterBar.vue` owns the scope buttons, the collapsible person/floor/room/status/priority/difficulty/visibility/search panel and their styles as a stateless v-model; `TaskManager.vue` 831 → 693 lines. Focused browser evidence: chromium 47/47 and serial 17/17 (CS-PLAN-084 Implementation Evidence round 7).

Standard A passed on 2026-10-03. Cross-DB provisioning and human evidence
remain required deliverables, not already resolved findings. Record new in-scope
findings here with severity, exact file/area, evidence and resolution; reconcile
parent RF-070 entries in the parent without creating duplicate backlog owners.

- [x] **RF-080-17 minor (parent final review 2026-10-18; user-rescoped from CS-PLAN-070 RF-070-09; resolved 2026-10-19 in the `0.8.0-alpha.2` candidate):** `lib/Db/CompletedTaskMapper.php` `findRecentByUserId` — the former combo-window read — has no production caller since the WP3 combo retirement; only its unit pin in `tests/unit/Db/Mapper/CompletedTaskMapperTest.php` calls it. Remove the method and that test case, and mark the matching bullet in `docs/adr/ADR-011-transactional-completion-and-undo.md` as retired. No behavior effect. Fix in the next code round with the Docker PHPUnit unit gate; it is not part of the human evidence. **Resolution:** method, unit pin and ADR-011 bullet (marked retired) removed on branch `fix/alpha2-trial-candidate`; Docker PHPUnit unit suite green (1461).

- [x] **RF-080-18 minor (CS-PLAN-091 WP-B1 interim Full review, 2026-11-18; routed from that review; resolved 2026-12-22):** the required all-provider matrix (T1 to T3, the provider repairs and T9) names suites that CS-PLAN-091 WP-B1 retired with the occurrence timeline, the agreements and the planner (`OccurrenceServiceTest`, `OccurrenceTimelineTest`, `AgreementServiceTest`, `PauseAgreementTest`, `PauseAgreementConcurrencyTest`, `SchedulePlanAggregateTest`, `SchedulePlanServiceTest`, `SchedulePlanConcurrencyTest`, `WorkShareMapperEnergyTest`, `SchedulePlanner.spec.js`). Their successors on that branch are `WindowServiceTest`, `CycleTimelineTest`, `CycleCutoverStepTest`, `RecognitionSourcesTest`, `PauseAbsenceTest` and `PauseConcurrencyTest`. Repoint the rows to the successors or rescope them once `feat/simplified-core-bc` reaches `master`; the evidence already recorded here stays as dated history. **Resolution:** the [successor map](#successor-suites-of-the-coverage-inventory-2026-12-22) names the present owner of every retired suite, also of three frontend specs this finding did not list.

- [x] **RF-080-01 major:** DB-selectable, isolated provisioning and fail-closed readiness implemented. Owned empty-volume MariaDB/PostgreSQL/SQLite installs in `cs-wp9-20261005b` reached healthy after required family seeds. `TestEnvironmentProvisioningTest` passes 18 cases (245 assertions), including selector/profile refusal and install/provider/app/HTTP/seed failure refusal; this is provisioning evidence, not DB-02..05 acceptance.
- [x] **RF-080-02 major:** all remaining 19 guards / 21 skipped cases in the seven worker files are ported. The original scenarios execute through independent installed Nextcloud connections, production mapper locks (SQLite first-write serialization), typed timestamps/Booleans and bounded query-attempt barriers with normal worker-exit checks. Two real-service pairs additionally hold before their actual outer commit to prevent sequential false positives; the focused independent recheck found no remaining issue in that delta. Final full integration: 593 tests on each provider, zero skips/errors/failures. This closes race portability, not RF-080-10 fixture isolation or whole WP9 acceptance.
- [x] **RF-080-03 major:** `AssigneeRepresentationTest`, `FamilyRhythmSchemaTest` and `SupportedDatabaseSchemaTest` pass on all three installed providers. Nextcloud schema abstractions verify all 30 migrated tables, applied versions, columns/defaults/indexes, provider/on-disk SQLite identity, repeated family seeding and wallet/quiet defaults. PostgreSQL Boolean metadata is accepted in its actual typed representation, not cast to a MySQL string.
- [x] **RF-080-04 major:** all six remaining browser proofs now join the earlier catch-up/handover and DE/EN evidence: neutral empty day; actual fixed/relative explanations and different successors after late work; fresh same-context logout/login with live prior undo and isolated wallet/preferences; opted-in free/paused reminder suppression with a working-member control; Tab/Enter/Space checklist and completion execution; reduced-motion suppression with a live opted-in animation control. Five new scenarios and the strengthened existing child-checklist scenario pass the complete affected specs (34 scenarios plus three setup tests) and full gate `run-7H4sub`. Discovery pins every identity without removing scenarios or lowering minimums. Independent focused checking identified two weak evidence setups, both fixed and rechecked; no remaining finding in that delta. This closes automated T12 gaps, never HUMAN-01/02 or whole WP9.
- [x] **RF-080-05 block (resolved 2026-12-22):** HUMAN-01/HUMAN-02: coordination, guardian consent and minimum adult/child voluntary participation confirmed on 2026-10-07; only anonymous results may enter the repository. Release test plan section 12.1 records the decision, start checklist and unfilled execution record. Actual candidate/environment, comprehension results and 14-day evidence remain unconfirmed. Leave WP9/G3/CONCEPT-001 open until actual evidence or explicit user rescoping; authorization alone is not a test pass or retained-baseline adoption. **Resolution 2026-12-22:** the operator reports everyday use by an adult and a child without operating help, without pressure or extra effort, and every problem reported; the operator accepts this summary in place of the itemized scenarios and the daily record (D-080-02, D-080-03).
- [x] **RF-080-19 minor (final Standard B, 2026-12-22):** passages in README, roadmap, documentation map, plans index, three concepts, testing and deployment guide still called the family evidence or this plan open. Corrected with the closure.
- [x] **RF-080-06 major:** `RoomTaskChecklistProgressMapper` now protects the speculative insert with a savepoint and re-locks the winner before flipping. The reproduced PostgreSQL SQLSTATE 25P02 is fixed; real two-process/outer commit/outer rollback regressions pass on all three providers. Unit cases preserve the original non-unique DB exception and unexpected non-DB exception without further SQL. The focused independent read-only check's test-gap finding was fixed in-round; no production finding remained in its inspected scope.
- [x] **RF-080-07 major:** `TaskMapper`, `DigestSlotMapper`, `CompletedTaskMapper` now use typed Boolean EXISTS comparisons, nullable timestamp checks and deterministic list-only activity ordering. All affected real-DB authorization, digest, activity and erasure tests pass on every provider; no predicate or visibility rule was weakened.
- [x] **RF-080-08 major:** the optional closed-week seed places the still-uncompleted/unpaused overdue example before the synthetic completed week on every weekday. `TestDataSeedTest` pins this separation. `CompletedTask::occurrenceDue` declares the schema's date type, and raw timeline/rhythm fixture queries use half-open day boundaries because Nextcloud 31 binds mutable dates as datetime parameters on SQLite. The 48-test seed/timeline/rhythm/digest subset passes on every provider; entity metadata is pinned by unit regression.
- [x] **RF-080-09 major:** Digest workers now bootstrap and capture their stale input before the parent acquires its lock; a bounded two-way go/attempt barrier starts their mutation while it is held. All six scenarios pass on SQLite as well as MariaDB/PostgreSQL, preserving competing results, stored effects and notification-outside-transaction assertions. No wait-duration increase or provider skip was used.
- [x] **RF-080-10 major:** base teardown now discovers owned service/worker-created descendants before deleting parents, then removes completion shares/revisions, all owned room journal events, checklist/timeline and wallet facts in dependency order. Premature cleanup in completion/family/setup suites is removed; new setup task definitions are explicitly registered, never inferred from a shared mount. Setup controller tests use an isolated house rather than purging the instance household. Nine `FixtureCleanupTest` cases execute real suite teardown and compare all 30 app tables, proving no orphan side rows, preservation of unrelated fixtures/shared definitions, and repeat/empty cleanup. All cases and the complete 602-test suite pass on every provider; focused independent read-only review found no issue in this delta.

- [x] **RF-080-11 major:** the existing owner agreement form now records a consent-confirmed, full-responsibility handover of one occurrence through the delivered participant-amendment API. `TaskListItem` forwards the already-loaded member list to the details form (previously omitted even for assignment chips). Component/store regressions and the mandatory mobile browser journey preserve the receipt, current authority/capacity checks and future defaults; DE/EN artifacts and actual Nextcloud rendering pass. No new backend command or domain rule was introduced.

- [x] **RF-080-12 major:** the existing batched occurrence-member read now adds nullable `proposal.obligatedUserIds`, separating concrete active obligations from future defaults and voluntary actual-work shares. Child eligibility and My Day use it without extra DB queries or changed visibility rules. Agreement success/409 refresh the loaded room receipt; a committed write remains successful when a refresh fails, with a visible warning. Independent checking exposed a successor-retargeting risk: changed occurrence identity now clears all drafts/consent with an explicit warning, while same-identity conflicts preserve them. Component/store/read regressions, a real-service child/helper case on all three providers and the browser's second same-view amendment cover the repair. Focused independent recheck has no remaining finding; API/use-case docs own the durable contract.

- [x] **RF-080-13 major:** full interim browser gate `run-KYwj6N` exposed premature task creation and six owner-scheduling readiness failures. The bounded `TaskManager.vue` initialization guard and loaded-content scheduling assertions retain their regression tests and unchanged timeouts; the discarded store-wide journal remains absent. Complete rerun `run-L6t9N6` passes all three pools with zero skips/failures/flakes, closing the previously incomplete `run-bCrhwS` handoff. The later full `run-7H4sub` also passes with the expanded T12 inventory. Earlier failed/incomplete attempts remain historical evidence, not qualifying passes.

## Implementation Evidence

### Human Evidence and Operator Decisions (2026-12-22)

The operator reported on 2026-12-22 that the real-device checklist is green, that the
household has used the app actively since `0.8.0-alpha.1` or `0.8.0-alpha.2` (from memory;
deployed on 2026-10-17 and 2026-10-19), and that every problem found was reported. Those
reports are the feedback rounds CS-PLAN-089 to CS-PLAN-092. Asked about the parts the
statement left open, the operator decided:

| ID | Question | Decision |
|---|---|---|
| D-080-01 | What does the green checklist cover? | D1 to D9 on Android and iPhone, on `0.8.0-alpha.7`. The screen reader check D10 was not done; it is recorded as skipped and does not block the closure |
| D-080-02 | Do an adult and a child manage without operating help (HUMAN-01)? | Yes, both in everyday use. Recorded as the operator's summary; the five scenarios of the protocol were not run one by one |
| D-080-03 | Pressure and organizing effort in everyday use (HUMAN-02)? | Neither was an issue. Recorded as the operator's summary; no daily record was kept |
| D-080-04 | Tags and GitHub pre-releases for `0.8.0-alpha.2` and `0.8.0-alpha.3` (Q-088-03, D-088-27)? | Dropped, both versions are superseded. The next tag belongs to a future release |
| D-080-05 | Close the plan now? | Yes, with the final Standard B and its one review commit on a task branch; merge and push stay with the operator |

What this evidence does not show: how the app behaves with a real screen reader, whether each
scenario of the protocol is understood on its own, and anything about households other than this one.

### Real-device checklist (release-test-plan §14.1)

- **Date:** reported 2026-12-22; the day of the run was not given
- **Candidate:** ChoreStrike 0.8.0-alpha.7 on the production AIO 15.3.2 (Nextcloud 35.0.4)
- **Accounts:** one child and one owner account; no names or account IDs recorded

| Device | Model | OS | Browser |
|---|---|---|---|
| Android | not reported | not reported | Chrome, version not reported |
| iPhone | not reported | not reported | Safari, version not reported |

| # | Check | Android | iPhone | Note |
|---|---|---|---|---|
| D1 | Child: Today, short tap on Done opens the picker | pass | pass | |
| D2 | Child: press and hold Done (~0.6 s) | pass | pass | |
| D3 | Child: start a hold, then scroll | pass | pass | |
| D4 | Child: Undo in the undo bar | pass | pass | |
| D5 | Owner: take over another person's overdue task in the picker | pass | pass | |
| D6 | Owner: edit room and people of a task in the form | pass | pass | |
| D7 | Owner: All tasks | pass | pass | |
| D8 | Owner: Today's status line and overdue block | pass | pass | |
| D9 | Light Nextcloud theme: text, badges and buttons readable | pass | pass | |
| D9 | Dark Nextcloud theme: text, badges and buttons readable | pass | pass | |
| D10 | Screen reader (TalkBack / VoiceOver) on Done | skipped | skipped | Not done; accepted by the operator (D-080-01). It stays in the checklist for the next release |

**Summary:** Android 10/11 assessed, 0 deviations · iPhone 10/11 assessed, 0 deviations.
**Findings:** none.

### Deployment 0.8.0-alpha.7 (2026-12-20)

- **Deployed (operator, 2026-12-20):** `0.8.0-alpha.7` (`3a279418`, package run `mxvitvp7`) on
  the production AIO at AIO 15.3.2 / Nextcloud 35.0.4, without a migration step; the background
  jobs run for the first time. Production smoke reported as a whole. No trial candidate. Record:
  [deployment.md](../../engineering/deployment.md#update-to-080-alpha7-2026-12-20); candidate and
  verification: [CS-PLAN-092](../done/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md#review-outcome).
  The report lists the real-device checklist as still open.

### Deployment 0.8.0-alpha.6 (2026-12-19)

- **Deployed (operator, 2026-12-19):** `0.8.0-alpha.6` (`605e398`, package run `mxu89zci`) on
  the production AIO at AIO 15.3.2 / Nextcloud 35.0.4, three migration steps with exactly the
  expected data change. No trial candidate; a real-device run now meets its screens. Record:
  [deployment.md](../../engineering/deployment.md#update-to-080-alpha6-2026-12-19); candidate and
  verification: [CS-PLAN-092](../done/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md#review-outcome).
  The report lists the real-device checklist as still open.

### Deployment 0.8.0-alpha.5 (2026-11-24)

- **Deployed (operator, 2026-11-24):** `0.8.0-alpha.5` with the simplified core (`2fe6cc1`,
  package run `mwtptq3l`) on the production AIO after its platform step to AIO 15.1.1 /
  Nextcloud 35.0.3; the first five migration steps on the retained baseline executed with
  exactly the expected data change, production smoke reported as a whole after nine days of
  household use. The family trial had closed on 2026-11-09, so this version is no trial
  candidate; a real-device run now meets its screens. Record:
  [deployment.md](../../engineering/deployment.md#update-to-080-alpha5-2026-11-24);
  candidate and verification:
  [CS-PLAN-091](../done/cs-plan-091-simplified-core-releases-b-and-c.md#review-outcome).
  The report lists the real-device checklist and HUMAN-01/02 as still open.

### Deployment 0.8.0-alpha.4 (2026-11-05)

- **Deployed (operator, 2026-11-05):** `0.8.0-alpha.4` (`1a4988f`, package run
  `mw2s5ai2`) on the production AIO at AIO 14.4.3 / Nextcloud 34.0.5; no migration
  executed, all 30 app tables preserved, production smoke reported as passed. The
  family trial continues on this version. Record:
  [deployment.md](../../engineering/deployment.md#update-to-080-alpha4-2026-11-05);
  candidate and verification:
  [CS-PLAN-089](../done/cs-plan-089-alpha4-trial-defects-and-everyday-fixes.md#review-outcome).
  The report lists the real-device checklist and HUMAN-01/02 as still open.

### Deployment 0.8.0-alpha.3 (2026-10-29)

- **Deployed (operator, 2026-10-29):** `0.8.0-alpha.3` (`0142a38`, package run
  `mvsq7gf7`) on the production AIO after its platform update to AIO 14.4.2 /
  Nextcloud 34.0.5; no migration executed, all 30 app tables preserved, production
  smoke passed. The family trial continues on this version. Record:
  [deployment.md](../../engineering/deployment.md#update-to-080-alpha3-2026-10-29);
  candidate and verification:
  [CS-PLAN-088](../done/cs-plan-088-alpha3-feedback-round.md#wp-d-deployment-record-2026-10-29).
- **Trial feedback (operator, 2026-11-03):** the operator's change requests are
  registered in CS-PLAN-089. They are product feedback, not HUMAN-01/02 evidence:
  no execution result is recorded by that report.
- **Tags (D-088-27, operator 2026-11-04):** this plan takes over the tag step from
  CS-PLAN-088, because it owns the real-device checklist and the human evidence the complete
  stage-mapped sign-off depends on. Q-088-03 stays the policy: no tag exists yet.
- **Sequencing (D-089-06, operator 2026-11-04):** the family trial closes before
  Round 2 of the feedback work, because Round 2 changes the task and completion
  flows the trial evaluates. Round 1 (`0.8.0-alpha.4`) may ship while it runs; the
  record then names the version in use. Still open and owned by the operator: the
  real-device checklist (RF-080-15, TECH-TEST-005), HUMAN-01 comprehension and the
  14-day HUMAN-02 record (RF-080-05), then the final review.
- **Trial close (operator, 2026-11-09):** the operator closes the family trial and
  takes the feedback of that day as its product result; it is recorded in the
  [simplified-core concept](../../concepts/simplified-core.md) (CONCEPT-002). The
  decision records no HUMAN-01/02 evidence. The real-device checklist (RF-080-15) and
  the comprehension and 14-day records (RF-080-05) are still open, and how this plan
  closes without or with them is a separate decision.

### Deployment 0.8.0-alpha.2 (2026-10-19)

- **Deployed (operator, 2026-10-19):** the candidate below went to the
  production AIO (Nextcloud 34.0.4 / PHP 8.4.26 / PostgreSQL 18.6 / Redis
  8.10.2, the inventory's AIO row) as an app update on the retained baseline.
  Installed version `0.8.0-alpha.1` → `0.8.0-alpha.2`; `occ upgrade` updated
  ChoreStrike only, executed no migration and raised no repair warning; the 26
  applied migrations, all 30 app tables and the app config (except
  `installed_version`) identical before and after; other apps unchanged. No new
  baseline adoption: the installed build identity of the 2026-10-17 baseline is
  now `fcb65cf`. Full record in
  [deployment.md](../../engineering/deployment.md#update-to-080-alpha2-2026-10-19).
- **Verification before import:** the sanitized operator report was read in
  full and its claims checked independently — source commit = `master`
  `fcb65cf`; archive size and SHA-256, manifest and identity hashes identical
  in the report, the exchange copy and the local qualification run `mvfk6u1m`
  (`package-qualified`, record hash as handed off); the 26 reported migration
  hashes match the adoption record, the pinned inventory and a fresh hash of
  the files at `fcb65cf`, with no further migration file; the runtime row
  matches `docker/test-runtime.json`. The cited one-time core warning after
  `occ upgrade` (`AddCleanupUpdaterBackupsJob` queues
  `BackgroundCleanupUpdaterBackupsJob`, which warns when the web-updater backup
  folder is missing, as on AIO) matches Nextcloud `stable34`.
- **Production smoke (operator-reported, 2026-10-19):** passed on phone and
  desktop — My Day, task completion with the hold button, the calendar,
  Insights on a phone and the arcade; no failure toast. Cron ran after the
  maintenance window; the notifier deprecation warning of `0.8.0-alpha.1` is
  gone; no ChoreStrike log entry.
- **Family trial:** starts on this version. Still open and owned by the
  operator: the real-device checklist (RF-080-15, TECH-TEST-005, §14.1
  template), HUMAN-01 comprehension and the 14-day HUMAN-02 period
  (RF-080-05), then the final review.

### Pre-Deployment Candidate 0.8.0-alpha.2 (2026-10-19)

- **Operator decisions (2026-10-19):** deploy the next candidate to the family
  server as soon as possible; the family trial — the real-device checklist
  (RF-080-15, TECH-TEST-005), HUMAN-01 comprehension and the 14-day HUMAN-02
  period — starts on this candidate one or two days later, with everything on
  `master`, the household arcade included (CS-PLAN-086 D-086-10 left that to
  the operator). One commit per item, local merge into `master`, no push;
  package build, smoke and export to the private exchange. The agent performs no
  deployment, adoption, tag or push.
- **Content since `0.8.0-alpha.1`:** the household arcade (CS-PLAN-086), the
  notifier deprecation fix, CS-PLAN-087 (brand, icons, phone/dialog fixes), the
  dev-tool dependency overrides, and this round's TECH-TEST-007 (applied
  migrations pinned), RF-080-17 (resolved, §9), CR-084-01/02/03 (overdue only
  when the window has ended; no dropped work split), UX-018 (no sideways scroll
  on phones) and TECH-TEST-006 (app version bumps on kept test volumes) —
  [archive](../../backlog/archive/2026-10.md#080-alpha2-family-trial-candidate-10-19).
  App metadata `0.8.0-alpha.2`. No schema or migration change: the deployment is
  an app update on the retained baseline, and the installed inventory must still
  match the 26 pinned steps.
- **Review:** Full review `PASS-WITH-FIXES` (RA2-01..15, three nits accepted)
  — [record](../../backlog/archive/CODE_REVIEW_2026-10-19.md#full-review--080-alpha2-family-trial-candidate).
- **Gates (worktree `~/worktrees/chorestrike-alpha2`, review commit `21a8cdf`
  plus this record):** Jest 155 suites / 2137 tests, ESLint, Stylelint,
  production build, `test:noise`, `l10n:check-keys` (1334), `docs:encoding`,
  `backlog:check`, `agents:check`, `composer cs:check` (0/423);
  `test:runtime:check` `current` (upstream 35.0.2, AIO 14.3.0 / NC 34.0.4).
  Fresh owned staged rows, family seed: primary `cs082-a2-primary`
  (NC 35.0.2 / PHP 8.4.26 / PostgreSQL 18.6, APCu) — PHPUnit unit 1467,
  integration 625 (`--fail-on-skipped`), full browser gate **`run-JXYqXF`
  PASSED** (100 / 179 / 39 / 15 / 15, first attempt); AIO row `cs082-a2-aio`
  (NC 34.0.4 / PostgreSQL 18.6 / Redis 8.10.2 for sessions, cache and
  locking) — unit 1467, integration 625, full browser gate **`run-E8TIoA`
  PASSED** (same counts, first attempt); provider suites on NC 35.0.2 —
  `cs082-a2-mysql` (MariaDB 11.8.6) and `cs082-a2-sqlite` (SQLite 3.46.1): unit
  1467, integration 625 each. No TECH-TRANSPORT-001 closure occurred. All four
  rows were removed after their runs.
- **Package:** built and smoked from the `master` commit that carries this
  record (`fcb65cf`), after the fast-forward: run `mvfk6u1m`
  (`package-qualified` on both rows), archive SHA-256 `a7af6fc8…`, exported to
  the private exchange the same day. Deployment outcome:
  [above](#deployment-080-alpha2-2026-10-19).

### Real-Device Record Template (2026-10-18)

- [Release test plan §14.1](../../testing/release-test-plan.md#real-device-record-template)
  now carries a copyable record for the operator's run. It holds the date,
  candidate and devices, one result per device for D1-D10 (D9 split by theme),
  a note per row and a summary. §18 points to it. The run itself is still open
  (RF-080-15, TECH-TEST-005).

### Consolidation of CS-PLAN-070 (2026-10-18)

- **User decision (2026-10-18):** neither plan could close — both waited on the
  same human gates (real-device run, HUMAN-01 comprehension, HUMAN-02 14-day
  use, final review). The parent CS-PLAN-070 therefore closed with a final
  Standard B `PASS-WITH-FIXES`, and its open remainder moved here unchanged.
  This plan is the program's single open plan.
- **Taken over from the parent:** G3 (family evidence) and the final CONCEPT-001
  closure, plus RF-080-17 from the parent's final review (resolved 2026-10-19). The parent's RF-070
  verdicts are recorded there; none of them moves here as an open item.
- **Unchanged here:** RF-080-05 (HUMAN-01/02), RF-080-15 and TECH-TEST-005 (the
  real-device checklist) and the final review. The gate itself is neither
  weakened nor removed. The merge condition CS-PLAN-086 had tied to the close
  of this plan's family evidence window was lifted by the operator on
  2026-10-19 (CS-PLAN-086 D-086-10): the arcade merges after its own final
  review, and whether a deployment during the window includes it stays the
  operator's deployment decision.
- **Evidence status:** no real-device, comprehension or observation results exist
  yet (user-confirmed 2026-10-18; [release test plan §12.1](../../testing/release-test-plan.md#121-family-acceptance-evidence-c5j--wp9)).

### Deployment and Retained-Baseline Adoption 0.8.0-alpha.1 (2026-10-17)

- **Deployed and adopted:** the operator deployed the candidate below to the
  production AIO (Nextcloud 34.0.4 / PHP 8.4.26 / PostgreSQL 18.6 / Redis
  8.10.2, the inventory's AIO row) and adopted it as the first retained
  baseline. Installed version `0.1.1` → `0.8.0-alpha.1`; 26 applied migrations,
  none executed by the upgrade; all 30 app tables and the app config (except
  `installed_version`) identical before and after; other apps unchanged. The
  full record is in [deployment.md](../../engineering/deployment.md#adoption-record-2026-10-17).
- **Verification:** the sanitized operator report was read in full and its
  identity claims checked independently — commit, archive size/SHA-256 and both
  manifest hashes match run `mvcfy3ro`; all 26 reported migration hashes match
  Git `0d27d38` and the package manifest, with no further migration file. The
  upstream behaviour cited for the deployment guide matches Nextcloud `stable34`.
- **Production smoke (operator-reported):** passed on phone and desktop
  (RF-080-14 closed as not reproduced, RF-080-15 updated). Cron on schedule, no
  server log errors; one recurring deprecation warning from
  `ChoreStrikeNotifier::prepare()` (`\InvalidArgumentException` instead of
  `UnknownNotificationException`, logged as an error from Nextcloud 39) — no
  functional impact, fixed for the next candidate (CHANGELOG *Fixed after
  0.8.0-alpha.1*).
- **Deployment guide:** `occ upgrade` also applies pending App Store updates of
  every enabled app — a pre-deployment check and the maintenance-mode behaviour
  are now documented ([deployment.md](../../engineering/deployment.md#3-run-migrations)).
- **Still open here:** the formal real-device checklist (release-test-plan
  §14.1), RF-080-05 comprehension and the voluntary 14-day trial, final review.

### Pre-Deployment Candidate 0.8.0-alpha.1 (2026-10-17)

- **Operator decisions (2026-10-17):** (1) the CS-PLAN-084 deployment
  candidate's complete gate — both runtime rows plus the MariaDB/SQLite provider
  suites — counts as RF-080-15's full-gate requalification; (2) this deployment
  is also the **first retained-baseline adoption**: from the deployed candidate
  on, applied migrations are immutable and persisted facts are preserved
  ([project rules §1](../../standards/ai/rules/project-rules.md#data-retention-boundary),
  [deployment.md](../../engineering/deployment.md#first-retained-baseline)); (3)
  the operator's real-device checklist moves here from CS-PLAN-084. The decision
  is not the adoption itself: adoption takes effect with the deployment and its
  completed adoption record (installed version, ordered applied migrations with
  file hashes, runtime identity; private details in `private/`). No deployment,
  adoption, tag or push was performed by the agent.
- **Candidate:** app version `0.8.0-alpha.1`, `master` commit `0d27d38`,
  package-qualified by run `mvcfy3ro` (archive SHA-256 prefix
  `6128bf600f2cfc47`, NC 35.0.2 + AIO NC 34.0.4); it supersedes `bce10bb` /
  `mvc1imwv` after the TECH-DOCS-005 UI fix. Gates, requalification and the final
  review are recorded
  in [CS-PLAN-084 round 12](../done/cs-plan-084-family-trial-ux-baseline.md#round-12--pre-deployment-candidate-080-alpha1-2026-10-17).
  Export to the private exchange is a separate, operator-requested step.
  No schema or migration change since the qualified CS-PLAN-083/084 chain.

### Operator Core-Use Feedback (2026-10-11)

- Scope: clearer task controls, own-plus-unassigned default and person/floor/room
  filters, visible assignment names, My Day appointment-to-room links, and a
  completion-dialog guard requiring actual actor participation. Backend rules,
  schemas and applied migrations are unchanged. A member-name read failure has
  a separate retry and does not hide task rows or disable completion.
- Preserved the operator's deployment checklist edits. Core-use testing takes
  priority over optional rewards; this is sequencing, not a reward test pass.
  Deployment guidance now accepts the already-tested Nextcloud recovery procedure
  without another restore test, requires a current backup, and explicitly protects
  existing production facts while installed-baseline identity is still unresolved.
- Supported Node 20.19.0: Jest 117 suites / 1665 tests, ESLint, Stylelint,
  production build, exact POT/EN/DE coverage, docs encoding and backlog checks pass.
  Canonical Docker backend: unit 1372 / 4916 assertions and integration
  604 / 5074 assertions pass with skips forbidden. No backend/browser writers
  overlapped; no production access or mutation occurred.
- The first focused browser attempt failed on a mobile test trying to click
  closed offscreen navigation and an old owner test assuming everyone-by-default.
  Fixed test setup (direct My Day entry; explicit Everyone selection), retaining
  the assertions. Focused family rerun passed 11 executions, including actual
  desktop/390px keyboard filters/appointment navigation and DE/EN rendering.
- Full gate `run-t4pJYd` completed all pools but failed: two takeover tests still
  assumed everyone-by-default; two family-rhythm fixtures failed before assertions
  with `fetch failed` / `SocketError: other side closed` (existing
  TECH-TRANSPORT-001 symptom). The scheduling-owner pool passed. Corrected takeover
  tests now choose Everyone and expect the loaded display name; isolated rerun
  passed 8 executions including setup. This does not replace a green full gate
  or erase the failed attempt. Raw reports remain local under `build/`.
- RF-080-14/15 remain open: production completion needs actual sanitized failure
  status/code and installed candidate identity; full browser requalification and
  operator core-use retest remain required. No release, deployment, migration,
  retained-baseline adoption, formal review or commit is claimed.

### Installation-Preparation Renewal (2026-10-08)

The [scoped candidate record](../../testing/install-preparation-2026-10-08.md)
separates new NC34 and NC35 browser evidence, fingerprinted pre-commit source/package
hashes, dependency disposition and native platform limitations. It also retains
the failed room-order snapshot and mobile-overflow attempts and their minimal
test/CSS repairs. Final NC34 pair `run-X1Q29H` + `run-xhZQwU` and NC35 pair
`run-qJq5WQ` + `run-FvG4KC` each pass 290 first-attempt executions per run with
zero skips/failures/flakes; the same extracted production archive also passes
desktop/mobile smoke on both rows. No historical NC35 run or backend-only NC34
result is relabelled as current NC34 browser proof.
The explicitly deferred cross-cutting tooling work belongs to RELEASE-002.
RF-080-05, comprehension/14-day evidence and baseline adoption remain open.

### Human Evidence Coordination (2026-10-07)

- The user authorized coordination, confirmed guardian consent and subsequently
  confirmed voluntary participation meeting the adult/child minimum. Public
  evidence records only that confirmation and anonymous adult/child outcomes;
  no personal relationship details, identifiers or raw statements are copied.
- The existing [execution record](../../testing/release-test-plan.md#121-family-acceptance-evidence-c5j--wp9)
  now separates confirmed authorization/participation from pending
  candidate/environment selection, comprehension and actual observation dates.
  No comprehension result or observation day has been supplied or inferred.
- The operator conducts the neutral scenarios and supplies sanitized outcomes.
  No automated recruitment, recording, telemetry or sensitive-note collection
  is authorized or started. Private raw-note collection would need separately
  agreed collection/retention limits; none is needed for the prepared record.
- Technical evidence remains the recorded WP9 matrix/browser gates plus the
  renewed runtime qualification in CS-PLAN-082, not a new execution claim.
  Record the actual trial build/runtime and assess its applicability before use.
  Real retained data requires the separate [baseline adoption](../../engineering/deployment.md#first-retained-baseline)
  decision; the disposable canonical test stack is not a retained family instance.
- Next: confirm the actual trial environment and remaining start checks, perform
  HUMAN-01, then record the actual 14-day HUMAN-02 period and anonymous final
  feedback. Keep RF-080-05, parent whole-item closure and final review open.
  No deployment, adoption or lifecycle transition is performed here. The user
  separately requested a documentation commit/push and a bounded public-entry
  description refresh; this does not authorize a forge migration or trial start.
- Validation: `npm run docs:encoding`, `npm run backlog:check` and
  `git diff --check` pass for this documentation-only slice. Before the requested
  publication, `npm run lint:fix` passes without source changes on Node 20.19.0;
  `npm test -- --runInBand` passes 113 suites / 1466 tests. The printed Composer
  stale-lock messages are explicit mocked upstream-warning cases in
  `testRuntime.spec.js`, not a new installation failure. No runtime, test,
  fixture or build inputs changed; backend/browser gates were not rerun and no
  renewed runtime qualification or human pass is claimed.

### Baseline Refresh (2026-10-05)

- Runtime baseline: `a4060ad` (`fix(hardening): finalize CS-PLAN-081 readiness review`).
  The index is empty; the only pre-existing changes are the unrelated deletions
  of `docs/plans/{active,new,onhold}/.gitkeep`, preserved untouched.
- Docker daemon is reachable (29.8.0). Canonical `chorestrike-test` and
  `chorestrike-db` are healthy; unrelated containers exist and are outside WP9
  ownership. Matrix work must neither reset nor remove these environments.
- The drafting provisioning limitations still exist: MySQL-only entrypoint,
  permissive seed failure and early HTTP-only readiness, no matrix companion.
  The current test image additionally has APCu/native-rate-limit configuration
  from CS-PLAN-081; preserve it on every provider.
- Backend portability and browser/parent evidence inventories are running as
  independent internal read-only audits. Their exact mappings precede accepting
  any provider-tailored suite or claiming T0-T12/whole-item RF closure.
- Human gates remain open: implementation does not authorize recruitment,
  consent collection, personal notes, telemetry or a family trial. Technical
  evidence cannot substitute for HUMAN-01/HUMAN-02 or close WP9/G3/CONCEPT-001.

### Pre-Execution Coverage Inventory (2026-10-05)

This is coverage ownership and a repair inventory, **not a runtime pass**.
All providers will run the same full unit/integration configurations with
`--fail-on-skipped`; no provider exclusions or substitute tailored suites are
accepted. Existing test identities below retain their assertions, with the
SQLite worker acquiring a real installed-DB write before its signal, PostgreSQL
using independent connections, and MariaDB retaining its original proof.

| Provider repair owner | Exact existing scenario identities (class prefix omitted inside the cell) | MariaDB / PostgreSQL / SQLite disposition |
|---|---|---|
| `Db/BootstrapConcurrencyTest.php` | `testConcurrentCreateForInstance_ExactlyOneHouse`; `testConcurrentEnsureHouseMember_ExactlyOneOwner_LoserDenied`; `testConcurrentEnsureHouseMember_ExactlyOneMembershipAfterRace`; `testCreateOrGet_RaceLoserReceivesExistingRow` | Same scenarios on all three; pin unique-insert loser convergence and house-first winner visibility |
| `Db/ChecklistToggleConcurrencyTest.php` | `testToggle_TwoConcurrentFirstToggles_SingleRowFlippedOnce` | Same occurrence-scoped first-toggle race on all three |
| `Setup/SetupApplyConcurrencyTest.php` | `testConcurrentApplyRace_ExactlyOneStructure_LoserGetsConflict`; `testRemovedMemberAssigneeDuringApply_Yields400_AndZeroWrites` | Same aggregate/assignee race on all three |
| `Service/ConcurrentCompletionTest.php` | `testFindForUpdateBuildsOnCommittedWinnerState`; `testCompleteRoomTaskAfterConcurrentWinner_NoSpuriousTakeover`; `testTwoUsersSameRoomConcurrentCompletions_SumOfBothDeltasLand` | Same committed-state/no-lost-update proof; SQLite serialization rather than row locks |
| `Service/CompletionConcurrencyTest.php` | `testSameRoomCompletion_BlockedOnRoomLock_BuildsOnCommittedWinnerCleanliness`; `testConcurrentUndo_LoserOfRevertibleRace_IsIdempotentZeroWriteNoOp` | Same persisted-room/targeted-undo invariants; replace worker `NOW()` |
| `Service/HouseMutationConcurrencyTest.php` | `testCompleteVsMemberRemoval_MemberRemovedBehindHouseLock_Yields403ZeroWrites`; `testCompleteVsComplete_BehindHouseLock_CommittedWinnerYieldsOccurrenceConflict409`; `testDeleteRoomTaskVsCompletion_RoomTaskTombstonedBehindHouseLock_Yields409ZeroWrites`; `testConcurrentMembershipCreation_MembershipCreatedBehindHouseLock_OneWalletExactly` | Same house-first authorization/identity proofs; replace `NOW()`/`CURDATE()`; existing raw-PDO SQLite test remains supplemental only |
| `Service/SchedulePlanConcurrencyTest.php` | `testTwoAppliesOppositeInputOrder_SerializeWithOneCleanConflict`; `testApplyVsConcurrentDueDateEdit_BlockedOnRowLock_RecomputesAndConflicts` (all existing holder-mode data rows) | Same stale/conflict and holder-commit/normal-exit controls on all three |
| `Service/TaskCreationConcurrencyTest.php` | `testConcurrentMountRace_ExactlyOneRow_LoserGets400`; `testRemovedMemberDuringCreate_Yields400_AndZeroWrites` | Same no-duplicate/no-orphan proof on all three |
| `Service/PauseAgreementConcurrencyTest.php` | `testPlanApplyVsPause_SerializesIntoOneConsistentState`; `testDuplicateRestarts_ExactlyOneSuccessor`; `testConcurrentShortenings_SameExpectedRevision_OneStaleConflict`; `testReplayedReceiptUuid_TwoConnections_SingleEffect`; `testInjectedFailureAfterPauseInsert_RollsBackEffectsAndReceipt` | Remove shared provider refusal; preserve all race/rollback scenarios |
| `Service/RewardConcurrencyTest.php` | `testFulfillVsCancelRace_ExactlyOneFinancialEffect`; `testConcurrentOwnerCancelVsRoleRebase_BothSerializeCoherently`; `testMidAggregateFailure_RollsBackWalletLedgerRequestAndVersion`; `testRefundRetries_AreIdempotentOnTheSameUuidAndConflictOtherwise` | Remove shared provider refusal; preserve all money/role/rollback scenarios |

Provider-independent `DigestConcurrencyTest` and `OwnerCommandAuthorizationTest`
already provide service-level pipe barriers/SQLite first-write templates. They
remain mandatory alongside the adapted scenarios, not substitutes for them.
Fixture cleanup uses QueryBuilder deletes and returned table-aware IDs; audit
also identified service-created side-row leakage for verification during runs.
Owned empty-volume installation is the fresh-run boundary; no existing volume
start or base fixture cleanup is claimed to prove a fresh installation.

| Group / gates | Delivered test ownership to execute (existing unless noted) | Remaining WP9 work |
|---|---|---|
| T0 / DB-01,04,05 | `FamilyRhythmSchemaTest`, `HouseMutationConcurrencyTest`, `AccountErasureTest`, `RoleGuardApiTest`, `InviteOnlyMembershipTest`; new `SupportedDatabaseSchemaTest` | Whole-chain/schema/provider/family guard, portable workers and all-provider evidence |
| T1 / DB-02,05 | `OccurrenceServiceTest`, `OccurrenceTimelineTest`, `CalendarServiceTest`, `ChecklistToggleConcurrencyTest` | Full-provider anchored/interval/saved-zone/window/receipt assertions |
| T2 / DB-02,05 | `AgreementServiceTest`, `PauseServiceTest`, `PauseAgreementTest`, `PauseAgreementConcurrencyTest`, `SchedulePlanAggregateTest`, `RoleGuardApiTest` | Portable pause/planner races; integrated handover/neutral browser evidence |
| T3 / DB-02,03,05 | `EffortAllocationServiceTest`, `SchedulePlanServiceTest`, `SchedulePlanConcurrencyTest`, `WorkShareMapperEnergyTest`, `CompletionCorrectionTest` | All-provider exact conservation/capacity and rollback evidence; the drafting `TeamworkRewardTest` pointer was stale, not a missing required suite |
| T4 / DB-03,05 | `CompletionUndoStateEqualityTest`, `CompletionConcurrencyTest`, `ConcurrentCompletionTest`, `CompletionCorrectionTest`, `RoomReplayServiceTest`, `RoomReplayConcurrencyTest` | Portable races, older correction preserving later effects, whole-aggregate failure assertions |
| T5 / DB-02 | `RhythmServiceTest`, `WeeklyGoalServiceTest`, `RhythmProjectionTest`, `WeeklyGoalClosureTest`, `MedalServiceTest`, `TitleServiceTest` | Chronological/provisional/neutral all-provider execution |
| T6 / DB-03,04,05 | `WalletServiceTest`, `RewardServiceTest`, `RewardRequestServiceTest`, `RewardLifecycleTest`, `RewardConcurrencyTest`, `HouseMemberRemovalIntegrationTest`, `UserControllerIntegrationTest` | Real portable lifecycle/money/role/departure races and erasure |
| T7 / DB-04,05, UI-03 | `DigestServiceTest`, `DigestScheduleServiceTest`, `DigestDeliveryTest`, `DigestConcurrencyTest`, `TimezoneDayBucketingTest`, `quiet-digest.spec.ts` | All-provider gates plus explicit free/paused browser reminder suppression |
| T8 / DB-02,04, UI-02,03 | `RankingServiceTest`, `RankingConsentTest`, `PreferenceServiceTest`, `preferences.spec.js`, `user.spec.js`, `ranking-consent.spec.ts` | Same-device identity reset; privacy/consent on every provider |
| T9 / UI-01,02,04 | `TodayView`, `SchedulePlanner`, `RecurrencePresetSelector`, `TaskList`, `TaskChecklist`, `UndoSnackbar`, `ParticipationDialog`, `PauseSettings` Jest suites; `calm-core-ui.spec.ts` | Free-day/fixed-relative/core keyboard/reduced-motion runtime proof |
| T10 | `MinigameServiceTest`, `MinigameControllerIntegrationTest`, `MinigameScoreMapperTest`, `ArcadeView.spec.js`, `SnakeLeaderboard.spec.js`, `snake-game.spec.ts` | Preserve CS-PLAN-081 Snake ordering and no-Coin/no-extra-game contracts; replace stale drafting pointers with actual delivered owners |
| T11 / UI-03,04 | `rewards.spec.js`, `Rewards.spec.js`, `RewardRequestList`, `RewardRequestDetails`, `RewardCatalogEditor` Jest suites; `family-reward-api.spec.ts`, `family-rewards.spec.ts` | Preserve fixed terms/hidden promises/role privacy, verify true keyboard flow |
| T12 / UI-01..04, HUMAN-01,02 | `core-household-journey.spec.ts`, `family-core-ux.spec.ts`, `workflow-state-reconciliation.spec.ts`, `family-rhythm.spec.ts`, `quiet-digest.spec.ts`, `calm-core-ui.spec.ts`, reward/ranking specs; release test plan | RF-080-04 browser gaps, final-candidate consecutive full pair, separately authorized human evidence |

The parent's original N/M labels are historical. RF-070-07/08/10/14 are already
closed; RF-070-01/02/03/04/06/09/11/12/15 retain delivered WP1-WP8 ownership
through the rows above but are not checked off by inference. RF-070-05's Snake
ordering remainder is delivered by CS-PLAN-081; RF-070-13's catalog UI remainder
is delivered by CS-PLAN-079. RF-070-16/17 required DB-04 cross-provider erasure at
inventory time; the later `cs-wp9-20261005e` full-provider reports include the
actual tombstone, reward erasure and same-UID non-rebinding cases. The parent's
technical evidence reconciliation below its findings supplies exact ownership.
Whole-item verdicts remain with the parent final review and human gate.

Effort remains provisionally the approved 4-6 technical days plus 14 calendar
days: PostgreSQL repairs appear test-side/mechanical; SQLite interleavings and
validated missing UI seams are the concentration risk. No production redesign,
weaker gate, deadline claim or human-evidence rescoping is assumed.

### Provisioning and First Portability Repairs (2026-10-05)

Continuation preserved the existing WP9 edits and unrelated `.gitkeep`
deletions. The older `cs-wp9-20261005a`, canonical MariaDB and unrelated Docker
environments were not reset, recreated or removed. Project
`cs-wp9-20261005b` had no pre-existing volumes and independently installed all
three providers through the shared entrypoint, app migrations and family seed.

- Image: `chorestrike-wp9-test:local`, identity
  `sha256:681fcd58637874c5270aaaeab5b3cf1a7f79871c135d970c913060ecadf0c145`.
- Runtime: Nextcloud `31.0.14.1`, PHP `8.2.34`; PDO drivers `sqlite,mysql,pgsql`.
  Databases: MariaDB `10.6.25`, PostgreSQL `16.14`, SQLite `3.46.1`.
- Companion validation: all three profiles passed `config --quiet`;
  sequential `up -d [--build] --wait --wait-timeout 600` passed for each provider.
- Selector/readiness unit regression: 18 tests / 245 assertions, no skips;
  Bash syntax validation passed for the entrypoint and command-double fixture.
- The first full matrix (`--fail-on-skipped --order-by=default
  --do-not-cache-result`) exposed real gaps, not accepted exclusions:
  MariaDB 586 tests / 4862 assertions / 1 failure; PostgreSQL 586 / 4627 /
  22 errors / 8 failures / 21 skipped cases; SQLite 586 / 4702 /
  13 failures / 21 skipped cases. These attempts remain failed evidence.
- Repaired production queries: typed Boolean EXISTS comparisons, nullable
  dispatch timestamp checks, activity COUNT without list sorting, and stable
  same-second activity ordering. The PostgreSQL first-toggle race additionally
  required a savepoint and locked winner re-read; real-DB regressions prove
  both outer commit and rollback without masking unrelated exceptions.
- `RewardConcurrencyTest`, `PauseAgreementConcurrencyTest` and
  `ChecklistToggleConcurrencyTest` now execute on every provider. The seven
  other RF-080-02 race files retain their unresolved provider guards; their
  21 skipped cases still prevent full matrix acceptance.
- Workflow budgets retain the existing MariaDB ceilings. Tests separately
  assert exact PostgreSQL identity-read overhead (1/8/3) and SQLite lock-write
  overhead (2/7/7) for due-date/completion/undo, preserving exact lock/result
  checks and the single post-commit authoritative read.
- Combined repaired schema/race/query/erasure subset: **86 tests** each;
  MariaDB/PostgreSQL **2105 assertions**, SQLite **2108**, zero skips/errors.
  Local JUnit evidence: `build/wp9-20261005b/{mysql,pgsql,sqlite}-focused.xml`.
  This subset diagnoses/validates repairs, never substitutes for the full gate.
- Final full unit configurations: **1334 tests / 4500 assertions** on each provider,
  no skips. Jest: **109 suites / 1230 tests**; missing Settings child-component
  doubles were repaired rather than suppressing Vue warnings; noise gate green.
  ESLint, stylelint, build, l10n (1270 keys), gate-runner self-test, PHP coding
  standards, encoding/backlog checks and `git diff --check` passed at this stage.
- Durable matrix commands/limits are integrated into engineering/testing and
  Docker/testing guidance; savepoint semantics into engineering/development;
  the unfilled human record into release-test-plan section 12.1. No browser
  pair, human result, final review, plan transition, commit or adoption is claimed.

### Second Full Matrix and Handoff (2026-10-05)

After the query repairs, closed-week fixture separation, raw DATE-boundary
corrections and two-way digest worker barrier, the same complete integration
configuration was rerun with `--fail-on-skipped --order-by=default
--do-not-cache-result` (no filters/exclusions):

| Provider | Discovered | Executed without skip | Assertions | Errors / failures | Skipped | Gate outcome |
|---|---:|---:|---:|---:|---:|---|
| MariaDB | 586 | 586 | 4862 | 0 / 0 | 0 | PASS, exit 0 |
| PostgreSQL | 586 | 565 | 4758 | 0 / 0 | 21 | FAIL, nonzero because skips are forbidden |
| SQLite | 586 | 565 | 4761 | 0 / 0 | 21 | FAIL, nonzero because skips are forbidden |

Local reports are `build/wp9-20261005b/{mysql,pgsql,sqlite}-full-2.xml`, with
final unit reports alongside as `*-unit.xml`. The unit mock's missing public
`Entity::getFieldTypes()` accessor was corrected after the second integration
run; it affects the unit bootstrap only, not the installed-DB integration tree.
No previous failing attempt is erased by these later results.

Candidate: `a4060ad` plus the retained WP9 working changes. Final tracked
runtime/test diff fingerprint (`git diff --binary -- docker lib src tests
scripts phpunit.integration.xml phpunit.unit.xml | git hash-object --stdin`):
`80b12cb99505125d8f734ad656770fb132b111bd`. New-file Git blob identities:

| File | Blob identity |
|---|---|
| `docker/compose.test-matrix.yml` | `8f1169490afb84bd5fb82be50431d5601e8918cc` |
| `tests/fixtures/provision-command.sh` | `a633c7a5fd570c6c6c36460be15415163c4e4057` |
| `tests/integration/Db/SupportedDatabaseSchemaTest.php` | `2e78f94feba0881d4897412d5016710e31b62063` |
| `tests/unit/Command/TestEnvironmentProvisioningTest.php` | `45f955494b4cb8bc4c273470a6fa89e13b4900ce` |

Next technical slice remains **RF-080-02**: port the 21 cases in
`BootstrapConcurrencyTest`, `CompletionConcurrencyTest`,
`ConcurrentCompletionTest`, `HouseMutationConcurrencyTest`,
`SchedulePlanConcurrencyTest`, `TaskCreationConcurrencyTest` and
`SetupApplyConcurrencyTest`. Replace raw holder locks/timestamps with the
production provider primitives and bounded worker barriers, preserve winner
commit/normal-exit/rollback assertions, then rerun the **full** matrix. Do not
merely remove guards or accept this partial gate. The previous assumption that
PostgreSQL changes would be entirely test-side was disproved by RF-080-06/07;
the bounded repairs above did not require a production redesign.

RF-080-04 T12 gaps, final-candidate consecutive browser pair, canonical MariaDB
browser coordination, HUMAN-01/HUMAN-02 and the final child/parent review remain
open. No parent RF whole-item closure is inferred from these technical results.

All owned PHPUnit/helper processes had exited before cleanup. The qualified
all-profile `down -v` removed only `cs-wp9-20261005b` containers/network/volumes;
the local JUnit reports remain in ignored `build/wp9-20261005b/`. The older
`cs-wp9-20261005a`, canonical containers and unrelated environments remain
untouched. No technical/human gate or plan lifecycle was weakened to end this
implementation round.

### Portable Race Completion and No-Skips Matrix (2026-10-05)

This continuation owns only the new `cs-wp9-20261005c` environment. No volumes
existed for that project before provisioning; all three family installations
became healthy through the shared entrypoint and real migration chain. Existing
WP9 edits and unrelated `.gitkeep` deletions were preserved. Neither the older
`cs-wp9-20261005a` nor the canonical/unrelated Docker environments was reset.

- New work: the seven remaining RF-080-02 worker files, the shared test-only
  `Support/QueryBarrier.php` and seven barrier regression cases; no production
  behavior, schema, UI or localization changed in this continuation.
- The barrier observes actual SQL through the existing `QueryCounter` DBAL
  seam. Holders use production mapper locks and release only at the contender's
  relevant INSERT/lock attempt. Successful cases require persisted effects and
  normal worker exit; missing attempts, abnormal exit, stderr and stalled workers
  are negative controls. Setup/task creation keep their under-lock validation
  checks; the orphan-mount count now checks the whole room, not nonexistent task 0.
- Initial focused attempts exposed an incorrect test helper method name and an
  untyped PostgreSQL Boolean assignment; both test-side defects were corrected.
  A first complete matrix then passed 592 tests per provider (4900 assertions
  on MariaDB/PostgreSQL, 4904 on SQLite). These are retained intermediate results,
  not the final-candidate evidence after the next refinement.
- The independent read-only pass identified that two start-signal-only service
  pairs could pass sequentially. Both helpers now pause at their real outer
  `"COMMIT"`, after their aggregate writes/locks; parents wait for that marker
  and release through their contending house-lock query. No wrapper transaction
  or fake service is introduced. The focused recheck resolved that finding,
  and all three complete suites were rerun, not just the affected subset.

Final commands on each `nextcloud-{mysql,pgsql,sqlite}` service use `exec -T`:

```text
vendor/bin/phpunit --configuration phpunit.unit.xml --fail-on-skipped --do-not-cache-result --log-junit build/wp9-20261005c/<provider>-unit.xml
vendor/bin/phpunit --configuration phpunit.integration.xml --fail-on-skipped --order-by=default --do-not-cache-result --log-junit build/wp9-20261005c/<provider>-full-2.xml
```

| Provider | Full unit tests / assertions | Full integration tests / assertions | Errors / failures / skips | Outcome |
|---|---:|---:|---:|---|
| MariaDB | 1334 / 4500 | 593 / 4906 | 0 / 0 / 0 | PASS |
| PostgreSQL | 1334 / 4500 | 593 / 4906 | 0 / 0 / 0 | PASS |
| SQLite | 1334 / 4500 | 593 / 4909 | 0 / 0 / 0 | PASS |

Runtime: Nextcloud `31.0.14.1`, PHP `8.2.34`, MariaDB `10.6.25`, PostgreSQL
`16.14`, SQLite `3.46.1`. All three installed containers use image
`sha256:8798744d6e1acabb23372918b1781cb8118bab1ae20e67e9495e12f3de26f637`.
Candidate: `a4060ad` plus the preserved/current working changes; tracked runtime
and test diff fingerprint (same command as the preceding handoff):
`9f817795d5e2c3cc3280db8dc17bcfaae403c5a0`. The previous four new-file blob
identities are unchanged; the two new support-file identities are:

| File | Blob identity |
|---|---|
| `tests/integration/Support/QueryBarrier.php` | `3f62a2def5b58de6c2564df73349d98b9a0141e7` |
| `tests/integration/Support/QueryBarrierTest.php` | `22c1dc0e884097f4c862a117a749b39df0c951d8` |

Quality gates: Jest **109 suites / 1230 tests** (`--runInBand`) and noise check,
ESLint, stylelint, production build, l10n (**1270 keys**), browser-runner self-test
and PHP coding standards (**0/409** files needing fixes) pass. Frontend gates use
the cached supported toolchain via
`npx --offline --package=node@20.19.0 --package=npm@10.8.2`; the initial host-Node-24
lint deprecation was avoided by rerunning on the supported engine, not suppressed.
The standalone SQLite PDO lock proof remains supplemental; no provider-specific
exclusion or weaker gate was introduced. Durable barrier guidance and the stale
skip inventory were updated in `docs/engineering/testing.md`.

**Next:** RF-080-10 fixture cleanup with isolation regressions, RF-080-04 T12
gaps, then the final-candidate consecutive browser pair and parent whole-item
reconciliation. No browser gate, human participation/consent/trial, formal final
review, lifecycle move, commit, deployment or retained-baseline adoption is
claimed. The green matrix alone does not close WP9/G3/CONCEPT-001.

Final compose validation, documentation encoding, backlog/link checks and
`git diff --check` passed. After all owned test/helper processes exited, the
qualified all-profile `down -v` removed only `cs-wp9-20261005c` containers,
network and volumes. JUnit reports remain in ignored `build/wp9-20261005c/`;
the older matrix and canonical/unrelated environments remain untouched.

### Owned Fixture Isolation and Final Matrix Recheck (2026-10-05)

This continuation resolves RF-080-10 only; it does not implement RF-080-04 or
claim the browser/human gates. Existing WP9 work and unrelated `.gitkeep`
deletions remain intact. No production behavior, schema, UI or l10n changed.

- Central cleanup discovers descendants under tracked houses/rooms before any
  parent deletion, including committed helper mounts and service completions.
  Completion-dependent rows and source-free room baselines/manual events are
  cleared; wallet entries precede wallets. Checklist items belong only to
  explicitly owned definitions, not every definition mounted in an owned room.
- Removed destructive early completion cleanup from `CompletionConcurrencyTest`,
  `ConcurrentCompletionTest`, `HouseMutationConcurrencyTest` and
  `FamilyIntegrationTest`. Both setup suites register newly materialized task
  definitions and leave structure/timeline cleanup to the base. The setup
  controller matrix overrides instance routing only; actual lookup, membership
  authorization and setup continue through production services on an owned house.
- `Support/FixtureCleanupTest` has eight cases invoking real existing tests
  through `runBare()` plus a production-fact fixture scenario. Exact snapshots
  of all 30 tables cover completion/undo shares and revisions, checklist,
  timelines, room events, wallets, worker floors/mounts, foreign households,
  shared definitions and repeated/empty cleanup. All nine cases pass on all
  providers (131 assertions per focused run). The independent focused read-only
  review found no issue; this is not a formal lifecycle review.
- Initial focused verification exposed a test setup error: the new checklist
  mapper call lacked its required transaction. It was corrected through
  `TransactionExecutor`; no production workaround was introduced. PHP coding
  standards subsequently requested only arrow-function whitespace, repaired
  locally before the final full-matrix recheck.

Owned project `cs-wp9-20261005d` had no volumes before provisioning. All three
real family installations became healthy on the existing tested image
`sha256:8798744d6e1acabb23372918b1781cb8118bab1ae20e67e9495e12f3de26f637`.
The canonical environment, older `cs-wp9-20261005a` and unrelated containers were
not reset or used for this slice's tests.

Full commands use `exec -T nextcloud-{mysql,pgsql,sqlite}`:

```text
vendor/bin/phpunit --configuration phpunit.unit.xml --fail-on-skipped --do-not-cache-result --log-junit build/wp9-20261005d/<provider>-unit.xml
vendor/bin/phpunit --configuration phpunit.integration.xml --fail-on-skipped --order-by=default --do-not-cache-result --log-junit build/wp9-20261005d/<provider>-full-2.xml
```

| Provider | Full unit tests / assertions | Final full integration tests / assertions | Errors / failures / skips | Outcome |
|---|---:|---:|---:|---|
| MariaDB | 1334 / 4500 | 602 / 5037 | 0 / 0 / 0 | PASS |
| PostgreSQL | 1334 / 4500 | 602 / 5037 | 0 / 0 / 0 | PASS |
| SQLite | 1334 / 4500 | 602 / 5040 | 0 / 0 / 0 | PASS |

Earlier complete passes are retained as `*-full.xml` (602 tests each;
5059 assertions on MariaDB/PostgreSQL, 5062 on SQLite). The recheck's 22-assertion
difference is explained by existing state-dependent user-list assertions in
`GameControllerIntegrationTest` (21) and a HTTP-server readiness retry assertion
in `TestModeHttpTest` (1), not removed scenarios or skipped execution. The
cleanup regression identities and assertions are unchanged between those runs.

Candidate remains `a4060ad` plus all preserved/current working changes. Tracked
runtime/test diff fingerprint (the preceding handoff's command):
`ac4c9d492b4f98a99f456f4e293b470e567a0df4`. The six previous new-file identities
are unchanged; `Support/FixtureCleanupTest.php` adds blob
`31040617ac4761dcf054e4f557adc61d45e0f223`.

Quality gates pass: Jest **109 suites / 1230 tests**, noise, ESLint, stylelint,
production build, l10n (**1270 keys**), browser-runner self-test, PHP coding
standards (**0/410**), all-profile compose validation and whitespace checks.
Frontend execution uses the supported cached Node `20.19.0` / npm `10.8.2`
toolchain. Durable fixture-ownership guidance is integrated into
`docs/engineering/testing.md`. Documentation encoding and backlog/link validation
pass. After all owned PHPUnit/helper processes exited, qualified all-profile
`down -v` removed only `cs-wp9-20261005d` containers, network and volumes. Reports
remain in ignored `build/wp9-20261005d/`; older/canonical environments are intact.

**Next:** RF-080-04 missing T12 assertions, pinned browser discovery, two
consecutive complete final-candidate browser gates, then parent whole-item
reconciliation. HUMAN-01/HUMAN-02 remain unauthorized/uncollected and block
WP9/G3/CONCEPT-001 closure. No commit, plan move, deployment or retained-baseline
adoption is performed.

### T12 Handover Repair and Catch-Up Evidence (2026-10-05)

The initial RF-080-04 audit found a missing operation, not just missing browser
assertions: owners could amend dates but could not record a one-occurrence
handover. Implementing that existing contract exposed the concrete-obligation
read gap and stale room receipts (RF-080-11/12). This continuation therefore
delivers that bounded integration slice plus catch-up deduplication; it does
not claim the six remaining RF-080-04 proofs or whole T12 completion.

- Production files: `TaskListDetails.vue`, `TaskListItem.vue`,
  `store/scheduling.js`, `TodayView.vue`, and `RoomTaskReadService.php`.
  The only backend addition is a batched read projection, not a migration,
  command, permission or financial-rule change. Default assignees are preserved;
  active obligations are distinct from voluntary work-share proposals.
- UI receipt refresh covers both success and 409. An independent focused check
  identified a retry that could silently carry consent to a successor occurrence;
  the repair binds drafts/consent to the occurrence identity, displays its date
  and clears the draft with a warning on replacement. The same-ID case preserves
  input. The independent static recheck has no remaining actionable finding;
  it is not a formal lifecycle review.
- Added mandatory browser identities in `family-rhythm.spec.ts`:
  `an owner records an agreed handover in the UI without changing future assignments`
  and `My Day shows one catch-up card with its original planned date, not a duplicate today`.
  The handover uses a 390px touch viewport, verifies the 44px selector, performs
  a second amendment in the same open details using the refreshed version, and
  verifies the released owner's personal list and receiving child's execution.
- `family-core-ux.spec.ts` extends its real Nextcloud DE/EN case to the handover
  labels and future-default clarification. Source/POT/EN/DE agree on **1275 keys**.
  The generated discovery inventory adds exactly the two scenarios; its other
  diff is object-key ordering from the canonical runner, not removed coverage.
  All 49 required specs retain their owning pool, without lower minimums.
- Initial focused attempts caught incorrect test assumptions (child cap setup
  through the self-only endpoint, unlocalized date comparison and helper shares
  incorrectly counted toward the obligated 100%). The tests were corrected to
  use actual owner/member contracts; no production validation was weakened.
  The incomplete German warning translation and local lint issues were repaired
  before the final full quality gates.
- Durable contracts are integrated into `docs/api/README.md` and
  `docs/concepts/ui-use-cases.md`; parent progress no longer says fixture isolation
  is pending. Parent RF whole-item closure remains for final evidence/review.

Owned project `cs-wp9-20261005e` had no volumes before provisioning. Every profile
installed through the actual fresh chain/family seed and became healthy. Image
identity remains
`sha256:8798744d6e1acabb23372918b1781cb8118bab1ae20e67e9495e12f3de26f637`
(the preceding matrix runtime; PHPUnit reports PHP `8.2.34`). Complete unit and
integration commands retain `--fail-on-skipped --do-not-cache-result`, with
integration additionally `--order-by=default` and reports under
`build/wp9-20261005e/<provider>-{unit,full}.xml`:

| Provider | Full unit tests / assertions | Full integration tests / assertions | Errors / failures / skips | Outcome |
|---|---:|---:|---:|---|
| MariaDB | 1334 / 4505 | 603 / 5070 | 0 / 0 / 0 | PASS |
| PostgreSQL | 1334 / 4505 | 603 / 5070 | 0 / 0 / 0 | PASS |
| SQLite | 1334 / 4505 | 603 / 5073 | 0 / 0 / 0 | PASS |

Jest initially passes **109 suites / 1239 tests**, both `--runInBand` and the complete
zero-noise gate; after the RF-080-13 view regression, the final complete
`test:noise` run invokes `npm test` and passes **109 suites / 1241 tests**.
ESLint, stylelint, production build, l10n, browser-runner
self-test and PHP coding standards (**0/410**) pass. Canonical MariaDB also
passed its pre-edit **602-test** integration baseline before browser work; the
table above, not that baseline, verifies the changed backend. No integration
suite overlaps browser mutations on the same database.

Candidate: `a4060ad` plus preserved/current changes; tracked runtime/test diff
fingerprint (same command as preceding rounds): initially
`527836e0af6b103a61c2a4bc42e09d650abaed17`, then
`8a8c55fc245d72d04319d667e19cb44617b9dd56` after the frontend-only RF-080-13
view/readiness repair. Backend/matrix inputs remain unchanged from the passing
provider runs. All seven previously listed new-file
blob identities remain unchanged. Localization blobs:
`en.json` = `f144daa46f792fe69f11d28b4bbc3eb8b8870704`,
`de.json` = `7bb6361c49c358659813bbe769105bbc55ae7810`,
POT = `68bedde3c07b706cbd5063fc2c0a717ea72a2917`.

After all owned PHPUnit/helper processes exited, qualified all-profile `down -v`
removed only `cs-wp9-20261005e` containers/network/volumes. Ignored JUnit evidence
remains; `cs-wp9-20261005a`, canonical containers and unrelated environments were
not recreated or removed. Canonical browser tests use declared serial resets and
AJAX cron is disabled through `occ background:cron`.

Complete browser run `build/e2e-gate/run-KYwj6N` is **FAIL**, not evidence for
the required pair: the normal pool passes; the serial DB pool has one atomic
creation failure; the owner-scheduling pool has six premature-readiness failures.
All new handover/catch-up and DE/EN cases pass in that full run. The subsequent
targeted runs pass after the bounded RF-080-13 repairs. The complete rerun
`build/e2e-gate/run-bCrhwS` stops during `chromium`, before any completed pool
report; the background process is no longer registered and a process check
finds no remaining gate/test-run worker. It is **INCOMPLETE**, never PASS or a
qualifying consecutive run. No browser retry/skip/timeout relaxation was used.

**Next technical action:** rerun `npm run test:e2e:gate` in the supported Node
environment and resolve any remaining full-run failure before closing RF-080-13.
Then continue free-day neutrality, fixed/relative explanation,
same-device identity reset, free/paused reminder suppression, keyboard-only core
execution and reduced-motion override. Then run the required consecutive
complete browser pair on that final runtime/fixture/discovery candidate and
reconcile the parent whole-item evidence. HUMAN-01/HUMAN-02 remain separately
unauthorized/uncollected; no commit, final review, plan transition, deployment
or retained-baseline adoption is performed.

### Final Automated T12 Evidence and Consecutive Browser Pair (2026-10-05)

The continuation first completed the prior RF-080-13 rerun as `run-L6t9N6`:
all three pools passed, no retries/skips/failures/flakes. That pass predates the
new evidence scenarios and does **not** count toward the final pair below.

Only browser tests, discovery and documentation changed in this continuation;
all existing WP9 production/backend/matrix edits and unrelated `.gitkeep`
deletions were preserved. No new production behavior, migration or l10n key was
needed. The six remaining RF-080-04 proofs are implemented in the five existing
specs documented in permanent release-test-plan section 12.2. Five scenarios
were added; the existing child checklist scenario now also traverses the real
keyboard order and completes work without mouse/programmatic focus. Discovery
retains every previous identity, all 49 required spec owners and raised (never
lowered) affected minimums. Other manifest diff movement is existing generated
object-key ordering, not removed coverage.

Initial focused execution caught two test-setup mistakes: weekday values must
use the API's named weekdays, and the positive confetti control can outlive a
short DOM-removal expectation. The recurrence input was corrected; reduced
motion is now verified first, then a live no-preference change demonstrates the
positive control, without waiting for animation duration or changing timeouts.
Independent focused checking found two insufficient setups: no-work alone did
not exercise explicit weekday unavailability, and an undo entry could expire
before logout. Both were strengthened (real planned obligation before making
the dispatch weekday free; live undo assertion immediately before logout).
Static recheck found no remaining issue in those deltas. Complete affected
specs then passed **34 scenarios plus 3 setup tests**, zero skips/failures.
This was an implementation check, not a formal lifecycle review.

Final candidate remains `a4060ad` plus preserved/current changes:

- Tracked runtime/test diff fingerprint (same `git diff --binary -- docker lib
  src tests scripts phpunit.integration.xml phpunit.unit.xml | git hash-object
  --stdin` command): `bf63485de4d32d9a09679d4c98d12702a61ccd09`, unchanged
  before, between and after the pair.
- Built `js/chorestrike-main.js` Git blob:
  `e7e4f78ec4061c59e75bf30eff55a21bcb13f6e2`; discovery inventory blob:
  `422316db948d5ce4c1d4bd2803bafb873a729fe7`.
- All seven untracked source blob identities remain unchanged from the preceding
  matrix/fixture rounds. No runtime/fixture/discovery/build changes occurred
  between the two complete gates; only documentation was updated.
- Final build/browser toolchain: Node `20.19.0`, npm `10.8.2`. Canonical browser
  image: `sha256:795f1662233b5012f584f30aae5eedbeaabf0b394598e74afc8570fd113f0067`,
  with the live bind-mounted app and final frontend build. This is distinct from
  the isolated matrix image recorded above; no image rebuild is implied.

`npm run test:e2e:gate` ran twice consecutively with the runner's
`--workers=1 --retries=0 --forbid-only` enforcement:

| Run / UTC window | Chromium passed | Serial DB passed | Scheduling owner passed | Skips / failures / flakes | Result |
|---|---:|---:|---:|---|---|
| `run-7H4sub`, 13:03:43-13:27:42 | 85 | 164 | 39 | 0 / 0 / 0 | PASS, exit 0 |
| `run-VTfa1r`, 13:28:17-13:58:01 | 85 | 164 | 39 | 0 / 0 / 0 | PASS, exit 0 |

Each pool total includes three authentication/seed setup tests: **279 domain
scenarios + 9 setup executions = 288 passes per complete gate**. Local raw
reports, sanitized runner summaries and traces stay under ignored
`build/e2e-gate/<run-id>/`; no raw report or identifying human data is published.
No integration suite or unrelated reset overlapped the browser reservation.

Renewed quality gates pass: canonical MariaDB **1334 unit / 4505 assertions**
and **603 integration / 5069 assertions**, no skips; Jest **109 suites / 1241
tests**, including the zero-noise gate; ESLint, stylelint, production build,
l10n (**1275 keys**), browser-runner negative controls, PHP coding standards
(**0/410**), documentation encoding, backlog/link checks and diff whitespace.
The cross-provider `cs-wp9-20261005e` reports remain applicable to the unchanged
backend/matrix inputs, rather than being misrepresented as a new matrix run.

The parent now has an exact RF-070 ownership table; stale drafting references
to nonexistent teamwork/minigame suites were replaced with delivered owners.
The stored final provider reports explicitly include tombstone, reward erasure
and same-UID non-rebinding tests, correcting the earlier inventory's still-open
DB-04 note. Parent whole-item findings remain unchecked pending final review,
not silently closed by file existence or inherited child passes.

**Remaining boundary:** RF-080-05 / HUMAN-01 and HUMAN-02 are not authorized,
started or collected. Separately authorized coordination, consent, unaided
adult/child comprehension and 14 days voluntary use still block WP9/G3 and
CONCEPT-001 completion. Final Standard B/Full review remains pending. Canonical
browser processes have exited and the reservation is released; no matrix or
unrelated containers/volumes were modified or removed in this continuation.
No commit, plan move, deployment, recruitment or retained-baseline adoption
was performed.

### Successor Suites of the Coverage Inventory (2026-12-22)

The [inventory](#pre-execution-coverage-inventory-2026-10-05) above is dated 2026-10-05. The
simplified core (CS-PLAN-090, CS-PLAN-091) and the arcade (CS-PLAN-086) retired some of its suites
together with their subject. This map names the present owner of each requirement (RF-080-18);
suites not listed here still exist under their name.

| Retired suite | Group | Present owner |
|---|---|---|
| `OccurrenceServiceTest`, `OccurrenceTimelineTest` | T1 | `WindowServiceTest`, `CycleTimelineTest`; the switch of the stored data in `CycleCutoverStepTest` and `RecognitionSourcesTest` |
| `AgreementServiceTest`, `PauseAgreementTest` | T2 | `PauseAbsenceTest`; agreements no longer exist, reassignment is an edit of the task (`TaskFormTest`) |
| `PauseAgreementConcurrencyTest` | T2 | `PauseConcurrencyTest` for the stale revision, the replayed receipt and the rollback; the races of a plan against a pause and of two restarts have no subject any more |
| `SchedulePlanAggregateTest`, `SchedulePlanServiceTest`, `SchedulePlanConcurrencyTest` | T2, T3 | `SuggestionPlannerTest`, `SuggestionServiceTest`, `SuggestionDayStepTest` and `LiveSuggestionTest`, the last one also for two first reads at once; a plan is no longer applied |
| `WorkShareMapperEnergyTest` | T3 | `LiveSuggestionTest` (done and overdue work takes the energy of the day), `WorkShareCountTest` (undone work and replaced shares do not count) |
| `PauseSettings.spec.js` | T9 | `AbsenceView.spec.js`, `pauses.spec.js` |
| `SchedulePlanner.spec.js` | T9 | `CalendarView.spec.js`, `CalendarAgenda.spec.js`, `TodayView.spec.js`, `scheduling.spec.js` |
| `RecurrencePresetSelector.spec.js` | T9 | `TaskRhythmField.spec.js`, `TaskForm.spec.js` |
| `SnakeLeaderboard.spec.js` | T10 | `GameLeaderboard.spec.js` |

Every PHPUnit suite of the inventory that still exists and every PHPUnit successor above passed in
the matrix `cs092h` of the installed `0.8.0-alpha.7` on MariaDB, PostgreSQL, SQLite and the AIO
row, without a failure, an error or a skip.

## Draft Validation

2026-10-02: `npm run backlog:check`, `npm run docs:encoding` and
`git diff --check` passed for the documentation round. Referenced existing
browser specs and provisioning paths were inspected; matrix compose and schema
test paths are explicitly future files. This is not Standard A or runtime
evidence. Unrelated pre-existing `.gitkeep` deletions were left untouched.

## Review Outcome

- **Review:** Standard A, 2026-10-03 (main agent, no subagents; review record
  `docs/backlog/archive/CODE_REVIEW_2026-10-03.md`).
- **Baseline:** `master` at `c034e32ab08fbc67566410e50192f52cb64843df`; index
  empty at capture (staged-diff sha1
  `e69de29bb2d1d6434b8b29ae775ad8c2e48c5391`); unstaged-diff sha1
  `fc62c603a31d55e4de8b006ff9c0a43012219852` covering the draft-support
  tracking package plus the unrelated pre-existing `.gitkeep` deletions,
  preserved unstaged; untracked plan SHA256
  `10C41B27785AB2EEFA5A6E3B8E2751B6259F804B8855BEAC2B2B3E45F61EE9F1`.
- **Outcome:** `PASS` — zero findings, zero open decisions.
- **Verification:** every section-1 baseline citation exact against the
  runtime (MariaDB 10.6 with fixed names/port 8080, MySQL-only entrypoint
  probes and hardcoded `--database='mysql'`, `pdo_mysql`/`pdo_pgsql` without
  an asserted SQLite driver, `compose.test-matrix.yml` absent, the isolated
  toy-schema SQLite lock case in `HouseMutationConcurrencyTest.php`,
  `markTestSkipped` on non-MySQL in `RewardConcurrencyTest.php`, the
  three-pool zero-retry/no-skip gate in `scripts/run-e2e-gate.js`, the
  `#family-acceptance-protocol` rules in `ui-use-cases.md`, open/partial
  parent RF-070 items); manifest all-N absent / all-M present; parent
  CS-PLAN-070 authorizes exactly this WP9 slice (WP9 row, T12 mapping, G3
  gate, 4-6-day + 14-calendar-day allowance); no overlap with any other
  active plan; nine template sections, per-step ownership, coherent scope,
  named risks, complete acceptance criteria and a concrete test plan all
  verified.
- **Fixes:** none required.
- **Decisions:** none — the parent authorizes exactly this slice, the C5j
  consent/anonymity rules are already approved, and no behavior,
  architecture, migration or security question arose.
- **Gates:** `npm run backlog:check`, `npm run docs:encoding` and
  `git diff --check` green after the activation edits; runtime gates belong
  to implementation steps 2-6 and were intentionally not run (no runtime
  file changed).
- **Lifecycle:** plan moved `new/` → `active/`; CONCEPT-001 stays In
  Progress with CS-PLAN-080 as the WP9 owner; parent header/WP9 row,
  `docs/README.md`, `docs/plans/README.md`, `docs/backlog/backlog.md` and
  `ACTIVE_TASKS.md` updated; review record
  `CODE_REVIEW_2026-10-03.md` created.

### Interim Standard B — 2026-10-06 — `PASS-WITH-FIXES` (plan stays active)

- **Scope:** the WP9 slice of the remaining uncommitted round at `master`
  `6c85e55` (dual attribution with CS-PLAN-082, operator-resolved): production
  mappers/`RoomTaskReadService`/`TestDataService`, handover frontend
  (`TaskListDetails`/`TaskListItem`/`scheduling.js`/`TodayView`/`TaskManager`),
  the isolated matrix + entrypoint provisioning, portable race workers with
  `QueryBarrier`, fixture-isolation teardown, T12/handover browser scenarios
  and discovery, this plan's evidence sections and the durable docs.
- **Baseline:** index empty at capture; unstaged-diff SHA256
  `4435B8C302140AE7E06A12F5060FF5312BE211D165637646794F6F8676B525BD`;
  runtime/test candidate fingerprint `d917dc6b4a127a9ea01c3f8bf8550d627372cb43`.
- **Verification:** no weakened tests — removed provider guards were replaced
  by real cross-provider workers, schema assertions ported to Nextcloud
  abstractions (equal/stronger), query budgets keep MariaDB ceilings with
  exactly pinned provider overhead, gate minimums only raised; handover/
  occurrence-identity contracts match the recorded RF-080-11/12 resolutions
  (consent cleared on occurrence replacement, preserved on same-ID conflict);
  i18n 1275 keys exact. Review gates green (details:
  `docs/backlog/archive/CODE_REVIEW_2026-10-06.md`), including a fresh NC35
  MariaDB candidate run: unit 1341/4636 OK, integration 603 OK, zero skips.
- **Findings:** none against this plan's slice; the review's single minor
  finding (`scripts/test-runtime.js` CLI error message) belongs to
  CS-PLAN-082's slice and was fixed in-round.
- **Boundary:** RF-080-05 / HUMAN-01/02 still block WP9/G3/CONCEPT-001; the
  NC31 browser pair remains historical for the newer runtime (CS-PLAN-082 R4
  owns the renewed pair). No plan move, no human-evidence claim.

### Interim Full — 2026-10-12 — `PASS-WITH-FIXES` (plan stays active)

- **Scope:** the uncommitted WP9 operator core-use feedback round at `master`
  `4886e32` — 29 modified paths plus the new `src/composables/useHouseMemberNames.js`
  (filters, assignment names, action contrast, My Day room links, participation
  validation, e2e/gate hardening, l10n, plan/durable docs). Full tier: four
  parallel read-only reviewer tracks (correctness, architecture,
  security/privacy, performance/quality); record
  `docs/backlog/archive/CODE_REVIEW_2026-10-12.md`.
- **Baseline:** index empty at capture; unstaged-diff SHA256
  `AABF9002CC989EF8F5CC65F96ADDD799A3E95B068604C05D44785796E0E0EA4D`;
  untracked composable SHA256
  `916D1B6CC8ABBA73221194C76EFD107ABD94BCE29244663AB7A30EC23C728A45`.
- **Outcome:** `PASS-WITH-FIXES` (interim). Consolidated findings: 2 major,
  5 minor, 8 nits; ten fixed in-round (three logic fixes user-approved in one
  batched decision), one new plan-owned finding (RF-080-16), the rest recorded
  nits without follow-up. Two reviewer suspicions disproven on verification
  (InsightsView correction draft is always an array; other `#/tasks` consumers
  covered by gate evidence).
- **Fixes:** member-name fetch now cached across view mounts (TaskList guard
  pattern) with composable unit spec; TaskList claim dialog resolves the
  assignee name reactively plus regression; TaskManager keeps assigned rows
  visible while the actor identity is unresolved (mirrors `TodayView.isMine`)
  plus regression; `assignmentLabel` null-safe and Map-based; e2e claim-dialog
  and overflow assertions hardened; TaskManager normalized to LF and its
  scope predicate extracted; TodayView assignee-label duplication extracted.
- **Decisions (batched, 2026-10-12):** (1) review commit carries the WP9 slice
  only — the BUG-SEC-001 contact-documentation changes (README/SECURITY/
  CONTRIBUTING/CODE_OF_CONDUCT and their backlog hunks) stay uncommitted until
  the operator verifies mailbox receipt/reply; (2)(3)(4) the duplicate-fetch,
  unresolved-identity and claim-dialog fixes were applied in-round.
- **Gates:** Jest 118 suites / 1671 tests, ESLint, Stylelint, production build,
  `l10n:check-keys` (1280 keys), `docs:encoding`, `backlog:check` green. No PHP
  changed; the canonical Docker backend gates are unchanged from the 2026-10-12
  record (unit 1372 / integration 604). Browser: the focused family/takeover
  evidence predates the review hardening; full-gate requalification remains the
  open RF-080-15 requirement and renews it.
- **Boundary:** RF-080-05/14/15/16 keep the plan `active/`; no human-evidence,
  deployment, adoption or production claim.

### Final Standard B — 2026-12-22 — `PASS-WITH-FIXES`

- **Scope:** the whole plan with the parent's G3: manifest, coverage matrix, acceptance criteria,
  findings, human evidence, owning backlog items and durable docs. Record:
  [CODE_REVIEW_2026-12-22](../../backlog/archive/CODE_REVIEW_2026-12-22.md#standard-b-final---cs-plan-080-wp9-and-family-evidence).
- **Baseline:** `master` at `80164fda`, clean index and tree, branch `docs/close-cs-plan-080` in
  its pinned worktree. The review changes documentation only.
- **Technical evidence that counts for the installed version:** `0.8.0-alpha.7` (`3a279418`),
  matrix `cs092h` with unit 2047 and integration 812 on all four rows, browser gates `run-ftYnvP`
  and `run-ZPZXD0` with 373 tests each, none failed, flaky or skipped. The NC31 results of
  2026-10-05 stay as history.
- **Findings:** RF-080-05, RF-080-15 and RF-080-18 resolved; RF-080-19 found and fixed. None open.
- **Decisions:** D-080-01 to D-080-05 (operator, 2026-12-22).
- **Transition:** `active/` to `done/`; CONCEPT-001 and TECH-TEST-005 archived. RELEASE-002 keeps
  field use and the beta.
