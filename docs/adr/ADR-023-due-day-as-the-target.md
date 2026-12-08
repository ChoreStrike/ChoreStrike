# ADR-023: The Due Day Is the Target

- **Status:** Accepted (2026-12-08)
- **Deciders:** Operator decisions of 2026-12-08 ([CS-PLAN-092](../plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md) Q-092-01, Q-092-02 and P-092-07)
- **Amends:** [ADR-021](ADR-021-derived-due-windows.md) (how a window is presented; its classification stays) and [ADR-022](ADR-022-live-suggestion.md) decision 2 (which member and which day a cycle is placed on)

## Context

A window is a centre day plus and minus the task's flex days (ADR-021
decision 1). `0.8.0-alpha.5` presented it by its end: a row of *Today* names
how long the window stays open ("until Fri"), the task list reads "Due today"
on every day from the centre to the end, and the calendar shows the range. The
live suggestion places a cycle on any day of the window and puts overload on its
last day (ADR-022 decision 2).

On the family instance the household therefore aims for the last flex day, and
a weekly task drifts towards "every seven days plus the flex days" (operator,
2026-12-08). The intent is the opposite: finish **by the centre day**, earlier
is welcome, and the flex days after it are a buffer in which the task is slowly
becoming overdue.

## Decision

### 1. Names

- The **due day** of a cycle is the centre of its current window, a
  postponement included (the cycle block's `centreOn`, ADR-021 decision 6).
- The flex days before it are **early days**; the flex days after it are the
  **buffer**.
- The window, its end, *overdue* and the classification are unchanged
  (ADR-021 decisions 1 and 5).

### 2. Presentation

A current cycle, open or upcoming, is shown by where house-local today (ADR-009)
lies against its due day and its window:

| State | When | Label of a row | Look |
|---|---|---|---|
| Ahead | today before the due day | "due {weekday}", the date beyond a week | quiet |
| Due today | today is the due day | "due today" | emphasised |
| Buffer | after the due day, inside the window | "due since {n} days · buffer until {weekday}"; on the window's last day "last day" | a warm accent, not red |
| Overdue | after the window | unchanged: the red block, "overdue by {n} days" | red |

- The states apply to the rows of *Today* (suggested and *also possible*), the
  task list's due text and its due grouping, the calendar (each window marks its
  due day) and the form's window note ("Due {date} · window {from}–{to}").
- The buffer is a presentation state. The cycle block keeps `state: open`; the
  client derives the label from `centreOn`, `windowEndOn` and the house-local
  day, as it does today. No payload changes.
- Red stays reserved for a window that has ended. The buffer accent passes the
  contrast check in the light and the dark theme. Final wording and colour come
  from the operator's GUI review.

### 3. Suggestion (amends ADR-022 decision 2)

- **Which day (rule 3).** Inside the window and the horizon, never before today,
  never on an absence day, in this order: the member's preferred days up to the
  due day, then the other available days up to the due day, then the preferred
  buffer days, then the other available buffer days. Only days the task fits
  count; within a group the day with the most remaining energy wins, the
  earliest on a tie.
- **Overload.** When no day of the four groups fits, the cycle goes as overload
  to the last day up to the due day that the member is available on (normally
  the due day itself); when there is none — the due day has passed or no such
  day is left — to the first available buffer day, which is today once the due
  day has passed and the member is available. This replaces "the last day of
  the window".
- **Who (rule 2)** compares members in the same order: a member with a fitting
  day up to the due day comes before one whose fitting day lies in the buffer,
  and both come before an overloaded one. The rest of rule 2 is unchanged.
- **Unchanged:** the order of the cycles (earliest window end first, rule 1),
  team tasks, a child's daily limit, the projected cycles after the current one,
  today's stored list with its leavers and joiners (decision 3), the read
  contract and the daily summary.

### 4. Recognitions are unchanged (Q-092-01)

Work in the buffer stays **on time** for the rhythm and its streaks, the weekly
goal and the ranking (ADR-021 decision 5). The incentive lies in what *Today*
shows, in the suggestion and in the derived cleanliness
([ADR-024](ADR-024-derived-cleanliness.md)), not in a stricter classification.

## Consequences

### Positive

- The target is visible where the work is chosen, and the suggestion teaches the
  same thing as the labels.
- No schema step, no payload change, no change to any recognition.

### Negative

- Placing work up to the due day fills those days first; single days overload
  more often. Overload is shown, never refused (ADR-022 decision 4).
- More label states, more strings to translate and test.

### Neutral

- The placement stays deterministic for the same inputs; the planner tests pin
  the new order.
- A postponement moves the due day with its window, as before.

## Alternatives Considered

- **On time only up to the due day** (Q-092-01 C), or the buffer keeping the
  streak but not the weekly goal (B). Rejected: both change recognitions settled
  on 2026-11-15 and need a cutover rule.
- **Labels only, the suggestion unchanged** (Q-092-02 B). Rejected: the
  suggestion would keep placing work in the buffer.
- **Ordering the cycles by due day instead of window end.** Not chosen: the
  window end stays the measure of urgency, and the order and its tests stay
  stable.

## Related

- Plan: [CS-PLAN-092](../plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md) (WP-A, FEAT-UX-072)
- Concept: [simplified core](../concepts/simplified-core.md#due-windows)
- Windows: [ADR-021](ADR-021-derived-due-windows.md) · suggestion: [ADR-022](ADR-022-live-suggestion.md) · cleanliness: [ADR-024](ADR-024-derived-cleanliness.md)
