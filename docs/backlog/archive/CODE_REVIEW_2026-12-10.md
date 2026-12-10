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
