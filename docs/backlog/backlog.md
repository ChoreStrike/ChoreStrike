# Backlog — Open Items

> **Single source of truth for everything not yet done.** Entries are organized
> into the five dependency-oriented sections fixed by
> [CS-PLAN-058 §2.2](https://github.com/ChoreStrike/ChoreStrike/blob/c03e940d071251ed62cedbe9ef4a7a2640d0f294/docs/plans/done/cs-plan-058-core-workflow-bottom-up-masterplan.md#22-backlog-as-the-execution-source-of-truth):
> **Core Workflow Program**, **Core Hardening**, **Deferred Add-ons**,
> **Infrastructure and Documentation**, and **Release**. Every open entry carries
> the standardized metadata block (see [`README.md`](README.md) for the format).
> **Done work does not live here** — completed items move to
> [`archive/YYYY-MM.md`](archive/) at completion. `npm run backlog:check`
> machine-verifies open-only entries, unique IDs, metadata, dependency
> references, and tracked links.
>
> Priority: **P0** critical · **P1** high · **P2** should-have · **P3** nice-to-have · **P4** future.

---

## Core Workflow Program

> The CR-WF umbrellas owned the core-journey acceptance criteria
> ([CS-PLAN-058](https://github.com/ChoreStrike/ChoreStrike/blob/c03e940d071251ed62cedbe9ef4a7a2640d0f294/docs/plans/done/cs-plan-058-core-workflow-bottom-up-masterplan.md);
> review record: [`archive/CODE_REVIEW_2026-09-02.md`](archive/CODE_REVIEW_2026-09-02.md)).
> **Program closure 2026-09-14:** CR-WF-01..08 and every plan-owned item are
> archived; the final Full review (`PASS-WITH-FIXES`, D-FR-03 disposition)
> folded the remaining service-level pointers into their concrete owners
> (CR-053-11, CR-053-19) and re-sectioned the non-blocking remainders. This
> section is intentionally empty — no open item blocks or extends the core
> program.

*(No open items — the program's acceptance lives in CS-PLAN-058 §8; follow-up
findings of the final review are routed to Core Hardening / Deferred Add-ons
below.)*

---

## Core Hardening

> Standalone correctness, API, persistence, i18n, and security remainders. Each
> entry states which work package it blocks (CS-PLAN-058 §2.2).

### [P3] CR-SVC-65 — Split `RoomTaskReadService` below the file-size guideline
**Status**: Backlog · **Effort**: M · **Layer**: backend · **Journey stage**: —
**Owning**: unassigned · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: CS-PLAN-088 pre-candidate Full review (2026-10-28, D-088-25)

`lib/Service/RoomTaskReadService.php` has 993 lines (928 before `0.8.0-alpha.3`)
against the ~300-line guideline. The review fixed what alpha.3 added (the My Day
method is split, one selection derivation per read, one shared block builder);
the file itself stayed, because splitting the central read service moves code
that My Day, the room views and the completion preview share, which the frozen
candidate did not take on. Cohesive parts to extract: the participation
proposal derivation (`proposalBlocksFor` and its helpers, about 120 lines), the
My Day rows (filtered daily, child rows, open-window rows, checklist counts)
and the payload/time-zone helpers.

- [ ] The read service and each extracted class stay within ~300 lines, with no
      change of any response shape.
- [ ] Unit and integration suites green unchanged, the query-budget tests
      included; a full browser gate on both rows.

---

### [P3] BUG-UX-016 — A read that started before a creation can drop the new task from a list
**Status**: In Progress (CS-PLAN-092 WP-H H2: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18 and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`) · **Effort**: S · **Layer**: frontend · **Journey stage**: task management
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Browser gate `run-v47nfT` while implementing CS-PLAN-090 WP-B, 2026-11-11

`createTaskAggregate` and the template creation add the new room task and its definition to
the stores, but a room-task or definition read that was already in flight keeps its
generation and replaces the list when it lands, without the new row. The gate showed it once
on a cold server: a task created right after a room page opened was missing from the room's
list. That page offered no creation while it loaded from then on, and went with
CS-PLAN-090 WP-C; the task list never offered creation before its first read. So no surface
triggers it today. Checked again against the one form of CS-PLAN-091 WP-B6 (2026-11-22,
D-091-163): *New Task* stays disabled while the task list loads, a room's add button exists
only on loaded groups and *Today* offers no creation; what remains is a refresh read started
by an earlier write that lands after a creation. The store rule itself, that an accepted mutation supersedes
earlier reads of its slice, is not applied to creations, and a superseded initial read must be
repeated, not only dropped.

- [x] A creation supersedes in-flight room-task and definition reads and the list is read again.
  (Implemented 2026-12-18: the creation reads again each house, room or definition read that
  is out, which drops the older answer; a saved definition does the same for its reads.)
- [x] A store test lands a read that started before the creation after it.
  (`roomTasks.spec.js`: house, room and definition reads.)

---

### [P3] BUG-API-002 — Member routes refuse Nextcloud user IDs with a space or an apostrophe
**Status**: In Progress (CS-PLAN-092 WP-E: implemented and reviewed 2026-12-10, interim Full review `PASS-WITH-FIXES`; ships with `0.8.0-alpha.6`) · **Effort**: S · **Layer**: backend, frontend · **Journey stage**: household setup
**Owning**: CS-PLAN-092 WP-E · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of CS-PLAN-090 (final Full review, 2026-11-15; rescoped by the operator the same day)

Two routes take a member's Nextcloud user ID in the path and restrict it to
`[a-zA-Z0-9_.@-]+`: `PUT /scheduling/members/{userId}` (older) and
`POST /house/members/{userId}/arcade-reset` (CS-PLAN-090 WP-J, which copied the pattern).
Nextcloud also allows spaces and apostrophes in user IDs, so an owner can neither edit the
planning of such a member nor reset their arcade progress; the router answers 404 before any
check. Authorization is not affected, because the services resolve the member in the
caller's house.

- [x] Both routes accept the character set Nextcloud allows for user IDs, and the client encodes the ID.
      (Three: the coin factor of CS-PLAN-091 had copied the pattern, D-092-33. A space at either
      end stays refused.)
- [x] Route and integration tests with an ID that holds a space and an apostrophe.

---

### [P3] BUG-I18N-002 — Names in translated strings show HTML entities
**Status**: In Progress (CS-PLAN-092 WP-E: implemented and reviewed 2026-12-10, interim Full review `PASS-WITH-FIXES`; ships with `0.8.0-alpha.6`) · **Effort**: M · **Layer**: frontend · **Journey stage**: —
**Owning**: CS-PLAN-092 WP-E · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of CS-PLAN-090 (final Full review, 2026-11-15)

`translate()` of `@nextcloud/l10n` escapes placeholder values as HTML by default. Vue then
renders the result as text, so a name such as "Bad & WC" or "Mom's room" in a string like
"Move {category} up" reads `Bad &amp; WC` or `Mom&#39;s room`, in visible text and in
accessible names. It affects every string that carries a member, room, category or reward name
and is older than CS-PLAN-090; `errorToast.js` already passes `escape: false` for its one
case. Vue's own escaping keeps the text safe, so the fix is a rule for text bindings, not a
security change.

- [x] Strings rendered as Vue text pass their placeholders unescaped through one shared rule.
      (`src/utils/l10n.js`; toasts escape once in `src/utils/toast.js`, D-092-34.)
- [x] Jest cases with `&`, `'` and `<` in a name; no `v-html` is introduced.

---

### [P3] CR-SVC-66 — Pause coverage regroups the whole pause history per occurrence
**Status**: In Progress (CS-PLAN-092 WP-H H3: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18 and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`) · **Effort**: S · **Layer**: backend · **Journey stage**: —
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: the same cost per window day of the recognitions (review of CS-PLAN-091 WP-B1, 2026-11-18)
**Source**: Review of CS-PLAN-090 (final Full review, 2026-11-15)

`PauseProjectionService::stampSuspension()` called `excusedWalletsOn()` once per occurrence,
and each call runs `governingRevisionsOn()` over the house's whole pause history: it groups
and sorts the revisions again and computes each boundary key with new time-zone objects.
A selection read therefore costs occurrences × lifetime revisions. **Folded-in (review of
CS-PLAN-091 WP-B1, 2026-11-18):** on `feat/simplified-core-bc` the stamping went with the
occurrences, and `walletsAbsentThroughout()` runs the same regrouping once per window day of
every recognition fact. Since ADR-020 every
deleted absence adds a `cancelled` revision that keeps governing, so the history only grows.
Older than CS-PLAN-090; the household has a small history today.

- [x] The revisions are grouped and their boundary keys computed once per read, then shared by every date.
  (Implemented 2026-12-18: `PauseHistory`, prepared by `recognizedForHouse()` and held by the
  recognition pass and the suggestion's absence read.)
- [x] Projection results unchanged; a query/CPU budget test with a long history.
  (`PauseProjectionServiceTest` unchanged; `PauseHistoryTest` counts one boundary per revision
  over 200 revisions and 60 days.)

---

### [P3] CR-SVC-67 — Methods without a caller from before CS-PLAN-091
**Status**: In Progress (CS-PLAN-092 WP-H H3: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18 and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`) · **Effort**: S · **Layer**: backend+frontend · **Journey stage**: —
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: three constructor dependencies `HouseService` never uses (interim review of CS-PLAN-092 WP-B, 2026-12-10)
**Source**: CS-PLAN-091 WP-B7 implementation, 2026-11-21

WP-B7 removed the code that lost its last caller in CS-PLAN-091 (RF-091-06). A scan by name
found methods that had no production caller on `master` before the plan either; several are
still called by their own tests. They stayed, because WP-B7 owns only what the plan orphaned
(D-091-113):

- `CompletedTaskMapper`: `getUserStatsByHouse`, `countByRoomTaskAndUserOnDate`, `countByUserOnDate`,
  `countByUserOnDateGrouped`, `getMaxRoomCompletionCountByHouse`,
  `findCompletedRoomTaskIdsBetweenByHouse`, `isValidCompletion`
- `RoomTaskMapper`: `deactivate`, `findDueOnDate`, `findActiveDueBetweenByHouse`,
  `findActiveDueIdsBetweenByHouse`; `RoomEventMapper`:
  `findEventsByRoom`, `countByRoom`, `deleteAll`
- `TaskAssigneeMapper`: `isAssignee`, `removeAssignee`; `TaskChecklistItemMapper`:
  `deleteByTaskId`, `countByTaskId`; `HouseUserMapper`: `findByHouseIdAndNextcloudUserId`,
  `findAllForJobs`; `MemberPreferenceMapper::findAllByHouseUserIds`; `PauseMapper::deleteByHouseId`;
  `RewardRequestMapper::sumUnfulfilledPriceByWalletId`; `WorkShareMapper`: `sumRevision`,
  `deleteAll`; `CompletionRevisionMapper`: `maxRevisionOf`, `deleteAll`
- entities: `Task` (`getEstimatedTimeRange`, `getPriorityLabel`,
  `getFrequencyLabel`), `HouseUser` (`addContributionMinor`, `resetStreak`),
  `MemberPreference::clearRankingConsent`, `RewardRequest::isTerminal`
- services: `AuthorizationService::isHouseOwner`, `HouseService::hasFloors` and its unused
  constructor dependencies `RoomTaskMapper`, `CompletedTaskMapper` and `RewardConfigService`,
  `RoomService::getRoomTask`, `TaskService::getMyPrivateTasks`, `RewardConfigService`
  (`getAllConfig`, `updateConfig`, `setTitlesEnabled`), `TitleCatalog::isValidPack`
- frontend: the store members `dismissCelebration` and `clearDismissedCelebrations`
  (`game.js`), `clearDetail` (`rewards.js`), `activeTasks` (`tasks.js`), `isChild`
  (`user.js`), and the exports `COIN_MINOR_PER_ENERGY` (`minorUnits.js`), `setMuted`,
  `isMuted`, `isSoundEnabled` and `preloadSounds` (`sound.js`)

The scan matches names, so each entry needs its callers checked by type before it goes.
CS-PLAN-092 WP-B removed `RoomMapper::resetByHouseId`, `RoomEventMapper::findByRoomIds` and
`Room::getCleanlinessLabel` from this list (2026-12-09).

- [x] Each listed method is removed with its tests, or its caller is named. Done 2026-12-18:
  every entry is removed with its tests except `RewardRequestMapper::sumUnfulfilledPriceByWalletId`,
  which stays as the reconciliation oracle of `RewardConcurrencyTest` and `RewardLifecycleTest`.
  The removals orphaned three more, which went too: `RoomTaskService::getRoomTask`,
  `TaskMapper::findPrivateByOwner` and the `TaskMapper` dependency of `RoomService`;
  `HouseService` also lost its unused `FloorMapper`.

---

### [P3] BUG-UX-018 — Two rare corrections of a fixed rhythm lose a cycle or its postponement
**Status**: In Progress (CS-PLAN-092 WP-E: implemented and reviewed 2026-12-10, interim Full review `PASS-WITH-FIXES`; ships with `0.8.0-alpha.6`) · **Effort**: M · **Layer**: backend · **Journey stage**: completion
**Owning**: CS-PLAN-092 WP-E · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of CS-PLAN-091 (final Full review, 2026-11-23); user-rescoped by the operator, D-091-175

Two corrections of a task with fixed days are not repaired; ADR-021 names them as known
limits:

- When two cycles were both done early and the older entry is deleted, its cycle never
  becomes current again — the current cycle follows the later valid work — and no pass
  records it as missed, so it drops out of the streak and the weekly goal without a trace.
- A room task stores one postponement for one cycle key. When a cycle was postponed and
  done and the next cycle is then postponed, undoing the first entry reopens its cycle
  without its postponement and its count of presses (D-091-62 assumes the stored
  postponement is still the reopened cycle's).

Both need two corrections in a row on one fixed task. The final review fixed the related
case where a second undo made a cycle current again that an earlier undo had recorded as
missed (D-091-174).

- [x] A cycle that an undo leaves behind a later valid one is recorded as missed once its
  window ends, or becomes current again; tested on PostgreSQL, MySQL and SQLite.
  (Missed, by the timeline job; D-092-38, D-092-40.)
- [x] A reopened cycle takes its postponement and its count from the undone completion's
  frozen window, or D-091-62 is narrowed to the case it holds for; tested.
  (Taken back, also after its unmoved window ended; D-092-39.)

---

### [P4] BUG-UX-019 — A task created in the second of the day's first suggestion read is not suggested for today
**Status**: In Progress (CS-PLAN-092 WP-H H2: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18 and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`; fixed without a schema step, D-092-82) · **Effort**: S · **Layer**: backend · **Journey stage**: daily execution
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Preparing the GUI review of CS-PLAN-092 WP-A, 2026-12-09

Today's stored list (ADR-022 decision 3) lets a room task join when it was created after the
day was stored: `SuggestionService::todaysList()` compares `createdAt > storedAt`, and both
values are whole seconds. A room task created after the day's first read loaded its inputs,
but in the second that read began, is neither in the stored list nor a joiner. The suggestion
then places it from tomorrow on; it still shows under *Also possible today* and can be done.
Seen when a script created tasks while *Today* loaded for the first time that day. `>=` is no
fix: it would force work onto today that the first read placed on a later day.

- [x] A room task the day's stored list could not know joins today, whatever the second it
  was created in.
  (Implemented 2026-12-18: the stored row names the room tasks the first read knew; a row
  stored by `0.8.0-alpha.5` falls back to the moment it was stored. ADR-022 decision 3.)
- [x] An integration test creates the task in the second of the day's first read.
  (`LiveSuggestionTest`, with the fallback for an older row.)

---

### [P4] BUG-UX-020 — The room choice says "No rooms yet" while the rooms are still loading
**Status**: Backlog · **Effort**: XS · **Layer**: frontend · **Journey stage**: setup
**Owning**: — · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Runtime promotion of CS-PLAN-092, browser gate `run-sGMXkS`, 2026-12-19

`RoomPicker.vue` shows its empty hint whenever the store holds no floor with a room, also
before the first read of `floors/with-rooms` has answered. Whoever opens the choice in the
task form that early reads "No rooms yet" in the error colour until the floors appear in its
place. Confirmed with the read held back for three seconds; nothing is lost or saved wrongly.

- [ ] While the structure is loading the open choice says so; the empty hint appears only
  after a read that found no room.
- [ ] A component test covers loading, loaded and empty.

---

### [P3] BUG-SEC-004 — Command receipts keep a hash derived from an erased member's user ID
**Status**: In Progress (CS-PLAN-092 WP-E: implemented and reviewed 2026-12-10, interim Full review `PASS-WITH-FIXES`; the data step of the update is implemented in WP-S 2026-12-17 (RF-092-02, `Version1040`) and reviewed 2026-12-18 (interim Full review of WP-S `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`) · **Effort**: M · **Layer**: backend · **Journey stage**: —
**Owning**: CS-PLAN-092 WP-E · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of CS-PLAN-091 (final Full review, 2026-11-23); public as a sanitized entry by the operator's decision, D-091-176

A command receipt stores a SHA-256 of its payload, so that a retry replays it. Several
payloads name members by their Nextcloud user ID — the work split of a completion since
CS-PLAN-074 WP3, the coin factor and the form's assignees since CS-PLAN-091 — and the hash
is not keyed. Erasure removes the receipt's actor but keeps the hash, so someone with
database access who guesses the user ID can still tie the receipt to the erased person.
Data minimisation, not a remote exposure.

- [x] Receipt payload identities name members by their internal ids, or the hash is keyed
  with an instance secret; receipts that already exist keep replaying.
  (Keyed, D-092-36. Operator, 2026-12-10: the replay of receipts from before the release ends
  with the update, see the next point but one.)
- [x] An erasure test shows that no receipt of the house is derived from the erased user ID.
  (Since WP-S the hashes are keyed or forgotten, so an erasure leaves them alone.)
- [x] The update forgets the unkeyed hash of every older receipt, also for accounts erased
  before `0.8.0-alpha.6` (operator, 2026-12-10; WP-S, RF-092-02 of CS-PLAN-092).
  (Implemented 2026-12-17: the data step `Version1040` with its test on populated rows and
  the app-upgrade proof from `0.8.0-alpha.5` on every provider; the comparison with unkeyed
  hashes is gone. Reviewed 2026-12-18 in the interim Full review of WP-S.)

---

### [P3] BUG-SEC-005 — A room's *last cleaned* day reflects tasks a member may not see
**Status**: In Progress (CS-PLAN-092 WP-E, D-092-31 and D-092-35: implemented and reviewed 2026-12-10, interim Full review `PASS-WITH-FIXES`; ships with `0.8.0-alpha.6`) · **Effort**: S · **Layer**: backend+frontend · **Journey stage**: review and correction
**Owning**: CS-PLAN-092 WP-E · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of CS-PLAN-092 WP-B (interim Full review, 2026-12-10); public as a sanitized entry by the operator's decision, D-092-31

The *last cleaned* day of a room comes from the room journal, which records every completion
in the room whatever the visibility of its task. A member therefore sees the day of work on a
private or an owner-only task in that room, though not the task itself (ADR-010 D2). The
derived cleanliness beside it leaves such tasks out (ADR-024 decision 2). Older than
CS-PLAN-092; visibility inside one household, no exposure outside it.

- [x] *Last cleaned* follows only the tasks the whole household may see, and no room payload
  carries a day that other work moved.
- [x] A test shows that a private and an owner-only completion do not move the *last cleaned*
  day a member reads.

---

### [P3] CR-SVC-68 — Reads repeated on the paths of Today, the lists and the cycle commands
**Status**: Backlog · **Effort**: M · **Layer**: backend+frontend · **Journey stage**: daily execution
**Owning**: — · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of CS-PLAN-091 (final Full review, 2026-11-23); user-rescoped by the operator, D-091-176

The release stays within its request budgets, but some reads repeat:

- A *Today* that was left still drives its reads: `forgetDailyLoad()` clears only the
  load, so a row refresh from another view rereads `GET /room-tasks/filtered-daily` (the
  whole suggestion) and the bonus rows, and the next completion in the task list reads the
  load again for a page nobody shows.
- The overdue, bonus and calendar range reads read the assignees of the house twice and
  the house row again although the caller holds it (`RoomTaskReadService::getBonusTaskRows()`,
  `withCycleBlocks()` without a zone, `RoomTaskController::serializeExecutionRows()`, the
  range read of `RoomTaskService`): about two statements per request that `TodayRows`
  already avoids (D-091-148).
- The completion, the undo, the sleep command and `RoomTaskCommand::run()` read the house
  row again under the lock that holds it: one to three primary-key reads per command.

- [ ] A left *Today* drops its rows and bonus rows, so no refresh reads them.
- [ ] The read paths reuse the assignee map and the house they hold, the commands pass the
  house; `WorkflowQueryBudgetTest` and `CycleCommandQueryBudgetTest` are tightened.

---

### [P3] CR-SVC-69 — Erasure rewrites the frozen coin factors row by row under the house lock
**Status**: In Progress (CS-PLAN-092 WP-E: implemented and reviewed 2026-12-10, interim Full review `PASS-WITH-FIXES`; ships with `0.8.0-alpha.6`) · **Effort**: S · **Layer**: backend · **Journey stage**: —
**Owning**: CS-PLAN-092 WP-E · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of CS-PLAN-091 (final Full review, 2026-11-23); user-rescoped by the operator, D-091-176

`CompletedTaskMapper::forgetCoinFactorWallet()` reads every completion of the house in
pages of 500 and updates each one whose frozen coin factors name the erased wallet. Since
the release every completion freezes the factor of every member with a wallet, so that is
one update per completion; `CycleMapper::forgetWallet()` reads every closed cycle the same
way. Both run in the synchronous erasure transaction under the house lock, which holds
the household's writes meanwhile, and the work grows by thousands of rows a year.

- [x] Rows with the same resulting map are updated together, and candidates are filtered
  before they are read; the same for the cycles' responsible members.
  (`Db/JsonColumnRewriter`, D-092-37.)
- [x] An erasure test with a long history pins the statement count.

---

### [P4] CR-SVC-71 — `TaskMapper::findByIds()` sends its ids in one list
**Status**: In Progress (CS-PLAN-092 WP-H H2: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18 and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`) · **Effort**: S · **Layer**: backend · **Journey stage**: —
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of CS-PLAN-092 WP-B (interim Full review, 2026-12-10)

`TaskMapper::findByIds()` puts every id into one `IN` list, while the completion reads next to
it chunk by 500 (`CompletedTaskMapper::findCycleAnchorsByRoomTasks()`). The house-wide reads
that call it — the derived cleanliness, the lists — would pass more than 1000 ids only in a
house with more than 1000 task definitions, where Nextcloud logs an error for the list on
every such read. No household is near that size; the method is shared and older than
CS-PLAN-092.

- [x] `findByIds()` chunks its ids like the neighbouring batch reads; a test reads more than
      one chunk.
      (Implemented 2026-12-18: chunks of 500, duplicates dropped; `TaskMapperBatchReadTest`
      reads 501 definitions in two statements.)

---

### [P3] CR-SVC-70 — Three methods above the method-size guideline
**Status**: In Progress (CS-PLAN-092 WP-H H3: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18 and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`) · **Effort**: S · **Layer**: backend+frontend · **Journey stage**: —
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: `CommandService::runCommand()`, about 115 lines and older than CS-PLAN-092 (interim Full review of CS-PLAN-092 WP-E, 2026-12-10)
**Source**: Review of CS-PLAN-091 (final Full review, 2026-11-23); user-rescoped by the operator, D-091-176

`RoomTaskEditService::aggregate()` (about 40 lines), `CompletionDateCommand::changeDate()`
(about 45) and the store action `_submitCompletion()` of `src/store/roomTasks.js` (about
100, grown with the cycle key and the bonus credit) exceed the ~30-line guideline; the size
inventory names files only.

- [x] The window-change selection leaves `aggregate()`, the guard and the answer leave
  `changeDate()`, the success reconciliation and the events leave `_submitCompletion()`;
  behaviour and budgets unchanged. Done 2026-12-18: `aggregate()` 31 lines, `changeDate()` 33,
  `_submitCompletion()` 29 (was 105); the query budgets pass unchanged.
- [x] The replay branch and the receipt write leave `runCommand()`; behaviour unchanged. Done
  2026-12-18: `replay()`, `writeReceipt()` and `assertCommandKey()`; `runCommand()` keeps the
  locked transaction and the audit, 57 lines with its comments.

---

## Deferred Add-ons

> Explicitly outside the core critical path (CS-PLAN-058 §1.3). These cannot
> enter the critical path without a plan update.

The section reflects CS-PLAN-058's historical grouping. The CS-PLAN-070 draft
now explicitly selects notification settings and dated pauses for its new core,
followed by the optional family catalog; those choices do not activate code work.

### [P3] FEAT-UX-015 — Leave house (self-service membership exit)
**Status**: In Progress (CS-PLAN-092 WP-H H4: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18, accepted in the operator's GUI review and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`; adults and owners leave on their own, a child and the last owner do not, Q-092-13 and D-092-81; before: semantics decided, endpoint/UI open; re-sectioned from the Core Workflow Program section 2026-09-14, D-FR-03; the owner-removal fold-in was delivered by CS-PLAN-088 WP-A, D-088-19, merged 2026-10-28; self-service departure stays unassigned) · **Effort**: M · **Layer**: backend+frontend · **Journey stage**: authorization
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: removing another owner (operator feedback 2026-10-26, CS-PLAN-088 feedback register #7)
**Source**: UX-003 remainder (CS-PLAN-038); owner-transfer/last-owner semantics decided by CS-PLAN-061 D6 (ADR-010, user-ratified 2026-09-03)

Members cannot leave a house on their own; removal is owner-only. The
owner-transfer semantics are decided (D6): the **last owner cannot leave** —
ownership must be transferred first (consistent with `CANNOT_REMOVE_OWNER` /
`CANNOT_DEMOTE_LAST_OWNER`; an ownerless house would allow stranger
re-bootstrap). Remaining: the backend leave endpoint + Settings action.

- [x] Decide owner-transfer/last-owner semantics for leaving. (D6, ADR-010, 2026-09-03)
- [x] Backend leave endpoint (+ guards) + Settings Leave button + tests. (CS-PLAN-092 H4
      2026-12-18: `POST /users/leave`, the departure shared with a removal, refusals
      rechecked under the lock, *Settings → Leave household*; D-092-87.)

**Folded in 2026-10-26 (operator):** the account that bootstrapped the house
(the first to open the app, often the Nextcloud admin) is an owner, and
`removeHouseMember()` refuses every owner target (`CANNOT_REMOVE_OWNER`). It
therefore stays in member pickers, filters and rankings. Workaround today:
another owner first changes that account's role to member, then removes it.

- [x] An owner can remove another owner directly while at least one owner
      remains (D6 last-owner invariant unchanged, re-checked under the house
      lock), with the same departure cleanup as a member removal; PHPUnit for the
      last-owner race and the cleanup, Settings spec for the enabled action.
      *Implemented 2026-10-28 on `feat/alpha3-feedback-2` (CS-PLAN-088
      D-088-19): only self-removal is refused; `HouseServiceTest`,
      `HouseMemberRemovalIntegrationTest` (cleanup, serialized mutual removal)
      and the `MemberList` spec; browser gates green; merged into the local
      `master` 2026-10-28.*

---

### [P3] FEAT-UX-023 — Onboarding & help layer
**Status**: In Progress - WP6 essential help slice DELIVERED 2026-09-30; WP8 essential onboarding/catalog/contextual-help slice DELIVERED 2026-10-02 via CS-PLAN-079 (five contextual topics on the shared named Modal plus reward glossary terms); wider tour scope remains open · **Effort**: M · **Layer**: frontend · **Journey stage**: onboarding
**Owning**: CS-PLAN-077 WP6 (delivered); CS-PLAN-070 WP8 (essential slice); wider guided tour/help unassigned · **Depends on**: — · **Blocks**: — · **Folded-in**: CONCEPT-001
**Source**: Review of docs/concepts/ui-use-cases.md (2026-08-21)

**WP6 slice delivered (2026-09-30):** [CS-PLAN-077](../plans/done/cs-plan-077-wp6-calm-core-ui.md)
delivered the essential slice as ONE navigation-level entry
(`HelpEntry.vue` + `HelpGlossary.vue`, always reachable from the nav,
modal glossary) instead of per-view entry points — one always-visible
entry beat three scattered ones (scope consolidation recorded in the
plan's Review Findings). WP8 continues the parent's essential account/role,
share/rhythm/pause and catalog/contextual-help slice; whole-item closure still
requires any broader guided tour/help scope to be completed or explicitly scoped.

The navigation glossary is delivered. Contextual hints and onboarding/catalog
guidance remain; a wider guided tour is not implied by the essential WP8 slice.

Family-rhythm clarification (CS-PLAN-070 D10): explain existing Nextcloud
accounts for children, wizard member invites versus child-role setup, shared
device sign-in and optional work versus personal commitments. No local child
profile or guardian-consent model should be implied by onboarding copy.

- [x] Help entry point reachable from the navigation (WP6 delivered one
      nav-level entry; per-view contextual entry points remain WP8).
- [x] Glossary unifying the core household vocabulary (Agreement,
      Catch-up, Pause, Streak, Quiet time, Ranking, Arcade, Coins). Since
      CS-PLAN-091 WP-B7 *Due window* and *Overdue* stand for *Agreement* and
      *Catch-up*, and the topic *Agreements and shares* is *Work shares*.
- [x] Contextual hints for the selected model (accounts/roles, agreements/shares,
      progress/windows, catalog gates, owner pricing) as manually triggered
      context topics — delivered with the WP8 slice 2026-10-02; do not teach
      removed combo/freeze mechanics as target behavior.
- [x] Detail the essential WP8 slice and its tests in [CS-PLAN-079](../plans/done/cs-plan-079-wp8-reward-ui-and-onboarding.md) (2026-10-02;
      documentation only, no activation or runtime implementation).
- [ ] Complete wider guided tour/help scope separately before whole-item closure. (Operator,
      2026-12-18, CS-PLAN-092 D-092-77: right before the beta, once the screens settle.)

---

### [P4] FEAT-UX-027 — Print view (weekly plan / calendar)
**Status**: In Progress (CS-PLAN-092 WP-H H6: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18, accepted in the operator's GUI review and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`; the calendar's week through print rules, D-092-79) · **Effort**: S · **Layer**: frontend · **Journey stage**: print view
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of docs/concepts/ui-use-cases.md (2026-08-21)

Future: paper-friendly weekly plan for fridge-door households.

- [x] Print rules for the calendar's week and a *Print* button; no route (CS-PLAN-092
      D-092-79). (2026-12-18: `src/styles/print.css`, D-092-88.)
- [x] No new endpoints unless a gap is proven. (None was.)

---

### [P4] FEAT-UX-029 — Bulk maintenance ops
**Status**: In Progress (CS-PLAN-092 WP-H H5: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18, accepted in the operator's GUI review and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`; several tasks put to sleep or woken at once, D-092-78) · **Effort**: M · **Layer**: backend+frontend · **Journey stage**: bulk maintenance
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of docs/concepts/ui-use-cases.md (2026-08-21)

Future: owner tools to reschedule/clear overdue tasks in bulk and seasonally
deactivate/reactivate by filter (cf. the CS-PLAN-042 bulk-endpoint pattern).

**Decided 2026-12-18 (operator, CS-PLAN-092 D-092-76 and D-092-78):** holidays, school
holidays and seasons are handled by putting tasks to sleep until a date, several at once from
the task list; no flag per task and no rule by category.

- [x] ~~Server-side bulk reschedule endpoint + owner action on the overdue list.~~ Declined
      (D-092-78): a task whose window has ended cannot be postponed (ADR-021 decision 6), and
      a postponement is a choice per cycle.
- [x] Several selected tasks are put to sleep until a date or woken from the task list, by
      adults and owners, with the existing sleep command per task. (CS-PLAN-092 H5
      2026-12-18: *Select tasks* above the list, D-092-87.)
- [x] A refused task stays selected and is counted in the result; tests. (The operator
      chose counting over naming, CS-PLAN-092 D-092-92.)

---

### [P2] FEAT-UX-043 — Templates: copy instead of shared definitions, and a simple catalog picker
**Status**: In Progress (catalog part: CS-PLAN-092 WP-C, implemented 2026-12-17 with the content the operator picked and reviewed 2026-12-17 (interim Full review `PASS-WITH-FIXES`); accepted in the operator's GUI review of 2026-12-18; ships with `0.8.0-alpha.6`; Standard A `PASS-WITH-FIXES` 2026-12-08) — the form part delivered with CS-PLAN-091 WP-B6 (deployed in `0.8.0-alpha.5` 2026-11-24); before: Backlog (Round 2, D-089-01; alpha.2 trial feedback 2026-10-26; operator feedback on a mockup before implementation) · **Effort**: L · **Layer**: backend+frontend · **Journey stage**: task creation
**Owning**: CS-PLAN-092 WP-C (catalog part; form part: CS-PLAN-091 WP-B6, done) · **Depends on**: CS-PLAN-080 · **Blocks**: — · **Folded-in**: *From template* in the one form (operator, 2026-11-03, CS-PLAN-089 feedback register)
**Source**: Operator feedback (2026-10-26), CS-PLAN-088 feedback register #12

The setup wizard creates **one** task definition per catalog template and mounts
it in every room of that type (`HouseSetupService` reuses
`$createdTasks[$template['id']]`). Two bedrooms therefore share one definition:
a rename in one room renames both, a rule change revises every mounted room
task, while already agreed dates and the per-room assignees stay as they were,
hence "the title changes everywhere, other details apparently not". The New
Task form's "Prefill from catalog" already copies. Operator direction: "use a
task as template": a template only fills the form, afterwards every room's task
is independent.

Picker sketch (operator): a "Choose from template" button; room type as a
dropdown and its tasks as a list; picking one fills the form; a small preview
with the start of the description, frequency etc. A Putzmuffel ↔ Putzteufel
switch: the catalog already has both levels, but only the setup wizard uses
them; Putzteufel means the same tasks plus more, with higher frequencies.
Special sets such as pets (cats, …) and garden (the `outdoor` type has three
templates today).

- [x] Decide the handling of existing shared definitions on the retained
      baseline. Recommended: no bulk rewrite; editing a definition mounted in
      several rooms asks "this room only / all rooms", and "this room only"
      splits off a copy for that room task while every completion, occurrence
      and journal row stays valid. New setups create one definition per room
      (as recommended; D-091-88, implemented in WP-B6 2026-11-19).
- [x] Picker per the sketch, shown as a mockup first (together with FEAT-UX-040)
      (*From template* in the one form: room type, its templates with rhythm and
      energy, a choice fills the form; WP-B6 2026-11-19).
- [x] The Putzmuffel ↔ Putzteufel switch in the picker, together with the catalog
      content below (outside WP-B6's form part, D-091-96). (CS-PLAN-092 WP-C
      2026-12-17: the switch decides which templates are offered and their rhythm;
      it starts in Putzteufel and the browser keeps the last choice, because the
      level of a setup is not stored, D-092-43.)
- [x] Catalog content: Putzteufel a strict superset of Putzmuffel with equal or
      higher frequencies (enforced by a catalog test); new sets for pets and
      garden, plus proposals for the operator (e.g. plants, laundry, car/bike);
      all strings through `t()` with `l10n/`. (WP-C 2026-12-17: the operator
      picked the whole proposal, 26 new templates; pets, houseplants, laundry
      and car and bike are topics without a room type, D-092-41 and D-092-42.)
- [x] Tests: catalog invariants, per-room definitions on setup, split-on-edit
      keeping history, picker specs. (The last two with WP-B6; the catalog
      invariants, the picker specs of the switch and the browser scenario with
      WP-C 2026-12-17.)

---

### [P3] FEAT-UX-055 — Icons and colours for floors and rooms
**Status**: In Progress (CS-PLAN-092 WP-S, planned by amendment 2026-12-17: complete in `0.8.0-alpha.6` by the operator's decision, D-092-51; Standard A of the amendment `PASS-WITH-FIXES` 2026-12-17; the operator picked from the mockups 2026-12-17 (tiles, the catalog of 33 icons and 12 colours, owner only; D-092-67, D-092-68); implemented 2026-12-18, accepted in the operator's GUI review of 2026-12-18 and reviewed the same day (interim Full review of WP-S `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`; Round 3, D-089-01) · **Effort**: M · **Layer**: backend+frontend · **Journey stage**: setup
**Owning**: CS-PLAN-092 WP-S · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Operator trial feedback on `0.8.0-alpha.3` (2026-11-03), CS-PLAN-089 register S-9

Each floor and room gets an icon and a colour, with sensible defaults and a manual
choice: about 20–40 icons and 10–20 colours, perhaps a background per floor. Every
colour works in the light and the dark theme. Rooms already have an icon; floors have
neither, and rooms have no colour.

- [x] New columns come with a new ordered migration step on the retained baseline (the
      update to `0.8.0-alpha.5` brought the first five), a populated-baseline upgrade proof
      and fresh/upgrade parity on all providers (project rules §1). (CS-PLAN-092 WP-S
      2026-12-17: step `Version1039`, proof P4 on every provider.)
- [x] Icon and colour are keys of a fixed catalog that the server validates; defaults and
      the manual choice as the operator picked them from mockups (D-092-56, D-092-57).
      (2026-12-18: `AppearanceCatalog`, the automatic look worked out on the client, one
      dialog for a floor or room; D-092-67 to D-092-73.)
- [x] Palette contrast checked in both themes. (2026-12-18: the icon stands at 6.6:1 or
      more on its tile; a spec pins 4.5:1 for the icon and the app's text.)

---

### [P3] FEAT-UX-058 — Household statistics
**Status**: In Progress (first evaluations: CS-PLAN-092 WP-D, implemented and reviewed 2026-12-17 (interim Full review `PASS-WITH-FIXES`; the index of the read goes to WP-S, RF-092-04); accepted in the operator's GUI review of 2026-12-18; ships with `0.8.0-alpha.6`; Standard A `PASS-WITH-FIXES` 2026-12-08; Round 3, D-089-01; the chart with its stored daily values: WP-S, planned by amendment 2026-12-17, D-092-51 and D-092-53 to D-092-55, implemented 2026-12-17 (ADR-025, `GET /house/cleanliness-history`, the section *Cleanliness over time*), accepted in the operator's GUI review of 2026-12-18 and reviewed the same day (interim Full review of WP-S `PASS-WITH-FIXES`)) · **Effort**: M · **Layer**: backend+frontend · **Journey stage**: review and correction
**Owning**: CS-PLAN-092 WP-D (first evaluations), WP-S (chart) · **Depends on**: — · **Blocks**: — · **Folded-in**: a chart of cleanliness over time (operator, 2026-11-21, GUI review of CS-PLAN-091 WP-B6)
**Source**: Operator trial feedback on `0.8.0-alpha.3` (2026-11-03), CS-PLAN-089 register T-5

Which tasks get done regularly and which do not, also by category (D-089-04). The operator
would like this area to grow. It compares tasks, not people, so ADR-015 does not apply, and
it reads the closed cycles the household has since it moved to derived due windows.

- [x] Insights shows the first evaluations; the definitions of "regular" are written down.
      (CS-PLAN-092 WP-D 2026-12-17: `docs/concepts/household-statistics.md`; per task and
      category the closed cycles of the last 4 or 12 weeks done by the due day, in the
      buffer, late or missed, for the tasks the member may see.)

**Folded in 2026-11-21 (operator, GUI review of CS-PLAN-091 WP-B6):** a chart of the
cleanliness over time, with a choice of what the axes show (house, floor or room; the
period). It needs the derived cleanliness of FEAT-UX-071 and a value kept per room and day,
because a past day cannot be derived again once rules and assignees have changed.

- [x] Chart of cleanliness over time with its choices; drawn in the app, no external
      service. (Implemented 2026-12-17, CS-PLAN-092 WP-S: one line for the household, a
      floor or a room over 4 or 12 weeks, with a table view; accepted in the operator's GUI
      review and reviewed 2026-12-18, interim Full review `PASS-WITH-FIXES`.)

---

### [P2] FEAT-UX-071 — Cleanliness derived from the due windows
**Status**: In Progress (CS-PLAN-092 WP-B, implemented 2026-12-09 and accepted in the operator's GUI review of 2026-12-10, where *Need cleaning* became the rooms with a task past its due day (D-092-27); interim Full review `PASS-WITH-FIXES` 2026-12-10; ships with `0.8.0-alpha.6`; Standard A `PASS-WITH-FIXES` 2026-12-08; operator proposal in the GUI review of CS-PLAN-091 WP-B6, 2026-11-21; curve decided by the operator 2026-12-08, edge cases answered as Q-092-03 to Q-092-07; concept and ADR before any implementation) · **Effort**: L · **Layer**: backend+frontend · **Journey stage**: review and correction
**Owning**: CS-PLAN-092 WP-B · **Depends on**: — · **Blocks**: — · **Folded-in**: the stored `house_health` column and the `houseHealth` field of the house payload, which nothing maintains since `GET /house/health` went (CS-PLAN-091 RF-091-11, 2026-11-21): the statistics compute the health on read, the column keeps its last written value; the reset that wrote 100 went with WP-B
**Source**: Operator proposal (2026-11-21)

A room's cleanliness is a stored value today: each completion raises it by an effect in the
room journal (ADR-014). The operator proposes to derive it from the tasks' due windows, so
that early work pays:

- **Task:** 100 % from the day of the completion to the last flex day; then falling to 50 %
  at the first flex day of the next window, and to 0 % one day after its last flex day.
- **Room:** the mean of its tasks, weighted by their priority (1 to 3).
- **Floor:** the mean of its rooms. **House:** the mean of all rooms, not of the floors.

**Operator decision 2026-12-08 (CS-PLAN-092 D-092-03):** the task curve above is replaced. A task
is 100 % on the day it is done and 50 % on its next due day, then falls linearly to 0 % on the
due day after that; flex days do not enter it. Done exactly on the due day, a task averages about
75 %, earlier work more, work in the buffer less, and an overdue task scales towards 0. The open
points below are settled in CS-PLAN-092 (P-092-02..06 and Q-092-03..07, operator 2026-12-08), and
the room, floor and house aggregation above stands as written (P-092-04).

Open points for the concept (first assessment, 2026-11-21):

- Which day ends the 100 % when work was early or late: the end of the fulfilled window, or
  the completion day plus the flex days.
- A household that does everything on the planned day stays near 75 %, and a daily task
  without flex days reads 50 % every morning. Either that is the incentive, or 100 % holds
  until the next window opens and falls inside it.
- A task that was never done, sleeping, bonus, one-time and ended tasks, and a room without
  tasks.
- Private and admin-only tasks inside a value everyone sees.
- What becomes of the stored value, the room journal with its retained entries, *Last
  cleaned* and the house health that reads the cleanliness (an ADR next to ADR-014).

- [x] Concept and ADR: the curve, the edge cases, the retained journal. ([ADR-024](../adr/ADR-024-derived-cleanliness.md)
      and the [concept](../concepts/simplified-core.md#cleanliness), CS-PLAN-092 WP-0, 2026-12-08.)
- [x] One derivation next to `WindowService` for task, room, floor and house; PHPUnit for
      the curve and the weights. (`CleanlinessService` and `RoomCleanliness`, CS-PLAN-092
      WP-B, 2026-12-09.)
- [x] The room rows, floor headings and the house show the derived value; help text.
      (WP-B, 2026-12-09; the reset and the *Danger Zone* went, D-092-21.)
- [x] The operator's GUI review of WP-B. (2026-12-10: accepted with one change, *Need
      cleaning* counts the rooms with a task past its due day, D-092-27.)
- [x] The interim review of WP-B. (Full, 2026-12-10, `PASS-WITH-FIXES`.)

---

### [P2] FEAT-UX-072 — *Today* names the due day; the flex days after it are a buffer
**Status**: In Progress (CS-PLAN-092 WP-A: implemented, accepted in the operator's GUI review and reviewed 2026-12-09, interim Full review `PASS-WITH-FIXES`; ships with `0.8.0-alpha.6`) · **Effort**: M · **Layer**: backend+frontend · **Journey stage**: daily execution
**Owning**: CS-PLAN-092 WP-A · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Operator feedback on `0.8.0-alpha.5` (2026-12-08)

A window is a centre day plus and minus its flex days (ADR-021). *Today* names only the
window's end ("until Fri"), the task list reads "Due today" from the centre to the end, and the
calendar shows the range. The live suggestion places work on any day of the window and overload
on its last day (ADR-022 decision 2). The household therefore aims for the last flex day, and a
task drifts towards "every interval plus the flex days". Operator intent: finish by the due day,
earlier is welcome; the flex days after it are a buffer in which the task is slowly becoming
overdue.

- [x] *Today*, the task list, the calendar and the form name the due day and show the buffer as
      its own state; red stays reserved for a window that has ended.
- [x] The suggestion fills the days up to the due day first, before preferred buffer days (CS-PLAN-092
      Q-092-02, operator 2026-12-08).
- [x] Label, planner and browser tests; the buffer state passes the contrast check in both themes.

---

### [P4] FEAT-UX-060 — Ranking over chosen periods
**Status**: In Progress (CS-PLAN-092 WP-H H7: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18, accepted in the operator's GUI review and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`; 1, 4 or 12 weeks, counted per member from the week the consent applied, D-092-80 and Q-092-14) · **Effort**: M · **Layer**: backend+frontend · **Journey stage**: ranking
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Operator trial feedback on `0.8.0-alpha.3` (2026-11-03), CS-PLAN-089 register T-5

The report asks for leaderboards computed for any period. ADR-015 shows only the current
week, and consent, which children give themselves, starts at the next full week and never
applies backwards. A period across older weeks would compare people who never agreed to it.

- [x] Decide whether and how far ADR-015 changes; children's consent stays self-only.
      (Operator, 2026-12-18: fixed periods of 1, 4 and 12 weeks; a week counts for a member
      only when their consent already applied; the existing consents stay, Q-092-14.)
- [x] The ranking over 4 and 12 weeks with the amendment note of ADR-015 (CS-PLAN-092
      D-092-80). (2026-12-18: `GET /ranking?weeks=`, the period switch of Insights,
      *counted since* per entry; D-092-89.)

---

### [P3] FEAT-UX-061 — More languages
**Status**: Backlog (later, D-089-01; once the texts of Rounds 1–3 settle) · **Effort**: L · **Layer**: frontend · **Journey stage**: every view
**Owning**: unassigned · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Operator trial feedback on `0.8.0-alpha.3` (2026-11-03), CS-PLAN-089 register I-1

Support the more widely used European languages; English, Spanish and Portuguese would also
cover the Americas. About 1,340 strings, the task templates and the role-title packs of the
content policy need translating. `src/i18n.js` registers only German and bundles it, because
AIO can deny l10n JSON, so several languages need per-language chunks.

- [ ] Decide the languages and who reviews the translations. (Operator, 2026-12-18, CS-PLAN-092
      D-092-77: right before the beta, once the texts settle; every further language
      multiplies the cost of each later change of a text.)

---

## Infrastructure and Documentation

> Backlog hygiene, lint/dependency, docs truth, and operational security.
> Independently schedulable unless a gate depends on it (CS-PLAN-058 §2.2).

### [P1] TECH-TEST-005 — Successor ownership and mobile lifecycle coverage
**Status**: In Progress (automated scope delivered by CS-PLAN-084; operator real-device run open) · **Effort**: M · **Layer**: tests · **Journey stage**: completion / handover
**Owning**: CS-PLAN-080 (real-device run; user-rescoped from CS-PLAN-084 WP-G on 2026-10-17) · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: lifecycle test inventory, 2026-10-13

Delivered by [CS-PLAN-084](../plans/done/cs-plan-084-family-trial-ux-baseline.md)
WP-G: successor-ownership integration proofs after takeover, one-occurrence
handover and reassignment, the claim-confirm E2E, and the `mobile-chromium` /
`mobile-webkit` projects with the seven-scenario `mobile-core.spec.ts` in every
full browser gate. **Open:** the operator's recorded real-device run (Android +
iPhone, child and owner, light and dark) against the deployed instance before
the family trial starts
([release-test-plan §14.1](../testing/release-test-plan.md#141-real-device-checklist-cs-plan-084-operator)),
owned by [CS-PLAN-080](../plans/active/cs-plan-080-wp9-cross-db-and-family-evidence.md).
Emulation proves layout and request flow, not a real finger, screen reader or
vibration motor.

---

### [P1] TECH-RUNTIME-004 — The runtime check fails on AIO 15.2.0 and on unauthenticated metadata reads
**Status**: In Progress (CS-PLAN-092 WP-R implemented 2026-12-08: the check and the token; the inventory moved to AIO 15.3.2 on 2026-12-19, D-092-94; the weekly check in CI turns green once the branch is on `master`) · **Effort**: S · **Layer**: tooling · **Journey stage**: —
**Owning**: CS-PLAN-092 WP-R · **Depends on**: — · **Blocks**: RELEASE-002 · **Folded-in**: —
**Source**: Release check of 2026-12-08 (`npm run test:runtime:check`, the `runtime-check` workflow)

AIO v15.2.0 (2026-11-25) pins its base images by floating tags: `php:8.4-fpm-alpine3.24`,
`redis:8.12-alpine` and `postgres:18-alpine`. `scripts/test-runtime.js` expects exact versions
in those `FROM` lines and fails closed (`Invalid runtime inventory: AIO php metadata`), so the
check cannot report drift at all. The weekly `runtime-check` workflow is red since 2026-10-26:
drift until CS-PLAN-091 promoted AIO 15.1.1, `moved-php-image` on 2026-11-30, and
`Official runtime metadata unavailable` on 2026-12-07, because its GitHub API reads are
unauthenticated from a shared runner. Production runs AIO 15.2.0 since 2026-12-07 (operator,
2026-12-08); Nextcloud 35.0.4 is at rc3. The project rules allow no deployment to a runtime the
inventory does not name.

- [x] The check reads AIO's floating tags at the precision the release pins them and fails
      closed on anything coarser or unparsable; the exact form keeps working; Jest cases for both.
      (CS-PLAN-092 WP-R, 2026-12-08. AIO's containers carry no release tags, so the exact patch
      versions come from the images of its stable channel at the promotion, D-092-10, D-092-93.)
- [x] The workflow authenticates its GitHub API reads with the read-only workflow token, which
      goes only to `api.github.com` and is never logged. (2026-12-08; the scheduled run uses it
      once the change is on `master`.)
- [x] The inventory names the latest stable AIO release, which is always the one in production
      (D-092-93), and the latest upstream stable of the promotion day; both rows requalify.
      (2026-12-19: AIO 15.3.2, Nextcloud 35.0.4, D-092-94; `test:runtime:check` reported
      `current`. Later that day the tag of the pinned PHP image got a new digest, which WP-G took
      with its candidate, RF-092-06, D-092-98.)
- [ ] The weekly check in CI is green (after the merge into `master`).

---

### [P3] TECH-TRANSPORT-001 — Attribute intermittent browser API connection termination
**Status**: Backlog · **Effort**: S · **Layer**: tooling · **Journey stage**: test-runtime reliability
**Owning**: unassigned · **Depends on**: — · **Blocks**: — · **Folded-in**: 2026-10-11 core-feedback gate fixture-seed connection closures; 2026-10-14 CS-PLAN-084 WP-B/WP-E/WP-F/WP-C focused-run closures; 2026-10-15 CS-PLAN-084 full-gate closures with access-log correlation; 2026-10-18 CS-PLAN-087 interim gates (NC 35 seed `fetch failed` under foreign host load, NC 34 AIO `socket hang up` on `GET /api/v1/users` in `family-rewards`, no Apache error; both passed in isolation); 2026-10-18 CS-PLAN-086 WP-F staged row: one failure of `arcade-games` "a crafted score for a locked game is refused" (a seed and one POST, no WP-F code on its path; the error text was not captured, so it stays unattributed), green in three later runs; 2026-10-20 CS-PLAN-088 WP-B gates: three full primary-row gates and one AIO-row gate each lost one to three required scenarios (`settings`, `mobile-core` handover, `calm-core-ui`, `release-task-lifecycle`) to seed/API `fetch failed` before any assertion, with no Apache error, OOM or restart and a foreign Testcontainers run active on the shared Docker host; every one passes in isolation. Two non-transport scenarios failed once and passed in isolation too (`mobile-core` webkit navigation to Settings, `arcade-mobile` Crumb Snake reaching *over* before the steer), also unattributed; 2026-11-10 CS-PLAN-090 WP-A interim gate `run-YXOhYK` (primary row): `mobile-core` webkit "dashboard tiles lead to their targets" did not see Today within 5 s of the tile tap, while the failure screenshot shows Today rendered; `mobile-chromium` passed the same scenario, no WP-A code is on its path, and the next complete gate `run-G53HP8` passed, so it stays unattributed; 2026-11-11 CS-PLAN-090 WP-C full gate `run-B7GTOA`: seed POST of `validation.spec.ts` closed ("other side closed") before any assertion, eight tests skipped behind it, the other four projects passed (see the review findings of CS-PLAN-090); 2026-11-12 CS-PLAN-090 RF-090-12 runtime requalification, AIO row (Nextcloud 35.0.2, Redis 8.10.3): `run-F2Vfj0` lost one scenario of `workflow-state-reconciliation.spec.ts` and `run-6OZBYh` four of `mobile-core.spec.ts` on `mobile-webkit`; three of the five are seed requests closed ("other side closed") before any assertion that never reached the server's access log, two are timeouts within the same five minutes. A foreign Testcontainers run started during the first failure window and the later part of the second, while the two closures at the start of the second have no such record. The next complete gates passed on both rows (`run-zBcjiF`, `run-RwKd3N`), each started after a quiet host; 2026-11-13 CS-PLAN-090 interim review of WP-H and WP-I, AIO row (`run-cyYpmo`, started after three quiet minutes): the test's own `apiRequestContext` GET `/floors/with-rooms` in `task-completion-full-flow.spec.ts` ended in `socket hang up` before any assertion and is absent from the server's access log, where the page's own GET of the same second and all 325 requests of that window answered 200. The other failure of that run was an application race, fixed as RF-090-37 of CS-PLAN-090. After that fix the AIO row passed (`run-8xxQBQ`), and the primary row (`run-mvRorq`, canonical stack, started after three quiet minutes) lost `arcade-games.spec.ts` "Sock Match saves a round of found pairs to its own board" the same way: the test's own GET `/minigames/spots/personal-best` ended in `socket hang up` after the score POST and is absent from the access log, whose 413 requests of that 20-second window all answered 2xx or 3xx. The same scenario passed on both rows earlier in that session (`run-yV6aya`, `run-8xxQBQ`); the symptom again spans both rows and both containers; 2026-11-15 CS-PLAN-090 interim review of WP-K, AIO row (`run-O6eNGi`): in `task-manager.spec.ts` "User can open add task modal from Task Manager" *Add task* stayed disabled for 14 s, because the page's three room-task reads waited 14.2 s on the server and answered 200 together; in the same window the staged PostgreSQL's checkpoint spent 14.7 s in fsync for 137 buffers, with no error in the logs and no foreign container. A stall of the Docker host's disk, not of the transport or the app; the complete rerun passed (`run-x6gdyU`); 2026-11-22 CS-PLAN-091 interim review of WP-C, canonical stack (`run-DRAuF0`, no foreign container): the test's own GET `/house` in `family-reward-api.spec.ts` and POST `/setup/apply` in `setup-wizard-journey.spec.ts` ended in `socket hang up` before any assertion, one test skipped behind the second; the POST is absent from the access log. No WP-C code is on either path; the complete rerun passed (`run-ULfOXm`); 2026-12-09 CS-PLAN-092 interim review of WP-A, canonical stack (`run-n8euAS`, no foreign container): the test's own GET `/users/current` in `core-household-journey.spec.ts` ended in `socket hang up` before its assertion and is absent from the access log, while the page's requests of the same second answered 200; the complete rerun passed (`run-LK1ecM`); 2026-12-19 CS-PLAN-092 runtime promotion, AIO row (`run-k4XneP`): one `page.goto` ended in `ERR_CONNECTION_FAILED` while the Windows host had no free temporary TCP port (see the paragraph below); the complete rerun passed (`run-xlmGnD`)
**Source**: installation follow-up qualification, 2026-10-09 (`run-J0ndFy`; sanitized summary in [the handoff](../testing/install-preparation-2026-10-08.md#diagnostic-boundaries))

An NC35 browser API GET terminated before any HTTP response during parallel
local runtime qualification. Retained traces exclude an early context close or
fixture teardown, but do not identify the terminating layer. This is distinct
from the reproduced application races, which were repaired. Both subsequent
complete sequential v4 gates pass without retries or skipped required tests.

The initial v5 NC35 full gate later also recorded fixture seed POST failures
(`fetch failed`, cause `SocketError: other side closed`) before application
assertions, followed by an outer runner timeout. No restart/OOM or Apache fatal
event was found. A controlled keep-alive hypothesis did not reproduce failure;
no request-retry or speculative header change was made. The affected suite
passes in isolation. Retain this additional evidence; do not narrow the item
to parallel-runtime load or claim that the transport cause has been established.
The complete unchanged-source NC35 requalification `run-RPFVu9` subsequently
passes all 295 executions without retries; that does not close this attribution
item or erase the failed run.

Core-feedback gate `run-t4pJYd` (2026-10-11) records two further seed POST
`fetch failed` / `SocketError: other side closed` failures before the
family-rhythm date-amendment and house-pause assertions. This is recurrence of
the observed symptom, not new root-cause evidence. No backend source changed in
that round. Raw reports stay local; RF-080-15 retains the required full-gate
requalification blocker rather than treating these tests as passed or skipped.

CS-PLAN-084 WP-B focused runs (2026-10-14, canonical NC35, CSS-only round)
record one seed POST `fetch failed` / `SocketError: other side closed`
(scheduling-apply-flow, scheduling-owner pool started concurrently with the
chromium pool) and one authenticated GET `socket hang up`
(insights-flow, serial pool alone) before assertions. Both specs pass isolated
in their pools (11/11, 10/10). Recurrence evidence only; no cause established.
WP-E/WP-F focused runs (2026-10-14, serial pool alone) add one seed `fetch
failed` (calm-core-ui, round 4) and one seed-fixture target preflight failure
(calm-core-ui free-day test, round 5), both before any assertion; calm-core-ui
passes isolated (9/9). WP-C (round 6, serial pool alone) adds one seed POST
`fetch failed` / `SocketError: other side closed` (room-management rename,
before any assertion); room-management passes isolated (10/10).

**Attribution evidence (CS-PLAN-084 rounds 8–11, 2026-10-14/15, full sequential
gates):** `run-fVpMiR` 3, `run-02sTE9` 8 and `run-Tiu5Sv` 2 seed POST
`fetch failed` closures (all `DatabaseManager.seed`, Node fetch from the
fixture), against six complete gates on both rows with none. Correlated with
the canonical container's Apache access log, the failed seed POSTs **never
reached Apache** (every one of 328 logged seed POSTs in the window answered
200; no restart, OOM, fatal or Apache error). The terminating layer is
therefore before Apache — the client's pooled connection or the Docker Desktop
loopback port proxy — not the app or Nextcloud. The two failing runs were the
latest in a long local session; the same session also produced load-timing
assertion failures (5 s expectations) that pass isolated. The next AIO-row gate
`run-jbuGNm` (NC 34.0.4, other container and port) failed once with a
Playwright `apiRequestContext` GET `socket hang up` — a different client — and
that GET is likewise absent from its Apache access log. The shared layer of
both rows and both clients is the Docker Desktop loopback port forwarding /
host networking of the long-running session. After an operator-approved Docker
Desktop restart (no other change) both full gates passed cleanly (`run-L6HInO`
canonical, `run-Vq2pkA` AIO) — consistent with, not proof of, a degraded
long-running port forwarder.

**Recurrence (2026-10-17, requalification of `master` `0d27d38`, staged rows):**
earlier full gates in the same Docker Desktop session passed on both rows
(`run-nKi6vJ`, `run-p5CXyQ`, `run-6jDStt`). Later in that session the
primary row failed twice: `run-BQqw1G` on one `DatabaseManager.seed` POST
`fetch failed` absent from Apache's access log (23 logged seed POSTs in the
window, all 200), and `run-8f3fhe` on one more such closure plus three views
that stayed empty past their 5 s expectations and one dark-theme contrast
sample, each in a minute where Apache logged 13–33 requests instead of the
usual 400–1300; no restart, OOM or fatal. After an operator-approved Docker
Desktop restart the fresh row passed first time (`run-I3xSLN`). Same signature
as above — the stall sits before Apache and grows with session age; still not
proof of the terminating layer.

**Port exhaustion on the host (2026-12-19, CS-PLAN-092, AIO row):** `run-k4XneP` lost
"Disabled ranking shows the opt-in/closed state" of `leaderboard.spec.ts` to
`net::ERR_CONNECTION_FAILED` on `page.goto`. The request is absent from the access log, and no
container restarted or ran out of memory. In the same second the Windows system log has Tcpip
event 4231: all temporary TCP ports were in use. That explains this failure. It does not explain
the older ones: they ended open connections (`socket hang up`, `other side closed`), and
the event appears on most days since October, also without a known gate. Windows seems to log it
at most once in 24 hours, so a missing event proves nothing either.
The gate does not use up the ports by itself: a count every 2 s through the next two complete
gates (`run-xlmGnD`, `run-8q33S2`, both passed) never exceeded 549 TCP connections and 134 UDP
endpoints of 16384 temporary ports each. What took the ports at the time of the failure is
unknown, because the count was not running yet. Next step: let the count run beside the gates
and record the owning processes as soon as the number rises.

**One slow request inside the server (2026-12-19, CS-PLAN-092, primary row):** `run-OYn84g`
lost "the all-tasks list pages by 20" of `family-core-ux.spec.ts`, because
`GET /users/current` took 5.4 s instead of about 0.4 s and the list still showed its
placeholders. Unlike the entries above, the request reached Apache at once, so the time was
spent behind it. No port shortage (538 TCP connections), no database checkpoint in those
seconds, and the tests before and after it ran at their usual speed. It did not come back: 400
such requests stayed below 0.9 s, 244,000 lookups of the database's name below 10 ms, and the
complete rerun on the same code passed (`run-Frz8Pi`) without a database query longer than one
second. Cause unknown. Next step: if it happens again, log the duration of each request in
Apache and the waits of the database beside the gate.

**Both rows silent at the same time (2026-12-20, CS-PLAN-092, primary row):** `run-0kRaOz` lost
"insights renders stats cards, fairness table, and activity feed" of `insights-flow.spec.ts` to
`other side closed` on its seed POST, which is absent from the access log. The AIO gate ran beside
it, and neither container logged a test request from 08:15:36 to 08:15:42 UTC; both paused together
three more times within that hour, for 4.0 to 6.3 s. The health check inside the container answered
during the pause, so the stall sits in what the rows share: the host or Docker's port forwarding.
No foreign container, restart, Apache error or Tcpip event 4231.
During that pause the fixture's target check (`assertTestTarget`, several synchronous commands
before every seed) took 8.8 s instead of about 1.2 s, the only one of about 200 above 5 s, and the
POST failed within 30 ms after it. The connection of the request before it had then been idle for
longer than Apache's `KeepAliveTimeout` of 5 s, while the synchronous commands kept Node from
noticing a close. A reused dead connection would fit, but it is not proven: blocking Node for 6 and
8.8 s between two requests to the same server did not reproduce the error (four trials). The
complete rerun on the same commit, alone on the host, passed (`run-ftYnvP`). Next step: repeat the
trial with a close that arrives late; if it fails, give the fixture's requests a connection of
their own.

**Deferral reason / scope:** attribution needs separate test-runtime/transport
instrumentation and load comparison; it is not an outstanding bootstrap or
Settings implementation criterion. Passing sequential gates are not proof of
parallel-runtime reliability. No request-error filter or retry workaround was
introduced, and raw traces/headers remain private.

- [ ] Correlate sanitized client, server and Docker lifecycle evidence to identify the terminating layer.
- [ ] Compare isolated and parallel runtime execution without changing required assertions or mutation retry semantics.
- [ ] Fix a reproducible cause and add a targeted regression; otherwise record the bounded attribution result and remaining uncertainty.

---

### [P1] CONCEPT-001 — Family-first rhythm and reward contracts
**Status**: In Progress — only the family evidence remains, in CS-PLAN-080 (parent CS-PLAN-070 in `done/` since its final Standard B `PASS-WITH-FIXES` 2026-10-18) · **Effort**: XL implementation (clarification was M) · **Layer**: docs+backend+frontend · **Journey stage**: product definition
**Owning**: CS-PLAN-080 (since 2026-10-18; before that CS-PLAN-070) · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: User-requested family-first concept review (2026-09-16)

[CS-PLAN-070](../plans/done/cs-plan-070-family-rhythm-and-reward-clarification.md)
is the decision register and owning review-finding record. The user approved
24 core choices across D1-D11 and 47 C1-C5 answers (6/11/9/8/13) on 2026-09-17;
the technical draft added on 2026-09-18 maps schema/APIs, transactions/races,
exact files/tests and ten work packages (48-76 engineering days before contingency,
plus two weeks of voluntary family use). Q-070-01/02 on structural-deletion history
and true account erasure were answered in the 2026-09-18 Standard A review
(tombstoned minimum-history retention; account erasure/anonymization), which
passed with `PASS-WITH-FIXES` and activated the plan; the earlier dismissed
question batch was never counted as consent.
Runtime findings stay in that plan, not parallel backlog entries. Existing
add-on owners remain; notification/pause work belongs
to the selected core and the optional catalog follows it. Chore approval/Task Pass,
external sync, local child profiles, cosmetics and non-Snake games are outside
this delivery slice. No item is completed by the WP0 delivery alone.
WP0 (write/identity foundation) was sub-planned and delivered by the child
[CS-PLAN-071](../plans/done/cs-plan-071-wp0-write-identity-foundation.md)
(Standard A `PASS-WITH-FIXES` 2026-09-18; **final Standard B
`PASS-WITH-FIXES` 2026-09-19, plan in `done/`**): house-first lock order,
Version1030 commands/wallets/wallet_entries, wallet identity at every
membership path, `CommandService`, tombstone deletion with retained
evidence, account erasure + `UserDeletedListener`, T0 suites. WP1
(occurrence timeline) was sub-planned and delivered by the child
[CS-PLAN-072](../plans/done/cs-plan-072-wp1-occurrence-timeline.md)
(Standard A `PASS` 2026-09-20; **final Standard B `PASS-WITH-FIXES`
2026-09-23, plan in `done/`**): immutable rule revisions, stable occurrence
keys, saved windows/time basis, deterministic target selection, write-free
projections, `TimelineJob`, completion identity via `CommandService`
receipts, occurrence-scoped checklist/undo, current-client integration
and — per Q-072-01 Option A — the minimal common agreement writer with
`agreements` persistence and the necessary C2
deadline/authorization/capacity checks; ADR-013 recorded. The WP3+
behavior packages remain open in the parent; CONCEPT-001 remains open.
WP2 was sub-planned as [CS-PLAN-073](../plans/done/cs-plan-073-wp2-agreements-capacity-pauses.md)
(Standard A `PASS-WITH-FIXES` 2026-09-23; final Standard B `PASS-WITH-FIXES`
2026-09-25 — delivered; Q-073-01/02/03 resolved with the
recommended options, including the frozen cross-zone capacity/pause comparison):
agreements, exact planned shares, whole-day capacity, pauses, catch-up/restart
and midnight-stale 409, with concrete test/file ownership and explicit
WP3/WP4/WP5/WP6 handoffs. WP2 is delivered; later packages remain open.
WP3 was sub-planned and delivered by the child
[CS-PLAN-074](../plans/done/cs-plan-074-wp3-work-accounting-and-replay.md)
(activated 2026-09-25, Standard A `PASS`; **final Standard B re-review
`PASS-WITH-FIXES` 2026-09-27, plan in `done/`**): actual shares, exact
minor-unit wallet accounting (sole ledger authority, ADR-014), targeted
undo/attribution with departed-wallet conservation, room journal/replay
(CR-SVC-63 closed), the Q-074-01A rhythm/weekly/retained-recognition
correction closure, retention/erasure sweeps and the minimal client/no-Coin
arcade cutover; RF-074-WP3-01..10 resolved. Later packages (WP4+) remain
open in the parent; CONCEPT-001 remains open.
WP4 (rhythm/goals/ranking) was sub-planned as
[CS-PLAN-075](../plans/done/cs-plan-075-wp4-rhythm-goals-and-ranking.md)
(activated 2026-09-27 via Standard A `PASS-WITH-FIXES`; Q-075-01/02 Option A
selected) and **delivered** (final Standard B `PASS-WITH-FIXES` 2026-09-29):
rhythm/goal read contract, consent-filtered ranking with real
consent persistence in WP4,
single-series retained recognition and retired-mechanic removal (ADR-015).
WP5 (preferences/digest delivery) was sub-planned as
[CS-PLAN-076](../plans/done/cs-plan-076-wp5-preferences-and-digest-delivery.md)
(final Standard B `PASS-WITH-FIXES` 2026-09-30; delivered with ADR-016,
self-only preferences, quiet shared digest and complete T7 evidence).

WP6 (calm core UI) was sub-planned as
[CS-PLAN-077](../plans/done/cs-plan-077-wp6-calm-core-ui.md) and activated
2026-09-30 via Standard A `PASS-WITH-FIXES` (Q-077-01..05 all Option A);
**delivered** (final Standard B `PASS-WITH-FIXES` 2026-10-01): all-age My Day
landing/content, preference-gated calm feedback, full
`NotificationPreferences.vue` + optional-area consumers, pause UI, occurrence
agreement entry points, shared-device store reset, no-Coin closure and the
essential help slice; FEAT-UX-024/025 closed with it.
WP7 was delivered via [CS-PLAN-078](../plans/done/cs-plan-078-wp7-catalog-and-request-backend.md)
(final Standard B `PASS-WITH-FIXES` 2026-10-01; catalog/C4 backend, ADR-017).
WP8 was delivered via [CS-PLAN-079](../plans/done/cs-plan-079-wp8-reward-ui-and-onboarding.md)
(final Standard B `PASS-WITH-FIXES` 2026-10-02: reward UI/onboarding, two catalog gates,
persistent request surfaces, exact prices, uncertain-command replay, essential help).
CONCEPT-001 remains In Progress for WP9 (cross-DB/family evidence) — the closing gate.
WP9 is planned as [CS-PLAN-080](../plans/active/cs-plan-080-wp9-cross-db-and-family-evidence.md)
(drafted 2026-10-02, activated 2026-10-03 via Standard A `PASS`, zero findings;
WP9 owner): isolated MariaDB/PostgreSQL/SQLite verification,
two consecutive combined browser gates and voluntary adult/child comprehension
plus 14-day everyday-use evidence. Its NC31 technical matrix and consecutive
browser pair passed on 2026-10-05; human coordination, guardian consent and
minimum voluntary participation were confirmed on 2026-10-07, but comprehension
and 14-day evidence remain uncollected.
**Consolidation (2026-10-18, user decision):** CS-PLAN-070 closed with a final
Standard B `PASS-WITH-FIXES` (RF-070-01..17 verdicts, durable docs reconciled);
its G3 family evidence and this item's closure moved unchanged to CS-PLAN-080,
now the single owner. Close this item only after the real-device run, HUMAN-01/02
and CS-PLAN-080's final review pass.
The separate TECH-RUNTIME-001 qualification is delivered by CS-PLAN-082
(final Full `PASS-WITH-FIXES` 2026-10-06, archived); the old-runtime passes remain
historical and do not replace its NC35/NC34 evidence or authorize retained use.

**Pre-WP9 preparation delivered (2026-10-05):**
[CS-PLAN-081](../plans/done/cs-plan-081-pre-wp9-hardening-and-retained-data-readiness.md)
passed its final Full review (`PASS-WITH-FIXES`).
Its bounded H4 reset-copy clarification contributes to this existing parent
owner; H6 retained-data/deployment preparation belongs to RELEASE-002. It does
not close parent findings or replace WP9 evidence.

- [x] Core D1-D11 choices recorded through 24 explicit answers (2026-09-17).
- [x] Six C1 and eleven C2 choices recorded with future acceptance scenarios (2026-09-17).
- [x] Nine C3 choices recorded with accounting/replay design consequences and future scenarios (2026-09-17).
- [x] Eight C4 choices recorded with a durable actor/state matrix and future scenarios (2026-09-17).
- [x] Thirteen C5 choices recorded with delivery/UI/consent contracts, future scenarios and a family-test protocol (2026-09-17).
- [x] Specify technical cross-contract draft, exact file/test manifest, work-package owners/dependencies and estimates (2026-09-18; not implementation approval).
- [x] Resolve Q-070-01/02 explicitly and have Standard A accept the integrated design before activation (2026-09-18: tombstone retention + account erasure; Standard A `PASS-WITH-FIXES`).
- [ ] Resolve the plan's findings or explicitly rescope to named owners before completion.

---

### [P3] TECH-LINT-009 — Boolean props that default to `true`
**Status**: Backlog · **Effort**: S · **Layer**: frontend · **Journey stage**: —
**Owning**: unassigned · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: CS-PLAN-088 D-088-10 (operator, 2026-10-20)

`vue/no-boolean-default` of the Nextcloud ESLint preset wants Boolean props to
default to `false`. Three components default one to `true` and are exempted
file by file in `eslint.config.js`: `ErrorState` (`showRetry`), `Modal`
(`show`) and `SetupWizard` (`show`); `HouseHealthBar` and `QuickStats` went with
the Dashboard (CS-PLAN-090 WP-B). Inverting them (for example `hideRetry`) changes each
component's public API, every caller and the specs, so it was kept out of the
toolchain change. `show` on the two dialogs is the usual visibility idiom and
may be better left as a permanent, documented exception.

- [ ] Each exempted prop is inverted with its callers and specs, or its exception is documented as permanent in `eslint.config.js`.
- [ ] The file-by-file exemption block is removed.

---

### [P2] TECH-TEST-008 — One reusable Docker test stack per worktree
**Status**: Backlog · **Effort**: M · **Layer**: tests+tooling · **Journey stage**: —
**Owning**: unassigned · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: operator request during CS-PLAN-086 WP-B, 2026-10-17

All worktrees share the canonical stack of `docker/compose.test.yml` (fixed
container names `chorestrike-test`/`chorestrike-db`, port 8080, compose
project `docker`). `verify-canonical` only refuses a stack started from
another checkout; it does not separate them. On 2026-10-17 a session
recreated and reseeded the canonical stack for its own browser runs while a
second worktree (`feat/public-presentation`) existed — the next stack user
must recreate it from its own checkout and loses the other's state.

Isolated targets already exist as qualification tooling: the staged rows of
`scripts/test-runtime-stage.js` (own `cs082-*` project, own loopback port and
volumes, bind mount of the calling worktree; PHPUnit via `docker exec`,
Playwright and the browser gate via `NEXTCLOUD_URL` + `NEXTCLOUD_CONTAINER`
with per-target auth state). They are not a per-worktree workflow: every `up`
needs a fresh project name (no reuse, no cleanup), `scripts/run-tests.js`
only knows the canonical stack, and the `docker-dev` skill documents the
shared stack as the rule.

Target: every worktree gets its own reusable stack whose project name and
loopback port derive deterministically from the worktree pin, so parallel
sessions never touch each other's database.

- [ ] Derive project name and port from the pinned worktree; refuse collisions with another worktree's stack.
- [ ] `run-tests.js`, `test:runtime:canonical` and the browser gate resolve that target by default (`NEXTCLOUD_URL`/`NEXTCLOUD_CONTAINER` stay explicit overrides); recreating a stack reseeds only its own volumes.
- [ ] A cleanup command removes a worktree's stack with the worktree and lists stale `cs082-*` leftovers without deleting other owners' resources.
- [ ] Update the `docker-dev` and `git-workflow` skills, `development.md` and `testing.md` (canonical source, then `npm run agents:sync`).
- [ ] Tests for the derivation, collision refusal and target resolution (Jest, Docker-free), plus one real two-worktree run.

---

### [P3] BUG-SEC-001 — Security reporting contact for later external use
**Status**: In Progress (GitHub-only reporting channels published 2026-10-18; authority feedback on the deferred legal/privacy notice pending) · **Effort**: S · **Layer**: docs · **Journey stage**: security reporting
**Owning**: unassigned · **Depends on**: — · **Blocks**: RELEASE-002 (external-use stage only) · **Folded-in**: H7/H-T11 user rescoping (2026-10-04); operator-approved project mailbox and public-contact guidance (2026-10-12); reporting-policy refinements and legal-notice deferral (2026-10-13); GitHub-only contact channels (2026-10-18)
**Source**: CS-001 security review; CS-PLAN-081 H7 Post-Review Scope Decision; user-provided project address 2026-10-12; explicit policy and scoped-commit request 2026-10-13; operator decision 2026-10-18

The operator initially tests alone and explicitly removed H7/H-T11 from
[CS-PLAN-081](../plans/done/cs-plan-081-pre-wp9-hardening-and-retained-data-readiness.md)
on 2026-10-04. No new reporting address or channel test is required for that
self-test stage or preparation-plan completion. This item remains open for
later external tester onboarding / public release, not a completed H7 claim.

The operator supplied a project mailbox on 2026-10-12 for public project
contact. README and `docs/SECURITY.md` documented that mailbox; contributor
and conduct guidance distinguish public issues from private reports. This
ordinary-email route was independent of the repository migration (TECH-REPO-001,
completed 2026-10-16) and does not require GPG, a separate `security@` alias or
a GitHub-associated address. GitHub private vulnerability reporting is now
offered alongside it as the preferred channel. The operator
authorized a scoped local documentation commit on 2026-10-13, not a push,
mailbox login, test email or account/profile change.

The refined policy requires explicit permission before publicly crediting a
reporter, explains that ordinary email is not end-to-end encrypted, requests
notification when upstream issues affect the app, and distinguishes fixes on
`master` / subsequent releases from unsupported older-release backports.

**Operator decision (2026-10-13):** do not add a legal notice or separate
privacy information while awaiting feedback from the responsible media
authority. This is a temporary deferral, not a finding of compliance or an
exemption. Incoming report emails and sender data are distinct from household
data processed in other operators' Nextcloud installations; `docs/SECURITY.md`
is an operational reporting policy, not complete data-protection information.

Mailbox creation, the receipt of a test email and replying from the project
address are operator-confirmed (2026-10-17). The contact was public in README and
`docs/SECURITY.md` on GitHub from the approved CS-PLAN-085 push (2026-10-16).

**Operator decision (2026-10-18):** the mailbox is no longer published.
Questions go to GitHub Discussions (Q&A, enabled 2026-10-18); security reports
use GitHub private vulnerability reporting only; Code of Conduct reports use
GitHub's *Report content → Report to repository admins*. README, user guide,
`docs/SECURITY.md`, contributing and conduct guidance, the issue-template
chooser and the organization profile follow this. The address remains in Git
history and closed plans.

The operator enabled reported content for all users (2026-10-18). The item
remains open only for the authority's feedback on the deferred legal notice
and privacy information. No public security issues or sensitive real-user
payloads.

- [x] Record the operator-approved reporting mailbox (2026-10-12).
- [x] Add the contact to local README/security guidance and replace the deferred-contact note; GPG remains optional.
- [x] Refine public-credit consent, email limitations, affected-dependency reporting and release/backport wording (2026-10-13).
- [x] Confirm receipt of a test email (operator, 2026-10-17).
- [x] Confirm a reply sent from the project address without exposing a private sender address (operator, 2026-10-17).
- [x] Withdraw the mailbox from public docs; route questions to GitHub Discussions and security/conduct reports to GitHub's private reporting (operator decision, 2026-10-18).
- [x] Enable *Settings → Moderation options → Reported content* so conduct reports reach the maintainer (operator: all users, 2026-10-18).
- [ ] Reassess the deferred legal notice and privacy information after the authority's response, including the handling of incoming reports.
- [x] Publish the verified contact with an explicitly approved source update before external-user onboarding; retain correct links for the selected hosting platform (public on GitHub since the CS-PLAN-085 push, 2026-10-16; delivery verified 2026-10-17).

---

### [P3] TECH-TEST-010 — Nested Jest probe failed once in a full run
**Status**: Backlog · **Effort**: S · **Layer**: infra · **Journey stage**: testing
**Owning**: — · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Full Jest run on the working tree, 2026-11-05

In one of three consecutive full runs, the nested `jest --runInBand --no-cache` probe of
`jestDiscovery.spec.js` (*does not index dependency package metadata from extracted build
artifacts*) exited non-zero, failing 1 of 2294 tests. The spec alone and the two following full
runs were green. The assertion discards the probe's output, so the cause is unknown; a slow
uncached probe under parallel load and other suites writing below `build/` are unverified
candidates.

- [ ] The spec reports the probe's stdout and stderr when its exit status is not 0.
- [ ] The next occurrence is attributed and its cause fixed.

---

### [P3] TECH-TEST-015 — Controller integration tests leave the instance house behind
**Status**: Backlog · **Effort**: S · **Layer**: infra · **Journey stage**: testing
**Owning**: — · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: CS-PLAN-091 WP-B1 implementation, 2026-11-18

A controller test whose fixture house does not carry the instance id makes the controller
create the instance house (`HouseService::getOrCreateHouse()`, default name *My House*)
and nothing removes it: 19 integration classes leave one house row behind when run alone
(for example `ArcadeSettingsControllerIntegrationTest`, `ChecklistApiTest`,
`TaskAuthorizationTest`, `RoleGuardApiTest`, `SupportedDatabaseSchemaTest`,
`TaskCreationAggregateTest`). A full run ends clean only because a later test resets the
tables. The row has the lowest id, so every job-shaped pass that takes the one household
of the instance (`HouseMapper::findOneForJobs()`) silently works on it instead of the
fixture house; the cycle job tests therefore call the per-house pass (D-091-37).

- [ ] Fixture houses of controller tests carry the instance id the controller resolves, or
  the base test case removes an instance house a test created.
- [ ] `FixtureCleanupTest` proves that a controller test leaves no house row.

---

### [P3] TECH-TEST-016 — Nextcloud's schema check flags ChoreStrike columns on SQLite after the app upgrade
**Status**: In Progress (CS-PLAN-092 WP-H H1: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18 and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`; a real schema difference goes to the operator before any step, D-092-82) · **Effort**: S · **Layer**: infra · **Journey stage**: testing
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Closing review of CS-PLAN-091, 2026-12-03 (proof logs read while recording the `0.8.0-alpha.5` deployment)

On Nextcloud 35, `occ upgrade` ends with a schema comparison. In every SQLite run of proof P4
(`0.8.0-alpha.4` → `0.8.0-alpha.5`, the qualifying run `c0910a43` included) it reports six
ChoreStrike columns that differ only in their comment (`tasks.allow_teamwork` and
`max_participants`; `room_tasks.claimed_by_user`, `was_claimed`, `original_assignee` and
`claimed_at`, all from steps before the baseline), and since `Version1037` also
`completed_tasks.coin_factors` (`json`) as differing in type, next to two core indexes. P4 on
PostgreSQL, MariaDB and the AIO row and the SQLite runs of P1 print no notice, and production
(PostgreSQL) lists no ChoreStrike table in `occ db:schema:check -v`. The upgrade exits 0 and the
proof passes, because neither the proofs nor `SupportedDatabaseSchemaTest` read the core schema
check. Whether Doctrine's SQLite introspection only drops column comments and the `json` type,
or a step leaves a real difference, is not established.

- [x] Find the cause on SQLite: `occ db:schema:check -v` on a fresh install and on the upgraded
  one.
  (2026-12-18: the fresh install of P1 and the upgrade of P4 from `0.8.0-alpha.5` report the
  same six comment-only lines and nothing else of the app; the stored `CREATE TABLE` text of
  both tables carries no comment at all. SQLite keeps no column comments, so the comparison
  always differs there: a provider limitation, no step difference. The `json` type line did not
  appear in these runs.)
- [x] The proofs assert that the schema check names no ChoreStrike table on every provider, with
  a named exception for a provider limitation; a real difference gets a new ordered step
  (applied steps stay unchanged).
  (`test-runtime-preservation.ps1` runs `occ db:schema:check -v` after P1, P2 and P4 and fails
  on any line naming an app table; the one exception is a comment-only line on SQLite, pinned by
  the script's self-test. Passed 2026-12-18 with P1 on SQLite, MariaDB and PostgreSQL and P4 on
  the same three and the AIO row: no app line on MariaDB and PostgreSQL, the six comment-only
  lines on SQLite.)

---

### [P3] TECH-TEST-017 — The date budget of `CycleCommandQueryBudgetTest` depends on the weekday
**Status**: In Progress (CS-PLAN-092 WP-H H1: planned by amendment 2026-12-18, Standard A of the amendment `PASS-WITH-FIXES` 2026-12-18; implemented 2026-12-18 and reviewed 2026-12-18 (interim Full review of WP-H `PASS-WITH-FIXES`); ships with `0.8.0-alpha.6`) · **Effort**: S · **Layer**: backend · **Journey stage**: testing
**Owning**: CS-PLAN-092 WP-H · **Depends on**: — · **Blocks**: — · **Folded-in**: `DerivedCleanlinessTest` reads the wall clock for its fixture days and again for its reads (interim review of CS-PLAN-092 WP-B, 2026-12-10)
**Source**: Review of CS-PLAN-092 WP-A (interim Full review, 2026-12-09)

The date correction of the fixture reads the shares of the answer's closed cycles in one more
statement while the corrected cycle ends in the current week, which is the case from Wednesday
to Sunday. `DATE_BUDGET` is an upper bound (83 since CS-PLAN-092 WP-A), so on Monday and
Tuesday the path runs with 82 statements and a regression of one statement passes there. The
batched read itself is correct; the test does not pin it on every day.

- [x] The fixture's dates are chosen against the house-local week (or the clock is pinned), so
      the corrected cycle always ends in the current week.
      (2026-12-18: the corrected window ends today, so the shares read runs on every weekday.)
- [x] The budget is exact on every weekday.
      (`DATE_BUDGET` 85, asserted exactly.)
- [x] `DerivedCleanlinessTest` takes its fixture days and its reads from one pinned day: a run
      across midnight UTC shifts them against each other today.
      (`PinnedDay` waits out the last two minutes of a UTC day before it names the day; the
      cycle fixtures use it too, with a unit test of the margin.)

---

### [P3] TECH-TEST-011 — Browser specs that wait for `networkidle` on a hash route
**Status**: Backlog · **Effort**: S · **Layer**: tests · **Journey stage**: testing
**Owning**: — · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Browser gate `run-zQecqD` on `chore/deps-2026-11`, 2026-11-05

A `page.goto()` between hash routes keeps the document, so `waitForLoadState('networkidle')`
returns at once: with six API requests held for 1.5 s it waited 1 ms, and 1636 ms on a fresh
document. `color-contrast.spec.ts` measured views before their data loaded because of this,
missed a real contrast defect and failed once mid-transition. It is corrected.
`layout-clearance.spec.ts` walks all views the same way, and `calendar`,
`error-handling`, `flex-window-scheduling`, `scheduling`, `self-availability-member` and
`workflow-request-budgets` use the same wait. Whether each of them depends on it is unverified.

- [ ] Each call is reviewed; a measurement of loaded content waits for that content.
- [ ] A corrected `layout-clearance.spec.ts` shows whether loaded views still pass.

---

### [P3] TECH-TEST-014 — A tap in `mobile-webkit` can open a second page
**Status**: Backlog · **Effort**: S · **Layer**: tests · **Journey stage**: testing
**Owning**: — · **Depends on**: — · **Blocks**: — · **Folded-in**: —
**Source**: Review of CS-PLAN-090 WP-K (interim Standard B), browser gate `run-flsDoF`, 2026-11-15

In `mobile-core.spec.ts` on `mobile-webkit` (primary row), "settings stay reachable through the
phone navigation for a child" tapped the *Settings* entry of the open phone navigation, a router
link. Playwright recorded a second page in the same context 0.3 s later; that page loaded the app
and showed Settings, while the test's page stayed on Today with the navigation open, so
`settings-view` never appeared there within 5 s. The first tap attempt had found the entry not
stable while the navigation slid in. Nothing in `src/` opens a window, `mobile-chromium` passed
the same scenario, and the complete rerun passed (`run-SXfzOH`). The `mobile-webkit` failure in
the WP-A review of 2026-11-10 (Today not seen 5 s after a Dashboard tile tap, the screenshot
showed Today) has the same signature; its trace is gone, and it was folded into
TECH-TRANSPORT-001 as unattributed.

- [ ] The cause is found (Playwright's WebKit, the iPhone descriptor or the link's touch handling) and fixed, not waited out.
- [ ] A phone spec that taps a link fails with a clear message when a second page opens.

---

### [P3] TECH-DEPS-001 — Major updates Dependabot cannot land
**Status**: In Progress (the in-range slice of CS-PLAN-092 WP-R taken 2026-12-08, merged with that plan; the majors stay open) · **Effort**: L · **Layer**: infra · **Journey stage**: —
**Owning**: CS-PLAN-092 WP-R and WP-H (the in-range slices); the majors unassigned (the first in-range slice was delivered with CS-PLAN-090 WP-H) · **Depends on**: — · **Blocks**: — · **Folded-in**: Dependabot PRs #8 and #11 (2026-11-05); `fast-xml-parser` 5.11.2 advisory (2026-11-13, resolved in range); Dependabot PR #12, `follow-redirects` 1.16.3, taken in range (2026-11-15, with the candidate of CS-PLAN-090); Dependabot PR #13 (2026-11-15: `@nextcloud/vue` 9.14.1, `@playwright/test` 1.65, `node-polyfill-webpack-plugin` 4.1, `@axe-core/playwright` 4.14, rows of the table below; kept out of `0.8.0-alpha.5`, CS-PLAN-091 D-091-158); Dependabot PR #14 (2026-12-01: supersedes #13 and adds six in-range updates); `http-proxy-middleware` 4.2.0 advisory with Dependabot PR #15 (2026-12-03); `dompurify` advisories with Dependabot PR #16 and the `terser` advisory (2026-12-08); `cross-spawn` 7.0.6 (critical, Windows command injection) and `ws` 8.22.0 (high, pong flood) advisories, found and resolved in range with CS-PLAN-092 WP-R (2026-12-08); `semver` 7.7.4 under `@nextcloud/event-bus` (moderate, range parsing) and a second `minimatch` advisory (2026-12-18, taken with CS-PLAN-092 WP-H)
**Source**: Dependabot triage of 2026-11-05

PR #11 groups 29 npm updates and stops at `npm ci` with ERESOLVE, so its compatible part landed
by hand on 2026-11-05. What remains has a peer blocker or moves a core library, and each row
needs its own slice. Green Dependabot checks prove little here: neither workflow on a PR runs
PHPUnit or the browser gate.

| Update | Blocker on 2026-11-05 |
|---|---|
| Babel 8, `@nextcloud/babel-config` 2, Jest 30, `jest-environment-jsdom` 30 | `@vue/vue3-jest` 29.2.6, its latest release, peers Jest 29, `babel-jest` 29 and Babel 7; `@babel/plugin-syntax-dynamic-import` peers Babel 7 |
| TypeScript 7 | `typescript-eslint` peers `<6.1.0` |
| `webpack-cli` 7, `node-polyfill-webpack-plugin` 4.1 | `@nextcloud/webpack-vue-config` 7.1.0, its latest release, peers `^6.0.1` and exactly `4.0.0` |
| `stylelint-config-recommended-vue` 2, `postcss-html` 2 | `@nextcloud/stylelint-config` peers `^1.6.1` |
| `@nextcloud/vue` 9.14, `@nextcloud/dialogs` 7.4 or 8 | `@nextcloud/vue` 9.14 peers dialogs `^7.4 \|\| ^8` and files `^4.1.1`; dialogs stays on `~7.2.0` until a dedicated update qualifies it ([development guide](../engineering/development.md)) |
| `pinia` 4, `vue-router` 5 | No peer blocker; they carry 17 and 7 `src` files, so they need the browser gate |
| `@playwright/test` 1.64, `@axe-core/playwright` 4.14 | No peer blocker; they change the gate itself, so they go alone and not with app updates |
| Composer 2.9.5 in the test and package images | No peer blocker; a newer release is out (read 2026-12-19). It is pinned by digest in `docker/test-runtime.json` and `docker/package-build.json`, so the update rebuilds the images and needs a full requalification |
| PHPUnit 13 (PR #8) | Four majors: 65 `@dataProvider` docblocks in 45 test files, removed in PHPUnit 12, three non-static providers, 9.5 schemas in both `phpunit.*.xml`, and the 9.6.34 pin in `docker/test-runtime.json` |

Three advisories stay open behind these rows (`npm audit` 2026-12-08: 24 moderate, 6 low, none
higher), and the bounded disposition in
[RELEASE-002](#p2-release-002--beta-deployment--real-world-alpha-usage) keeps applying to the
build and test chains:

- `minimatch` (moderate): 9.0.9 through `webdav` under dialogs, 10.2.6 through the
  `js-beautify` chain under `@vue/test-utils`; the ESLint chains reached fixed releases in range
  on 2026-12-08. `webdav` 5.12.0, its in-range update, pins `minimatch` 11.0.3, which carries a
  high advisory (quadratic compile time), so `webdav` stays on 5.11.0. No major override without
  a test of the affected chain.
- `glob` (moderate): 13.0.7 through `js-beautify`, 7.2.3 through the Jest 29 chain; the `ignore`
  advisories reach up to 14.0.5.
- `elliptic` 6.6.1 (low) through `node-polyfill-webpack-plugin` 4.0.0.

`deepmerge` 4.3.1 through `jest-config` is no longer reported (2026-12-08).

`npm audit --omit=dev` of 2026-12-18 adds `semver` 7.7.4 under `@nextcloud/event-bus`
(moderate; 7.8.6 is in range) and widens `minimatch` to 7.0.0–11.0.7: 9.0.9 is the last
release of its line, and `webdav` 5.12.0 still pins 11.0.3, so `minimatch` has no in-range
fix and keeps the disposition above. CS-PLAN-092 WP-H takes `semver` and reads `minimatch`
again at the runtime promotion (D-092-82). Taken 2026-12-18: `npm update semver` moves every
7.x copy to 7.8.6 and the 6.x copy of the Babel chain to 6.3.2, nothing else; `npm audit
--omit=dev` then reports 5 low and 2 moderate (`minimatch`, `webdav`), the full audit 6 low and
24 moderate, none higher. Read again at the runtime promotion (2026-12-19): the same two
moderate and five low, 9.0.9 is still the last release of its line and `webdav` 5.12.0 still
pins 11.0.3, so the disposition stays.

`http-proxy-middleware` 4.2.0 (development server only), `dompurify` 3.4.17 (bundled; no
bundled caller sets the affected `SAFE_FOR_TEMPLATES` option), `terser` 5.51.2 (build chain),
`cross-spawn` 7.0.6 and `ws` 8.22.0 (build and test tooling) moved to fixed releases in range
with CS-PLAN-092 WP-R on 2026-12-08, together with PR #14's six in-range updates: 4.2.2, 3.5.1,
5.51.4, 7.1.2 and 8.23.1. PR #14's other four updates are rows of the table above.

- [ ] Each row above lands in its own slice, or is declined with a reason.
- [ ] PR #8, PR #14 (which superseded #13 on 2026-12-01) and the rest of PR #11 are closed by
      those slices or declined.
- [x] `http-proxy-middleware` reaches 4.2.1 or later in range (4.2.2, CS-PLAN-092 WP-R,
      2026-12-08; supersedes PR #15).
- [x] `dompurify` reaches 3.5.1 or later (PR #16) and `terser` a fixed release, both in range
      (3.5.1 and 5.51.4, CS-PLAN-092 WP-R, 2026-12-08).
- [x] `lucide-vue-next` and `ajv` have no importer in tracked code: remove them after a peer
      check instead of updating them (2026-11-13, CS-PLAN-090 WP-H; `ajv` 8 stays installed
      through `schema-utils`).
- [x] `dependabot.yml` limits the `npm-all` group to minor and patch updates, so one blocked
      major no longer stops the whole group (2026-11-13, CS-PLAN-090 WP-H).

---

## Release

> Stage path: `v0.8.x` alpha → `v0.9.x` beta → `v1.0.0` stable (manual install).
> App Store submission is explicitly deferred until stable quality is proven.

### [P2] RELEASE-002 — Beta deployment + real-world alpha usage
**Status**: In Progress (`0.8.0-alpha.4` deployed 2026-11-05 and its CS-PLAN-089 slice finished 2026-11-09; CS-PLAN-090 finished 2026-11-16 with its `0.8.0-alpha.5` candidate qualified 2026-11-15 and not deployed (D-090-81); CS-PLAN-091 active 2026-11-16 for the joint `0.8.0-alpha.5` of A, B and C, whose candidate `2fe6cc11` was qualified and exported 2026-11-23, deployed 2026-11-24, its record imported 2026-12-03 and the slice finished with the plan's closing review the same day; CS-PLAN-092 WP-G in progress since 2026-12-19 with the `0.8.0-alpha.6` candidate `605e398e`, which was qualified, exported and deployed the same day, its preliminary record imported 2026-12-20; the fix of RF-092-08 follows as `0.8.0-alpha.7`, whose candidate `3a279418` was qualified, exported and deployed 2026-12-20, its final record imported 2026-12-22; field use, with a log check under everyday use and the weekly receipts after 2026-12-21, and later beta remain open) · **Effort**: M · **Layer**: — · **Journey stage**: release
**Owning**: CS-PLAN-080 (family evidence, alpha tags); CS-PLAN-092 WP-G (the `0.8.0-alpha.6` and `0.8.0-alpha.7` slice); later beta onboarding unassigned · **Depends on**: — · **Blocks**: RELEASE-003 · **Folded-in**: retained-data trial readiness and safe recovery boundary (2026-10-03 user request); concrete AIO installation handoff/runbook gaps (2026-10-07); bounded remaining build/test dependency disposition (2026-10-08 user decision); alias-free and deterministic package qualification gates (CS-PLAN-083, 2026-10-10)
**Source**: staged release effort (roadmap); blocking-gate list fixed by CS-PLAN-058 §2.2/§3

Deploy to a personal Nextcloud instance; verify no impact on other apps;
real-world `v0.8.x` alpha usage; (optional) private tester onboarding for
`v0.9.x` beta with structured feedback intake.

[CS-PLAN-083](../plans/done/cs-plan-083-release-qualification-gates.md) completed
its bounded alias-free provisioning, deterministic clean-candidate identity
and wired same-archive NC35/NC34 qualification slice on 2026-10-10 (final Full
`PASS-WITH-FIXES`, all RF-083-01..17 resolved). Renewed candidate `853f661`
produces the same 522-file archive in two builds and the strict package smoke;
full browser pair `run-IDVdFy`/`run-EpjkYH` and fresh/populated preservation
proofs pass. The initial `325f23b` qualification remains historical, superseded
by the review-hardened candidate. This contribution does not close RELEASE-002,
perform deployment/adoption or replace CS-PLAN-080's independent human evidence.
See the [completion/review record](archive/CODE_REVIEW_2026-10-10.md).

The verified production package identity and the concrete adoption record are
in the deployment guide since 2026-10-17. It remains a generic guide, not an AIO
runbook: target-specific AIO commands stay in the server's operations project,
never guessed from container paths or the disposable test stack.

The [2026-10-08 app qualification](../testing/install-preparation-2026-10-08.md)
owns the corrected asset contract, exact candidate artifact and renewed runtime
evidence. Six remaining build/test advisory roots are explicitly deferred here
under bounded trusted-input/no-production-tooling conditions. Recheck stable
fixes and review any necessary peer/engine migration before later builds; this
is not operator risk acceptance, production approval or resolution of NC34's
separately recorded native third-party platform failure.

Exact blocking gates:
- [x] CS-PLAN-058 WP1..WP9 exit gates, each passed with its Standard B review
      (program closed; plan in `done/` 2026-09-16).
- [x] Final Full review of the complete owner/member/child journey: `PASS` or
  `PASS-WITH-FIXES` (CS-PLAN-058 §3 WP9) — Full review `PASS-WITH-FIXES`
  2026-09-14 incl. the D-FR-04 browser-gate pair.

The existing-runtime WP9 technical/provider and browser-pair gates passed on
2026-10-05. TECH-RUNTIME-001's current-stable qualification is delivered by
[CS-PLAN-082](../plans/done/cs-plan-082-current-stable-test-baseline-and-data-preservation.md)
(final Full `PASS-WITH-FIXES` 2026-10-06): NC35 primary/NC34 AIO row, all providers,
populated preservation/recovery, canonical/CI promotion and the post-repair browser
pair pass. Still blocking: explicit safe deployment/adoption decisions and the
deployment/field-usage work itself. This is not a deployment or retained-baseline sign-off.
SEC-AUDIT-001 is completed by CS-PLAN-081 (2026-10-05), not a deployment sign-off.
BUG-SEC-001 remains required before later external tester onboarding / public
release, but is explicitly not a blocker for operator-only self-testing or
CS-PLAN-081 completion (user decision 2026-10-04). This limited exception does
not waive deployment safety, technical readiness or retained-baseline adoption.

**Retained-data preparation delivered (2026-10-05):**
[CS-PLAN-081](../plans/done/cs-plan-081-pre-wp9-hardening-and-retained-data-readiness.md)
H6 (final Full `PASS-WITH-FIXES`; Q-081-01 resolved to post-WP9 baseline
adoption) documents the first protected build/adoption boundary, future
data-preserving migration rules, synthetic recovery rehearsal and truthful
whole-Nextcloud rollback impact. This is a partial contribution, not deployment
or field-usage completion. The intended family candidate must pass
CS-PLAN-080's technical matrix/browser gates before real retained data; human
evidence then remains with CS-PLAN-080/CONCEPT-001. No premature
productive-use declaration or circular prerequisite on a completed human trial
is introduced.

**Deployment `0.8.0-alpha.1` (2026-10-17):** qualified by
[CS-PLAN-084](../plans/done/cs-plan-084-family-trial-ux-baseline.md) round 12
(both runtime rows, MariaDB/SQLite provider suites; the package smoke runs on
the committed candidate and is recorded in the plan). Deployed by the operator
to the production AIO on 2026-10-17 and adopted as the first retained baseline
([adoption record](../engineering/deployment.md#adoption-record-2026-10-17)):
verified package identity, unchanged 26-migration inventory, all app tables
preserved, other apps unaffected, production smoke passed
([CS-PLAN-080](../plans/active/cs-plan-080-wp9-cross-db-and-family-evidence.md#deployment-and-retained-baseline-adoption-080-alpha1-2026-10-17)).
Still open here: real-world `v0.8.x` field use (the family trial in CS-PLAN-080)
and the optional `v0.9.x` tester onboarding.

**Alpha.3 round (2026-10-19):** [CS-PLAN-088](../plans/done/cs-plan-088-alpha3-feedback-round.md)
passed Standard A with fixes and owns only the next feedback/release bundle.
Q-088-03/04 select full-sign-off-gated alpha.2/alpha.3 tags and deployment-dated
changelog sections as policy, not permission to publish or deploy. The operator
retains those task-specific approvals; completing the bundle does not close
this whole item or CS-PLAN-080's family evidence.

**Deployment `0.8.0-alpha.4` (2026-11-05):** qualified in
[CS-PLAN-089](../plans/done/cs-plan-089-alpha4-trial-defects-and-everyday-fixes.md#review-outcome)
and deployed by the operator as an app update on the retained baseline
([record](../engineering/deployment.md#update-to-080-alpha4-2026-11-05)): verified
package identity, unchanged 26-migration inventory, all app tables preserved, other
apps unaffected, production smoke reported as passed. The plan closed on 2026-11-09
with its final Standard B review, which closes neither this item nor CS-PLAN-080's
family evidence.

**Deployment `0.8.0-alpha.5` (2026-11-24):** Releases A, B and C, qualified in
[CS-PLAN-091](../plans/done/cs-plan-091-simplified-core-releases-b-and-c.md#review-outcome)
and deployed by the operator after the platform step to AIO 15.1.1 / Nextcloud 35.0.3
([record](../engineering/deployment.md#update-to-080-alpha5-2026-11-24)): verified package
identity, the first five migration steps on the retained baseline executed with the expected
data change and nothing else, 31 applied steps pinned, other apps unaffected, production smoke
reported as a whole after nine days of household use. The plan closed on 2026-12-03 with its
closing Standard B review, which closes neither this item nor CS-PLAN-080's family evidence.

---

### [P2] RELEASE-003 — v1.0.0 stable artifacts
**Status**: Backlog · **Effort**: M · **Layer**: — · **Journey stage**: release
**Owning**: unassigned · **Depends on**: RELEASE-002 · **Blocks**: — · **Folded-in**: —
**Source**: staged release effort (roadmap)

Release notes, app screenshots, `v1.0.0` stable manual-install release,
App Store readiness evaluation (post-stable only).

---

### Milestone exit criteria (not yet satisfied)
- **`v0.9.x` Beta**: private tester onboarding; reproducible core flows across
  setups; documented install/update/rollback for testers; known-issues list;
  feedback intake operational; no open P0 / no unaccepted P1.
- **`v1.0.0` Stable**: documented supported workflows; release notes + known
  issues + install/upgrade guides; lint clean for supported paths; targeted
  automated + manual validation; release decision independent of App Store.

> Done release-prep work (security audit, CI release gate, integration/E2E
> stabilization, deployment checklist) is recorded in [`archive/`](archive/).
