# CS-PLAN-092: 0.8.0-alpha.6 — Due Day as the Target, Derived Cleanliness and Everyday Polish

> **Status:** Active — Standard A `PASS-WITH-FIXES` 2026-12-08 on `feat/alpha6-round`,
> Q-092-01 to Q-092-07 answered by the operator (each the recommended option); WP-0 written
> 2026-12-08 (ADR-023, ADR-024, concepts, API reference; D-092-05 to D-092-09); WP-R implemented
> 2026-12-08 (the check reads AIO's floating tags, the read-only token in CI, the in-range dependency
> slice; D-092-10), the runtime promotion moved before the final review (D-092-11). Interim
> Standard B of WP-0 and WP-R `PASS-WITH-FIXES` 2026-12-08 (Q-092-08, Q-092-09). WP-A implemented
> 2026-12-09 (D-092-12 to D-092-18) and accepted by the operator in the GUI review of the same day,
> with a shorter buffer label (D-092-12) and the order of *Today* (D-092-18); interim Full review
> of WP-A `PASS-WITH-FIXES` 2026-12-09 (RF-092-01, resolved in WP-B). WP-B implemented
> 2026-12-09 (D-092-17, D-092-19 to D-092-26) and accepted by the operator in the GUI review of
> 2026-12-10, with *Need cleaning* counting the rooms with a task past its due day (D-092-27); interim
> Full review of WP-B `PASS-WITH-FIXES` 2026-12-10 (D-092-28 to D-092-31; BUG-SEC-005 joins
> WP-E). WP-E implemented 2026-12-10 (D-092-33 to D-092-40); interim Full review of WP-E
> `PASS-WITH-FIXES` 2026-12-10 (Q-092-10 to Q-092-12 answered by the operator; RF-092-02 and
> RF-092-03 go to WP-S). WP-C and WP-D implemented 2026-12-17 (the operator picked the whole
> content proposal, candidates included; D-092-41 to D-092-50) and reviewed 2026-12-17
> (interim Full review `PASS-WITH-FIXES`; the index of the statistics read goes to WP-S,
> RF-092-04); the operator's look at the picker and the statistics section is open. WP-S planned by
> amendment 2026-12-17 (the operator takes the chart and FEAT-UX-055 complete into this
> release, D-092-51) and reviewed the same day (Standard A of the amendment
> `PASS-WITH-FIXES`); its implementation is next. WP-0 to WP-E are the
> part of `0.8.0-alpha.6` without a schema step. The schema part joined by the amendment of
> 2026-12-17 (WP-S, D-092-02, D-092-51 to D-092-58): the daily cleanliness history with its
> chart, icons and colours for floors and rooms, the data step for old receipt hashes and the
> two index decisions.
> **Effort:** L — about 25–32 engineering days for WP-0 to WP-E and the release, plus about
> 10–14 for WP-S, plus the operator's GUI reviews and the release steps, each with its own
> approval
> **Priority:** P2
> **Depends on:** `0.8.0-alpha.5` on the retained baseline in production (deployed 2026-11-24);
> the production AIO on v15.2.0 since 2026-12-07 (operator, 2026-12-08)
> **Related backlog items:** WP-R TECH-RUNTIME-004 (new), TECH-DEPS-001 (in-range slice) ·
> WP-A FEAT-UX-072 (new) · WP-B FEAT-UX-071 · WP-C FEAT-UX-043 (catalog part) · WP-D FEAT-UX-058
> (first evaluations) · WP-E BUG-I18N-002, BUG-API-002, BUG-UX-018, BUG-SEC-004, CR-SVC-69,
> BUG-SEC-005 (new, D-092-31) ·
> WP-G RELEASE-002 (`0.8.0-alpha.6` slice) · WP-S FEAT-UX-055, FEAT-UX-058 (the chart), and
> the rest of BUG-SEC-004 (RF-092-02) · **not in scope:** the majors of TECH-DEPS-001,
> CR-SVC-65..68 and -70, TECH-TEST-005 and CONCEPT-001 (CS-PLAN-080)

## 1. Problem Summary

The household uses `0.8.0-alpha.5` daily and intensively, mostly the core: creating and
completing tasks, partly as a team, and postponing. The operator sees no defect there
(2026-12-08). Two things in the presentation work against the intent of the rhythm:

- **The due day is invisible.** A window is a centre day plus and minus its flex days
  ([ADR-021](../../adr/ADR-021-derived-due-windows.md)). *Today* names only the window's end
  (`windowEndLabel()`: "until Fri"), the task list says "Due today" for every day from the centre
  to the end, and the calendar shows the range. Members therefore aim for the last flex day, and
  a weekly task drifts towards "every 7 + flex days". The live suggestion
  ([ADR-022](../../adr/ADR-022-live-suggestion.md) decision 2) places work on any day of the
  window and puts overload on its last day, which teaches the same. Operator intent
  (2026-12-08): the target is to finish **by the due day**, earlier is welcome; the flex days
  after it are a buffer in which the task is slowly becoming overdue.
