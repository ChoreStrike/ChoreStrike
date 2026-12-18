# Simplified Core — Target Picture

> **Status:** Target picture, confirmed by the operator on 2026-11-10 after the family reviewed
> the mockups. It records the decisions of 2026-11-09 to 2026-11-16. Releases A, B and C are
> implemented and shipped together as `0.8.0-alpha.5`, deployed to the family instance on
> 2026-11-24 ([CS-PLAN-091](../plans/done/cs-plan-091-simplified-core-releases-b-and-c.md),
> [delivery](#delivery)). The contracts of B and C are
> [ADR-021](../adr/ADR-021-derived-due-windows.md) and
> [ADR-022](../adr/ADR-022-live-suggestion.md), accepted 2026-11-16; they replace the contracts
> named in [what this replaces](#what-this-replaces). The operator's feedback on
> `0.8.0-alpha.5` added [ADR-023](../adr/ADR-023-due-day-as-the-target.md) (the due day is the
> target) and [ADR-024](../adr/ADR-024-derived-cleanliness.md) (derived cleanliness), accepted
> 2026-12-08 for `0.8.0-alpha.6` ([CS-PLAN-092](../plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md)).
> Owning item: [CONCEPT-002](../backlog/archive/2026-12.md#delivered-simplified-core-releases-b-and-c-cs-plan-091-closed-12-03),
> archived 2026-12-03 with CS-PLAN-091; the `0.8.0-alpha.6` additions belong to FEAT-UX-071 and
> FEAT-UX-072, and those of its fold-ins (leaving, several tasks asleep at once, the printable
> week, the ranking's periods; operator 2026-12-18) to FEAT-UX-015, -029, -027 and -060.

## Why

The family trial on `0.8.0-alpha.1` to `0.8.0-alpha.4` showed three things. The same task is
shown and edited in several different places. The rules are stricter than a family needs:
requests, reasons, consent ticks and recorded agreements guard against problems this kind of
household does not have. Both cost screen space and clicks. A household is a family, not an
employer.

## Principles

1. **Rolling rhythm instead of agreed appointments.** What is due follows from when a task was
   last done and how often it repeats. Future appointments are not stored and not negotiated.
2. **Trust instead of requests.** Every member may act. Everything is visible in the recent
   activity, and the owner can take it back.
3. **The scheduler suggests, it never commits.** It spreads the open work over the days and
   recalculates whenever something changes.
4. **One way to show and edit a task.** One row, one inline expansion, one form, everywhere.
5. **Calm by default, red may nag.** The interface is compact and quiet. Overdue work is the
   exception and is allowed to be loud.

## Rules

### Due windows

Every task has a window: a centre day plus and minus its flex days. Work done inside the window
is on time.

**The centre is the due day, and it is the target** (operator, 2026-12-08,
[ADR-023](../adr/ADR-023-due-day-as-the-target.md)). Finishing by it is the aim, earlier is
welcome. The flex days before it are early days; the flex days after it are a **buffer** in
which the task is slowly becoming overdue. Work in the buffer still counts as on time; *Today*,
the list and the calendar name the due day and show the buffer as its own, warmer state.

| Mode | Centre of the next window | Example |
|------|---------------------------|---------|
| After completion | last completion + interval | Vacuuming every 7 days ± 1, last done Mon 2 Nov: window Sun 8 to Tue 10 Nov |
| Fixed weekday | the chosen weekday, whatever day the work was done | Laundry every Saturday ± 1: Fri to Sun, every week |
| Fixed day of month | the chosen day, clamped to the month's last day | Filter change on the 15th ± 2: 13th to 17th |

- **Flex days** are symmetric. Default ± 1 from a weekly rhythm on, 0 below that. The existing
  upper limit stays: half the interval, rounded up.
- **The next window is never edited directly.** It follows from the last date and the rhythm. To
  move a task, correct the last date or use *Postpone*.
- **A new task** starts with a first date. It stays editable until the task is done for the
  first time; from then on the last completion takes its place.
- **Open work is not frozen.** A changed rhythm, flex or energy applies at once to the current
  window. Completed work keeps what it recorded.
- **Early completion is always possible**, except on the same local day as the previous
  completion of that task. After completion, the next window moves with it. On a fixed day, the
  early completion fulfils the upcoming cycle and the day stays.
- **Overdue** means the window has ended. There is one red entry per task until it is done once.
  Missed cycles do not pile up and there are no catch-up appointments. On a fixed day, the red
  entry ends when the next cycle's window opens.
- **Postpone** is open to every member, children included: up to three times per cycle, each
  press shifting the current window by half the flex days, rounded up. A postponed window still
  counts as on time. Tasks without flex days cannot be postponed, and neither can a task that is
  already red. The next cycle is not affected.
- **Sleeping tasks.** A task can be put to sleep, optionally until a wake date (lawn mowing in
  winter). While asleep it has no window, is never overdue and takes no capacity. Completing it
  wakes it, and its rhythm continues from that day.
- **Bonus tasks** are voluntary and always available (cooking, emptying the dishwasher). They are
  never due, never overdue and never scheduled. They pay energy and coins, at most once per
  person, task and day, and count neither for nor against the weekly goal, the rhythm or the
  ranking.
- **One-time tasks** keep their single window and end when done.

### Cleanliness

A room's cleanliness follows from its tasks' due days
([ADR-024](../adr/ADR-024-derived-cleanliness.md), operator 2026-12-08). A task is 100 % on the
day it is done, 50 % on its next due day, and falls linearly to 0 % on the due day after that.
Done on the due day it averages about 75 %; earlier work raises the value, the buffer lowers it,
and overdue work scales towards 0 instead of making a room dirty at once.

- Only recurring tasks the whole household sees count; private and admin-only, sleeping, bonus
  and one-time tasks do not. Postponements and absences do not change the curve.
- A room is the mean of its tasks weighted by priority, a floor the mean of its rooms, the house
  the mean of all rooms. A room counts as clean from 50 %.
- The value is computed on read, so nothing needs resetting: the owner's house reset goes.

### People and rights

| Action | Child | Adult | Owner |
|--------|:-----:|:-----:|:-----:|
| Complete a task, also early and also for someone else | yes | yes | yes |
| Postpone | yes | yes | yes |
| Enter or delete an own absence | yes | yes | yes |
| Change the date of, or delete, the latest entry of a task that one recorded | yes | yes | yes |
| Create and edit tasks: rhythm, energy, assignees, room, sleeping, bonus | no | yes | yes |
| Put several tasks to sleep at once, or wake them | no | yes | yes |
| Leave the household | no | yes | yes, unless the last owner |
| Correct any history entry: date, person, delete | no | no | yes |
| Delete anyone's absence; enter a whole-household absence | no | no | yes |
| Set coin factors, start bonus days | no | no | yes |

- **Absence** is a period, nothing more: no reason, no request, no approval. Everyone sees the
  entries. While absent, a person gets nothing suggested. No absence changes the cleanliness
  curve.
- **Holidays and seasons** are handled by putting tasks to sleep until a date, several at once
  from the task list (CS-PLAN-092 D-092-76). That also covers school holidays and seasons, which
  no household absence describes; there is no per-task flag and no rule by category.
- **Leaving.** An adult or an owner leaves on their own; a child is removed by an owner, and the
  last owner hands ownership on first. Leaving ends the same things a removal ends; the wallet
  and every recorded fact stay, and a new invitation attaches the wallet again.
- **Recent activity** shows postponements, date changes, deletions and absences next to
  completions. This visibility replaces approval: completions are never approved, and there is
  no Task Pass, no passing a chore on to someone as a game move (FEAT-UX-018 and FEAT-UX-019
  closed by the operator, 2026-12-18).

### Scheduler

- The suggestion is computed on read from the open windows, each member's energy per weekday,
  their preferred days and the absences. Nothing is applied or stored as an agreement.
- *Today* and the calendar show the suggestion. It places work on a good day up to the due day,
  and in the buffer only when nothing before fits; overload lands on the due day
  ([ADR-023](../adr/ADR-023-due-day-as-the-target.md)).
- **Preferred days** are a per-member setting next to the energy per day. The suggestion fills
  them first.
- It recalculates after every completion, postponement, edit and absence. What it already
  suggested for today stays on today's list, so the list does not jump during the day.
- **Team tasks** are placed by the responsible person alone. The others see the task on the same
  day; their budget does not block it.
- **Capacity shapes the suggestion and shows overload. It never refuses** an assignment or a new
  task (this settles D-089-13). A child's daily limit keeps limiting what *Today*
  offers that child.

### Rewards

- **Coin factor per member.** The owner sets a factor per member (× 1, × 2 or × 3), so
  that children with less time can collect as much as adults.
- **Bonus days.** The owner starts a period of one to three days in which everyone's coins count
  × 1.5. *Today* shows it.
- Both apply to **coins only** and multiply with each other. Energy stays the honest measure of
  work; the weekly goal, the rhythm, the ranking and the arcade unlocks do not change. The factor
  is frozen with the completion, like the coin rate today, so an undo or a correction reverses
  exactly what was paid.
- These are the only two multipliers. Combos, tiers and streak freezes stay retired.

### Feedback

- The completion animation is on by default; sound stays a personal opt-in.
  `prefers-reduced-motion` always wins.
- Completing a task should feel like the *Done* button does today, with more visible and, where
  enabled, audible feedback.
- Overdue work sits first on *Today* in a strong red block, and its room carries a red badge.

### Screens

- **Navigation:** Today, Tasks, Calendar, Insights, Absence, Rewards, Arcade, Settings.
- **Today** merges My Day and the Dashboard: one status line (energy, weekly goal, streak,
  coins), the overdue block, the suggestion, what is already possible, and the bonus tasks. Each
  row names its due day, or that it is in its buffer (ADR-023).
- **Tasks** is the one list, grouped by due date, by room or by person. Grouped by room, floors
  and rooms are collapsible headings with their open and overdue counts. The separate room page
  and the room cards go. Its text search is the app's search. Adults and owners have a
  selection mode: several tasks are put to sleep until a date, or woken, in one go, and a task
  the server refuses stays selected and is counted in the result.
- **Calendar.** Its week prints as shown (whose week, the suggestion, the due days), dark on
  white and without navigation or buttons, through a *Print* button.
- **One task row** everywhere. A tap expands it in place: details, sub-tasks, postpone, record
  for someone else, edit, sleep, and the history. There is no separate details view.
- **One form** for new and edit. It shows the next window read-only, derived from the fields
  above it.
- **Insights** becomes dense: a few key figures and a single-line activity list. The ranking
  moves here, and the planning settings move into Settings. The ranking shows the current week
  or the last 4 or 12 weeks; each member's weeks count from the week their consent applied
  ([ADR-015](../adr/ADR-015-ranking-consent-and-privacy.md), amended 2026-12-18).

The family reviewed mockups of these screens, and the operator confirmed them on 2026-11-10.
They are kept outside the repository.

## What this replaces

Accepted ADRs are immutable, so each row needs a new ADR that supersedes or amends the old one,
written with the owning plan. [ADR-020](../adr/ADR-020-absences-without-requests.md) (Release A),
[ADR-021](../adr/ADR-021-derived-due-windows.md) and [ADR-022](../adr/ADR-022-live-suggestion.md)
(Releases B and C) cover every row.

| Shipped contract | Source | Becomes |
|------------------|--------|---------|
| Agreed occurrences are the recurrence authority; future instances are stored rows | [ADR-013](../adr/ADR-013-occurrence-agreements-and-corrections.md), [timeline contract C1](task-model-and-sync.md#approved-timeline-contract-c1-2026-09-17) | Windows derived from the last completion or the fixed day; completions stay the durable history |
| Work can be completed only inside its window | ADR-013 | Early completion at any time |
| Date changes are owner-recorded agreements with consent, before the deadline | [agreement contract C2](task-model-and-sync.md#approved-agreement-contract-c2-2026-09-17) | Postpone by any member; otherwise correct the last date |
| A missed occurrence stays as its own catch-up entry | C1, [calm core UX](calm-core-ux.md) | One red entry per task; no catch-up |
| Children request pauses, owners decide; reasons; retrospective illness | C2, calm core UX | Absence as a plain period for everyone |
| The owner previews and applies a seven-day plan; later assignments and date moves are refused at a budget | [ADR-012](../adr/ADR-012-actionable-household-scheduling.md), [energy and balancing](energy-and-balancing.md) | A live suggestion; capacity never refuses |
| All multipliers are retired | [ADR-014](../adr/ADR-014-work-accounting-ledger-and-replay.md) | Exactly two coin multipliers, frozen at completion |
| Sound and animation are off by default | calm core UX | Animation on by default, sound opt-in |
| My Day is the landing page, the Dashboard a second overview | calm core UX | One *Today* |
| History corrections are undo and attribution, by completer or owner | ADR-014 | Plus a date correction; own latest entry for members, everything for the owner |
| Rhythm, weekly goal and ranking count agreed occurrences | ADR-014, [ADR-015](../adr/ADR-015-ranking-consent-and-privacy.md) | The same recognitions over cycles, classified at completion, absences neutral ([ADR-021](../adr/ADR-021-derived-due-windows.md)) |

## Data retention

The [retained baseline](../engineering/deployment.md#first-retained-baseline) holds. Completions,
work shares, the ledger, the room journal, memberships and preferences are untouched. The stored
occurrence, agreement, schedule-revision and pause rows stay as history; nothing is deleted or
reset. Existing pauses stay valid as absences. Schema changes come as new ordered steps with
populated-upgrade tests, and no applied migration is edited.

## Settled points

The seven open points of this picture were settled in CS-PLAN-091 (operator, 2026-11-15 and
2026-11-16) and are binding in ADR-021 and ADR-022:

1. **On time** is decided once, at completion: early, or inside the window including a
   postponement, is on time; after the window is late. A cycle counts in the house-local week its
   window ends; a fixed cycle never done counts as missed once the next window opens.
2. **Absences are neutral:** a window entirely inside a person's absence is neither on time nor
   missed for that person. The red entry still shows.
3. **What is stored:** only the inputs of the current window (first date, postponement, sleep)
   and the closed cycles, in their own table. Calendar reads compute windows; a cache would be its
   own reviewed step. A completion names its cycle by a key and the room task's version, so
   concurrent and repeated requests stay exactly-once.
4. **No single-cycle handover and no restart:** assignees change in the form, and anyone may
   record a completion for someone else.
5. **Scheduler:** 14 days ahead, earliest window end first, ties by energy and then room task;
   today's list is stored on its first read and changes during the day only when work is done,
   postponed, put to sleep or created.
6. **Daily summary:** the agreement lines go; it counts today's suggested work plus overdue tasks.
   The pause-request lines already went with ADR-020.
7. **Integration:** B and C are built on one branch, `feat/simplified-core-bc`, which reaches
   `master` once, after the final review. `master` keeps Release A releasable meanwhile.

## Delivery

Three planned releases in one deployment. The order keeps the model change away from the first
visible improvements.

| Release | Content | Model change | Plan |
|---------|---------|--------------|------|
| A | Navigation, *Today*, tasks grouped by room, denser lists and Insights, absence without request, feedback defaults | none; one data-only migration step switches the animation on for everyone | [CS-PLAN-090](../plans/done/cs-plan-090-simplified-core-release-a.md), done; deployed with B and C |
| B | Windows as derived state, first date and history editing, early completion, postpone, sleeping and bonus tasks, coin multipliers, the one form and the inline expansion | yes | [CS-PLAN-091](../plans/done/cs-plan-091-simplified-core-releases-b-and-c.md), done; deployed with A |
| C | Live suggestion on *Today* and in the calendar, preferred days | scheduler | [CS-PLAN-091](../plans/done/cs-plan-091-simplified-core-releases-b-and-c.md), done; deployed with A |

A, B and C reached the family instance as one version, `0.8.0-alpha.5`, on 2026-11-24
([record](../engineering/deployment.md#update-to-080-alpha5-2026-11-24)). B and C keep their
names and are built in this order, under one plan (operator, 2026-11-15). A deployment takes the
operator time, and no deployed version then has to run the preview-and-apply planner on derived
windows.

All of them stay alpha versions on the family instance. The `v0.9` beta starts only after they are
built and tested there, so that outside testers meet the simplified model and no second
installation has to carry the model change
([release strategy](../release/release-strategy.md#stage-2-v09-beta)).

## Decision record (operator, 2026-11-09)

- The family trial closes, with this list as its product result. The evidence gates of
  [CS-PLAN-080](../plans/active/cs-plan-080-wp9-cross-db-and-family-evidence.md) are a separate
  matter.
- Fixed days stay next to the rolling rhythm: a weekday whose centre does not move, and a day of
  the month.
- Everyone enters absences without reason or request; the owner sees and may delete them.
- The first date of a new task stays editable. Members change the date of, or delete, only their
  own latest entry; the owner may change everything.
- Current and future work is always derived from the last date and the current rhythm. The next
  date is not edited directly.
- Postpone for all members, up to three times, by half the flex days.
- Early completion is always possible, except on the same day.
- Flex days are standard, at least ± 1 from weekly on.
- Catch-up appointments go. The red entry is allowed to nag.
- Tasks can sleep. Bonus tasks are voluntary, pay energy and coins, at most once per day, and stay
  outside the weekly goal and the rhythm.
- A coin factor per member and bonus days of × 1.5 for one to three days, started by the owner,
  on coins only.
- Adults and the owner edit task definitions; children postpone and change their own latest
  entries.
- The scheduler suggests an optimized distribution on *Today* and in the calendar, recalculates
  on changes, honours preferred days, and places team tasks by one person.
- My Day and the Dashboard merge; floors and rooms move to the tasks; Insights becomes compact.
- Animation on by default, sound as an opt-in.
- GUI concepts come before implementation and are reviewed with the family.

### Confirmation (operator, 2026-11-10)

- The mockups fit as reviewed with the family.
- The five rules this document had proposed are confirmed: on a fixed day the red entry ends
  when the next cycle's window opens; tasks without flex days cannot be postponed; capacity
  never refuses; the ranking moves into Insights and the planning settings into Settings; the
  coin factor is × 1, × 2 or × 3.
- The releases A, B and C stay alpha versions. The beta follows once they are built and tested,
  possibly with a larger circle than first planned.

### Two deployments (operator, 2026-11-14)

- Release A is deployed on its own as `0.8.0-alpha.5`, as planned.
- Releases B and C are deployed together as one version, because every deployment takes the
  operator time. Each keeps its own plan, Standard A review and superseding ADR.

### One deployment (operator, 2026-11-15)

- Release A is not deployed on its own. Its qualified candidate `0.8.0-alpha.5` stays
  undeployed, and A reaches the family instance together with B and C as one version, to save
  the operator a deployment.
- B and C share one plan and one Standard A review. The superseded and amended contracts still
  each get their own ADR before code.
