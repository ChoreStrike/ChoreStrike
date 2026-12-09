# Energy Model and Workload Balancing

## Goal

Replace abstract difficulty stars with a practical effort model that improves fairness and weekly planning.

## Energy Unit

- Each task costs 1-20 energy. 20 is also the largest daily budget; larger work should be split.
- 1 energy corresponds to roughly 10 minutes of effort.
- The conversion is intentionally approximate and should not be treated as exact time tracking.
- Energy is the only effort measure the app shows. The stored estimated time feeds no
  calculation, so it stays in the data and the API without a place in the interface.

## Estimated Duration Table

The ranges below are rough household examples, not a second exact conversion
formula. The task dialog lists 1-5 and takes 6-20 as a custom value; the household should
agree what each level means rather than turn children's effort into timed competition.

| Energy | Approximate effort |
|---|---|
| 1 | 10 minutes |
| 2 | 20 minutes |
| 3 | 30 minutes |
| 4 | 40 minutes |
| 5 | 50 minutes |
| 6-20 | 1 to 3 hours |

The scale changes no stored value. Tasks and templates keep their energy.

A changed energy applies to all open work at once, overdue work included, so the row, the
suggestion and the payout show the same value. Completed work keeps the energy it was
completed with ([ADR-021](../adr/ADR-021-derived-due-windows.md), BUG-UX-014).

## Weekly Capacity Planning

Users can define personal energy budgets by weekday.

Example profile:

- Monday-Friday: 5 energy per day
- Saturday-Sunday: 15 energy per day

The live suggestion spreads open work against these daily limits
([ADR-022](../adr/ADR-022-live-suggestion.md)). Capacity never refuses: a task that fits no
day of its window is marked *does not fit*, and an overfull day is highlighted.

## Presence Days and Fairness

Each member can define availability by weekday.

Examples:

- children unavailable Sunday-Wednesday
- parent unavailable on weekends

Balancing must exclude unavailable days from assignment calculations.

### Fairness constraints

- Target: do not place work on a member's unavailable days. The suggestion
  places work on available days inside the window, up to the due day first
  (ADR-023); with zero flexibility or no available day in the window it shows
  the work as overload instead of moving the window (ADR-022).
- Weekly fairness comparisons should normalize by each member's available energy capacity, not by raw task count.

**Implemented (CS-PLAN-040):** the Insights `MemberFairnessTable` normalizes
load per member as `completed energy / weekly capacity`, where completed
energy is the Σ of the member's frozen `energyMinor` shares of the valid
completions among the newest 50 rows of the 30-day activity window
(`GET /house/activity`), so shared work counts for each participant and an
energy edit never changes past work. Weekly capacity is Σ `energyBudget` over
the member's available weekdays from their serialized
`schedulingPreferences` (fallback budgets 10 weekday / 15 weekend).
Contribution score and coins are always shown as separate columns — they are
never merged into one metric.

## Balancing Strategy (Original Intent)

This is the original heuristic, not an autonomous rescheduling guarantee.
The live suggestion that replaced the confirmed preview is described in
*Live Suggestion* below and [ADR-022](../adr/ADR-022-live-suggestion.md).

1. Filter tasks by due window.
2. Exclude members unavailable on each day.
3. Sort tasks by urgency and priority.
4. Assign tasks to members with the highest remaining energy capacity for that day.
5. Roll excess tasks to nearest valid day within configurable tolerance.

## Live Suggestion (ADR-022, CS-PLAN-091)

> Replaces the plan preview and apply below (ADR-012) and every capacity
> refusal after creation, since `0.8.0-alpha.5`
> ([ADR-022](../adr/ADR-022-live-suggestion.md)).

- The suggestion is computed on read over 14 house-local days from the open
  windows ([ADR-021](../adr/ADR-021-derived-due-windows.md)), each member's
  energy per weekday, their preferred weekdays and their absences. Nothing is
  applied or stored as an agreement.
- Earliest window end first (ties: higher energy, then room-task id). A cycle
  goes to its assignee, or with several assignees or none to the eligible
  member with the most remaining energy; then to that member's preferred day
  with the most remaining energy, else any available day, else the window's
  last day as overload. Team tasks use the chosen person's budget only.
- **Since `0.8.0-alpha.6` the due day bounds the day**
  ([ADR-023](../adr/ADR-023-due-day-as-the-target.md)): preferred days up to the
  due day, then other days up to it, then preferred and other buffer days, in
  the buffer the earliest day that fits; overload lands on the due day, or on
  the first available buffer day once it has passed. Among several eligible
  members the one with a fitting day up to the due day comes first, then one
  whose fitting day lies in the buffer, then an overloaded one; the remaining
  energy decides among equals.
- A child's `maxDailyTasks` caps how many cycles are placed on the child's
  day; *Today* never offers more.
- Overload goes to a member available in the window before one who has those
  days off, and past a child at its daily limit.
- Today's list is stored once per house and day on its first read: during the
  day work only leaves it (done, postponed, asleep, deleted, handed to someone
  else, or moved off today by an edit) or joins it (created today and due, or
  due only today); everything else moves from tomorrow on.
