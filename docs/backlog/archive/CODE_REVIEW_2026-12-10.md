# Code Review Record — 2026-12-10

## Full (interim) - CS-PLAN-092 WP-B

**Outcome:** `PASS-WITH-FIXES`. The plan stays in `active/`.

### Scope and capture

- Tier: Full, interim, owning plan
  `docs/plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md`. Four read-only
  reviewers in parallel: correctness, architecture, security and data flow, performance and
  code quality. All four returned a valid result.
- Base HEAD `0c773bc5` on `feat/alpha6-round` in its pinned worktree, 0 behind `master`; two
  staged deletions (`DangerZoneSettings.vue` and its spec); 90 changed paths at capture, three
  of them untracked (fingerprint `f4c6cc23` for code and tests with the untracked files,
  `570611a6` for the documents).
- WP-B (FEAT-UX-071): `CleanlinessService`, the new `RoomCleanliness`, `WindowService`,
  `FloorService`, `HouseService`, `CompletionReadModel`, `RoomReplayService`; the `Room` and
  `House` entities, `RoomMapper`, `RoomEventMapper`; the house, floor, room and room-task
  controllers and the routes; `taskGrouping.js`, `TaskManager.vue`, `TaskGroupList.vue`,
  `HouseStatsCards.vue`, the Settings view and its category, the house and rooms stores;
  `l10n/`; the unit, integration and browser tests with the gate manifest; ADR-024, the API
  reference, `architecture.md`, `testing.md`, the user guide, the plan and the tracking files.
- The operator's GUI review of WP-B preceded the review (2026-12-10): accepted, with one
  change. *Need cleaning* counts the rooms with a task past its due day (D-092-27, replacing
  D-092-06); D-092-19 and D-092-21 to D-092-23 stand. The change was part of the reviewed
  state.

### Findings

| ID | Severity | Area | Issue | Resolution |
|---|---|---|---|---|
| F1 | minor | `roomTasks.js`, `taskCycle.js` | Creating, saving or deleting a task and putting one to sleep or waking it change which tasks count, but answer no room: the room and floor headings showed a value the server no longer derived until the view was opened again | The stores reread the loaded rooms after these writes (`refreshDerivedProjections({ rooms: true })`, D-092-28); five cases in `roomTasks.spec.js` and `taskCycle.spec.js` |
| F2 | minor | `RoomMapper::findByHouseId()` | No order: on PostgreSQL a room whose row a completion had written could change its place in the floor's list. Found when an order assertion of the new integration test failed | Ordered by id (D-092-32); `RoomMapperOrderTest`, which fails without the order |
| F3 | minor | `HouseService::getHouseStats()` | It read the house again and the floors, whose key the controller dropped; both statements were part of the pinned budget | It takes the house and reads the rooms only; the statistics cost 5 statements instead of 7 |
| F4 | minor | `CleanlinessService::taskValue()` | A public second entry point that only tests called | Removed; the tests read one task through `roomReadings()` |
| F5 | minor | `CleanlinessServiceTest` | Unpinned branches: work on the next due day itself (c = X1), a late fixed completion, a wake date after a completion, an anchor on the day after the fulfilled rule day, the due day after a bounded after-completion rule | Five cases with frozen values |
| F6 | minor | `TaskGroupList.vue`, `HouseStatsCards.vue` | The percent sign stood outside the translation: German headings read "38%" beside "100 %" in the help line | The existing `{percent}%` message (D-092-30) |
| F7 | minor | room payload, *last cleaned* | The day also reflects tasks that not every member may see. Older than WP-B; the derived value beside it leaves such tasks out | Operator: fixed in WP-E of this plan, BUG-SEC-005 (D-092-31) |
| F8 | minor | `RoomController` | The create and rename answers call the serialization read from the controller, where the other answers get the room inside a service | Not changed: the controller shapes the answer through the one serialization, and the write service keeps returning the entity (D-092-29) |
| F9 | minor | `architecture.md`, CR-SVC-67 | Stale: a `houseHealth` of the house payload, `Room::needsCleaning()`, monster readouts, the cache columns described as live values; three removed methods still listed in the backlog | Updated |
| F10 | nit | `RoomCleanliness::readingsOf()` | The single-room read did not check that the room belongs to the house; every caller checks before, no path reaches it | Operator: scoped now. The read goes through the house-scoped `RoomTaskMapper::findByHouse()` with a room filter; an integration case reads a room through another house |
| F11 | nit | `l10n/en.json` | The English help line wrote "100 %" where every other English figure has no space | "100%" in English, German unchanged (D-092-30) |
| F12 | nit | `RoomCleanliness`, ADR-024, D-092-24 | "Four statements whatever the number of tasks" holds up to 500 active room tasks; `TaskMapper::findByIds()` does not chunk | Worded exactly; the mapper is shared and older: CR-SVC-71 |
| F13 | nit | `RoomReplayService`, `RoomEvent`, `FloorService`, `routes.php`, `CycleCommandQueryBudgetTest`, `house.js` | Comments that still described the reset as written, a pruned single-floor read, a raised budget without its reason, an orphaned JSDoc line | Updated; the pruned route is noted like the others |
| F14 | nit | `rooms.js`, `settings.css`, `ArcadeResetList.vue`, `CommandAuditTest` | Leftovers: the unused `totalRooms` getter, the style of the removed *Danger Zone* card, a comment naming it, the `house.reset` audit case | Removed |
| F15 | nit | `HouseService` | Three constructor dependencies it never uses, older than WP-B | CR-SVC-67 (folded in) |
| F16 | nit | `CleanlinessService::fixedPoints()` | Its comparison of anchor and completion stands beside `WindowService::firstOpenFixedDay()` | Not changed: the helper answers which rule day is open, the comparison what anchors the curve; the boundary between them is pinned by a case of F5 |
| F17 | nit | `DerivedCleanlinessTest` | Fixture days and reads take the wall clock separately; a run across midnight UTC shifts them | TECH-TEST-017 (folded in) |
| F18 | nit | `task-completion-full-flow.spec.ts` | The heading was asserted only after a reload, which a fresh read satisfies anyway; the cleanliness assertions of the undo case ran on a one-time task, which does not count | The heading is asserted before the reload; the undo case states that it pins an unchanged value |
| F19 | nit | plan | The manifest missed `CycleRule.php` and `RoomEventMapper.php`; D-092-21 did not name `findByRoomIds()`; one WP-B line contradicted D-092-20 | Updated |