- **Cleanliness means nothing.** A room's cleanliness is a stored value that only completion
  effects move (+10 per energy point, clamped at 100, taken back by an undo; ADR-014 room
  journal). Nothing lets it fall over time, so a room that is worked at all soon reads 100 %, and
  the house health in Insights with it. FEAT-UX-071
  proposed to derive it from the due windows; the operator settled the curve on 2026-12-08
  ([D-092-03](#decisions-recorded-operator)).

Besides these, the release carries what any next release needs and what the backlog holds ready:

- **Runtime currency is broken.** AIO v15.2.0 (2026-11-25), which production runs since
  2026-12-07, pins its base images by floating tags (`php:8.4-fpm-alpine3.24`,
  `redis:8.12-alpine`, `postgres:18-alpine`). `npm run test:runtime:check` fails closed on it
  (`Invalid runtime inventory: AIO php metadata`). The weekly `runtime-check` workflow is red
  since 2026-10-26: drift until AIO 15.1.1 was promoted, `moved-php-image` on 2026-11-30, and
  `Official runtime metadata unavailable` on 2026-12-07 (unauthenticated GitHub API requests from
  a shared runner). Nextcloud 35.0.4 is at rc3. The project rules forbid a deployment to a
  runtime the inventory does not name.
- **Dependencies.** `npm audit --omit=dev` (2026-12-08) reports `dompurify` ≤3.4.18 (high, two
  `SAFE_FOR_TEMPLATES` advisories) in the shipped bundle through `@nextcloud/l10n` and
  `@nextcloud/vue`. No bundled caller sets that option (checked 2026-12-08), and the fix is in
  range (Dependabot PR #16, 3.5.1). `terser` (moderate, build chain), `http-proxy-middleware`
  (PR #15) and the in-range part of PR #14 are open too.
- **Catalog and statistics.** The form part of FEAT-UX-043 shipped; the Putzmuffel ↔ Putzteufel
  switch and the new sets did not. Insights has no evaluation of which tasks get done regularly
  (FEAT-UX-058).
- **Known defects.** Names with `&` or `'` show HTML entities (BUG-I18N-002); members with a
  space or an apostrophe in their user ID cannot be edited (BUG-API-002); two rare corrections of
  a fixed rhythm lose a cycle or its postponement (BUG-UX-018, a known limit of alpha.5); an
  erased member's user ID can still be tied to command receipts (BUG-SEC-004); the erasure
  rewrites frozen coin factors row by row under the house lock (CR-SVC-69).

The private handoff of `0.8.0-alpha.5` was read for promised follow-ups: every limitation it
names is tracked in the backlog (BUG-UX-018, CR-SVC-68..70, BUG-SEC-004, TECH-DEPS-001,
TECH-TEST-005); nothing lives only in the notes.

## 2. Strategy

Contracts first, then the runtime every gate needs, then the operator's two points, then the
backlog items, then one release:

1. **WP-0 Contracts:** ADR-023 *The due day is the target* (amends ADR-021's presentation and
   ADR-022 decision 2) and ADR-024 *Derived cleanliness* (supersedes the room-cleanliness part
   of ADR-014; the journal stays). Concept and API reference updated before code.
2. **WP-R Runtime and dependencies:** the runtime check reads AIO's floating tags, CI
   authenticates its metadata reads, the inventory names AIO 15.2.0 and the latest upstream
   stable; the in-range dependency slice lands.
3. **WP-A Due day as the target:** *Today*, the task list, the calendar and the form name the
   due day; the buffer reads as a buffer; the suggestion fills days up to the due day first.
4. **WP-B Derived cleanliness:** one pure derivation per task, room, floor and house, computed on
   read; the stored value is no longer shown.
5. **WP-C Catalog**, **WP-D Statistics**, **WP-E Defects:** the backlog items as written, each
   with its regression tests.
6. **WP-S Schema part (amendment of 2026-12-17):** two new ordered migration steps on the
   retained baseline, one for the schema and one for data. They carry the daily cleanliness
   history and its chart (FEAT-UX-058), icons and colours for floors and rooms (FEAT-UX-055),
   the data step that forgets the unkeyed receipt hashes (RF-092-02) and the indexes a
   measurement asks for (RF-092-03, RF-092-04). The appearance part starts with mockups the
   operator picks from.
7. **WP-G Release:** one candidate `0.8.0-alpha.6`, qualified on both rows, exported and
   deployed through the private exchange, each step on the operator's approval.

All of it lives on `feat/alpha6-round` in its pinned worktree. Each work package ends with an
interim review and its review commit; every review commit passes the build gate. The tier
follows the review skill: Full where a package touches more than one domain, routes,
authorization or data integrity (at least WP-A, WP-B and WP-E), Standard B otherwise. `master` is
merged in whenever it moves, and the branch reaches `master` once, after the final Full review.
WP-A and WP-B pass an operator GUI review on the canonical stack before their interim review.

### Decisions recorded (operator)

- **D-092-01 Scope (2026-12-08):** this plan starts with the work that needs no schema step:
  runtime and dependencies, the due day, derived cleanliness, catalog, first statistics and the
  defects above.
- **D-092-02 Schema part later, same release (2026-12-08):** the schema step joins
  `0.8.0-alpha.6` after the work above has started, as WP-S of this plan by amendment with its
  own Standard A. Candidates for it: FEAT-UX-055 (icons and colours for floors and rooms) and a
  stored daily cleanliness per room for FEAT-UX-058's chart. WP-G waits for WP-S.
- **D-092-51 Scope of the schema part (2026-12-17):** the operator takes both candidates of
  D-092-02 into `0.8.0-alpha.6`: the stored daily cleanliness **with** its chart in Insights
  (not storage alone), and FEAT-UX-055 complete (columns, palette, choice and display; not
  columns alone, not `0.8.0-alpha.7`). The history begins with the update.
- **D-092-03 Cleanliness curve per task (2026-12-08):** on the day a task is done it is 100 %;
  on its next due day 50 %; from there it falls linearly to 0 % on the due day after that. Done
  exactly on the due day, a task averages about 75 %; earlier work raises the average, work in
  the buffer lowers it, and an overdue task scales towards 0 instead of flipping a room to
  dirty. This replaces the curve of FEAT-UX-071 (100 % to the last flex day): flex days do not
  enter the curve.
- **D-092-04 Runtime (2026-12-08):** production runs AIO v15.2.0 since 2026-12-07 without
  problems; the AIO row moves to it (when: D-092-11).
- **D-092-11 Runtime promotion before the release (2026-12-08):** AIO and Nextcloud are expected
  to move again before the release (Nextcloud 35.0.4 is at rc3), so the exact versions stay open
  for now. WP-R delivers the check, the token and the dependency slice; the inventory moves to the
  AIO release in production and the latest upstream stable of that day in its own step before the
  final review, with the operator's read-only report of the running AIO and the requalification
  of both rows. Until then the interim gates run on the current rows (Nextcloud 35.0.3 on both,
  the AIO row with the components of v15.1.1), and the check reports the drift instead of failing.

### Decisions accepted at Standard A (2026-12-08)

P-092-01 to P-092-07 bind as written; the operator confirmed P-092-05 and P-092-06 as Q-092-07
and Q-092-06.

- **P-092-01 Version:** the candidate is `0.8.0-alpha.6`.
- **P-092-02 Curve definition:** let *c* be the house-local day of the task's last valid
  completion, *X1* the unpostponed centre of the cycle that follows it, *X2* the centre of the
  cycle after that, as `WindowService` derives them (after completion: *c* + interval; fixed
  weekday or month day: the following fixed days). Value on day *d*: 100 − 50·(*d*−*c*)/(*X1*−*c*)
  up to *X1*, then 50 − 50·(*d*−*X1*)/(*X2*−*X1*) up to *X2*, then 0; whole percent, rounded.
  Computed live on read for today; a completion today gives 100 at once.
- **P-092-03 Never done:** a task without a valid completion uses its first date as *X1* and one
  rhythm step before it as *c* (capped at 100 before *c*), the same anchor the window derivation
  uses.
- **P-092-04 Aggregation:** a room is the mean of its counted tasks weighted by priority (1–3),
  a floor the mean of its rooms, the house the mean of all rooms (not of the floors). A room
  without counted tasks shows no value and is left out of both means.
- **P-092-05 Clean room:** a room counts as clean at 50 % or more (on weighted average not past
  its due days), replacing today's 60.
- **P-092-06 Absences:** absences do not change the curve; a room gets dirty whoever is away.
- **P-092-07 Display of the due day:** before the due day "due {weekday}" (the date beyond a
  week), on it "due today", in the buffer "due since {n} days · buffer until {weekday}" in a warm
  accent that is neither the quiet window badge nor the overdue red; the window's last day reads
  "last day". Red stays reserved for a window that has ended (ADR-021). Final wording and colour
  come from the operator's GUI review.

### Questions answered (operator, 2026-12-08)

Asked with the draft (Q-092-01 to Q-092-05) and at Standard A (Q-092-06, Q-092-07); each
answer is the recommended option and binds.

- **Q-092-01 Does "on time" change? → A.** No: the whole window, buffer included, stays on
  time for streaks, the weekly goal and the ranking (ADR-021 decision on time); the due day,
  the suggestion and the cleanliness carry the incentive. Rejected: (B) the buffer keeps the
  streak but does not count for the weekly goal; (C) only work up to the due day is on time.
- **Q-092-02 Suggestion placement → A.** A cycle goes to a day from today up to its due day
  first, to a buffer day only when nothing before fits, and overload lands on the due day (or
  today once that has passed). Rejected: (B) display only.
- **Q-092-03 Postponement and cleanliness → A.** The curve ignores postponements: postponing
  moves the window, not the dirt. Rejected: (B) the curve follows the postponed centre.
- **Q-092-04 Which tasks count → A.** Recurring tasks visible to the whole household; private
  and admin-only, sleeping, bonus and one-time tasks are left out, so everyone sees the same
  value and nothing private shows through it. Rejected: (B) private and admin-only tasks too.
- **Q-092-05 The old stored value → A.** The derived value replaces it everywhere; the room
  journal keeps being written (it also maintains *last cleaned*) and keeps its retained entries,
  but its cleanliness is no longer read; the owner's *Reset house* action and
  `POST /house/reset` go, because nothing is left to reset. Rejected: (B) keep the reset.
- **Q-092-06 Absences and cleanliness → A** (P-092-06). No absence changes the curve, a
  whole-household absence included, consistent with the red entry that stays during an absence
  (D-091-03). Rejected: (B) a whole-household absence freezes the curve.
- **Q-092-07 Clean threshold → A** (P-092-05). A room counts as clean at 50 % or more.
  Rejected: (B) 60 % as today; (C) 75 %.
- **Q-092-08 The last cycle of a bounded rule → A** (interim review of WP-0 and WP-R). With no
  cycle after *X1*, *X2* lies one rule step after it, as if the rule continued; the curve keeps
  its shape. Rejected: (B) the task holds at 50 % from its due day until done.
- **Q-092-09 Threshold and rounding → A** (same review). The clean threshold compares the room's
  rounded value, so the shown value and the counts agree. Rejected: (B) the unrounded value.

### Implementation decisions (WP-0 and WP-R, for the interim review)

Taken while writing ADR-023 and ADR-024 and while implementing WP-R; each is open to the interim
review of WP-0 and WP-R.

- **D-092-05 The house payload drops `houseHealth`:** nothing maintains the stored column since
  CS-PLAN-091 RF-091-11 and no client reads it; `GET /house/stats` carries the derived house
  health, `null` when no room has a value (ADR-024 decisions 3 and 5).
- **D-092-06 *Dirty* and *needing cleaning* stay one count:** both count the rooms below the
  threshold, as they do today. Whether *needing cleaning* should rather count rooms with a task
  past its due day is put to the operator's GUI review of WP-B. **Replaced by D-092-27**
  (operator, 2026-12-10).
- **D-092-07 The member choice follows the day order:** ADR-022 rule 2 compares members by the
  same order as the day rule (a fitting day up to the due day, then a fitting buffer day, then
  overload); overload goes to the last available day up to the due day, else to the first
  available buffer day (ADR-023 decision 3).
- **D-092-08 Day anchors:** a cycle anchored on a first date or a wake date (ADR-021 decision
  2) starts the curve like a task never done: *X1* is its unpostponed centre and *c* one rule
  step before it. A task without a next cycle (a bounded rule after its last cycle) does not
  count (ADR-024 decisions 1 and 2); in its last cycle *X2* lies one rule step after *X1*
  (Q-092-08).
- **D-092-09 Rounding:** task, room, floor and house values stay unrounded inside the
  derivation and are rounded half up to a whole percent only in the payload (ADR-024
  decision 3); the clean threshold compares the rounded room value (Q-092-09).
- **D-092-10 AIO's floating tags are compared at the pinned precision (path 2):** path 1 is not
  available. AIO's published containers (`ghcr.io/nextcloud-releases/aio-*`) carry channel tags
  (`latest`, `beta`) and build-date tags, none named after a release and not one per release
  (none on the day of v15.2.0). The check reads the release tag's container sources and compares
  at the precision they pin: PHP and Redis at least to the minor, PostgreSQL at least to the
  major, APCu and phpredis exactly; a coarser pin or an unparsable source fails closed. The exact
  patch versions in the inventory come from the operator's read-only report of the running AIO at
  the promotion (D-092-11), and the deployment checklist asks for that match.

### Implementation decisions (WP-A, for the GUI review and the interim review)

Taken while implementing WP-A and put to the operator's GUI review (wording and colour,
P-092-07). **GUI review 2026-12-09 (operator):** accepted as shown, with two changes: the buffer
label is shortened (D-092-12) and *Today* orders its rows by their state (D-092-18). The interim
Full review of the same day checked them against the code. ADR-023 decisions 2 and 3 carry them.

- **D-092-12 One label for *Today* and the task list:** `dueDayLabel()` serves the badge of a
  row of *Today* and the due text of the task list: "Due tomorrow", "Due {weekday}" within a
  week and the date beyond it, "Due today", in the buffer "Buffer until {weekday}", and "Last
  day" on the window's last day. The list's former "Due in {n} days" is gone. A window of one
  day has no buffer and reads "Due today". German in `l10n/de.json` ("Fällig am {day}",
  "Puffer bis {day}", "Letzter Tag"). The first version also said since when the work is due
  ("Due since yesterday · buffer until {weekday}"); the operator dropped that half in the GUI
  review, to keep the label short.
- **D-092-13 The buffer is a due class of the task list:** `dueClass()` returns `buffer`
  between `overdue` and `today`, and the list by due date gets the group *In the buffer*. The
  status filter *Due today* and the counter beside it keep counting buffer rows: the work is
  still due, the server's counter is unchanged, and a filter that dropped the buffer would hide
  what is most urgent after the overdue rows.
- **D-092-14 Calendar marks without a payload change:** an entry of the week reads "due {day}
  · {from}–{to}". The due day of a suggestion entry is the middle day of its window (a window
  is its centre plus and minus the flex days, a postponement moves both ends); a range entry
  uses its due date. An entry placed on its due day is emphasised, one placed after it carries
  the buffer accent, overload keeps its own mark. The month grid already shows a cycle on its
  due day, so `CalendarDayCell.vue` stays as it is.
- **D-092-15 The opened row and the form name the due day; the overdue row is unchanged:** the
  opened row gets the fact *Due day* next to the window, and the form's note reads "Next due
  day: {date} · window {from} – {to}" ("First due day" until the task is done for the first
  time). The red row of an ended window keeps its text ("planned {date}, until {end}"):
  ADR-023 leaves *overdue* as it is.
- **D-092-16 In the buffer the earliest fitting day wins:** up to the due day the day with the
  most remaining energy still wins inside a group (ADR-022). Inside the two buffer groups the
  earliest day the work fits wins; a preferred buffer day still comes before another one
  (Q-092-02 A). Found on the seeded household while preparing the GUI review: the days ahead
  are emptier while their own recurring work is not placed yet, so the roomiest buffer day was
  regularly the last one, which is the drift FEAT-UX-072 removes, one level down. Rejected:
  (B) the roomiest buffer day, as ADR-023 first read. Accepted by the operator in the GUI
  review.
- **D-092-18 *Today* orders its rows by their state (operator, GUI review 2026-12-09):** in
  *Suggested for today* and in *Also possible today* the work in its buffer comes first, then
  the work due today, then the work ahead of its due day; inside a state the read's order
  holds. The client orders the sections (`todaySections.js`), because the viewer's filter
  decides which rows a section holds: under *My tasks* a row suggested to someone else stands
  with what is also possible. The daily read keeps its order. A child's daily limit follows the
  same order where it cuts (`TodayRows::suggestedTo()`): fitting work before overload, as
  before, and inside both the buffer first. The first version ordered the read on the server;
  the interim review found that two separately ordered groups do not make an ordered section.
  The task list by due date already has that order (D-092-13).

### Implementation decisions (WP-B, for its interim review)

**GUI review 2026-12-10 (operator):** accepted as shown, with one change: *Need cleaning*
counts the rooms with a task past its due day (D-092-27, replacing D-092-06). D-092-19 and
D-092-21 to D-092-23 stand, and so does the help line as worded; a household that reads near
50 % on a day when most of its work is due is as intended (D-092-25).

- **D-092-17 A rule step is measured forward:** *c* of a cycle that no completion anchors
  (D-092-08) lies as many days before *X1* as *X2* lies after it. A fixed rule has no rule day
  before its anchor and a month step has no single length, so the distance to the next due day
  is the one step every rule defines (ADR-024 decision 1).
- **D-092-19 A fixed task that was never done does not start the curve again:** its *X1* is the
  first rule day from the anchor on, not the latest cycle the window derivation has moved to.
  A weekly task created three weeks ago and never done is at 0, as an after-completion task
  would be and as a done task is whose later rule days were missed. Rejected: the current
  cycle's centre, which would hold a neglected task between 50 and 100 for good. ADR-024
  decision 1 says so now; found in the interim review of WP-A and confirmed by the operator in
  the GUI review of WP-B (2026-12-10).
- **D-092-20 A room payload carries the value, a row's room block does not:** the value is
  part of every payload whose room the client stores: `GET /floors/with-rooms`, room create
  and rename, and the completion, undo, date-correction and attribution answers, from one
  serialization (`RoomCleanliness::payload()`). `Room::jsonSerialize()` itself carries neither
  the stored column nor a value, so the `room` block of a task row (the lists, *Today*, the
  range) only names the room; no client reads a cleanliness there, and deriving it per row
  would cost a house read on every list. `monsterCount` leaves the room payload and
  `totalMonsters` the floor statistics: both came from the stored cache and no client reads
  them. Rejected: the derived value inside `jsonSerialize()`, which has no access to a read.
- **D-092-21 The whole *Danger Zone* category goes, and the reset's writers with it:** the
  reset was the category's only content, so the category, `DangerZoneSettings.vue` and the
  `danger` variant of `SettingsCategory` go with the route, the controller method and
  `HouseService::resetHouse()`. `RoomReplayService::recordReset()` has no caller left and
  goes; retained `reset` entries keep replaying, and the replay tests build them as fixtures
  (`StoredTimelineFixtures::insertStoredReset()`). `RoomMapper::resetByHouseId()`, a bulk
  write of the cache columns without a production caller since the journal of ADR-014, goes
  as well, and so does `RoomEventMapper::findByRoomIds()`, which had no caller either. The authority-loss case of `OwnerCommandAuthorizationTest` that used the reset
  runs on the house pause.
- **D-092-22 No value reads as no value:** a room without counted tasks shows no percentage
  in its heading, and Insights shows "–" as the house health of a house without any value;
  a real 0 % is shown as 0 %. A line below the Insights cards is the help text: "A task
  counts 100 % on the day it is done, 50 % on its due day and 0 % on the due day after that.
  A room is clean from 50 %." (German in `l10n/de.json`; the English text writes "100%", D-092-30). The user guide explains the curve
  and the 75 % of work done on its due day.
- **D-092-23 The floor heading shows the mean of the room values the client holds:** the
  task list by room has every room of the floor with its whole percent, and a completion's
  answer replaces the room, so the heading moves at once. The client rounds the mean of
  those whole percents (`floorCleanliness()` in `taskGrouping.js`), over all rooms of the
  floor whatever the filters show; it can differ by one point from the unrounded mean in
  `stats.averageCleanliness` of the floor read, which no client shows. Rejected: keeping the
  floor statistics of the read in the store, which would stay behind the room after every
  completion until the next read; a floor figure in every completion answer.
- **D-092-24 The cost of a read:** `RoomCleanliness` reads the room tasks, their definitions
  and the last valid completions (two statements) once per house or room: four statements
  for up to 500 active room tasks (two more per further 500), one when no room task is active
  (pinned for 10 and for 100 tasks: 4 for the values, 6 for the floor read, 5 for the
  statistics, which take the house the controller holds and read no floors since the interim
  review of WP-B). An answer that
  carries a room reads that room after its write, so the request budgets rise by that read:
  completion 87 → 91, undo 73 → 76, date correction 83 → 87, a bonus completion 74 → 75, the
  completion of a sleeping task 88 → 90. Rejected: handing the completion's own inputs to
  the derivation, which would tie the answer's shape into the write path for three or four
  statements.
- **D-092-25 The seed answer carries no cleanliness:** `POST /test/seed/{profile}` keeps
  answering the plain room serialization, and the stored column keeps its seeded number,
  unread. The browser specs read the value where a client gets it
  (`listRoomValues()` on `GET /floors/with-rooms`). A freshly seeded family household starts
  near 50 %, because most of its work is due today.
- **D-092-26 One helper for the first fixed rule day that is not done yet (RF-092-01):**
  `WindowService::firstOpenFixedDay()` serves the window derivation and the curve.
  `anchorKey()` stays public: the curve needs the anchor to tell a completion from before it
  and to find *X2*.
- **D-092-27 *Need cleaning* counts the rooms with a task past its due day (operator, GUI
  review 2026-12-10):** a room needs cleaning while at least one of its counted tasks is past
  its due day *X1*, the day from which the task is below 50 on its curve, whether the room's
  mean is clean or not. *Dirty* keeps counting the rooms below the threshold, so every dirty
  room also needs cleaning, and a clean room can. The same tasks count as for the value, and
  postponements and buffer days do not move the day, as they do not move the curve.
  `CleanlinessService::roomReadings()` yields the values and those rooms from one pass,
  `RoomCleanliness::readingsOf()` reads them with the same four statements, and `figures()`
  counts them for `GET /house/stats` and the floor statistics. Replaces D-092-06; ADR-024
  decision 4 says so now. Rejected: dropping one of the two cards.
- **D-092-28 The rooms read again after a write that changes what counts (interim review of
  WP-B):** a completion, its undo, its correction and a room command answer the room with its
  value. Creating, saving or deleting a task and putting one to sleep or waking it change
  which tasks count or where their curve hangs, and answer no room; after them the client
  reads `GET /floors/with-rooms` again when it holds rooms (`refreshDerivedProjections({
  rooms: true })`), so the room and floor headings never show a value the server no longer
  derives. Rejected: a room payload in each of those answers, which would add the read to
  five write paths and still miss the second room of a moved task.
- **D-092-29 The room commands shape their answer in the controller (interim review of
  WP-B):** `RoomController` asks `RoomCleanliness::payloadOf()` for the answer of create and
  rename, after `RoomService` wrote. The write service keeps returning the entity, and the
  one serialization stays the only place a room gets its value; moving the call into
  `RoomService` would make a write service depend on the read model for its return shape.
- **D-092-30 A percentage is written as the language writes it (interim review of WP-B):**
  the room and floor headings and the house health go through the existing `{percent}%`
  message (German "38 %"), and the English help line writes "100%" like every other English
  figure; the German help line is unchanged.
- **D-092-31 *Last cleaned* is fixed in WP-E, and the single-room read is scoped to the house
  (operator, interim review of WP-B, 2026-12-10):** the review found that a room's *last
  cleaned* day also reflects tasks that not every member may see. It is older than WP-B, whose
  derived value leaves such tasks out. The operator decided to fix it in WP-E of this release
  and to make it public as a sanitized backlog entry (BUG-SEC-005). On the second question the
  operator chose the fix at once: `RoomCleanliness::readingsOf()` reads one room through the
  house-scoped `RoomTaskMapper::findByHouse()`, so a room of another house has no value there,
  although no caller could pass one.
- **D-092-32 The rooms of a house come in the order they were created (interim review of
  WP-B):** `RoomMapper::findByHouseId()` had no order, and on PostgreSQL a room whose row a
  completion had written could change its place in the floor's list; an order assertion of the
  new integration test failed on it. The read orders by id (`RoomMapperOrderTest`).

### Implementation decisions (WP-E, for its interim review)

- **D-092-33 Three member routes take every character of a Nextcloud user ID (BUG-API-002):**
  the backlog item names two routes; `PUT /house/members/{userId}/coin-factor`
  (CS-PLAN-091) copied the same pattern and is fixed with them. One pattern in
  `appinfo/routes.php` holds the letters, digits, the space and `_.@-'`; a slash, `?`, `#`
  and `%` stay refused. The scheduling store, which passed the ID raw, encodes it now; the
  other two calls did already. A space at either end is refused too (operator, 2026-12-10, on
  a finding of the interim review): no user ID has one, and MariaDB compares the padded value
  as equal to the stored ID. For the same reason the arcade reset stores its start point and
  the coin factor writes its receipt under the ID as stored, not as the caller spelled it.
- **D-092-34 Translated text is plain text, and one module says so (BUG-I18N-002):**
  `src/utils/l10n.js` exports the app's `t()`, which calls `translate()` with
  `escape: false` and `sanitize: false`; Vue escapes when it renders. `sanitize` goes too,
  because DOMPurify rewrites a name that holds `<`. Toasts are the one place that decodes
  its text as HTML, once: `src/utils/toast.js` wraps `showError` and `showSuccess` and
  escapes once, and `showErrorWithReference` builds on it. ESLint refuses the direct, deep
  and dynamic imports from `@nextcloud/l10n` and `@nextcloud/dialogs` in `src/` and the
  server's globals that do the same (`t`, `n`, `OC`, `OCP`); what a rule on names cannot
  see, a computed member or a re-export, is left to review. 103 files changed one import line
  for it, 21 a second one.
- **D-092-35 *Last cleaned* is derived with the cleanliness (BUG-SEC-005):**
  `CleanlinessService::roomReadings()` also yields, per room, the latest work day among the
  valid completions of its household-visible tasks — bonus, sleeping and ended tasks
  included, deleted ones not — and the one room payload carries it as `lastCleaned`, a
  house-local day instead of an instant. The stored column leaves every payload; the journal
  keeps writing it. The read keeps its statements, but where rooms are serialized it now takes
  the ended room tasks as well and so grows with the one-time tasks a household has done; the
  statistics, which show no day, read the active ones only. What only the journal knows is no
  longer shown: retained `last_done` and `manual_delta` entries and the completions of a
  deleted task (Q-092-10: accepted by the operator, 2026-12-10).
- **D-092-36 Receipt hashes are keyed; old receipts replay until an erasure (BUG-SEC-004):**
  the item offers internal ids in the payload identities or a keyed hash. The keyed hash
  needs no change to any command's payload and no schema step: an HMAC of the canonical
  payload under the instance secret (`ICrypto::calculateHMAC()`), 256 bits, stored as
  `k1:` plus base64 (47 of the column's 64 characters). A receipt from before carries the
  unkeyed SHA-256 and is compared against it, so it keeps replaying. The first erasure of an
  account in a house replaces every unkeyed hash of that house by the marker `k1:-` in one
  statement: nothing derived from a user ID stays, and a retry of such an old command then
  answers 409 instead of replaying; it never runs twice. This is not the end state
  (Q-092-11, operator, 2026-12-10, on a finding of the interim review): an account erased
  before `0.8.0-alpha.6` may never see another erasure in its house, so a data step of WP-S
  forgets every unkeyed hash at the update, and the comparison with it goes with that step
  (RF-092-02).
- **D-092-37 The erasure's two rewrites share one helper (CR-SVC-69):**
  `Db/JsonColumnRewriter` lets the database filter the candidates with a LIKE on the column
  as text (PostgreSQL has none on JSON), reads only `id` and the column in pages of 500 and
  writes the rows that end with the same value in one statement. The filter is a superset —
  the quoted wallet id for the factor map, its digits for the member list — and the rewrite
  decides. The stored value is bound as the same JSON text the entity wrote.
- **D-092-38 A cycle left behind later work is missed once its window ends (BUG-UX-018):**
  of the two outcomes the item allows, the miss needs no change to the derivation of the
  current cycle, which every read uses. The undo already records the miss when the window
  has ended. When it has not, the timeline job finds the cycle by its latest undone
  completion (`CycleMapper::findReopenedUnclosed()`, one statement per batch of the pass;
  only a room task the batch found one for reads it again under its lock) and records it
  with the window that completion froze, if it lies behind the latest fulfilled rule day and
  not before the rule's anchor. Both paths are `CycleMisses`'s and differ on purpose: the
  undo knows its own cycle and decides at once; the job decides later and therefore also
  leaves out a task that sleeps or whose rule was anchored anew meanwhile. Deleting the later
  entry too still makes it open work again (D-091-174).
- **D-092-39 A reopened cycle takes its postponement back from the frozen window
  (BUG-UX-018):** the width of the window a completion froze tells the flex days of that
  time, its end the days moved, and both the presses (`WindowService::frozenPostponement()`).
  After an undo every open cycle other than the one whose postponement is stored is tried,
  oldest first, with the window its latest undone completion froze, and the first that is
  current with it takes it (`CycleProjection::restorePostponementUnderLock()`). So a cycle
  whose unmoved window has ended is current again with its own window instead of being
  missed by the next pass, and the older of two cycles reopens with its own postponement
  when both entries are deleted in turn (both found by the interim review). The later
  cycle's postponement then goes, since one is stored, and can be pressed again (Q-092-12:
  accepted by the operator, 2026-12-10). A cycle that was not moved leaves the stored
  postponement alone, and a task that stores none takes nothing back: the cycle was never
  moved, or a sleep cleared it (D-091-82). The rule covers an after-completion cycle as
  well, whose successor disappears with the undo; the day of its `c` key comes from the rule
  as it is now, so there only a move that presses can have made counts — an interval edited
  since is no postponement.
- **D-092-40 The first pass after the update records what alpha.5 left behind (BUG-UX-018;
  operator, 2026-12-10):** the read of the undone completions has no lower bound in time, so
  the first pass of the timeline job under `0.8.0-alpha.6` records as missed every fixed
  cycle an undo left behind since the derived model began, for the members responsible on
  that day. Rhythm and weekly goal of those weeks follow; no coin changes. The operator chose
  this over a bound at the update: one rule for every cycle and no stored instant. P4 counts
  these rows on the populated copy before the release.

### Implementation decisions (WP-C and WP-D, for the GUI review and the interim review)

- **D-092-41 The catalog content (FEAT-UX-043; operator, 2026-12-17):** the operator took the
  whole proposal, the three candidate sets included. 26 templates join the 48: kitchen
  (cabinet fronts, bin, extractor hood), bathroom (towels, bath mat and shower curtain,
  drains), bedroom (mattress), living room (upholstery), household (windows), garden
  (lawn, leaves and paths, hedge and shrubs, garden furniture; room type `outdoor`), pets
  (litter box, litter change, bowls, beds and blankets, cage, aquarium), houseplants
  (fertilize, dust leaves), laundry (fold and put away, ironing), car and bike (interior,
  wash, bike care). 52 of the 74 are in Putzmuffel. New templates use the categories
  `cleaning`, `maintenance` (lawn, hedge, fertilizer, bike) and `organizing` (folding,
  ironing); the 48 keep `cleaning`.
- **D-092-42 Topics are no room types (operator, 2026-12-17):** pets, houseplants, laundry
  and car and bike are `topics` of the catalog; a template names at most one (`topic`) and a
  template of a topic alone has no room type. No room can have a topic, so the setup wizard
  creates nothing for one; only *From template* offers them, below the room types, and a
  topic stands alone there (no household templates beside it). The two household templates
  *Water houseplants* and *Do laundry* also carry their topic, so that a topic is complete
  in the picker; the setup still creates them in the household room. This last point is an
  addition of the implementation and goes to the GUI review. Code, catalog and API say
  `topic` like the interface (the review found `theme` in the identifiers).
- **D-092-43 The level switch starts in Putzteufel and the browser keeps the choice:** the
  switch decides which templates the picker offers (Putzmuffel its part) and which rhythm a
  template brings. The plan asked for the level the setup wizard chose as the default; that
  level is only part of the setup request and is stored nowhere, also not for the household
  in production. Without a schema or configuration fact the picker starts in Putzteufel, the
  wizard's own default, and keeps the level a member chose last in the browser
  (`localStorage`, `chorestrike:template-level`; an unknown value falls back). Storing the
  household's level would be a new persisted fact. **Confirmed by the operator
  (2026-12-17):** this is enough; no stored level.
- **D-092-44 The catalog test enforces more than the superset:** besides the strict superset
  and the rhythm (compared in days: a week 7, a month 30), `TaskTemplateCatalogTest` holds
  that Putzmuffel never takes longer, that IDs are unique, that categories, room types and
  topics are known, that every template has a home, that the room-type lists match the
  templates, that every room type and topic offers something in Putzmuffel, and that every
  catalog text has German copy.
- **D-092-45 The definitions of the statistics (FEAT-UX-058):** written down in
  `docs/concepts/household-statistics.md` before the code. A closed cycle ended by the due
  day, in the buffer, late or missed; *regular* is the share by the due day. A cycle counts
  on the day it closed. The plan left this open; the window's end, which the recognitions
  use, would move late work for an old window out of the last four weeks, although the
  household dealt with it now. A done cycle counts on the **work day** of its completion
  (amended in the review: the stored day the class was decided from, which a date correction
  moves, not the instant in the cycle's zone). *Late* follows the class of the completion,
  so the statistics agree with what the task showed and paid. Open cycles and deleted tasks
  do not count; bonus and sleeping tasks close no cycles, and what a task closed before it
  became one stays counted.
- **D-092-48 A miss counts on the day it was recorded (operator, 2026-12-17):** a fixed
  cycle is missed once its next window opens, and the timeline job records it on that day.
  The first implementation counted a miss on the last day of its window; the review showed
  that a monthly task with a short window is recorded about four weeks after that day, so
  its misses never reached the four-week view. The operator chose the day of the record over
  the window's end. Misses recorded late, after the job did not run, count on the day it
  caught up.
- **D-092-49 Every member sees the statistics of the tasks they see (operator,
  2026-12-17):** the row of a task with one assignee is in effect that person's record, also
  for cycles missed during an absence. The operator keeps it: the task list shows the same
  task, its assignees, its state and its history to the same members, and the statistics
  name and sum no person. Not chosen: hiding such tasks from others, or the section for
  adults only.
- **D-092-50 The period is refused at the controller (operator, 2026-12-17):**
  `RegularityController` answers `400` for another period before anything is read, and no
  argument error of the read path reaches the client as a validation message (security
  track, minor). The service keeps its own guard.
- **D-092-46 One read of the cycles and the viewer's tasks:** `GET /house/regularity` (any
  member, `weeks` 4 or 12) is served by `RegularityService` in five statements whatever the
  period: the closed cycles with the work day of their completion, then the room tasks,
  definitions, assignees and rooms of the read every list uses
  (`RoomTaskReadService::getHouseRoomTasks`). The category figures are
  summed on the server from the visible tasks only; a category key the household's list no
  longer holds counts as *Other*.
- **D-092-47 How Insights shows it:** the section *Regularity* stands below the house
  figures, with its own read and error state. Each category and task is a row with its
  share by the due day, a thin segmented bar and the counts in words (only the outcomes that
  occurred), so nothing rests on colour; the bar is hidden from assistive technology, which
  reads the same words. The fills are Nextcloud's state
  colours (info, warning, error), which pass the colour-blind separation check on the light
  surface; *missed* is the empty, outlined track. On the dark surface the warning colour is
  lighter than the recommended band, accepted because every row names its figures. The five
  least regular tasks show first, the rest behind *Show all*.

### Decisions of the WP-S amendment (2026-12-17, for its Standard A)

- **D-092-52 Two steps, in this order:** a schema step (the new table, three columns, the
  indexes that are decided) and after it a data step (the receipt hashes). Data stays out of
  the schema step, as in the five steps of `0.8.0-alpha.5`, so that the parity test compares
  schema with schema and each step has its own test on populated rows. Both are written once
  and are immutable from their deployment; until then they change only on the branch, and a
  kept test volume gets the edited step again by `MigrationService::executeStep`.
- **D-092-53 What a day stores:** one row per room and house-local day in the new table
  `chorestrike_room_days` (`house_id`, `room_id`, `day`, `value`, `recorded_at`; unique on
  room and day, an index on house and day). `value` is the room's derived cleanliness of
  ADR-024 as the last pass of that day read it, unrounded, in hundredths of a percent (0 to
  10000), so that the house and floor values of a day are means of the stored room values
  and round like the live ones. A room without a value has no row. The value counts what the
  live one counts, the tasks the whole household may see, so a day is the same for every
  member and reveals no hidden task; the rows name no member, and an account erasure leaves
  them alone. The house's value of a day is the mean of every row of that day, also of a
  room deleted since; a floor's line follows the rooms the floor has now. Rows are kept
  without a limit: about 20 rooms make 7300 small rows a year.
- **D-092-54 Who writes it and when:** the timeline pass. On every pass it takes the live
  reading of the rooms and today's rows and writes only where they differ: the first pass of
  a day inserts, a later one changes the rooms in which something happened, and a room that
  lost its value loses today's row. The curve moves by the day, so without an event nothing
  is written after the first pass. When the day ends its rows stay as the last pass left
  them and are never changed again: later corrections, edits and deletions do not rewrite
  history, which is why the day is stored at all. Work logged in the minutes between the
  last pass and midnight shows from the next day on. A day without a pass stays empty and
  the chart shows the gap; nothing is interpolated and nothing is backfilled, neither for an
  outage nor for the days before the update (D-092-51). The first day is the day of the
  update. **Not** chosen: computing yesterday afterwards as of its end. The stored state of
  a task (cycle, anchor, postponement) moves with every completion, so a pass that runs late
  would mix yesterday's work with today's state (Standard A of the amendment).
- **D-092-55 The chart:** Insights gets *Cleanliness over time* for the last 4 or 12 weeks:
  one line, of the house, a floor or a room, as the backlog item asks. Today's point is the
  live value, not today's row, so a completion shows at once. Before the history has two
  days the section says since when it is kept. It is drawn in the app as inline SVG with a table view of the same numbers; no
  chart library and no external service. `GET /house/cleanliness-history?weeks=4|12` (any
  member) returns per day the value of the house, of every floor and of every room that
  exists, computed and rounded on the server with the rule of the live figures. Form, marks and colours follow the dataviz procedure at
  implementation, and the operator sees it in the GUI review of WP-S.
- **D-092-56 Appearance is a key, never a colour value:** `chorestrike_floors` gets `icon`
  and `color`, `chorestrike_rooms` gets `color` (all nullable; rooms have `icon` since the
  baseline). A stored value is a key of a fixed catalog: about 30 icons from the bundled set
  and 12 colours. Each colour key has a light and a dark value as design tokens, checked for
  contrast on both surfaces; a colour is never the only carrier, the icon and the name stay.
  The server holds the catalog and refuses any other value at the controller, on creation,
  in the setup and on update (today `RoomController` takes any string as an icon); a parity
  test keeps the client's list equal. The catalog holds every icon of the room types and
  `Home`, so what the setup stores stays valid. On update a field left out stays as it is
  and the empty value sets *automatic*.
  Stored icons from before stay as they are, and one the catalog does not hold shows the
  default. In the three new columns null means automatic; a room's icon keeps the value it
  has (the setup stored the icon of its type, `Home` where none was given). Whoever may
  rename a floor or room may choose, today every member; no new right and no new route.
- **D-092-57 Mockups before code for the appearance part:** which icons and colours, what
  *automatic* shows for an existing household (proposal: a floor gets one default icon and
  its colour by position, a room the colour of its floor), and where they show
  (proposal: the floor and room headings of the task list, the structure settings, the place
  picker of the form, the chart's choice) are picked by the operator from mockups, as the
  catalog content was. A background per floor is not part of WP-S unless picked there.
- **D-092-58 Indexes by measurement:** a script builds three years of history for one
  household (about 30 closed cycles a day) on MariaDB, PostgreSQL and SQLite and measures the
  two reads with and without their candidates: for the pass's read of undone completions
  (RF-092-03) an index on `completed_tasks(room_task_id, undone_at)`; for the statistics
  read (RF-092-04) the split into one statement per outcome with
  `cycles(house_id, outcome, created_at)` and `completed_tasks(work_date)`. An index joins
  the schema step when it takes a read from a scan of the history to a range on any provider
  and the read is slower than 50 ms without it; otherwise the plan records the numbers and
  why none is needed. The statement counts stay pinned by tests; times are measured, not
  asserted in CI.

## 3. Backend / Frontend Changes

### WP-0 Contracts (docs only)

- `docs/adr/ADR-023-due-day-as-the-target.md`: centre day = due day; flex days before it are
  early, after it a buffer; the presentation of P-092-07; Q-092-01 and Q-092-02 as answered.
  Amends ADR-021 (presentation) and ADR-022 decision 2 (placement); both get a note.
- `docs/adr/ADR-024-derived-cleanliness.md`: D-092-03, P-092-02..06, Q-092-03..05; supersedes
  the cleanliness effects of ADR-014; retained journal entries stay history.
- `docs/concepts/simplified-core.md` (due windows, scheduler, screens, a cleanliness section),
  `docs/concepts/gamification-and-rewards.md` (cleanliness, house health),
  `docs/concepts/energy-and-balancing.md` (the due-day bound of the suggestion),
  `docs/api/README.md` (cleanliness fields now derived, `null` for a room without counted
  tasks; `POST /house/reset` and the aggregates' `rewards.cleanlinessChange` removed under Q-092-05 A;
  the house payload without `houseHealth`, D-092-05), the ADR index.
- *Written 2026-12-08.* The user guide, the help glossary and the use-case inventory follow
  with the implementation in WP-A and WP-B, where the behaviour lands.

### WP-R Runtime and dependencies (TECH-RUNTIME-004, TECH-DEPS-001)

- `scripts/test-runtime.js`: accept AIO's floating base tags; the existing exact `FROM` form
  keeps working. Resolution order, decided in WP-R and recorded as a D-092 entry:
  1. the exact versions from the image configuration of the AIO release's published containers
     (anonymous registry API, no pull), where the release maps to an image tag;
  2. otherwise the check compares at the precision the release pins (PHP and Redis minor,
     PostgreSQL major, the bundled Nextcloud exactly), and the inventory records the exact
     versions from the operator's read-only report of the running AIO (`php -v`,
     `redis-server --version`, `postgres --version`); drift is reported when the pinned
     precision, the bundled Nextcloud or the AIO release changes.
  Anything that parses neither way fails closed. GitHub API reads send `GITHUB_TOKEN` when it is
  set, only to `api.github.com`, never logged.
- `.github/workflows/runtime-check.yml`: pass the workflow token with `contents: read`.
- `docker/test-runtime.json` and the derived compose/environment files: moved to the runtime
  promotion before the final review (D-092-11): the AIO row on the AIO release in production with
  the operator's reported PHP, APCu, phpredis, Redis and PostgreSQL, the primary row on the latest
  upstream stable of that day, the moved PHP image digest; `docs/engineering/testing.md` names the
  rows.
- Dependencies in range: `dompurify` 3.5.1 (PR #16), `http-proxy-middleware` ≥ 4.2.1 (PR #15),
  `terser` in range, the six in-range updates of PR #14. The rows of TECH-DEPS-001's blocker
  table stay. The operator closes the superseded Dependabot PRs.
- *Implemented 2026-12-08:* `aioBaseVersion()` reads exact and floating pins, `withinPin()` compares
  them with the inventory, `metadataHeaders()` adds the token for `api.github.com` over HTTPS only,
  and a failed read names host and status. Against live metadata the check now reports
  `aio-bundle`, `aio-redis` (the 8.12 line) and `moved-php-image` instead of failing. Dependencies:
  `dompurify` 3.5.1, `http-proxy-middleware` 4.2.2, `terser` 5.51.4; PR #14's six at its versions
  (`@fluentui/svg-icons` 1.1.347, `vue` 3.5.46, `@vue/test-utils` 2.6.0, `eslint` 10.16.0,
  `sass-loader` 17.1.1, `webpack` 5.113.0); and, found on the way, `cross-spawn` 7.1.2
  (critical) and `ws` 8.23.1 (high), the `typescript-eslint` chain 8.75.0, `glob` 13.0.7 under
  `js-beautify` and `create-ecdh` 4.0.5. `npm audit` drops from 1 critical, 3 high, 33
  moderate and 6 low to 24 moderate and 6 low, all behind TECH-DEPS-001's rows. `webdav` 5.12.0
  stays out: it pins `minimatch` 11.0.3, which carries a high advisory.

### WP-A Due day as the target (FEAT-UX-072)

- `src/utils/windowLabels.js`: one label function for a cycle and today: early, due today,
  buffer (last buffer day; the days since the due day were dropped in the GUI review, D-092-12),
  last day; `windowRangeLabel()` marks the due day.
- `src/components/Tasks/TaskRow.vue`: the badge shows the due-day label instead of
  `windowEndLabel()`; the buffer state gets its own class; overdue unchanged.
- `src/utils/taskDisplay.js`: `dueText()`/`dueClass()` distinguish due today from the buffer.
- `src/components/Tasks/CalendarAgenda.vue`, `CalendarDayCell.vue`: the due day is marked inside
  each window.
- `src/components/Tasks/TaskWindowNote.vue`: "Next due day: {date} · window {from} – {to}"
  (D-092-15).
- `lib/Service/SuggestionPlanner.php`: placement per Q-092-02 A. The due-day bound ranks above
  preferred days: preferred days from today up to the centre, then other days up to the centre,
  then preferred buffer days, then other buffer days; overload on the centre (the last available
  day up to it), or on the first available buffer day once the centre has passed. `SuggestionPlacement` as needed. Today's stored list stays stable
  (ADR-022, D-091-18); the order of the queue (earliest window end first) is unchanged.
- Help glossary (*Due day and buffer*, *Overdue*) and the user guide explain due day and buffer.

**Implemented 2026-12-09** (D-092-12 to D-092-18). Beyond the list above:

- `src/utils/taskFilters.js`, `taskGrouping.js`, `calendarAgenda.js`, `src/views/TaskManager.vue`
  and `src/components/Tasks/TaskRowDetails.vue` carry the buffer class, its group heading, the
  due day of a calendar entry and the *Due day* fact; `CalendarDayCell.vue`, `TaskGroupList.vue`
  and `SuggestionPlacement.php` needed no change (D-092-14).
- `SuggestionPlanner`: a member's choice ranks by fitting up to the due day, then fitting in the
  buffer, then overload (D-092-07); inside each of the two day groups preferred days come first,
  then the day with the most room up to the due day and the earliest day in the buffer
  (D-092-16). `SuggestionPlannerTest` keeps its older cases without a buffer (the helper's due
  day defaults to the window's end), replaces the overload case (the last day of the window
  became the due day) and adds six for the new order.
- `LiveSuggestionTest`: the preferred-day case is respecified as two (preferred up to the due
  day; the due day bounds a preferred buffer day).
- `CycleCommandQueryBudgetTest`: `DATE_BUDGET` 82 → 83. The date correction of that fixture
  reads the shares of the answer's closed cycles in one more statement while the corrected
  cycle ends in the current week (Wednesday to Sunday); the test failed on those weekdays
  before WP-A too. The statement is batched, so the budget moves and no code changes.
- Browser: `today-view.spec.ts` (badges in each state, the buffer group of the task list, the
  calendar marks, placement read from `GET /scheduling/suggestion`; two older scenarios move
  their probe's due day to tomorrow, because work that fits no day now lands on its due day
  and no longer on the window's last day), `family-rhythm.spec.ts`
  (new wording) and `color-contrast.spec.ts` (buffer badge, due text and calendar entry in both
  themes; it removes its probe tasks, because the pool shares one database and the task list
  pages at 20 rows). The new scenario is registered in `required-scenarios.json` and the
  gate manifest.
- Gates on 2026-12-09 (current rows, D-092-11): `npm test` 186 suites and 2695 tests, lint,
  stylelint, `l10n:check-keys`, `backlog:check`, `docs:encoding`, `agents:check` and
  `composer cs:check` green; backend unit 1906 and integration 735 green; the browser gate
  passed on its second run with 363 tests in five projects and no skip. Its first run failed
  one scenario of `overdue-task-claiming.spec.ts`, which the probe tasks left behind by the
  contrast spec had pushed off the list's first page.
- After the GUI review (2026-12-09): the buffer label is "Buffer until {day}" (D-092-12, one
  key replaces two) and *Today* orders its sections by state (D-092-18: `todaySections.js`
  with two cases in its spec, the child's limit in `TodayRows` with two cases in
  `TodayRowsTest`); the Jest and browser assertions and the documents follow.
- After the interim review (2026-12-09): the due class, the calendar's marks and the order of
  *Today* all read `dueDayState()`; the contrast spec removes its probes in `finally`;
  `architecture.md`, `testing.md`, the API reference and two concept passages describe the
  due-day bound. Gates of the reviewed state: see the Review Outcome.

### WP-B Derived cleanliness (FEAT-UX-071)

- New `lib/Service/CleanlinessService.php` next to `WindowService`: the pure curve of P-092-02
  per task and the aggregation of P-092-04, reading completions and the cycle rules the window
  reads already load (no new query per task; a query-budget test pins it).
- **One room serialization.** `Room::jsonSerialize()` emits the stored column today, and the
  completion and undo aggregates (`RoomTaskController`), the floor and room reads and the room
  commands all return it; `rooms.js` `reconcileRoom()` replaces the cached room as-is. Every
  room payload therefore carries the derived value under `cleanliness` from one place (the
  completion and undo aggregates compute it after their own write), and the stored column
  leaves the payload. A contract test lists every route that returns a room.
- `RoomService`, `FloorService`, `HouseService::getHouseStats()`: the `averageCleanliness`,
  `houseHealth`, `cleanRooms` and `dirtyRooms` fields carry the derived values; a room without
  counted tasks sends `null`, and the payloads lose the stored figures as D-092-20 records
  (`monsterCount`, `totalMonsters`, the house's `houseHealth`). The clean threshold of 50
  (Q-092-07) is one backend constant; the unused `cleanRooms`/`dirtyRooms` getters of
  `src/store/rooms.js` go instead of carrying a second threshold.
- Nothing else reads the stored value (checked 2026-12-08: rewards, medals, titles and the
  arcade do not), so only the display changes. The completion and undo aggregates'
  `rewards.cleanlinessChange` (`CompletionReadModel`, energy × 10), which no client shows,
  goes with it.
- Under Q-092-05 A: `HouseController::reset`, its route, `HouseService::resetHouse()` and the
  *Reset House* section of `DangerZoneSettings.vue` (its only content) go. The room journal and
  *last cleaned* stay as they are; the replay keeps handling retained `reset` events, and the
  tests that create one through `resetHouse()` (`RoomReplayConcurrencyTest`) build it as a
  fixture instead.
- Frontend: `TaskGroupList.vue` (room and floor headings), `HouseStatsCards.vue`,
  `src/store/rooms.js` (`null` handled), help text.

**Implemented 2026-12-09; accepted in the operator's GUI review of 2026-12-10 with one
change (D-092-27); reviewed 2026-12-10 (interim Full review `PASS-WITH-FIXES`, D-092-28 to
D-092-32).**
`CleanlinessService` holds the curve, the rule of which tasks count, the weighted mean of a
room, the mean of rooms, the rounding and the threshold (`CleanlinessServiceTest`, D-092-17
and D-092-19); `CycleRule::withoutEnd()` yields the due day after a bounded rule's last
cycle. The new `lib/Service/RoomCleanliness.php` reads the inputs and is the one room
serialization with a value (D-092-20, D-092-24); `RoomService` needed no change, the room
commands answer through it in `RoomController`. The floor read and its statistics
(`FloorService`), `GET /house/stats` (`HouseService`) and the completion, undo and correction
answers (`CompletionReadModel`, `RoomTaskController`) carry the derived values; the reset, its
route and the *Danger Zone* are gone (D-092-21). In the client the room heading, the floor
heading (D-092-23) and the Insights cards with their help line (D-092-22) show them. The
GUI review confirmed D-092-19 and D-092-21 to D-092-23 and that a household reads near 50 %
on a day when most work is due; it replaced D-092-06, so *Need cleaning* counts the rooms
with a task past its due day (D-092-27).

### WP-C Catalog (FEAT-UX-043, catalog part)

- First a content proposal for the operator: the Putzteufel superset with equal or higher
  frequencies, sets for pets and garden, and candidates (plants, laundry, car/bike); the
  operator picks before code.
- `lib/Templates/TaskTemplates.json`, `TemplateService`, the level switch in
  `TaskTemplateFill.vue` (default: the level the setup wizard chose), `l10n/` and the template
  `.pot`.

**Implemented (2026-12-17, D-092-41 to D-092-44).** The operator picked the whole proposal.
The catalog holds 74 templates and four topics; `RoomTypes.json` lists the new templates of
the existing room types; `GET /setup/catalog` returns `topics` and a `topic` per template.
The picker has the Putzteufel ↔ Putzmuffel switch and the topics below the room types. The
default level is Putzteufel with the browser's memory (D-092-43, confirmed by the operator),
because the level of a setup is not stored; the two household templates that also carry a
topic (D-092-42) go to the GUI review.

### WP-D Statistics, first evaluations (FEAT-UX-058)

- The definitions of "regular" written down first (in `docs/concepts/`): per task and per
  category, the share of closed cycles done by the due day, in the buffer, late and missed,
  over the last 4 or 12 weeks, read from the closed cycles since the cutover of 2026-11-24. A
  closed cycle stores its window, outcome and completion; its due day is the window's midpoint,
  the postponed centre that *Today* showed. Tasks are compared, not people (ADR-015 does not
  apply); a task and every category figure count only the tasks the viewer may see, so a
  category never reveals a private task.
- A read service and route for Insights, and an Insights section; no chart of cleanliness over
  time (WP-S).

**Implemented (2026-12-17, D-092-45 to D-092-50).** The definitions are in
`docs/concepts/household-statistics.md`. `RegularityService` with
`CycleMapper::findClosedSince` and `GET /house/regularity` (`RegularityController`) count
the closed cycles per task and category for the tasks the member may see; Insights shows
the section *Regularity* (`TaskRegularity.vue`, `RegularityRow.vue`, `store/regularity.js`).

### WP-E Defects (as the backlog items state)

- BUG-I18N-002: one shared rule for placeholders rendered as Vue text (`escape: false`), no
  `v-html`.
- BUG-API-002: both member routes accept the user IDs Nextcloud allows; the client encodes.
- BUG-UX-018: the two corrections of a fixed rhythm, tested on PostgreSQL, MySQL and SQLite.
- BUG-SEC-004 with CR-SVC-69 (same erasure transaction): receipt hashes no longer derivable from
  an erased user ID while existing receipts keep replaying; the coin-factor and cycle rewrites
  of the erasure are batched and filtered.
- BUG-SEC-005 (operator, 2026-12-10, D-092-31): a room's *last cleaned* day follows only the
  tasks the whole household may see.

### WP-S Schema part (amendment of 2026-12-17; FEAT-UX-058 chart, FEAT-UX-055, RF-092-02 to -04)

Nothing in WP-0..WP-E adds a migration step; WP-S adds two (D-092-52). The installed build
on the retained baseline is `0.8.0-alpha.5` with 31 applied steps; the new ones are the 32nd
and 33rd. No applied step is edited, no persisted fact is reset, and the only data change is
the one the operator decided (Q-092-11).

**S0 Contracts (docs only, before code).** A new ADR for the cleanliness history (what a day
stores, the end-of-day rule, written once, no backfill, gaps; it amends ADR-024's "nothing
is stored" to "the current value is never stored"); `household-statistics.md` gets the chart;
a concept section for the appearance catalog in `house-setup-and-templates.md`; the API
reference gets the new read and the two fields; `deployment.md` gets the expected data change
of the update (the table of steps, row counts, the receipt hashes) and names the daily
cleanliness history among the persisted facts an update preserves, because a past day
cannot be derived again. Project rules §1 already preserve persisted data by default and
stay as they are.

**S1 The steps.**
- Schema step: table `chorestrike_room_days` (D-092-53); columns `floors.icon`,
  `floors.color`, `rooms.color` (D-092-56); the indexes D-092-58 decides. 35 app tables
  instead of 34.
- Data step: every receipt whose hash is not keyed gets the forgotten marker
  (`CommandReceipt::FORGOTTEN_HASH`), in one statement. With it go the comparison with the
  unkeyed hash in `CommandService`, `unkeyedHash()` and the erasure's
  `forgetUnkeyedHashes()` with its scan (RF-092-02; F23 of the WP-E review). A retry of a
  command from before the update then conflicts instead of replaying; the API reference and
  `architecture.md` follow.
- `scripts/test-runtime-preservation.ps1` still names `0.8.0-alpha.4` as the source of P4,
  although `0.8.0-alpha.5` is installed since 2026-11-24 (found while planning). It moves to
  the source of that update in `deployment.md` (`2fe6cc11`); as it stands P4 cannot pass,
  because the old source does not ship the 31 pinned migrations.
  `tests/recovery/upgrade-fixture.php` seeds and checks what WP-S touches: receipts with
  unkeyed hashes, rooms with stored icons, floors.

**S2 Indexes (RF-092-03, RF-092-04).** The measurement of D-092-58, its script under
`scripts/`, the numbers in this plan and in `testing.md`. If the statistics read is split, it
costs six statements instead of five; `RegularityTest` pins the new count.

**S3 Cleanliness history and chart (FEAT-UX-058).**
- `RoomDay` entity and mapper; a service that brings today's rows in line with the live
  reading of `RoomCleanliness` (D-092-54), called by `TimelineJob` after the cycles
  advanced. Cost of a pass: the live read of the rooms and one indexed read of today's rows,
  and a write only after an event; a test pins the statement count.
- `GET /house/cleanliness-history` with its controller (membership, the period refused at
  the boundary like `RegularityController`), a store, and the Insights section with the
  period switch and the choice of house, floor or room (D-092-55). The route pin grows to 94.
- Room and floor deletion keep the stored days of the room: the house's value of a past day
  stays what it was (D-092-53). The read names only the floors and rooms that exist.
- The new table joins the inventories that name every app table: the reset of the test
  data (`TestDataService`), the cleanup of `IntegrationTestCase` and the new tables of
  the recovery fixture.

**S4 Icons and colours (FEAT-UX-055).**
- Mockups for the operator first (D-092-57; private working material, not part of the
  repository); the picked catalog and placements are recorded here as decisions before code.
- Server catalog and validation, the fields in the floor and room payloads and their update
  routes, the setup's defaults; the client's catalog with its tokens for both themes; a
  picker in the structure settings; the display where picked. All names through `t()`. The
  picker works with the keyboard and names every choice for a screen reader.

**Reviews.** The operator's GUI review of S3 and S4 on the canonical stack, then the interim
Full review of WP-S (migrations, routing, authorization and data integrity are touched) with
its review commit.

### Runtime promotion (before the final review, D-092-11)

The inventory and the derived compose/environment files move to the AIO release in production
and the latest upstream stable of that day; the exact AIO components come from the operator's
read-only report (`php -v` in the Nextcloud container, `redis-server --version`, `postgres
--version`). Both rows are rebuilt and requalified (backend suites and browser gate), and
`test:runtime:check` reports `current`.

### WP-G Release (RELEASE-002 slice)

Candidate commit, full gates on both rows, the four-row matrix, proofs P1–P4 (P4: populated
`0.8.0-alpha.5` → `0.8.0-alpha.6`, with the number of misses the first pass records for
cycles left behind before the update, D-092-40), reproducible package build and smoke, changelog, the private
handoff with limitations derived from the candidate, export, deployment by the operator, record
import. Each step needs the operator's approval; nothing lands on `master` between qualification
and deployment.

## 4. Tests

| WP | Unit (PHPUnit / Jest) | Integration (Docker) | Browser (Playwright) |
|----|-----------------------|----------------------|----------------------|
| R | parser: floating and exact pins compared at their precision (D-092-10), fail closed, token sent only to `api.github.com`; existing runtime specs | `test:runtime:validate`; `test:runtime:check` against live metadata (drift until the promotion, `current` after it) | full gate on both promoted rows (D-092-11) |
| A | `windowLabels.spec.js` (each state, week boundary), `TaskRow`, `taskDisplay`, the task-list grouping and filter specs (`taskFilters`, `TaskGroupList` by due date) for the new buffer class, `CalendarAgenda`, `TaskWindowNote`; `SuggestionPlannerTest` (due day before preferred buffer days, buffer only when nothing fits, overload on the centre or today, team and child limits unchanged) | `SuggestionServiceTest`, `WorkflowQueryBudgetTest` unchanged | *Today* due-day and buffer badges, calendar mark, mobile projects |
| B | `CleanlinessServiceTest`: after completion, fixed weekday, month day clamped, never done, postponement ignored, absences ignored, excluded task kinds, a bounded rule's last cycle, priority weights, rooms without tasks, rounding, threshold 50 on the rounded value, the rooms with a task past its due day (D-092-27), a late fixed completion, an empty step (c = X1), an anchor on the day after the fulfilled rule day, a wake date and a bounded rule after completion; `RoomCleanlinessTest` (the read, the one room payload, the figures); `RoomTest` (the keys of the plain serialization); `RouteMatrixTest` (the reset stays retired); the `Settings`/`SettingsCategory`/`HouseSettings` specs and `house.spec.js` without the reset (`DangerZoneSettings.spec.js` went with its component); `HouseStatsCards`, `TaskGroupList`, `taskGrouping` and `TaskManager` specs for a missing value and the floor heading; `roomTasks.spec.js` and `taskCycle.spec.js` for the reread of the rooms (D-092-28) | `DerivedCleanlinessTest`: every route that returns a stored room carries the derived value (completion, date correction, attribution and undo included); room, floor and house payloads on all providers; the statement counts of the value, floor and statistics reads for 10 and 100 tasks; the completion and correction budgets with the room of the answer; `HouseServiceTest`, `HouseControllerIntegrationTest`, `OwnerCommandAuthorizationTest` and `RoomReplayConcurrencyTest` without `resetHouse()` | Tasks by room headings (room and floor), the Insights cards (house health, *Need cleaning*) against the statistics read with the help line, a completion moves its room's value from 29 to 43, in the heading before any new read; `settings.spec.ts` (the reset, its category and its route are gone, `404`) and `room-management.spec.ts` without the reset |
| C | catalog invariants (superset, frequencies ≥, keys translated), `TemplateServiceTest`, picker spec | template fill into the form | template picker with the switch |
| D | evaluation definitions, due day from the stored window, visibility filter in task and category figures | route and membership checks on all providers; query budget over 12 weeks | Insights section |
| E | per item: entity escaping cases, route patterns, the two corrections, receipt hash, batched erasure, *last cleaned* without private and owner-only work | three providers for BUG-UX-018; erasure statement count; a member's *last cleaned* day after a private completion | member edit with a space and an apostrophe |
| S | the writer of the day: the first pass inserts, a later one changes only the rooms that differ, a lost value removes today's row, a past day is never touched; the means of house and floor from stored values and their rounding; the appearance catalog: server and client lists equal, every key named and translated, every icon of the room types in it, unknown values refused; the chart component with its table view, the picker; `CommandService` without the unkeyed comparison | a step test per step on populated rows of the installed build, rolled back, on all providers (row counts unchanged, new columns null, the table empty, every unkeyed hash forgotten and no keyed one touched); fresh and upgraded schema equal (`SupportedDatabaseSchemaTest`, 35 tables); the pass across a day change with `--as-of`: yesterday's rows stay and today's are written, a second pass writes nothing, a completion changes its room's row only, a correction of yesterday's work leaves yesterday's row, the statement count of a pass; the house's value of a past day after a room was deleted; the history read: membership, the period, statement count; floor and room creation, setup and update: the right of a rename, another house, unknown keys, a field left out, the empty value; P4 from `0.8.0-alpha.5` with the extended fixture | the structure settings choose an icon and a colour for a floor and a room and the task list shows them; the chart after a recorded day, its choices and its table; the palette in `color-contrast.spec.ts` for both themes; the phone projects |
| G | — | four-row matrix, P1–P4 | complete gates on both rows, package smoke |

The light and dark contrast of the buffer accent is checked by `color-contrast.spec.ts`.
`npm test`, `npm run lint`, `l10n:check-keys`, `backlog:check`, `docs:encoding`, `agents:check`
and the backend suites stay green at every review commit.

## 5. File Manifest

Expected; the interim reviews record the exact set.

```
new:      docs/adr/ADR-023-due-day-as-the-target.md
new:      docs/adr/ADR-024-derived-cleanliness.md
new:      lib/Service/CleanlinessService.php, lib/Service/RoomCleanliness.php
removed:  src/components/Settings/DangerZoneSettings.vue and its spec (WP-B, D-092-21)
new:      lib/Service/RegularityService.php, lib/Controller/RegularityController.php (WP-D)
new:      src/components/Insights/TaskRegularity.vue, RegularityRow.vue,
          src/store/regularity.js, src/utils/regularity.js (WP-D)
new:      docs/concepts/household-statistics.md (WP-D)
new:      tests/unit/Service/TaskTemplateCatalogTest.php (WP-C); RegularityServiceTest.php,
          tests/unit/Controller/RegularityControllerTest.php,
          tests/integration/Service/RegularityTest.php, TaskRegularity.spec.js,
          tests/unit/store/regularity.spec.js (WP-D)
modified: lib/Templates/RoomTypes.json, src/store/setup.js, scripts/check-l10n-keys.js,
          src/composables/useStoreReset.js, tests/e2e/release-task-templates.spec.ts,
          insights-flow.spec.ts, required-scenarios.json, tests/unit/RouteMatrixTest.php,
          tests/integration/Setup/HouseSetupIntegrationTest.php, TemplateServiceTest.php,
          TaskTemplateFill.spec.js, InsightsView.spec.js, setup.spec.js,
          useStoreReset.spec.js, localizationGate.spec.js; docs/engineering/architecture.md,
          testing.md, docs/README.md, docs/api/README.md, docs/user-guide.md,
          docs/concepts/house-setup-and-templates.md, ui-use-cases.md,
          docs/standards/guidelines/e2e-testid-conventions.md (WP-C, WP-D)
new:      tests/unit/Service/CleanlinessServiceTest.php and the integration and spec files above
modified: scripts/test-runtime.js, .github/workflows/runtime-check.yml, docker/test-runtime.json,
          tests/unit/scripts/testRuntime.spec.js
modified: package.json, package-lock.json
modified: src/utils/windowLabels.js, src/utils/taskDisplay.js
modified: src/components/Tasks/TaskRow.vue, CalendarAgenda.vue, CalendarDayCell.vue,
          TaskWindowNote.vue, TaskGroupList.vue, TaskTemplateFill.vue
modified: src/components/Insights/HouseStatsCards.vue, src/views/InsightsView.vue,
          src/views/Settings.vue, src/components/Settings/SettingsCategory.vue,
          src/views/TaskManager.vue, src/utils/taskGrouping.js, src/store/rooms.js
modified: lib/Service/SuggestionPlanner.php, RoomService.php, FloorService.php,
          HouseService.php, TemplateService.php, CommandService.php,
          AccountErasureService.php
modified: lib/Service/CompletionReadModel.php, lib/Service/TestDataService.php
modified: lib/Controller/HouseController.php, RoomTaskController.php, RoomController.php,
          FloorController.php, appinfo/routes.php
modified: lib/Service/WindowService.php, RoomReplayService.php, CycleRule.php (WP-B)
modified: lib/Db/Room.php, lib/Db/House.php, lib/Db/RoomMapper.php,
          lib/Db/RoomTaskMapper.php (the room filter of the house read),
          lib/Db/RoomEventMapper.php, lib/Db/RoomEvent.php (comment),
          lib/Db/CompletedTaskMapper.php, lib/Db/CycleMapper.php
modified: src/store/house.js, src/store/roomTasks.js, src/store/taskCycle.js,
          src/styles/settings.css; the tests named in §4 that use the reset
modified: lib/Templates/TaskTemplates.json, l10n/de.json, l10n/en.json,
          l10n/templates/chorestrike.pot
modified: docs/concepts/simplified-core.md, gamification-and-rewards.md,
          house-setup-and-templates.md; docs/api/README.md; docs/user-guide.md;
          docs/engineering/testing.md, deployment.md; CHANGELOG.md;
          docs/adr/ADR-014, ADR-021, ADR-022 (notes only), docs/adr/README.md;
          docs/concepts/energy-and-balancing.md, ui-use-cases.md
new:      lib/Db/JsonColumnRewriter.php, src/utils/l10n.js, src/utils/toast.js and their
          tests; tests/integration/Controller/MemberUserIdRouteTest.php,
          tests/unit/Service/CycleCorrectionsTest.php, KeyedTestCrypto.php (WP-E)
modified: lib/Service/CycleService.php, CycleProjection.php, CycleMisses.php,
          CycleAdvanceService.php, CleanlinessService.php, RoomCleanliness.php,
          ArcadeAccessService.php, CoinMultiplierService.php; lib/Db/CommandReceipt.php,
          CommandReceiptMapper.php; eslint.config.js and one import line in every file
          of src/ that translates or shows a toast (WP-E)
```

WP-S (expected; its interim review records the exact set):

```
new:      lib/Migration/Version1039Date<day>.php (schema), Version1040Date<day>.php (data)
new:      lib/Db/RoomDay.php, RoomDayMapper.php; the history service, its controller and
          store; the Insights chart component; the appearance catalog (server and client)
          and the picker component; the measurement script under scripts/
new:      docs/adr/ADR-025 (cleanliness history); the step tests, the history and
          appearance tests, the browser scenarios
modified: lib/BackgroundJob/TimelineJob.php, lib/Service/TestDataService.php,
          CommandService.php, AccountErasureService.php, lib/Db/CommandReceiptMapper.php,
          CycleMapper.php (if split), Floor.php, Room.php, their mappers, services and
          controllers, HouseSetupService.php, appinfo/routes.php
modified: src/views/InsightsView.vue, the structure settings, the task list headings,
          src/styles/tokens.css, l10n/
modified: scripts/test-runtime-preservation.ps1, tests/recovery/upgrade-fixture.php,
          tests/integration/IntegrationTestCase.php,
          tests/integration/Db/SupportedDatabaseSchemaTest.php, RouteMatrixTest.php
modified: docs/adr/ADR-024 (note), docs/concepts/household-statistics.md,
          house-setup-and-templates.md, docs/api/README.md, docs/user-guide.md,
          docs/engineering/architecture.md, testing.md, deployment.md
```

`tests/migrations/applied-migrations.json` gets the two steps with the deployment record in
WP-G, not before.

## 6. Implementation Order

1. Standard A; questions Q-092-01..07 answered; plan to `active/` (done 2026-12-08).
2. WP-0, then WP-R (the check, the token, the dependency slice; the rows move in step 8,
   D-092-11); interim review.
3. WP-A with the operator's GUI review; interim review.
4. WP-B with the operator's GUI review; interim review.
5. WP-E; interim review.
6. WP-C after the operator picked the content; WP-D; interim review.
7. WP-S by amendment and its own Standard A (2026-12-17). Then S0; S1 with the P4 source
   moved; S2; S3; the mockups of S4 and the operator's pick; S4; the operator's GUI review
   of S3 and S4; interim Full review.
8. Runtime promotion with the operator's read-only report; both rows requalified (D-092-11).
9. Final Full review; WP-G on the operator's approvals.

## 7. Risks & Mitigations

| Risk | Likelihood | Mitigation |
|------|-----------|------------|
| AIO images cannot be resolved to exact versions without pulling | Medium | Resolution path 2: compare at the precision the release pins, exact versions from the operator's read-only report; anything else fails closed; no deployment to an unnamed runtime |
| The derived cleanliness adds a query per task on hot reads | Medium | Reuse the inputs the window reads load; query-budget tests on the list, room and Insights reads |
| A route keeps returning the stored value, and `reconcileRoom()` writes it over the derived one after a completion | Medium | One room serialization; a contract test over every route that returns a room; a browser check that a completion updates its room |
| Placement up to the due day overloads single days | Medium | Buffer days stay available when nothing fits before; overload is shown, never refused (ADR-022) |
| Households read the new, lower cleanliness as a regression | Medium | Help text and the changelog explain the curve and the 75 % target; tell the household with the release |
| Removing the reset breaks a documented contract | Low | ADR-024 and the API reference record the removal; the journal and its replay stay |
| Catalog content grows without an owner's choice | Low | The operator picks from a proposal before code |
| The first schema steps of this plan damage or lose facts of the installed household | Low, high impact | Step tests on populated rows of the installed build on every provider; fresh/upgrade parity; P4 from `0.8.0-alpha.5` with the extended fixture; the expected data change written into `deployment.md` before the deployment; a current backup and the operator's confirmation as for every update |
| A step is found wrong after another volume applied it | Medium | Steps are immutable only from their deployment; on the branch an edited step is re-run on kept volumes and P4 is repeated |
| A past day changes afterwards | Low | Only today's rows are ever written; tested with a pass after midnight and a later correction of yesterday's work |
| The pass gets heavier by a live read every five minutes | Low | One household; the statement count of a pass is pinned; a write only after an event |
| The job does not run for a day | Low | The day stays a gap the chart shows; no interpolation; documented in the user guide |
| A palette colour fails contrast in one theme | Medium | Keys with a value per theme; the palette validator and `color-contrast.spec.ts` on both surfaces before the GUI review |
| The appearance part grows in the mockup round | Medium | The pick is recorded as decisions before code; a background per floor and anything beyond the picked placements needs a new decision |
| Forgetting the old receipt hashes breaks a retry in flight | Low | The update runs in maintenance mode; a retry of a command from before it conflicts instead of repeating, as documented |
| A dependency bump changes bundled behaviour | Low | In range only; full browser gates in WP-G; majors stay in TECH-DEPS-001 |

## 8. Acceptance Criteria

- [ ] *Today*, the task list, the calendar and the form name the due day; the buffer reads as a
      buffer; red stays for an ended window (FEAT-UX-072).
- [ ] The suggestion follows Q-092-02 as answered.
- [ ] Task, room, floor and house cleanliness follow ADR-024; every room payload carries the
      derived value and the stored one is no longer shown; Q-092-03..07 implemented as answered
      (FEAT-UX-071).
- [x] The operator accepted WP-A and WP-B in their GUI reviews. (WP-A 2026-12-09, WP-B
      2026-12-10.)
- [ ] The runtime check reads AIO's floating pins and reports `current` against live metadata
      in CI; the inventory names the AIO release in production and the latest upstream stable at
      the promotion (D-092-11); the advisories of WP-R are resolved in range.
- [ ] Catalog content as picked by the operator; the level switch works in the picker
      (FEAT-UX-043).
- [ ] Insights shows the first evaluations; the definitions are written down (FEAT-UX-058,
      first part).
- [ ] BUG-I18N-002, BUG-API-002, BUG-UX-018, BUG-SEC-004, CR-SVC-69 and BUG-SEC-005 meet their
      criteria.
- [ ] WP-S: two new ordered steps; no applied step edited; step tests, fresh/upgrade parity
      and P4 from `0.8.0-alpha.5` green on all supported providers; the expected data change
      of the update is in `deployment.md`.
- [ ] Every unkeyed receipt hash is forgotten at the update and the comparison with it is
      gone (RF-092-02); the two index decisions are recorded with their numbers (RF-092-03,
      RF-092-04).
- [ ] The timeline pass keeps each room's cleanliness of the day and never changes a past
      day; Insights shows the chart for house, floor or room over 4 or 12 weeks with a table
      view (FEAT-UX-058, complete).
- [ ] Floors and rooms have an icon and a colour with defaults and a manual choice as picked
      by the operator from mockups; the palette passes contrast in both themes
      (FEAT-UX-055).
- [ ] The operator accepted the chart and the appearance in the GUI review of WP-S.
- [ ] Build gate green (`npm test` + lint + backend tests)
- [ ] Required tests ran without new or unapproved skips
- [ ] All implementation decisions and review questions resolved and recorded
- [ ] All plan-owned review findings (§9) resolved or user-rescoped to `backlog.md`
- [ ] Owning backlog items updated or archived according to their actual completion state
- [ ] Durable concepts/decisions integrated into the permanent docs (`docs/concepts/`, `docs/adr/`, `docs/engineering/`, `docs/api/`, `docs/standards/`) — plans are temporary
- [ ] Final Standard B or Full review is `PASS` or `PASS-WITH-FIXES`
- [ ] `docs/backlog/ACTIVE_TASKS.md` updated

## 9. Review Findings (plan-owned)

Findings **within this plan's scope** from implementation rounds or reviews
(scope-first routing per `project-rules.md` §4). Resolve before `done/`;
rescoping to `backlog.md` needs explicit user approval. Out-of-scope findings
go directly to `backlog.md` (or fold into an existing item) instead.

- [x] **RF-092-01 (WP-B, interim review of WP-A, nit):** `CleanlinessService::fixedPoints()`
      repeats how `WindowService::fixedCycles()` finds the start of the fixed-rule walk, and
      `WindowService::anchorKey()` is public only for it. Give `WindowService` one helper for
      "the first rule day that is not done yet" when WP-B wires the derivation, and make
      `anchorKey()` private again if nothing else needs it.
      **Resolved 2026-12-09 (D-092-26):** `WindowService::firstOpenFixedDay()` serves both;
      `anchorKey()` stays public, because the curve still needs the anchor itself.
- [ ] **RF-092-02 (WP-S, interim review of WP-E, major; BUG-SEC-004):** WP-E forgets the
      unkeyed receipt hashes of a house at an account erasure. An account erased before
      `0.8.0-alpha.6` keeps its hashes until another account of the same house is erased,
      which may never happen. Operator, 2026-12-10 (Q-092-11): a data step of WP-S replaces
      every unkeyed hash by the marker at the update, with a populated-upgrade test, and
      `CommandService` then no longer compares with the unkeyed hash; the API reference and
      `architecture.md` follow.
- [ ] **RF-092-03 (WP-S, interim review of WP-E, minor):** `CycleMapper::findReopenedUnclosed()`
      runs once per batch of every timeline pass and is served by the index on
      `completed_tasks.room_task_id` alone. The WP-S amendment decides on an index on
      `(room_task_id, undone_at)`, or records with a measured budget why none is needed.
      Amendment of 2026-12-17: decided by the measurement of D-092-58, in S2.
- [ ] **RF-092-04 (WP-S, interim review of WP-C and WP-D, minor):**
      `CycleMapper::findClosedSince()` (the statistics read) is bounded by the work day of a
      completion and by the day a miss was recorded; no index serves either, so the statement
      walks the closed cycles of the house on every open of Insights. The WP-S amendment
      decides on an index (for example `cycles(house_id, created_at)` and the work day of
      the completions) or a stored closed-on day, or records with a measured budget why none
      is needed. Amendment of 2026-12-17: decided by the measurement of D-092-58, in S2; a
      stored closed-on day is not pursued, because it would repeat a fact the rows hold.

## Review Outcome

**Standard A, 2026-12-08: `PASS-WITH-FIXES`.** The plan moves `new/ → active/`.

- **Scope:** this plan with its backlog items (FEAT-UX-072 and TECH-RUNTIME-004 new;
  FEAT-UX-043, -055, -058, -071, BUG-I18N-002, BUG-API-002, BUG-UX-018, BUG-SEC-004, CR-SVC-69,
  TECH-DEPS-001, RELEASE-002), `ACTIVE_TASKS.md` and the plans index. Base HEAD `175494e4` on
  `feat/alpha6-round` in its pinned worktree, equal to the local `master`; the draft and three
  tracking files uncommitted (fingerprint `00bf9cf3`). Checked against the code: the suggestion
  planner, the window service's cycle block, the labels of *Today* and the task list, the room
  serialization and `reconcileRoom()`, the house statistics and reset, the closed-cycle entity,
  `scripts/test-runtime.js` and the `runtime-check` workflow. Record:
  [CODE_REVIEW_2026-12-08](../../backlog/archive/CODE_REVIEW_2026-12-08.md#standard-a---cs-plan-092-due-day-and-derived-cleanliness).
- **Fixed in the plan (12):** one room serialization for the derived value, because completion
  and undo replace the cached room as-is; a feasible, fail-closed resolution of AIO's floating
  tags; the due-day bound ranked above preferred days; the reset's tests and retained `reset`
  journal events; one clean threshold; the history's `cleanlinessChange`; visibility and the due
  day in the statistics; grouping and filter specs; review tiers; two acceptance criteria; the
  manifest; the two product choices asked as Q-092-06 and Q-092-07.
- **Decisions:** Q-092-01 to Q-092-07, each the recommended option (operator, 2026-12-08);
  P-092-01 to P-092-07 accepted.
- **Gates:** docs only: `backlog:check` with its link check, `docs:encoding`, `agents:check`,
  `docsDrift.spec.js` and `repo-metadata.spec.js`, `git diff --check`, LF endings.
- **Not yet:** any implementation, the schema part (WP-S, by amendment), merge or push.

**Standard B (interim, WP-0 and WP-R), 2026-12-08: `PASS-WITH-FIXES`.** The plan stays in
`active/`.

- **Scope:** the uncommitted WP-0 and WP-R package on `feat/alpha6-round` over base HEAD
  `33c8ba2b` (index empty; fingerprint `59924a36` at capture): ADR-023 and ADR-024, the notes of
  ADR-014, ADR-021 and ADR-022 and the ADR index, three concepts, the API reference,
  `testing.md` and `deployment.md`, `scripts/test-runtime.js` with its spec, the
  `runtime-check` workflow, `package.json` and `package-lock.json`, this plan and the tracking
  files. D-092-05 to D-092-10 checked against the code and accepted. Record:
  [CODE_REVIEW_2026-12-08](../../backlog/archive/CODE_REVIEW_2026-12-08.md#standard-b-interim---cs-plan-092-wp-0-and-wp-r).
- **Fixed (7):** the curve's *X2* for a bounded rule's last cycle (Q-092-08); the threshold
  against the rounded value (Q-092-09); `rewards.cleanlinessChange` placed in the completion
  and undo aggregates, not a history read, and recorded in the API reference; *c* as the
  completion's work date; upcoming cycles labelled like open ones; a room without a value
  counted as neither clean nor dirty.
- **Decisions:** Q-092-08 and Q-092-09, each the recommended option (operator, 2026-12-08);
  D-092-05 to D-092-10 accepted; D-092-11 (operator) recorded.
- **Gates:** Jest 2685 in 186 suites, ESLint, Stylelint, `npm ci`, the production build;
  PHPUnit unit 1900 and integration 734 on the canonical stack (`canonical-runtime-match`);
  `test:runtime:validate`; `test:runtime:check` against live metadata exits 2 with
  `aio-bundle`, `aio-redis` and `moved-php-image`, as expected until the promotion
  (D-092-11); `npm audit` 24 moderate and 6 low; `backlog:check`, `docs:encoding`,
  `agents:check`, `docsDrift.spec.js`, `repo-metadata.spec.js`, `git diff --check`, links,
  anchors and LF endings.
- **Not run:** the browser gate. By §4 it runs on the promoted rows (D-092-11); the bundled
  updates (`vue` 3.5.46, `dompurify` 3.5.1, `@fluentui/svg-icons` 1.1.347) meet it there and
  in the GUI reviews of WP-A and WP-B.
- **Next:** WP-A; no merge or push.

**Full (interim, WP-A), 2026-12-09: `PASS-WITH-FIXES`.** The plan stays in `active/`.

- **Scope:** the uncommitted WP-A package on `feat/alpha6-round` over base HEAD `3924416d`
  (index empty; 47 modified and 2 untracked files; fingerprints `73339933` code and tests,
  `00258148` documents), after the operator's GUI review of the same day; the unwired start
  of WP-B (`CleanlinessService`) was read with it. Four reviewers: correctness, architecture,
  security and data flow, performance and code quality. Record:
  [CODE_REVIEW_2026-12-09](../../backlog/archive/CODE_REVIEW_2026-12-09.md#full-interim---cs-plan-092-wp-a).
- **Fixed (14 of 15 findings, one major):** the due class of the task list read its own copy
  of the due-state rule and could disagree with the label; the order of *Today* is made by the
  client, where the sections are built, and a child's limit follows it (D-092-18); the
  calendar's marks read the same rule; the contrast spec removes its probes whatever its
  outcome; a fixed task that was never done (D-092-19, ADR-024); `architecture.md`,
  `testing.md`, the API reference, two concept passages and this plan; a test that could not
  fail; German wording; smaller repeated work per row and per candidate.
- **Open:** RF-092-01 (WP-B). **Backlog:** TECH-TEST-017 (the date budget depends on the
  weekday, older than WP-A); one transient connection closure folded into TECH-TRANSPORT-001.
  Security: no finding.
- **Decisions:** D-092-12 to D-092-16 and D-092-18 accepted by the operator in the GUI review;
  D-092-19 taken here for WP-B, open to its GUI review. No open question.
- **Gates:** Jest 2699 in 186 suites, ESLint, Stylelint, the build, `l10n:check-keys`; PHPUnit
  unit 1920 and integration 735; `composer cs:check`; `backlog:check`, `docs:encoding`,
  `agents:check`, `git diff --check`; the browser gate with 363 tests in five projects and no
  skip on its second run, the first having lost one request before the web server
  (TECH-TRANSPORT-001).
- **Next:** WP-B (wiring, the operator's GUI review, its interim review); no merge or push.

**Full (interim, WP-B), 2026-12-10: `PASS-WITH-FIXES`.** The plan stays in `active/`.

- **Scope:** the uncommitted WP-B package on `feat/alpha6-round` over base HEAD `0c773bc5`
  (two staged deletions; 90 changed paths, three of them untracked; fingerprints `f4c6cc23`
  code and tests, `570611a6` documents), after the operator's GUI review of the same day.
  Four reviewers: correctness, architecture, security and data flow, performance and code
  quality. Record:
  [CODE_REVIEW_2026-12-10](../../backlog/archive/CODE_REVIEW_2026-12-10.md#full-interim---cs-plan-092-wp-b).
- **Fixed (14 of 19 findings, none major):** the room and floor headings stayed behind after a
  task was created, saved, deleted, put to sleep or woken (D-092-28); the rooms of a house had
  no order (D-092-32); the statistics read the house and the floors for nothing; a public
  method only tests called; five unpinned branches of the curve; percent signs outside the
  translation (D-092-30); the single-room read scoped to the house (D-092-31); a browser
  assertion that a reload would have satisfied anyway; stale comments, documents and
  leftovers of the reset and the *Danger Zone*.
- **Not changed (2):** the room commands shape their answer in the controller (D-092-29);
  `fixedPoints()` keeps its own comparison of anchor and completion, whose boundary a test
  now pins.
- **Routed:** *last cleaned* reflects tasks not every member may see: WP-E of this plan,
  BUG-SEC-005 (operator, D-092-31). **Backlog:** three unused constructor dependencies of
  `HouseService` (CR-SVC-67), the wall clock of `DerivedCleanlinessTest` (TECH-TEST-017), the
  unchunked `TaskMapper::findByIds()` (CR-SVC-71); all three are older than WP-B.
- **Decisions:** the operator's GUI review: D-092-27 (replacing D-092-06), D-092-19 and
  D-092-21 to D-092-23 confirmed. The operator's two answers in the review: D-092-31. Taken
  here: D-092-28 to D-092-30 and D-092-32. No open question.
- **Gates:** Jest 2696 in 185 suites, ESLint, Stylelint, the build, `l10n:check-keys`; PHPUnit
  unit 1919 and integration 737; `php-cs-fixer`; `backlog:check`, `docs:encoding`,
  `agents:check`, `git diff --check`; the browser gate with 362 tests in five projects and no
  skip, on the GUI-review state and again on the reviewed and fixed state.
- **Next:** WP-E (with BUG-SEC-005); no merge or push.

**Full (interim, WP-E), 2026-12-10: `PASS-WITH-FIXES`.** The plan stays in `active/`.

- **Scope:** the uncommitted WP-E package on `feat/alpha6-round` over base HEAD `473220bd`
  (nothing staged; fingerprint `91fb2be4` at capture; 177 changed paths after the fixes, nine
  of them untracked): the six defects BUG-I18N-002, BUG-API-002, BUG-UX-018, BUG-SEC-004,
  CR-SVC-69 and BUG-SEC-005. Four reviewers: correctness, architecture, security and data
  flow, performance and code quality. Record:
  [CODE_REVIEW_2026-12-10](../../backlog/archive/CODE_REVIEW_2026-12-10.md#full-interim---cs-plan-092-wp-e).
- **Fixed (22 of 29 findings, one of them major):** a reopened cycle took its postponement
  back only while its unmoved window was open, and was otherwise missed by the next pass
  (major; D-092-39); the same restore after two undos in a row; presses read from an edited
  interval; the latest of several undone completions of one cycle; the statistics loading
  ended room tasks for nothing; the lint rule's gaps; a route test that never matched; a
  filter the erasure test did not prove; the miss of an undo and the inverse of a window
  moved to their owners; stale figures, sentences and docblocks.
- **Decided by the operator (3):** the unkeyed receipt hashes of accounts erased before the
  release go at the update, by a data step of WP-S (major; RF-092-02); a padded member ID is
  refused by the three routes and never stored; the first pass after the update records the
  cycles left behind before it (D-092-40).
- **Not changed (3):** `findReopenedUnclosed()` stays with the mapper of the cycles; the
  scan of a house's receipts at an erasure is accepted until RF-092-02 replaces it; the
  readings keep their array shape. **Backlog:** `CommandService::runCommand()` joins CR-SVC-70.
  **Plan-owned:** RF-092-02 and RF-092-03, both for WP-S.
- **Decisions:** Q-092-10 to Q-092-12, the route pattern and D-092-40 by the operator, each
  the recommended option; D-092-33 to D-092-39 as amended in the review. No open question.
- **Gates:** Jest 2711 in 187 suites, ESLint, Stylelint, the build, `l10n:check-keys`; PHPUnit
  unit 1931 and integration 758 on the canonical stack and on the MariaDB, PostgreSQL and
  SQLite rows of the matrix; `php-cs-fixer`; `backlog:check`, `docs:encoding`,
  `agents:check`, `git diff --check`; the browser gate on the reviewed and fixed state.
- **Next:** WP-C, once the operator picked the catalog content, and WP-D; no merge or push.

**Full (interim, WP-C and WP-D), 2026-12-17: `PASS-WITH-FIXES`.** The plan stays in `active/`.

- **Scope:** the uncommitted WP-C and WP-D package on `feat/alpha6-round` over base HEAD
  `c8be124b` (nothing staged; fingerprint `396486f4` after the fixes; 50 changed
  paths, fourteen of them untracked): the catalog with its topics and the level switch
  (FEAT-UX-043) and the first statistics (FEAT-UX-058). Four reviewers: correctness,
  architecture, security and data flow, performance and code quality. Record:
  [CODE_REVIEW_2026-12-17](../../backlog/archive/CODE_REVIEW_2026-12-17.md#full-interim---cs-plan-092-wp-c-and-wp-d).
- **Fixed (35 of 41 findings, one of them major):** a miss counted on the last day of its
  window, so a monthly task's misses never reached the four-week view; the day of a
  completion came from its instant instead of its stored work day; the period was not refused
  at the controller; the section started on another period than the answer it showed;
  identifiers said `theme` where every text says topic; the catalog file was decoded twice;
  German copy, among it a wrong word that is copied into saved tasks; tests that depended on
  the clock, lacked the first day of the period and the owner-only, assigned and child
  views; route ledgers, backlog lines and the manifest. Before the review, the first browser
  run found that a comment before a component's root dropped the caller's `data-testid` in
  the built app.
- **Decided by the operator (4):** a miss counts on the day it was recorded (D-092-48); every
  member sees the statistics of the tasks they see, also of a task with one assignee
  (D-092-49); the period is refused at the controller (D-092-50); the picker starts in
  Putzteufel with the browser's memory and no stored level (D-092-43).
- **Not changed (3):** the four fills stand in two components; the visibility read covers
  every room task of the house; the section's read starts after the two of the page. **No
  defect (1):** a test reported red was read while the figures were being changed.
  **Plan-owned:** RF-092-04 for WP-S, the index of the statistics read.
- **Decisions:** D-092-41 to D-092-50; D-092-45 to D-092-47 as amended in the review. No open
  question; the operator's look at the picker and the statistics section is open, with the
  two household templates that also show under their topic (D-092-42).
- **Gates:** Jest 2737 in 189 suites, ESLint, Stylelint, the build, `l10n:check-keys`; PHPUnit
  unit 1965 and integration 769 on the canonical stack and on the MariaDB, PostgreSQL and
  SQLite rows of the matrix; `php-cs-fixer`; `backlog:check`, `docs:encoding`,
  `agents:check`, `git diff --check`; the browser gate on the reviewed and fixed state.
- **Next:** the operator's look at the interface; then the WP-S amendment with its own
  Standard A; no merge or push.

**Standard A of the WP-S amendment, 2026-12-17: `PASS-WITH-FIXES`.** The plan stays in
`active/`.

- **Scope:** the amendment of this plan for its schema part (the status and scope lines,
  D-092-51 to D-092-58, section WP-S with S0 to S4, the tests row S, the manifest, the order,
  eight risks, five acceptance criteria) with FEAT-UX-055 and FEAT-UX-058 in the backlog and
  `ACTIVE_TASKS.md`. Base HEAD `00061a98` on `feat/alpha6-round`, nothing staged
  (fingerprint `386d9e7a` of the amendment before this record). Checked against the code:
  the migration steps and their tests, the applied-migrations inventory, the parity test,
  the recovery fixture and the P4 runner; the command receipts and the erasure; the timeline
  job; `CleanlinessService`, `RoomCleanliness` and the read of the histories; the floor and
  room entities, controllers and routes; the icon registry. Record:
  [CODE_REVIEW_2026-12-17](../../backlog/archive/CODE_REVIEW_2026-12-17.md#standard-a---cs-plan-092-wp-s-amendment).
- **Fixed in the plan (11, one of them major):** the draft computed a day afterwards as of
  its end from histories bounded to that day, but the stored state of a task moves with
  every completion, so a late pass would have mixed two days; the pass now keeps today's
  rows in line with the live reading and a past day is never written (D-092-54). The source
  of P4 was still `0.8.0-alpha.4`, with which P4 cannot pass. The catalog holds the icons the
  setup stores, and creation and setup are validated like the update. The server computes
  the house and floor lines, and a deleted room stays in the house's past. The inventories
  that name every table, the cost of a pass, today's point, the first days, the retention,
  the picker's accessibility; the mockups are not named in tracked docs; one sentence about
  the API reference was not verified and went.
- **Checked without a finding:** no overlap with CS-PLAN-080; each step can be validated on
  its own; the operator's steps are named (the pick from the mockups, the GUI review, the
  release approvals); no applied step is edited and no fact is reset beyond Q-092-11.
- **Decisions:** D-092-51 by the operator; D-092-52 to D-092-58. No open question: what the
  appearance part looks like is the operator's pick from mockups before its code
  (D-092-57). One default to confirm there: whoever may rename a floor or room may choose
  its icon and colour, today every member.
- **Gates:** docs only: `npm test` (with `docsDrift`, `repo-metadata` and the
  applied-migrations check), `backlog:check` with its link check, `docs:encoding`,
  `agents:check`, `git diff --check`, LF endings.
- **Next:** S0 and S1; no merge or push.