- **Capacity shows overload and never refuses** an assignment, a new task, an
  edit or a postponement (settles D-089-13).

## Overcapacity Policy (Locked)

> **Superseded for the surface (CS-PLAN-091 WP-C, [ADR-022](../adr/ADR-022-live-suggestion.md)):**
> the client-side load view described below — `overcapacityDays()`,
> `OvercapacityWarning`, `ScheduleCalendar` and the weekly plan's page — is
> gone. The live suggestion places the work on the server and shows overload
> where it happens: a cycle that fits no day of its window is marked in the
> calendar, a day with more than it holds is highlighted, and *Today* says so
> for the viewer. Nothing is deferred by priority and nothing is refused. The
> rule that overload is shown and never blocks work stands.

If total due energy exceeds available capacity:

- defer lower-priority tasks first
- keep higher-priority tasks in the nearest available slots
- show a scheduling warning that explains which tasks were deferred and why

**Implemented (CS-PLAN-040):** the scheduling-store getter
`overcapacityDays()` computes planned energy per day (Σ `energyCost` of
active room tasks due that day — the canonical planned-energy source) against
`getCapacityForDay` (member totals for owners; own preferences with the 10/15
fallback for non-owners). `SchedulingView` renders `OvercapacityWarning`
listing each overloaded day with its would-be-deferred tasks sorted lowest
priority first; `ScheduleCalendar` marks overloaded day headers inline.

## Plan Capacity (CS-PLAN-065, ADR-012)

> **Superseded (CS-PLAN-091, [ADR-022](../adr/ADR-022-live-suggestion.md)):**
> the owner's preview and apply are gone; the live suggestion above places the
> work. Kept as the record of the retired planner.

The owner plan preview derives per-person/day capacity from three
authoritative server-side sources — never from client-side counters:

1. **Preferences** — canonical `energyBudget` / `weekdayAvailability`
   (fallbacks: 10 weekday / 15 weekend; a missing weekday flag means
   available).
2. **Planned occurrences** — projected occurrences of every active house
   task inside the seven-day planning window, including tasks outside the
   selection. Since WP2 each participant's agreed share counts, not the
   full task effort per assignee (see *Delivered planning capacity* below);
   a selected row's current in-window occurrence is replaced, not added again.
3. **Completion effort** — the Σ frozen energy of non-undone completions on
   that day. `undone_at` rows are excluded (decision D11): an undone
   completion is no longer planned work.

Availability, energy capacity and the owner-set child daily-task limit
(`maxDailyTasks`, 1-100, decision D5) are the **documented hard placement
constraints**. Existing unavoidable overload is reported
(`EXISTING_OVERLOAD` on unchanged/unplaced rows), never silently fixed.

**Review limitations (2026-09-16), resolved by WP1-WP2:** an override outside
`legalDates` now lands unplaced, and every affected participant — concretely
agreed helpers included — is checked against their own share (see *Delivered
planning capacity* below). The
[family-rhythm plan](../plans/done/cs-plan-070-family-rhythm-and-reward-clarification.md)
records the closure (RF-070-03).

The former `todayConsumedEnergy` client counter (incremented per completion,
read by nobody) was removed with CS-PLAN-065 (decision D7, closes
CR-055-01); the E2E daily/range projections in this document remain the
canonical display sources.

## Approved Target (2026-09-17; implemented by WP1-WP3)

- Task energy represents the **total** effort, split visibly between participants
  in both planning and contribution/coin credit. More names do not multiply the
  budget or produce a second full reward. This deliberately replaced the earlier
  full-effort-per-assignee model.
- Normal chores have one responsible member with optional helpers. Explicit joint
  chores require each participant's availability and their agreed share of capacity;
  an available adult cannot make an unavailable child's assignment valid.
- Personal streak credit requires actual participation. A pre-deadline agreed
  handover releases the former responsible person neutrally, not as an earned
  success. Unplanned substitution alone does not rescue their obligation.
- Ordinary date/window amendments are agreed before the existing deadline;
  after it expires, catching up does not rewrite the missed history. Recognized
  retrospective illness is a separate traceable owner decision.

### Approved Whole-Day Capacity C2 (2026-09-17)

> **Superseded for enforcement (CS-PLAN-091 WP-B1, [ADR-022](../adr/ADR-022-live-suggestion.md) §4):**
> nothing is refused at a budget any more; capacity only shapes the suggestion
> and shows overload. Kept as the record of the whole-day rules.

Planning and amendment capacity is enforced since CS-PLAN-073 WP2 (see
*Delivered planning capacity* below), and Today shows the neutral overload
clarification since WP6. Completion deliberately never consults the evaluator,
so real work stays recordable.

- New planning, takeovers and offered optional work must account jointly for work
  already completed and outstanding daily commitments: regular, catch-up, early
  work and voluntary help. Use the child's own energy share and count each
  participated occurrence once toward the task limit. Never count an occurrence
  twice merely because it moved from planned to completed.