Security and data flow, beyond F7 and F10: every read of a derived value checks house
membership first, no route is public, the rule leaves private and owner-only tasks out of the
value and of *Need cleaning*, the reset is gone on every layer, and nothing in the change
writes, resets or drops a persisted fact; no migration step was added.

Open after the review: none in WP-B. Routed to WP-E: BUG-SEC-005. Routed to the backlog:
CR-SVC-71; folded into CR-SVC-67 and TECH-TEST-017.

### Decisions

The operator's GUI review: D-092-27. The operator's answers to the two questions of the
review (security findings are not fixed without one): F7 is fixed in WP-E and public as a
sanitized entry, F10 is fixed at once (D-092-31). Taken in the review: D-092-28 (the rooms
read again), D-092-29 (the room commands), D-092-30 (percent), D-092-32 (the order of the
rooms). No question is open.

### Gates

On the reviewed and fixed state: Jest 2696 in 185 suites; ESLint; Stylelint; the production
build; `l10n:check-keys` (1300 keys); PHPUnit unit 1919 and integration 737 on the canonical
stack; `php-cs-fixer` (dry run, no file to fix); `backlog:check` with its link check,
`docs:encoding`, `agents:check`, `git diff --check`, LF endings. The browser gate passed with
362 tests in five projects and no skip (`run-A7H9u8`); it has one test less than before WP-B,
because two settings scenarios of the reset became one. Before the review fixes the same gate
had passed on the GUI-review state with D-092-27 (`run-iJtc2c`).

### Transition

None: the plan stays in `active/`. One scoped review commit on `feat/alpha6-round`; no merge or
push.

## Full (interim) - CS-PLAN-092 WP-E

**Outcome:** `PASS-WITH-FIXES`. The plan stays in `active/`.

### Scope and capture

- Tier: Full, interim, owning plan
  `docs/plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md`. Four read-only
  reviewers in parallel: correctness, architecture, security and data flow, performance and
  code quality. All four returned a valid result.
- Base HEAD `473220bd` on `feat/alpha6-round` in its pinned worktree, 0 behind `master`;
  nothing staged; fingerprint `91fb2be4` of the uncommitted diff with the untracked files at
  capture. After the fixes the package has 177 changed paths, nine of them untracked.
