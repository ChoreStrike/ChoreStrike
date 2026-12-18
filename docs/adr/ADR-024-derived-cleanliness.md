# ADR-024: Derived Cleanliness

- **Status:** Accepted (2026-12-08)
- **Deciders:** Operator proposal of 2026-11-21 (FEAT-UX-071) and decisions of 2026-12-08 ([CS-PLAN-092](../plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md) D-092-03, Q-092-03 to Q-092-09, P-092-02 to P-092-06)
- **Amended by:** [ADR-025](ADR-025-cleanliness-history.md) (2026-12-17) — decision 7: the value a day ended with is stored per room; the current value stays derived
- **Supersedes:** the part of [ADR-014](ADR-014-work-accounting-ledger-and-replay.md) that makes the room journal the source of the cleanliness shown to members; the journal itself stays
- **Builds on:** [ADR-021](ADR-021-derived-due-windows.md) (cycles and windows), [ADR-023](ADR-023-due-day-as-the-target.md) (the due day), [ADR-010](ADR-010-invite-only-membership-visibility-matrix.md) (visibility)

## Context

A room's cleanliness is a cache column replayed from the room journal
(`room_events`, ADR-014): a completion adds ten points per energy point, clamped
at 100, and its undo takes them back. Nothing lets the value fall over time, so
a room that is worked at all soon reads 100 %, and the house health in
Insights — the mean of the rooms — with it. The stored `houses.house_health`
column is no longer maintained at all (CS-PLAN-091 RF-091-11).

The operator proposed on 2026-11-21 to derive the value from the due windows,
so that early work pays, and settled the curve on 2026-12-08 together with the
due day as the target (ADR-023).

## Decision

### 1. The curve of a task

In house-local days (ADR-009), with

- *c* the work date of the task's last valid completion (ADR-021 decision 1),
- *X1* the unpostponed centre of the first cycle the window derivation yields
  after that completion (ADR-021 decision 1: after completion *c* plus the
  interval; a fixed rule the cycle after the one the completion fulfilled), and
- *X2* the centre of the cycle after *X1*,

the value on day *d* is

- 100 − 50 · (*d* − *c*) / (*X1* − *c*) from *c* to *X1*,
- 50 − 50 · (*d* − *X1*) / (*X2* − *X1*) from *X1* to *X2*,
- 0 after *X2*.

A task is 100 % on the day it is done, 50 % on its next due day and 0 % on the
due day after that. Done exactly on its due day it averages about 75 %; earlier
work raises the average, work in the buffer lowers it, and an overdue task
scales towards 0 instead of flipping its room to dirty.

- **Today's value** is computed on read; a completion today gives 100 at once,
  an undo takes it back.
- **Without a completion that anchors the current cycle** — a task never done,
  or a cycle anchored on a first date or a wake date (ADR-021 decision 2) —
  *X1* is that cycle's unpostponed centre and *c* lies one rule step before it,
  the step being the distance from *X1* to *X2*; before *c* the value is 100.
  For a fixed rule that cycle is the first rule day from the anchor on, not the
  latest one the window derivation has moved to: missed rule days do not start
  the curve again, so a task that is never done falls to 0 and stays there, as
  an after-completion task does (CS-PLAN-092 D-092-19).
- **The last cycle of a bounded rule** has no cycle after it: *X2* then lies one
  rule step after *X1*, as if the rule continued (Q-092-08).
- **Flex days do not enter the curve.** The buffer of ADR-023 lowers the value
  like any other day after the due day.
- **Postponements are ignored** (Q-092-03): postponing moves the window, not the
  dirt.
- **Absences are ignored** (Q-092-06), a whole-household absence included, as
  the red entry also stays during an absence (ADR-021 decision 5).

### 2. Which tasks count (Q-092-04)

Active room tasks with a recurring rule that the whole household may see
(ADR-010 *public*), awake, not bonus, not one-time, and with a next cycle (a
bounded rule after its last cycle has none). Private and admin-only tasks do not
count, so every member sees the same value and no private task shows through it.

### 3. Aggregation (P-092-04)

- **Room:** the mean of its counted tasks, weighted by their priority (1 to 3).
- **Floor:** the mean of its rooms that have a value.
- **House (house health):** the mean of all rooms that have a value, not of the
  floors.
- A room without counted tasks has **no value** (`null`) and is left out of
  both means; so is a house without any room with a value.
- Values are computed unrounded and rounded half up to a whole percent only in
  the payload.

### 4. Clean and dirty (Q-092-07)

A room counts as **clean at 50 % or more** — on weighted average not past its
due days — replacing the threshold of 60. The threshold compares the room's
rounded value, so the shown value and the counts agree (Q-092-09). *Dirty*
counts the rooms below the threshold. A room **needs cleaning** while at least
one of its counted tasks is past its due day *X1*, the day from which the task
is below 50 on its curve, whether the room's mean is clean or not; every dirty
room is among them. Postponements and buffer days do not move that day, as they
do not move the curve (operator, GUI review of CS-PLAN-092 WP-B, 2026-12-10,
D-092-27; before, both figures were one count below the threshold). A room
without a value counts as none of these. The threshold is one backend constant.

### 5. What happens to the stored value (Q-092-05)

