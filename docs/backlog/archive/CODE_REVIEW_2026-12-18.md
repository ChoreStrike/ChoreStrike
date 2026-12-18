# Code Review Record — 2026-12-18

## Standard A - CS-PLAN-092 WP-H amendment

**Outcome:** `PASS-WITH-FIXES`. The plan stays in `active/`.

### Scope and capture

The amendment of
[CS-PLAN-092](../../plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md)
for the fold-ins of `0.8.0-alpha.6` (WP-H): the operator's scope and product decisions of
2026-12-18 (D-092-74 to D-092-77, Q-092-13, Q-092-14), D-092-78 to D-092-82, the parts H0 to
H7, the tests row, the manifest, the order, risks and acceptance criteria, with the backlog
items FEAT-UX-015, -027, -029 and -060, BUG-UX-016 and -019, CR-SVC-66, -67, -70 and -71,
TECH-TEST-016 and -017 and TECH-DEPS-001, the closures of FEAT-UX-018, -019 and -028 in the
[archive](2026-12.md#closed-by-decision-operator-12-18), `ui-use-cases.md` and
`ACTIVE_TASKS.md`. Base HEAD `78f3b0be` on `feat/alpha6-round` in its pinned worktree.
The worktree holds the uncommitted package of WP-S (S1 to S4, 118 paths, two of them staged
renames); this review did not read that package as code, its interim Full review is still to
come (fingerprint `589515de` of the plan before the record). No subagents. Checked against
the code: `HouseService::removeHouseMember()` with its reward and pause hooks,
`HouseUserMapper::countOwnersForHouse()`, the member routes and `UserController`;
`RankingService`, `RankingController`, `RecognitionFactsService::factsForWeek()`,
`MemberPreference::isEffectiveAt()` and ADR-015; ADR-021 decisions 6 and 7,
`src/store/taskCycle.js`, `TaskManager.vue`, `TaskRow.vue` and `TaskFilterBar.vue`;
`CalendarView.vue`; `SuggestionService::todaysList()`; `npm audit --omit=dev`, the
dependency tree and a dry run of the audit fix.

### Findings

All fixed in the plan.

| # | Severity | Finding | Resolution |
|---|----------|---------|------------|
| A1 | major | FEAT-UX-029 asks for rescheduling overdue work in bulk, and the first proposal to the operator offered it. The postpone command refuses a cycle whose window has ended (`409 WINDOW_ENDED`, ADR-021 decision 6), so no bulk action could do it without changing that rule | Declined with its reason; the bulk actions are *Sleep until…* and *Wake* (D-092-78), the backlog criterion is struck, and the operator was told before deciding |
| A2 | minor | `setSleeping()` reads the rows and the rooms again after every command; a loop over it would read them once per selected task | One store action runs the commands in sequence and reads once at the end (D-092-78) |
| A3 | minor | The audit reports a fix for `minimatch`; the dry run moves it to 11.0.3 through `webdav` 5.12.0, which the widened advisory still covers (fixed from 11.0.8), and 9.0.9 is the last release of its line | Only `semver` is fixed in range; `minimatch` keeps the disposition of TECH-DEPS-001 and is read again at the runtime promotion (D-092-82) |
| A4 | minor | The departure hook of the reward requests takes an actor, and a removal passes the acting owner; the draft did not say who acts when a member leaves, nor where the member comes from | The leaving member is the actor and comes from the session, never from the request (D-092-81, H4, a risk row) |
| A5 | minor | WP-H changes files the uncommitted package of WP-S changes too (`HouseService`, `CommandService`, the task list, Insights) | WP-H starts after the interim review of WP-S and its commit; the split of `runCommand()` is done on the state WP-S leaves |
| A6 | minor | `TaskManager.vue` (560 lines) and `TaskRow.vue` (351) are above the file guideline already | The selection bar and its dialog are their own component; the two files get a property and an event each (H5) |
| A7 | minor | The fix of BUG-UX-019 could have asked for a column, and WP-H has no schema step | The stored day names what its read knew inside the placements it already stores (D-092-82) |
| A8 | nit | TECH-TEST-016 may find a real schema difference, whose repair is a migration step | H1 stops there and the operator decides before any step (D-092-82, a risk row) |
| A9 | nit | FEAT-UX-028 was listed as a feature to build, although the task list has a text search and the item's old route is gone | Asked as a question; closed as covered by the operator (D-092-75) |

Checked without a finding: no overlap with the other active plan (CS-PLAN-080); each of H1
to H7 can be validated on its own, and H1 to H3 can be dropped one by one; the operator's
steps are named; no migration step is added or edited; no stored consent, pause or other
fact of the household changes; the privacy rule of ADR-015 (no week from before a consent)
is kept by construction and has its own tests and risk row; every new string goes through
`t()`; the new route is `@NoAdminRequired` with the membership resolved on the server.

### Decisions

By the operator on 2026-12-18, each the recommended option of its question: D-092-74 (the
scope), D-092-75 (FEAT-UX-018, -019 and -028 closed), D-092-76 (absences stay, holidays
through sleeping tasks, Q-092-06 confirmed), D-092-77 (languages and the tour right before
the beta), Q-092-13 (a child does not leave on their own) and Q-092-14 (the existing
ranking consents cover the periods). Taken in the plan: D-092-78 to D-092-82. No open
question.

### Gates

Docs-only change: `npm test` (with `docsDrift.spec.js`, `repo-metadata.spec.js` and
`appliedMigrations.spec.js`), `backlog:check` (including its link check),
`docs:encoding`, `agents:check`, `git diff --check` and LF endings.

### Transition

None: the plan stays in `active/`. Twelve backlog items become *In Progress* with WP-H as
their owner, TECH-DEPS-001 names the new slice, and three items are archived as closed by
decision. No review commit yet: the plan, `backlog.md`, `ACTIVE_TASKS.md` and
`ui-use-cases.md` also carry the uncommitted text of WP-S, so the amendment is committed
with the review commit of WP-S. No implementation, merge or push.

## Full (interim) - CS-PLAN-092 WP-S

**Outcome:** `PASS-WITH-FIXES`. The plan stays in `active/`.

### Scope and capture

- Tier: Full, interim, owning plan
  `docs/plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md`. Four read-only
  reviewers in parallel: correctness, architecture, security and data flow, performance and
  code quality. All four returned a valid result.
- Base HEAD `78f3b0be` on `feat/alpha6-round` in its pinned worktree; two staged renames
  (`RoomRenameDialog` → `PlaceEditDialog`, component and spec); fingerprint
  `65e2bf3fb0b292de` of the uncommitted diff with the untracked files before the fixes.
  The package has 121 changed paths before the fixes.
- WP-S of the plan: the two steps `Version1039` (the table of the cleanliness history, the
  appearance columns, two indexes) and `Version1040` (the unkeyed receipt hashes), the
  statistics read split by outcome, the cleanliness history with `TimelineJob`, its read
  and the chart of Insights, the icons and colours of floors and rooms with the catalog on
  both sides, the tile and the edit dialog; with them the unit, component, integration,
  step and browser tests, the measurement, the recovery fixture, `l10n/`, ADR-025 and the
  ADR-024 note, the API reference, the concepts, the user guide, `architecture.md`,
  `deployment.md`, `development.md`, `testing.md`. The same package carries the WP-H
  amendment and the operator's GUI review of 2026-12-18, both reviewed before.

### Findings

21 findings in four reports; the security and data-flow track reported none.

| ID | Severity | Area | Issue | Resolution |
|---|---|---|---|---|
| F1 | minor | `CleanlinessHistoryService::record()` | The pass took today from the house's current zone. After the owner moved the zone westwards, the house was back on a day whose rows the last pass in the old zone had finished, and the pass rewrote or removed them, which ADR-025 rules out | The pass reads the rows from today on in its one read and writes nothing while a later day has rows (D-092-83); ADR-025 decision 3; unit test |
| F2 | minor | `CleanlinessHistory.vue`, `forHouse()` | `firstDay` was the first stored day inside the period, read by the section as the start of the history: after a month without a pass it said the history starts today, and a gap on the first day of the period gave "no value was kept before" although earlier days were kept | `firstDay` is the first stored day of the house before today, one indexed `MIN` read (D-092-84); seven statements instead of six; unit, integration and browser tests; API reference and ADR-025 |
| F3 | minor | `CleanlinessHistoryTest` | The deleted room of the read test was marked by hand; no test deleted a room or a floor through its service and read the history again | Integration test: a room and a floor deleted through `RoomService` and `FloorService` keep their past days and the house value of a past day |
| F4 | nit | `HistoryAndAppearanceStepTest` | Its docblock and assertion message claimed that the step leaves a populated household as it is, but the runner applies nothing there because the step is recorded | Narrowed to what it proves; the docblock names P4 as the proof for populated rows |
| F5 | minor | `architecture.md`, data model | `rooms.icon` was listed as nullable (it is not null with the default `Home` since the baseline, which is why its empty value is refused), and the floor's appearance as "a member chose" (the owner chooses, D-092-68) | Corrected |
| F6 | minor | `architecture.md`, directory tree | The new controller, entity, steps, services, components, store and utility were missing where WP-D had listed its own | Added |
| F7 | nit | `architecture.md` | The five statements of a pass without a difference were given for `recordForJobs()`, which finds the household first | Given for `record()`, with one more per changed room |
| F8 | minor | `appearance.js`, `StructureSettings.vue`, `CleanlinessHistory.vue`, `FloorMapper` | The automatic colour of a floor follows its place in the order of the floors, and four places ordered them differently when two floors shared a position, as a floor created after a deletion can | One order, by position and then by id (D-092-85): the floor read of the server, the store's `orderedFloors`, the settings and the chart's choice; integration, store and catalog tests |
| F9 | nit | `cleanlinessHistory.js`, `CleanlinessHistory.vue`, the services | The store and the period switch repeat those of the statistics; two copies, a third would come with the ranking periods | Plan-owned for WP-H (RF-092-05): H7 shares the period handling |
| F10 | nit | `CycleMapper::findClosedSince()` | About 40 lines with both statements | The two statements are private helpers |
| F11 | nit | `HouseSetupService::validateFloors()` | About 70 lines after the appearance joined | The validation of a room is its own method |
| F12 | nit | `RoomService::createRoom()` | It takes icon and colour positionally while the other three writes take the catalog's answer | Not changed: the positional icon and type predate WP-S and the colour joins them at the end; the change would touch every caller of the service in the tests for no behaviour |
| F13 | nit | `CleanlinessHistoryService` | Today came from `WindowService::todayKey()` although the injected `CalendarService` has `dayKey()` | `CalendarService::dayKey()` in both places |
| F14 | minor | `TaskRow.vue`, `TodayBonusRow.vue`, `resolveTiles()` | Every reread of the structure, after every completion, built new tile objects and rendered every row of Today and the task list again | One frozen tile per look, so an unchanged place keeps its object, and each row reads its tile through its own computed; catalog test |
| F15 | minor | `HistoryReadsMeasure` | The measurement gathered planner statistics on SQLite, which a Nextcloud install there never has; without them SQLite might walk the cycles instead of the range D-092-58 asked for | Confirmed with `EXPLAIN QUERY PLAN`: without statistics the done statement walks the done cycles of the house through `idx_cycle_house_outcome`. Measured again on the three providers, SQLite without statistics: 3.0 and 9.3 ms after three years, far under the threshold, so the read and the indexes stay; D-092-59 amended, `testing.md` table replaced, the measurement leaves SQLite without statistics |
| F16 | nit | `RoomDayMapper::store()` | A later pass that changed a room with a row of today tried an insert first and updated after its conflict: two statements | `replace()` for a room with a row; the insert stays for new rows and a lost race; the integration test pins six statements for one change |
| F17 | nit | `CleanlinessHistoryService::series()` | The room ids were built again for every day | Built once |
| F18 | nit | `CleanlinessChart.vue` | The axis labels, the readout and the value text were formatted again on every picked day | Computed values that depend on the days and the width only |
| F19 | nit | `CleanlinessChart.vue` | The plot was measured on every pointer move | Measured on a press and on the first move of a hover; component test |
| F20 | nit | `CleanlinessHistory.vue` | A failed structure read was logged twice at `error`, although the section goes on | The store logs the error; the section logs one `warn`; component test |
| F21 | nit | `AppearanceCatalog` | `isIcon()` and `isColor()` had no docblock | Added |

Security and data flow (the track reported nothing): every new and changed route is
`@NoAdminRequired`; the history read checks membership and writes nothing; the structure
writes keep `requireHouseOwner()` in the service, before and under the lock; the period, the
icon and the colour are refused at the boundary before any write and without echoing the
value; every statement binds its values, the steps included; the stored days count only
the tasks the whole household may see and name no member; deleted rooms have no line of
their own; `Version1040` catches every unkeyed hash and leaves the keyed ones; colours reach
CSS only as catalog keys mapped to tokens; no `v-html`; the new store is reset with the
identity; failures answer without detail.

Open after the review: none in WP-S. Plan-owned for WP-H: RF-092-05 (F9).

### Decisions

Taken in the review to keep the contract, none of them a product rule: D-092-83 (a changed
time zone does not reopen a day), D-092-84 (`firstDay` is where the history begins),
D-092-85 (one order of the floors). D-092-59 amended with the measurement without planner
statistics on SQLite. No question to the operator.

### Gates

On the reviewed and fixed state: Jest 2835 in 197 suites; ESLint; Stylelint;
`l10n:check-keys`; the production build; `php-cs-fixer` (0 of 562 files); PHPUnit unit 2040
and integration 787 on the canonical stack (`run-tests.js`), the integration suite on the
MariaDB, PostgreSQL and SQLite rows of the matrix (787 each, `--fail-on-skipped`); the
measurement on the three providers; the browser gate with its five projects (53 required specs, none skipped, failed or flaky); `backlog:check`, `docs:encoding`,
`agents:check`, `git diff --check`, LF endings. Not run again: proof P4 from
`0.8.0-alpha.5`, green on the state before the review; no step changed, and the pass its
postcheck runs is covered by the integration suites above. The final review runs it again.

### Transition

None: the plan stays in `active/`, WP-H starts next. The review commit carries the package
of WP-S with the fixes, the WP-H amendment with its Standard A and the record of the
operator's GUI review. No merge or push.

## Full (interim) - CS-PLAN-092 WP-H

**Outcome:** `PASS-WITH-FIXES`. The plan stays in `active/`.

### Scope and capture

- Tier: Full, interim, owning plan
  `docs/plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md`. Four read-only
  reviewers in parallel: correctness, architecture, security and data flow, performance and
  code quality. All four returned a valid result.
- Base HEAD `f90bd043` on `feat/alpha6-round` in its pinned worktree, nothing staged;
  fingerprint `50e259bf4170e9d3` of the uncommitted diff with the untracked files before the
  fixes: 130 changed and 21 new paths.
- WP-H of the plan, H0 to H7, as the operator accepted H4 to H7 in the GUI review of
  2026-12-18: the contracts (ADR-015 amendment, concepts, API reference), the dependency
  and release-test slice (`PinnedDay`, exact query budgets, the schema check of the
  preservation proof), BUG-UX-016, BUG-UX-019, CR-SVC-71, the clean-up of CR-SVC-66, -67
  and -70, leaving the household (`POST /users/leave`), several tasks put to sleep at once,
  the printable week and the ranking over 1, 4 or 12 weeks with one period switch for
  Insights (RF-092-05); with their unit, component, integration and browser tests, `l10n/`
  and the documents.

### Findings

32 findings in four reports; 28 entries below, after two duplicates across tracks (F1, F3) and two pairs on the same text (F19, F28). The security and data-flow track reported three.

| ID | Severity | Area | Issue | Resolution |
|---|---|---|---|---|
| F1 | major | `RankingService::consent()`, `MemberPreference` | A consent stored UTC's day of the midnight of the house-local Monday: east of UTC the Sunday before. The consent took effect a day early (ADR-015 decision 2) and `countsFrom` named a Sunday; no week before a consent was counted. Older than WP-H, made visible by it | Operator: fix in WP-H (D-092-90). New consents store the house-local Monday; `effectiveMondayKey()` reads every stored day as the Monday after it, so old rows read right without a rewrite. Unit tests in Berlin and New York, an integration test that stores and reads the Monday, also from a row stored the old way (it fails on the old code with the Sunday) |
| F2 | major | `TaskSelectionBar.vue`, acceptance criterion | The criterion said a refused task is *named* in the result; D-092-78 and the code count it | Operator: count, as accepted in the GUI review (D-092-92); the criterion and the concepts say so |
| F3 | major | `WorkShareMapper`, `CompletedTaskMapper::findValidByIds()`, `OccurrenceMemberMapper` | Twelve weeks of facts went into one `IN` list each; a busy household passes 1000 ids, which Nextcloud logs as an error | One statement per 500 ids, like the reads beside them; `RecognitionBatchReadTest` |
| F4 | minor | `RankingPeriodTest`, `testing.md`, D-092-89 | The budget of 13 holds only while the cutover lies more than a year back; the production household reads its stored occurrences too | A case with the cutover inside the 12 weeks: 14 and 17 statements; the condition in the docs |
| F5 | minor | `RankingService::ratioFacts()`, ADR-015 | A cycle counts while its definition is public, so a reclassified task changes up to 12 weeks; ADR-015 and the API reference promised the flag frozen at agreement | Operator: the rule stays and is written down (D-092-91): ADR-015 amendment, the API reference |
| F6 | minor | `security.md`, ADR-010 | Removal was listed as owner-only and `isHouseOwner` as a live check | The leave rule in both; the stale reference gone |
| F7 | minor | `store/ranking.js` | A consent or withdrawal read again the period of the last answer, not the one the switch showed | The panel passes its period; store and panel tests |
| F8 | minor | `store/tasks.js` | `reset()` zeroed the count of reads in flight, so a creation after a reset could miss the reread (BUG-UX-016 again) | The count balances itself; tests of the reread, also across a reset (the latter fails on the old code) |
| F9 | minor | `RankingPeriodTest` | The fixture took its Monday from the clock and the service read the clock again | The pinned day of TECH-TEST-017, its noon passed to every read |
| F10 | minor | `taskCycle.js` | A row without a target was counted as refused without a log line | A `warn` with the room task; test |
| F11 | minor | `HouseServiceLoggingTest` | No test of `house.member.left` | The leave, a child's refusal and a refusal under the lock in the audit tests |
| F12 | minor | `architecture.md` inventory | `CalendarView.vue` 301, `Settings.vue` 306 and `RoomTaskEditService` 305 were over the guideline without a row | The screen rule of the print heading moved to `print.css` (`CalendarView.vue` 298); the other two accepted with rows |
| F13 | minor | `RankingService` | `ratioFacts()` and `getRankingView()` over 30 lines | The consented part, the wallet map and the counting are methods of their own |
| F14 | minor | `architecture.md` | The `n` entry of `suggestion_days` and the join rule of BUG-UX-019 were missing | Added as ADR-022 decision 3 has them |
| F15 | minor | `architecture.md` | The owner invariants did not name the leave | Added, with its two refusals |
| F16 | minor | `simplified-core.md` | "No handing a task to someone else without their agreement" contradicted the right to assign | It names the Task Pass that was closed |
| F17 | minor | `simplified-core.md`, `ui-use-cases.md` | *Named in the result* and *Wake* | *Counted* and *Wake up* |
| F18 | nit | `CalendarView.vue` | The print heading glued three texts together | One text per case with placeholders |
| F19 | nit | `TaskSelectionBar.vue` | The result glued two texts together and had no singular | One text per case, a singular for one refused task |
| F20 | nit | `useTaskSelection.js` | A refused task whose row left the list stayed selected without a box | It leaves the selection; test |
| F21 | nit | `store/user.js` | The expected 403 after leaving was logged at `error` | `warn` for a missing membership; test |
| F22 | nit | `CommandService::writeReceipt()` | The docblock did not name the database exception it rethrows | Added |
| F23 | nit | `RecognitionFactsService::beginPass()` | "Five queries" | Six statements, the definitions one per 500 ids |
| F24 | nit | `architecture.md` | `TestDataService` 725 | 727 |
| F25 | nit | `architecture.md` | The rows of the two mappers named removed reads | Rewritten after the removals |
| F26 | nit | `PauseHistory`, `PauseProjectionService` | The two depended on each other; `canGovern()` public without a caller | The boundary and the precedence live in `PauseHistory`; `canGovern()` private |
| F27 | nit | `docs/api/README.md` | The ratio was described over agreed occurrences only | Stored occurrences before the cutover, cycles from it on |
| F28 | nit | ADR-006, `architecture.md` | `isHouseOwner()` named as live; the registry idiom described clamps the example no longer has | A retirement note; the idiom as `RewardConfigService` has it |

Also found before the review, in the preview of the printed week: the week printed in a frame
520 px wide with the range twice; fixed with the browser test checking the width.

Open after the review: none.

### Decisions

D-092-90 (the effective Monday), D-092-91 (the visibility of a cycle) and D-092-92 (refused
tasks are counted), each the recommended option of the operator's answer.

### Gates

- Jest `npm test`: 200 suites, 2875 tests; `npm run lint`, Stylelint, the build and `l10n:check-keys` (1493 keys) clean.
- PHP: php-cs-fixer 0 of 575 files; PHPUnit unit 2043 tests; integration `--fail-on-skipped` 805 tests on the canonical stack and in the matrix on MariaDB, PostgreSQL and SQLite.
- Browser gate `npm run test:e2e:gate` on the fixed state: PASSED, 5 projects, 53 required specs, 373 tests, nothing skipped, failed or flaky.
- `backlog:check`, `docs:encoding`, `agents:check`, `git diff --check` and LF endings green.
- Proof P4 (populated upgrade) stays with the final review, as planned.

### Transition

None: the plan stays in `active/`; the runtime promotion and WP-G follow. The review commit
carries WP-H with the fixes and the record of the operator's GUI review. No merge or push.
