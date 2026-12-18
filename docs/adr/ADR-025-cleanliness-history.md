# ADR-025: Cleanliness History

- **Status:** Accepted (2026-12-17)
- **Deciders:** Operator decision of 2026-12-17 on the scope of the schema part ([CS-PLAN-092](../plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md) D-092-51) and the decisions of its amendment (D-092-53 to D-092-55, D-092-58)
- **Amends:** [ADR-024](ADR-024-derived-cleanliness.md) decision 7 (history) — the current value is still never stored; the value a day ended with is
- **Builds on:** [ADR-024](ADR-024-derived-cleanliness.md) (the value), [ADR-021](ADR-021-derived-due-windows.md) (the timeline pass), [ADR-009](ADR-009-per-house-timezone.md) (house-local days)

## Context

The cleanliness of a room is derived on read (ADR-024) and nothing of it is
stored, so the app can say how clean the house is and not how clean it was.
The household statistics (FEAT-UX-058) ask for a chart of cleanliness over
time.

A past day cannot be derived again. The value follows each task's rule, anchor
and last valid completion, and those move with the work: a completion closes
the cycle and anchors the next one, a correction moves a work date, an edit
changes a rule, a deletion takes a task out. Computing "the value of last
Tuesday" from today's rows would give the value those rows imply now, which
changes whenever somebody corrects or edits something. A chart that redraws
its past is not a history.

## Decision

### 1. What a day stores

One row per room and house-local day in `chorestrike_room_days`: the house,
the room, the day (`day_key`, `Y-m-d`), the room's derived cleanliness
(`cleanliness`) and when the row was last written (`recorded_at`). The value is
the unrounded one of ADR-024 in hundredths of a percent (0 to 10000), so the
house and floor values of a day are means of the stored room values and round
like the live ones. A room without a value has no row. One row per room and
day is unique; an index on house and day serves both reads.

The value counts what the live one counts: the tasks the whole household may
see. A stored day is therefore the same for every member and shows no hidden
task. The rows name no member; an account erasure leaves them alone.

### 2. Who writes it: today's rows follow the live reading

The timeline pass writes the history as its last step, after the cycles
advanced (`TimelineJob` → `CleanlinessHistoryService::recordForJobs()`). It
takes the live reading of the rooms and today's rows and writes only where
they differ:

- the first pass of a day inserts a row for every room that has a value;
- a later pass changes the rows of the rooms in which something happened;
- a room that lost its value (its last counted task ended or fell asleep)
  loses today's row.

The curve of ADR-024 moves by the day, so without an event nothing is written
after the first pass. A pass costs one indexed read of the rows from today on
and the live read (four statements, ADR-024 decision 6), and one statement
for each room it writes: a room with a row of today is updated, not inserted
first.

### 3. A past day is never written again

When the day ends, its rows stay as the last pass left them. Later
corrections, edits and deletions do not rewrite them; that is why the day is
stored at all. Work logged in the minutes between the last pass and midnight
shows from the next day on.

- **No backfill.** A day without a pass has no rows, and the chart shows the
  gap. Nothing is interpolated: not for an outage, and not for the days before
  the update that introduced the history. The first day is the day of that
  update.
- **Kept without a limit.** About 20 rooms make 7300 small rows a year.
- **Deleting a room or a floor keeps the room's days.** The house's value of a
  past day stays what it was.
- **A change of the house's time zone does not reopen a day.** Moved
  westwards, the house is back on a day whose rows the last pass in the old
  zone already finished; while a later day has rows, the pass writes nothing,
  and it starts again when the house reaches that day. Moved eastwards, the
  day that was running simply ends early.

**Not** chosen: computing yesterday afterwards, as of its end. The stored
state of a task moves with every completion, and the latest valid completion
is found by its row, so a pass that runs late would mix yesterday's work with
today's state.

### 4. The read

`GET /house/cleanliness-history?weeks=4|12` (any member; another period is
refused at the boundary) returns, for every day of the period that ends today:

- the **house**: the mean of every row of that day, also of a room deleted
  since;
- every **floor** that has rooms: the mean of the rows of the rooms the floor
  has now;
- every **room** that exists.

Values are whole percent, rounded half up like the live figures (ADR-024
decision 3), and `null` where a day has none. **Today is the live value**, not
today's row, so a completion shows at once. `firstDay` is the first day the
house has a stored value for, also before the period, or `null`: where the
history begins. The read costs the stored rows of the period, the first stored
day, the rooms and the live read: seven statements, whatever the period.

### 5. The chart

Insights shows *Cleanliness over time* for the last 4 or 12 weeks: one line,
of the whole household, a floor or a room. It is drawn in the app as inline
SVG, with the same values as a table; no chart library and no external
service. A day without a value is a gap in the line. While the period reaches
further back than the stored days, the section says from which day values are
kept.

### 6. Persisted fact

The stored days are a persisted fact in the sense of the data-retention
boundary (project rules §1): an update preserves them, because nothing can
compute them again. They are separable from the work facts — losing them
changes no completion, coin or cycle — but resetting them still needs an
explicit decision.

## Consequences

### Positive

- The household sees how its cleanliness developed, per house, floor and room.
- A stored day is stable: no correction, edit or deletion changes the past.
- No per-member data and no hidden task in the stored values.

### Negative

- One more table that grows with time, and a write on the timeline pass after
  every event that changes a room's value.
- The history starts with the update; the weeks before it stay empty.
- A day's value is the one of its last pass, not of midnight: work in the
  last minutes of a day shows a day late.

### Neutral

- The live value stays derived and unstored (ADR-024); the chart's last point
  is that live value.
- An outage of the background job leaves a gap instead of a guessed value.

## Alternatives Considered

- **Deriving past days from the closed cycles on read.** Rejected: the inputs
  of the curve move with corrections and edits, so the past would change.
- **Storing the house's value only.** Rejected: the backlog item asks for
  floors and rooms, and a house mean cannot be split again.
- **Computing yesterday as of its end on the first pass after midnight.**
  Rejected, see decision 3.
- **Backfilling the days before the update.** Rejected (D-092-51): it would
  present derived guesses as history.

## Related

- Plan: [CS-PLAN-092](../plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md) (WP-S, FEAT-UX-058)
- Concept: [household statistics](../concepts/household-statistics.md)
- Value: [ADR-024](ADR-024-derived-cleanliness.md) · timeline: [ADR-021](ADR-021-derived-due-windows.md)
- API: [`docs/api/README.md`](../api/README.md) (House)