- At either daily limit, add no extra commitments or offers. Owners must replan
  within the limits instead of bypassing them with a per-item override. Existing
  overload remains visible; silently hiding excess obligations is not recovery.
  Today follows this: the child limit caps unassigned offers, never own tasks
  (BUG-UX-013). Creating a task is never refused: a day may be overbooked, and the
  overload stays visible (D-089-11).
- Actual work remains immediately recordable, with normal effort credit, even
  if it exceeded the plan's limit. Show overload neutrally, stop offering extra
  work and have the owner clarify remaining commitments. Do not erase reality,
  create an extra unplanned-day streak step or repair a historical miss.
- A recognized pause never automatically increases someone else's effort share.
  A remaining joint-work plan needs an explicit owner-recorded agreement before
  the deadline and must fit every participant's capacity; see the
  [agreement contract](task-model-and-sync.md#approved-agreement-contract-c2-2026-09-17).

### Approved Effort Allocation C3 (2026-09-17)

Implemented by WP3 (CS-PLAN-074,
[ADR-014](../adr/ADR-014-work-accounting-ledger-and-replay.md)).

- Propose equal shares among planned participants unless otherwise agreed; a solo
  responsible person starts at 100%. The authorized completer confirms/corrects
  actual participants and shares, explicitly reviewing deviations from the plan,
  without a new owner approval queue.
- Each actual participant has a positive whole-percent share; shares total 100%,
  so at most 100 actual participants are supported per completion. Split an equal
  proposal using a stable immutable-member order for remainders, independent of
  input order, display names and role. Show the resulting shares before confirmation.
- For energy 1 and three equal participants, use 34/33/33%: 0.34/0.33/0.33 energy
  and 3.4/3.3/3.3 Coins at the fixed rate of 10. Preserve total effort and total
  Coins exactly; do not round each participant independently into a larger reward.
- Energy and Coins are exact **integer minor units** since WP3
  ([ADR-014](../adr/ADR-014-work-accounting-ledger-and-replay.md)): 100 energy
  minor = 1 energy, 100 coin minor = 1 Coin, 1000 coin minor per frozen energy
  unit at the rate frozen at completion time. For integer task energy E and
  whole percentage P: `energyMinor = E * P`, `coinMinor = 10 * E * P` — no
  floating-point anywhere, the signed safe-integer envelope is enforced at every
  accumulation boundary, and display trims fraction digits without rounding the
  stored value.
- After a real completion, correcting only attribution preserves the occurrence,
  actual time, total effort and room effect. Correct each affected person's
  allocation/credit and rhythm contribution, including removed participants
  (their retained wallets are always part of the reversal union); see the
  delivered WP3 correction contract in
  [task-model-and-sync.md](task-model-and-sync.md) and
  [ADR-014](../adr/ADR-014-work-accounting-ledger-and-replay.md).

### Delivered planning capacity and frozen energy (CS-PLAN-073 WP2, implemented 2026-09-24)

> **Superseded for the refusals (CS-PLAN-091 WP-B1, [ADR-022](../adr/ADR-022-live-suggestion.md) §4):**
> `DailyCapacityService` and its gates are gone. The frozen energy of a
> completion described below stays.

The whole-day C2 rules are **enforced for the planning/amendment surfaces** by
`DailyCapacityService` (ADR-013 §WP2): exact integer-hundredths ("minor units",
E × P) shares per participant; occurrence-identity dedupe against the
completion ledger (a fulfilled obligation is never planned AND completed);
the saved work-date/zone time basis (Q-073-02 frozen vectors); **frozen
completion energies joined from the SAVED occurrence** — a definition edit
never re-prices recorded work and an unlinked ledger row is excluded instead
of silently re-priced; suspended plans consume zero while retaining their
frozen share snapshot; concretely agreed **helper** commitments are checked
like every affected participant; a replacement removes exactly the row's old
allocation before its new share vector is tested; and the gates answer stable
conflicts (pause / availability / energy budget / child limit) without
leaking third-party facts. Over-limit REAL work stays recordable — completion
never consults the evaluator — and existing overload remains visible in the
planner capacity grid (`{planned}/{budget} — over capacity`, `Paused`,
`Away`). C3 actual-share reconciliation after completions remains WP3.

## Open Details

- Whether energy costs can be personalized per member based on age/ability.
- C5 local-day/UI integration of the approved pause restart and complete workload
  model. These are not permission to
  weaken the limits or block legitimate recording of already completed work.

Availability is a capacity constraint, not a daily obligation. A rhythm streak
derives from the cycles of a member's tasks (ADR-021 §5), not from every weekday
marked available.

## See Also

- The WP3 minor-unit accounting, work splits and corrections are delivered
  (CS-PLAN-074, [ADR-014](../adr/ADR-014-work-accounting-ledger-and-replay.md))
  and documented in
  [`gamification-and-rewards.md`](gamification-and-rewards.md) § Implemented Reward
  Mechanics and [`task-model-and-sync.md`](task-model-and-sync.md) § Completion
  and undo model. Energy budgets are configurable per weekday and persisted in
  the `scheduling_preferences` JSON column of `house_users` (the orphan
  `AvailabilitySettings` entity/table cluster was pruned in CS-PLAN-055; see
  [`../engineering/architecture.md`](../engineering/architecture.md)).