- Every payload whose room the client stores sends the derived value as
  `cleanliness`, from one serialization (`RoomCleanliness::payload()`): the
  floor read (`GET /floors/with-rooms`), the room commands (create, rename)
  and the completion, undo, date-correction and attribution aggregates, whose
  room the client stores as it is. The `room` block of a task row (the lists,
  *Today*, the calendar range) only names the room and carries no value
  (CS-PLAN-092 D-092-20). The stored column leaves every payload, and
  `monsterCount` with it, which no client reads; so does the house row's
  `houseHealth`, which nothing maintains and no client reads.
  `GET /house/stats` carries the derived `houseHealth`, `cleanRooms`,
  `dirtyRooms` and `roomsNeedingCleaning`; the floor statistics their derived
  `averageCleanliness` and `roomsNeedingCleaning`, without the former
  `totalMonsters`.
- **The room journal stays.** Completions and their undo keep writing their
  `delta` events, which also maintain `last_cleaned`; retained `baseline`,
  `manual_delta`, `last_done` and `reset` events keep replaying. The cache
  columns `cleanliness`, `monster_count`, `last_cleaned` (decision 8) and
  `houses.house_health` stay in the schema, unread. Dropping them would be its
  own schema step; none is planned.
- **The owner's house reset goes:** `POST /house/reset`,
  `HouseService::resetHouse()`, the journal's reset writer and the *Danger
  Zone* category of the Settings, whose only content it was. Nothing is left
  to reset, since the value follows the work.
- The completion and undo aggregates' `rewards.cleanlinessChange` (energy × 10, the
  journal delta), which no client shows, goes.

### 6. Read path

`CleanlinessService`, next to `WindowService`, derives the values from the
inputs the window reads already hold: each task's rule, anchor and last valid
completion, and names the rooms with a task past its due day in the same
pass. It is pure. `RoomCleanliness` reads those inputs for it, per house
or per room and never per task: four statements for up to 500 room tasks
(the room tasks, their definitions and two for the last valid completions;
two more per further 500), one when there is none. A read that serializes
rooms takes the ended room tasks as well, whose work is when a room was last
cleaned (decision 8), so it grows with the one-time tasks a household has
done; the statistics read the active ones only. The floor read and the statistics read the
house once; a completion, undo or correction answer reads its own room after
its write. A write that changes which tasks count without answering a room —
a task created, saved, deleted, put to sleep or woken — makes the client read
the floors again when it holds them (CS-PLAN-092 D-092-28). The request
budgets of those reads pin it. Nothing is written on a read.

### 7. History

The current value is never stored. The value a day ended with is: the
timeline pass keeps one row per room and day, which the chart of cleanliness
over time reads ([ADR-025](ADR-025-cleanliness-history.md), CS-PLAN-092 WP-S).
A past day cannot be derived again, because the inputs of the curve move with
every completion, correction and edit.

### 8. Last cleaned (CS-PLAN-092 D-092-35, BUG-SEC-005)

The day a room was *last cleaned* is derived on the same read: the latest work
day among the valid completions of the room's tasks that the whole household
may see (decision 2's visibility rule). Unlike the value it also counts bonus,
sleeping and ended tasks, since work on them cleaned the room; a deleted task
counts no longer. A room payload carries it as `lastCleaned`, a house-local
day (`Y-m-d`) or `null`.

The stored `rooms.last_cleaned` leaves every payload. The room journal records
every completion in a room whatever the visibility of its task, so the stored
day also moved with private and owner-only work, which a member may not see
(ADR-010 D2). The journal keeps maintaining the column; nothing reads it. Days
that only the journal knows are no longer shown: a retained `last_done` or
`manual_delta` entry, and the completions of a deleted task.

## Consequences

### Positive

- Cleanliness means something: it falls with time and rises with work, and early
  work pays.
- One value for every member, no private task inside it, no schema step for
  the value itself (the history of ADR-025 came later with its own).
- The incentive matches ADR-023: the due day is where a task passes 50 %.

### Negative

- Values will read lower than the 100 % the household is used to; the release
  notes and the help text explain the curve and the 75 % target.
- A room with daily tasks swings within a day, from 50 % in the morning to 100 %
  once its tasks are done.
- After a household holiday rooms read low until the work is done again.
- The owner loses the house reset; there is nothing left for it to reset.

### Neutral

- The journal and its replay keep their contract; the stored `last_cleaned`
  is still written and no longer read (decision 8).
- The unused cache columns stay until a reviewed schema step removes them.

## Alternatives Considered

- **100 % until the window's last flex day, 50 % at the next window's first flex
  day, 0 % one day after its last** (FEAT-UX-071's first proposal). Rejected
  (operator, 2026-12-08): flex days would reward the buffer.
- **Following the postponed centre** (Q-092-03 B). Rejected: postponing would
  make a room cleaner.
- **Counting private and admin-only tasks** (Q-092-04 B). Rejected: the value
  would differ per viewer or show private work through it.
- **Freezing the curve during a whole-household absence** (Q-092-06 B). Rejected:
  more state for a rare case, and the red entry already stays.
- **Keeping the reset for the journal** (Q-092-05 B), **a threshold of 60 or
  75 %** (Q-092-07 B, C). Rejected.

## Related

- Plan: [CS-PLAN-092](../plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md) (WP-B, FEAT-UX-071)
- Concepts: [simplified core](../concepts/simplified-core.md#cleanliness), [gamification and rewards](../concepts/gamification-and-rewards.md)
- Journal: [ADR-014](ADR-014-work-accounting-ledger-and-replay.md) · windows: [ADR-021](ADR-021-derived-due-windows.md) · due day: [ADR-023](ADR-023-due-day-as-the-target.md) · history: [ADR-025](ADR-025-cleanliness-history.md)
- API: [`docs/api/README.md`](../api/README.md) (House, Floors and rooms)
