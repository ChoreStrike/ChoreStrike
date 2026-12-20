# Household Statistics

> Which tasks get done regularly and which do not, and how clean the house was
> over the last weeks (FEAT-UX-058). The evaluations of sections 1 to 6 shipped
> with CS-PLAN-092 WP-D, the chart of section 7 with WP-S; this document is the
> home of their definitions.

## 1. What is compared

The statistics compare **tasks, not people**. They name no member, sum nothing per
person and rank nobody, so the comparison rules of
[ADR-015](../adr/ADR-015-ranking-consent-and-privacy.md) do not apply. Who did how much stays
where it is: in *Fairness* and in the opt-in ranking.

A task that one person alone is responsible for is still a task: its row is in effect
that person's record, also for a cycle missed while they were away. The household
decided to show it like every other task (operator, 2026-12-17, D-092-49): whoever sees
the task in the task list, with its assignees, its state and its history, sees its
row here. Nobody sees the row of a task that is hidden from them (section 4).

The unit is the **closed cycle** of a task in a room
([ADR-021](../adr/ADR-021-derived-due-windows.md)): a cycle is closed when a valid
completion fulfilled it (`done`) or, on a fixed rhythm, when its window ended without
one (`missed`). A closed cycle stores its final window, its outcome and its completion.
Its **due day** is the middle of that window: the day *Today* showed as the target,
a postponement included ([ADR-023](../adr/ADR-023-due-day-as-the-target.md)).

## 2. The four outcomes

Every closed cycle has exactly one outcome:

| Outcome | Definition |
|---------|------------|
| **By the due day** | Done on the due day or earlier. |
| **In the buffer** | Done after the due day, on or before the last day of the window. |
| **Late** | Done after the window had ended (the completion is classed `late`). |
| **Missed** | A fixed cycle whose window ended without a completion and whose next window opened. |

The day of a completion is its **work day**: the house-local day the completion counts
for, which a date correction moves with it. The same day decided whether the completion
was late, so the statistics never disagree with what the task showed and paid.

**Regular** means *by the due day*: a task is the more regular, the larger the share
of its closed cycles that were done by the due day. *By the due day* and *in the
buffer* together are the cycles done **on time**.

## 3. The period

The evaluation covers the last **4 or 12 weeks**: the 28 or 84 house-local days that
end today. A cycle counts on the **day it closed**: a done cycle on the work day of
its completion, a missed cycle on the day the miss was recorded. A task done late
yesterday, for a window that ended six weeks ago, therefore counts in the last four
weeks: that is when the household dealt with it.

A fixed cycle is only missed once its **next window opens**; until then the task can
still be done late. The timeline job records the miss on that day, and that day counts.
The last day of the window would not do: a monthly task with a short window is recorded
as missed four weeks after its window ended, so its misses would never reach the
four-week view. If the job did not run for some days, the misses it then records count
on the day it caught up.

Closed cycles exist since the household moved to derived due windows (`cycles_from`
of the house, 2026-11-24 for the first deployment). A period that reaches further back
starts on that day, and the section says from which day it counts.

## 4. What does not count

- **Open cycles**, also overdue ones: a task after completion that nobody has done for
  weeks has no closed cycle until it is done, and then counts as late. *Today* and
  the cleanliness show such a task; the statistics show how it ended.
- **Bonus tasks** and **sleeping tasks**: they close no cycles. The cycles a task
  closed in the period before it became a bonus task, went to sleep or was paused
  stay counted, and the task keeps its row.
- **Undone work**: deleting a history entry deletes the closed cycle with it.
- **Deleted tasks**: their cycles stay stored, but the evaluation lists the tasks
  that exist.
- **Tasks the viewer may not see**: a private or owner-only task is left out for
  everyone else, in the list of tasks **and in every category figure**. A category
  therefore never reveals that a hidden task exists or how it went; two members can
  see different figures for the same category.

Absences do not enter: they decide whether a missed cycle counts against a person, and
the statistics count no person.

**Cost.** The read is bounded by the period in what it scans, too: it asks once per
outcome, and each statement is a range on an index — the missed cycles by the day the
miss was recorded (`idx_cycle_house_outcome`), the done ones by the work day of their
completion (`idx_ct_work_date`). After three years of history it took under 10 ms on
every supported database ([measurement](../engineering/testing.md#history-reads-after-three-years)).

## 5. Per task and per category

- **Per task:** one row for every task in a room with at least one closed cycle in
  the period, with its four counts. The least regular task comes first: the smallest
  share *by the due day*, then the larger number of closed cycles, then the name
  (whatever its case).
- **Per category:** the same four counts, summed over the visible tasks of the
  category. The category is the one the task has now; a key the household's list no
  longer holds counts as *Other*. Categories come in the order of the household's
  list; a category without a closed cycle is left out.

Shares are shown in whole percent of the closed cycles of the row. With few cycles a
share says little, so every row also gives its counts.

## 6. Where it lives

`GET /api/v1/house/regularity?weeks=4|12` (any member) returns the counts;
`RegularityService` reads the closed cycles of the period in two statements, one per
outcome, and the visible tasks in four more, whatever the period. *Insights* shows the section
*Regularity* with the period switch, the categories and the tasks.

## 7. Cleanliness over time

The second part of the statistics is a line: how clean the whole household, a floor or
a room was on each day of the last 4 or 12 weeks
([ADR-025](../adr/ADR-025-cleanliness-history.md)).

- **What a day shows.** The cleanliness of
  [ADR-024](../adr/ADR-024-derived-cleanliness.md) as the day ended with it: the app
  keeps one value per room and day and never changes a past day, whatever is corrected,
  edited or deleted later. The house's value of a day is the mean of the rooms that had
  a value then, a room deleted since included; a floor's line follows the rooms it has
  now.
- **Today** is the current value, so a completion moves the last point at once.
- **Gaps.** A day on which the background job did not run has no value; the line
  stops and starts again. Nothing is guessed. The history starts on the day the job
  first runs, with the first version after `0.8.0-alpha.6` (RF-092-08); while a period reaches further back, the section says
  from which day values are kept.
- **Who sees what.** Every member sees the same line. The value counts only the tasks
  the whole household may see, so no hidden task shows through it, and the stored days
  name no member.

The section offers the same values as a table. Its line is one series in the accent
colour of the member's colour scheme; the pointer or the arrow keys read the value of
a day.

`GET /api/v1/house/cleanliness-history?weeks=4|12` (any member) returns the days with
the value of the house, of every floor and of every room; `CleanlinessHistoryService`
reads the stored days of the period, the first stored day, the rooms and the live value
in seven statements, whatever the period. *Insights* shows the section *Cleanliness over time*.