- WP-E, six defects. BUG-I18N-002: `src/utils/l10n.js`, `src/utils/toast.js`,
  `errorToast.js`, the lint rule and one import line in 103 files of `src/`. BUG-API-002:
  `appinfo/routes.php` and the scheduling store. BUG-UX-018: `CycleService`,
  `CycleProjection`, `CycleMisses`, `CycleAdvanceService`, `WindowService`, `CycleMapper`,
  `CompletedTaskMapper`. BUG-SEC-004 with CR-SVC-69: `CommandService`, `CommandReceipt` and
  its mapper, `AccountErasureService`, the new `Db/JsonColumnRewriter`. BUG-SEC-005:
  `CleanlinessService`, `RoomCleanliness`, `Room`, `FloorService`, `TaskGroupList.vue`.
  With them the unit, integration and browser tests, `l10n/`, ADR-021, ADR-024, the API
  reference, `architecture.md`, `testing.md`, `development.md`, three guidelines, two
  skills, the plan and the tracking files.

### Findings

| ID | Severity | Area | Issue | Resolution |
|---|---|---|---|---|
| F1 | major | `CycleService::reopenUnderLock()` | A reopened cycle took its postponement back only while its unmoved window was still open. A cycle that needed presses is usually done after that: it then reopened unmoved, the next cycle was current, and the next pass recorded it as missed with the unmoved window | Every open cycle is tried with the window its completion froze, and the first that is current with it takes it (`CycleProjection::restorePostponementUnderLock()`, D-092-39); unit cases and an integration test that fails without the fix |
| F2 | minor | the same restore | It read the frozen window of the entry being undone. When the older of two entries was deleted first and the later one after it, the older cycle reopened without its postponement | The window of the cycle's latest undone completion (`CompletedTaskMapper::findUndoneWindows()`); integration test |
| F3 | minor | the frozen window's inverse | Any offset between the frozen window and the rule day counted as presses, also when the task stored no postponement; under an after-completion rule an interval edited since read as a postponement | Nothing stored, nothing taken back; for a `c` key only a move that presses can have made (`WindowService::frozenPostponement()`); unit cases |
| F4 | minor | `CycleMapper::findReopenedUnclosed()` | Several undone completions of one cycle overwrote each other in the order the database returned them, and the end of the window was tested per row | The latest completion of a cycle speaks for it, and its window is tested; mapper test |
| F5 | minor | the timeline pass after the update | The read has no lower bound in time: the first pass under `0.8.0-alpha.6` records every cycle an undo left behind since the derived model began, for the members responsible on that day. Nothing stated it | Operator: they are recorded (D-092-40); ADR-021 states it and P4 counts the rows |
| F6 | minor | `AccountErasureTest` | The long-history test would also have passed without the filter of the candidate read | It asserts the filter in both read statements |
| F7 | major | BUG-SEC-004 | The unkeyed hashes of a house go at an account erasure. An account erased before `0.8.0-alpha.6` keeps them until another account of that house is erased | Operator: a data step of WP-S forgets every unkeyed hash at the update, and the comparison with it goes (RF-092-02); WP-E stays as implemented until then |
| F8 | minor | `eslint.config.js`, D-092-34 | The rule refused named imports only: deep and dynamic imports, the rest of `@nextcloud/dialogs` and the server's globals passed, and the plan said the rule could not erode | Deep and dynamic imports, the whole dialogs package and the globals `t`, `n`, `OC`, `OCP` are refused; the plan and `i18n.md` name what is left to review |
| F9 | nit | `appinfo/routes.php`, two services | The pattern took a space at either end. MariaDB compares the padded value as equal to the stored ID, and the arcade reset stored its start point under the value of the URL. No right is gained | Operator: closed. The pattern refuses a space at either end; the arcade reset and the coin factor act on the ID as stored; route, unit and integration cases |
| F10 | minor | `CycleService`, `CycleMisses` | The miss an undo records at once and the one the job records later lived in two classes | Both are `CycleMisses`'s (`recordReopenedUnderLock()`, `leftBehind()`); D-092-38 says why their conditions differ |
| F11 | minor | `CycleProjection` | The inverse of `WindowService::window()` stood outside `WindowService` | `WindowService::frozenPostponement()` |
| F12 | minor | `RoomCleanliness::readingsOf()` | Every house-wide read now loaded the ended room tasks, their definitions and completions; the statistics show no day and paid for nothing | The statistics read the active room tasks only; D-092-35, ADR-024 and `architecture.md` state the cost of the room reads |
| F13 | minor | `CycleAdvanceService` | Every room task of a pass that needed work read the undone completions again under the house lock | Only one the batch found a left-behind cycle for; the index is a question for WP-S (RF-092-03) |
| F14 | minor | `MemberUserIdRouteTest` | The router of a test process matches as a GET request, so the match of the three routes was never asserted | Matched as a request with the route's verb |
| F15 | minor | `PostponeAndHistoryTest` | The data provider took the weekday when the suite was built, not on the fixture's day | Taken in the test |
| F16 | minor | ADR-021, D-092-39 | Both said the later cycle's postponement always goes; it stays when the reopened cycle was not moved | Worded as implemented |
| F17 | minor | ADR-024, `architecture.md`, `testing.md` | "Four statements for up to 500 active room tasks, one when none is active" no longer described the read | Updated |
| F18 | minor | `architecture.md`, size inventory | Two rows of `src/` were stale since WP-A, and two files WP-A took over the guideline had none | Corrected and added; the rows of this package re-measured |
| F19 | nit | `CycleMisses::recordLeftBehindUnderLock()` | The responsible members were read once per cycle | Once per room task |
| F20 | nit | `CommandService` | Every command computed the unkeyed hash, which only a receipt from before the release needs | Computed when such a receipt is compared |
| F21 | nit | `CompletedTaskMapper`, `CycleMapper` | The helper of the two rewrites was built with `new` | A static helper that takes the connection |
| F22 | nit | `CycleMapper::findReopenedUnclosed()` | A read that starts at the completions lives in the mapper of the cycles | Not moved: its answer is the cycles without a closed row; the docblock says so |
| F23 | nit | `CommandReceiptMapper::forgetUnkeyedHashes()` | The statement reads every receipt of the house under the house lock | Accepted for a rare command and stated; it goes with RF-092-02 |
| F24 | nit | `CommandService::runCommand()` | About 115 lines, older than this plan | CR-SVC-70 (folded in) |
| F25 | nit | `architecture.md`, `CycleAdvanceService` | Two sentences each named another class as the only writer of cycle rows | `CycleService` writes the `done` rows, `CycleMisses` the `missed` ones |
| F26 | nit | API reference, `task-model-and-sync.md` | Neither said that a retry of a command from before the release conflicts once its hash was forgotten | Added |
| F27 | nit | `AccountErasureService`, two tests | Docblocks: the erasure's step for the receipts was missing, one test claimed unread rows it cannot show, one was stale | Updated |
| F28 | nit | `DerivedCleanlinessTest` | The new assertions compared with the wall clock of a second read | They take the day from the completion |
| F29 | nit | the readings of `RoomCleanliness` | The array shape is repeated in five docblocks, and its key `lastDone` is the payload's `lastCleaned` | Not changed: the key names the input, the payload the product term, and three keys do not carry a value object yet |

Security and data flow, beyond F7 to F9: the three routes stay owner commands that resolve the
member in the caller's house; the plain-text `t()` reaches no `v-html`, and a toast escapes
its text once; the receipt hash is a keyed HMAC whose key never leaves the server; *last
cleaned* follows the same visibility rule as the derived value; both rewrites of the erasure
stay scoped to the house. Nothing in the change resets or drops a persisted fact, and no
migration step was added.

Open after the review: none in WP-E. Plan-owned for WP-S: RF-092-02 (F7) and RF-092-03 (F13).
Folded into CR-SVC-70: F24.

### Decisions

The operator's five answers of 2026-12-10, each the recommended option; a security finding is
not fixed without one: *last cleaned* is the derived day, and what only the journal knows is no
longer shown (Q-092-10); every unkeyed receipt hash is forgotten at the update by a data step of
WP-S (Q-092-11, F7); a reopened cycle takes its postponement back and the later cycle's goes
(Q-092-12); the route pattern and the two services are closed against a padded ID (F9); the
first pass after the update records the cycles left behind before it (D-092-40, F5). Taken in
the review: D-092-33 to D-092-39 as amended. No question is open.

### Gates

On the reviewed and fixed state: Jest 2711 in 187 suites; ESLint; Stylelint; the production
build; `l10n:check-keys` (1300 keys); PHPUnit unit 1931; integration 758 without a skip on
the canonical stack (PostgreSQL 18.6) and on the MariaDB 11.8.6, PostgreSQL and SQLite rows of
the provider matrix; `php-cs-fixer` (dry run, no file to fix); `backlog:check` with its link
check, `docs:encoding`, `agents:check`, `git diff --check`, LF endings. The browser gate passed with 363 tests in five projects and no skip (`run-lapUYf`); it has one test more than after WP-B, the member with a space and an apostrophe.
The three new integration tests of the restore were run with it switched off and failed.

### Transition

None: the plan stays in `active/`. One scoped review commit on `feat/alpha6-round`; no merge or
push.
