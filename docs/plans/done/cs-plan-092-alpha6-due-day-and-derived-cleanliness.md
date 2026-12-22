# CS-PLAN-092: 0.8.0-alpha.6 — Due Day as the Target, Derived Cleanliness and Everyday Polish

> **Status:** Done — closing Standard B `PASS-WITH-FIXES` 2026-12-22; `0.8.0-alpha.6`
> (`605e398e`) deployed 2026-12-19 and `0.8.0-alpha.7` (`3a279418`) 2026-12-20, records
> [imported](#review-outcome). History: Standard A `PASS-WITH-FIXES` 2026-12-08 on `feat/alpha6-round`,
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
> RF-092-04); the operator accepted the picker and the statistics section as shown in the GUI
> review of 2026-12-18. WP-S planned by amendment 2026-12-17 (the operator takes the chart
> and FEAT-UX-055 complete into this release, D-092-51) and reviewed the same day (Standard A
> of the amendment `PASS-WITH-FIXES`). S1 to S3 of WP-S implemented 2026-12-17 (the two
> steps, the index decisions, the cleanliness history with its chart; D-092-59 to D-092-66).
> The operator picked the appearance from the mockups 2026-12-17 (D-092-67, D-092-68) and S4
> (icons and colours) is implemented 2026-12-18 (D-092-69 to D-092-73); the operator accepted
> S3 and S4 as shown in the GUI review of 2026-12-18; WP-S reviewed 2026-12-18 (interim Full
> review `PASS-WITH-FIXES`, D-092-83 to D-092-85; RF-092-05 goes to WP-H). WP-0 to WP-E
> are the part of `0.8.0-alpha.6` without a schema step. The schema part joined by the
> amendment of 2026-12-17 (WP-S, D-092-02, D-092-51 to D-092-58): the daily cleanliness
> history with its chart, icons and colours for floors and rooms, the data step for old
> receipt hashes and the two index decisions. WP-H planned by amendment
> 2026-12-18 (the operator packs as much as possible into this release, D-092-74 to
> D-092-77; Q-092-13 and Q-092-14 answered, each the recommended option) and reviewed the
> same day (Standard A of the amendment `PASS-WITH-FIXES`): leaving the household, several
> tasks put to sleep at once, the printable week, the ranking over 4 and 12 weeks, eight
> small backlog items and the next dependency slice, none of them with a schema step. WP-H
> in progress since 2026-12-18: H0 written (ADR-015 amendment, `simplified-core.md`, the API
> reference, `ui-use-cases.md`); H1 to H3 implemented 2026-12-18 (D-092-86), H4 to H7 the
> same day (D-092-87 to D-092-89); the operator accepted H4 to H7 in the GUI review of
> 2026-12-18; WP-H reviewed 2026-12-18 (interim Full review `PASS-WITH-FIXES`, D-092-90 to
> D-092-92 by the operator). The runtime is promoted to AIO 15.3.2 with Nextcloud 35.0.4
> (2026-12-19, D-092-93, D-092-94), both rows requalified. Final Full review
> `PASS-WITH-FIXES` 2026-12-19 (D-092-95 and D-092-96 by the operator; the first adds a
> third schema step). WP-G in progress since 2026-12-19: the candidate `605e398e` is prepared
> (D-092-97 to D-092-99), passed its qualification, was exported (D-092-100, D-092-101 by the
> operator) and deployed the same day; the preliminary record is imported 2026-12-20. The report
> found RF-092-08 (no background job was ever registered); its fix ships on its own as
> `0.8.0-alpha.7` (operator, D-092-102), whose candidate `3a279418` was prepared (D-092-103 to
> D-092-105), qualified, exported (operator, D-092-106) and deployed 2026-12-20; the final record
> is imported and RF-092-08 closed 2026-12-22. The closing review of the same day decided
> D-092-107 and D-092-108; the merge and the push are separate steps.
> **Effort:** L — about 25–32 engineering days for WP-0 to WP-E and the release, plus about
> 10–14 for WP-S and about 8–12 for WP-H, plus the operator's GUI reviews and the release
> steps, each with its own approval
> **Priority:** P2
> **Depends on:** `0.8.0-alpha.5` on the retained baseline in production (deployed 2026-11-24);
> the production AIO on v15.2.0 since 2026-12-07 (operator, 2026-12-08)
> **Related backlog items:** WP-R TECH-RUNTIME-004 (new), TECH-DEPS-001 (in-range slice) ·
> WP-A FEAT-UX-072 (new) · WP-B FEAT-UX-071 · WP-C FEAT-UX-043 (catalog part) · WP-D FEAT-UX-058
> (first evaluations) · WP-E BUG-I18N-002, BUG-API-002, BUG-UX-018, BUG-SEC-004, CR-SVC-69,
> BUG-SEC-005 (new, D-092-31) ·
> WP-G RELEASE-002 (`0.8.0-alpha.6` slice) · WP-S FEAT-UX-055, FEAT-UX-058 (the chart), and
> the rest of BUG-SEC-004 (RF-092-02) · WP-H FEAT-UX-015, FEAT-UX-027, FEAT-UX-029,
> FEAT-UX-060, BUG-UX-016, BUG-UX-019, CR-SVC-66, CR-SVC-67, CR-SVC-70, CR-SVC-71,
> TECH-TEST-016, TECH-TEST-017, TECH-DEPS-001 (the next in-range slice) · **not in scope:**
> the majors of TECH-DEPS-001, CR-SVC-65 and CR-SVC-68, FEAT-UX-061 and the wider tour of
> FEAT-UX-023 (right before the beta, D-092-77), TECH-TEST-005 and CONCEPT-001 (CS-PLAN-080)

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
7. **WP-H Fold-ins (amendment of 2026-12-18):** what the backlog holds ready and what the
   operator decided in one batch, so that it passes the final review, the qualification and
   the deployment of this release instead of its own: leaving the household (FEAT-UX-015),
   several tasks put to sleep or woken at once (FEAT-UX-029), the printable week
   (FEAT-UX-027), the ranking over 4 and 12 weeks (FEAT-UX-060), eight small items and the
   next in-range dependency slice. No schema step.
8. **WP-G Release:** one candidate `0.8.0-alpha.6`, qualified on both rows, exported and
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
  final review, with the exact versions of that release (D-092-93) and the requalification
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
  patch versions in the inventory come from the published images of the stable channel at the
  promotion (D-092-93, which replaces the operator's report), and the deployment checklist asks
  for that match.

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
  `chorestrike_room_days` (`house_id`, `room_id`, `day_key`, `cleanliness`, `recorded_at`;
  unique on room and day, an index on house and day; the names are D-092-61). The value is the room's derived cleanliness of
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
  rename a floor or room may choose; no new right and no new route. (The amendment said
  "today every member" here, which was wrong: the structure is the owner's, ADR-006. See
  D-092-68.)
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

### Implementation decisions (WP-S, S1 to S3, for the GUI review and the interim review)

- **D-092-59 The index decisions (D-092-58, RF-092-03, RF-092-04):** measured on
  2026-12-17 on the three providers of the matrix with three years of history (30 tasks that
  close a cycle every day, 32850 closed cycles, every 20th missed), median of seven runs.
  *Statistics read:* as one statement without an index for its period 111.6 ms (4 weeks)
  and 82.4 ms (12 weeks) on MariaDB, 39.4 and 39.3 ms on PostgreSQL, 19.9 and 21.7 ms on
  SQLite; with the two candidate indexes alone 73.7 and 72.3 ms on MariaDB, split by outcome
  alone 76.1 and 92.2 ms; split **and** indexed 6.2 and 13.3 ms on MariaDB, 11.5 and 16.8 ms
  on PostgreSQL, 2.6 and 8.7 ms on SQLite. The read is over the threshold on MariaDB and
  only the two together take it to a range, so `CycleMapper::findClosedSince()` asks once
  per outcome and `Version1039` adds `idx_cycle_house_outcome` on
  `cycles(house_id, outcome, created_at)` and `idx_ct_work_date` on
  `completed_tasks(work_date)`. The statistics cost six statements instead of five;
  `RegularityTest` pins it. *Pass read of reopened cycles:* 23.6 ms on MariaDB, 27.3 ms on
  PostgreSQL and 10.9 ms on SQLite without an index on
  `completed_tasks(room_task_id, undone_at)`, and 3.4, 19.2 and 16.4 ms with it: under the
  threshold on every provider and slower on SQLite, so no index is added. On the schema as
  shipped a calmer run gave 6.9, 10.4 and 4.2 ms for the pass read and 3.0 to 9.7 ms for the
  statistics; `testing.md` holds the table. **Amended in the interim Full review of WP-S
  (2026-12-18):** the measurement had gathered planner statistics on SQLite too, which a
  Nextcloud install there never has. Without them SQLite starts the done statement from
  `idx_cycle_house_outcome` and walks the done cycles of the house instead of the range on
  the work day; measured again without statistics it takes 3.0 and 9.3 ms (4 and 12 weeks)
  and the pass read 8.3 ms, far under the threshold, so the read and the indexes stay. The
  measurement now leaves SQLite without statistics.
- **D-092-60 The measurement is a PHPUnit file outside the suites,**
  `tests/measure/HistoryReadsMeasure.php`, not a script under `scripts/`: it needs the
  fixtures and the cleanup of the integration tests and runs on the matrix containers by
  path. It reports times and asserts none. After the decision it measures the shipped schema
  only, the two reads of the cleanliness history included (0.1 to 1.1 ms).
- **D-092-61 Column names:** the day is `day_key`, as in `suggestion_days`, and the value
  `cleanliness`; `day` and `value` are reserved or awkward on the supported databases.
- **D-092-62 The data step writes literals:** `Version1040` names the table, the prefix
  `k1:` and the marker `k1:-` itself instead of the constants of `CommandReceipt`, because
  an applied step must keep doing what it did when the classes move on. It is one statement
  and reports the number of receipts it changed. `CommandService` no longer knows an unkeyed
  hash: a receipt whose hash it cannot match conflicts, whatever it holds.
- **D-092-63 The read sends ids, the client knows the names:** the response carries the
  floors and rooms by id, and the section takes their names and order from the structure
  the app already holds (it reads it once when no page did). A floor without rooms has no
  line. Without the structure the whole household stays the only choice.
- **D-092-64 Form of the chart (dataviz procedure):** one series, so one colour and no
  legend: the accent of the member's colour scheme. The default accent passes every check of
  the palette validator on the light and the dark surface. The accents of the five schemes
  all pass its contrast check against the surface (and are pinned at 4.5:1 by
  `colorSchemes.spec.js`); the slate scheme in both modes and the ocean scheme in light
  mode fall below its chroma floor, a check that keeps several series apart and that a
  single line does not need, so the line follows the scheme the member picked. The axis is fixed at 0 to 100 % with hairlines at 0, 50 and 100;
  the day labels thin out on a narrow chart. The line is 2 px, breaks at a day without a
  value, and a day that stands alone is a dot. Today has a marker and its value at the end
  of the line. Instead of a floating tooltip the frame is a slider over the days: the
  pointer, a finger or the arrow keys pick a day, a hairline marks it and a readout above
  the plot gives its value; the same values are a table behind a disclosure. The drawing is
  hidden from assistive technology, which gets the slider's value text and the table.
- **D-092-65 The start of the history is said in words:** while no day is stored the
  section says that the history starts today; while the period reaches further back than
  the first stored day it says from which day values are kept.
- **D-092-66 The family seed holds five weeks of history** (test tooling only): a steady
  wave per room with tasks, one day left out, none for today. The chart is then reviewable
  on the canonical stack and the browser scenario reads a gap. The P4 fixture is rewritten
  for the update from `0.8.0-alpha.5`: its source holds receipts with and without an actor,
  pauses in every state, a closed cycle, a bonus day, a coin factor and a stored suggestion;
  it expects the new table empty, the three columns empty, every receipt hash forgotten and
  everything else identical, and its postcheck runs the first pass, a completion and the
  timeline job on the upgraded household.

### The operator's pick for the appearance part (2026-12-17, D-092-57)

- **D-092-67 The pick from the mockups:** the variant with tiles. A room shows its icon on
  a small tile in a colour; the colour comes from its floor unless the room has one of its
  own, and a floor without a chosen colour gets one by its position. The catalog as shown:
  33 icons and 12 colours (red, orange, yellow, lime, green, teal, sky, blue, indigo,
  purple, pink, grey). They show in the task list by room (floor headings and rooms), in
  the structure settings, in front of the place of a task row and in the room choice of
  the filter and the form. The choice of the chart stays a plain list; no background per
  floor.
- **D-092-68 Only the owner chooses:** icon and colour are part of the structure, which the
  owner of the household keeps (create, rename, order, delete; ADR-006). The question
  first put to the operator said that every member may rename, which was wrong; asked
  again with the fact, the operator chose the rule of the name. No new right, no new
  route.

### Implementation decisions (WP-S, S4, for the GUI review and the interim review)

- **D-092-69 What a place shows without a choice** is worked out on the client and stored
  nowhere, so a household from before the update needs no data change: a floor shows the
  building and a colour by its position in the order of the floors (blue, orange, green,
  purple, teal, pink, yellow, red, indigo, lime, sky, then again; grey is a choice only);
  a room shows its stored icon and the colour its floor shows. A stored room icon the
  catalog does not hold shows the icon of the room type and stays stored. Because the
  automatic colour follows the position, it moves when the floors are reordered; a chosen
  colour stays.
- **D-092-70 The rules of the API:** `icon` and `color` are optional on `POST /floors`,
  `POST /rooms`, `PUT /floors/{id}`, `PUT /rooms/{id}` and in the floors and rooms of
  `POST /setup/apply`. `AppearanceCatalog::changes()` reads them in one place: a value
  the catalog does not hold is a `ValidationException` (400, before any write, without
  echoing the value); on an update a field left out stays and the empty text is
  *automatic*. A room always has an icon (the column is not nullable since the baseline),
  so its empty icon is refused instead of meaning automatic. The services take the read
  result and keep their owner check, their lock and their audit event; the event keeps
  its name and reports a changed icon or colour as a change.
- **D-092-71 One catalog per side, kept equal by a test:** `AppearanceCatalog` on the
  server and `src/utils/appearance.js` on the client, as the colour schemes do it. Each
  colour key has a tile and an icon value per theme as tokens (`--cs-place-<key>-bg` and
  `-fg`), built from one lightness and chroma per role and theme in OKLCH (tile 0.93 and
  icon 0.42 in the light theme, 0.33 and 0.87 in the dark one), so the twelve read as one
  family. The icon stands at 6.6:1 or more on its tile in both themes; a spec pins 4.5:1
  for the icon and for the app's text on a tile. A tile never gets a raw value: a colour
  outside the catalog shows a neutral tile. Fifteen icons of the bundled Fluent set join
  the registry; `Baby` gets its own glyph instead of the person it borrowed.
- **D-092-72 One tile, one dialog:** `PlaceTile` draws the icon on its colour in three
  sizes and is hidden from assistive technology, because the name always stands next to
  it. `PlaceEditDialog` edits the name, the icon and the colour of a floor or a room; it
  replaces the room's rename dialog and the floor's edit modal of the structure settings
  and sends only what changed. The choice is two groups of radio buttons (arrow keys
  within a group, every choice named); each colour is shown as the tile the place would
  get, and *Automatic* says what it gives. The family seed gives its rooms icons and one
  room a colour of its own, so the review shows more than the default (test tooling).
- **D-092-73 Names stay whole on a narrow screen:** the tile takes room from the name. In
  the task list by room the overdue chip and the open count form one group that goes to a
  line of its own when the name needs the width, and in the structure settings the task
  count goes under the room name. Before, the name gave way first and broke inside a word
  (seen at 390 px in the own look at the package).

Checks on the state of S1 to S4 (2026-12-18): `npm test` (197 suites, 2831 tests), lint,
stylelint and the build; the PHP unit suite (2039 tests) and the integration suite (785
tests) on the canonical stack, the integration suite on MariaDB, PostgreSQL and SQLite;
proof P4 from `0.8.0-alpha.5` on every provider and on the AIO row, with the appearance
postcheck; the browser gate with its five projects.

### Decisions of the interim Full review of WP-S (2026-12-18)

Taken in the review to keep the contract of ADR-025 and D-092-69; none changes a product
rule, so none went to the operator.

- **D-092-83 A changed time zone does not reopen a day:** the owner may move the house's
  zone at any time. Moved westwards, the house is back on a day whose rows the last pass in
  the old zone already finished, and the pass would have rewritten them. The pass now reads
  the rows from today on in its one read; while a later day has rows it writes nothing and
  skips the live read, and it starts again when the house reaches that day. ADR-025
  decision 3 says so.
- **D-092-84 `firstDay` is where the history begins:** the first day the house has a stored
  value for, also before the period, and `null` while no day before today is stored. As the
  first stored day inside the period it made the section say "the history starts today"
  after a month without a pass, and "no value was kept before" a gap at the start of the
  period although earlier days were kept (D-092-65). One indexed `MIN` read: the history
  read costs seven statements instead of six.
- **D-092-85 One order of the floors:** by their position, then by their id, in the floor
  read of the server, the rooms store (`orderedFloors`), the structure settings and the
  chart's choice, because the automatic colour of a floor follows its place in that order.
  A floor created after a deletion may share a position, and two places ordered it
  differently.

### Decisions of the WP-H amendment (2026-12-18, for its Standard A)

The operator's decisions of 2026-12-18, asked as one batch with a recommended option each;
every answer is the recommended option and binds.

- **D-092-74 Scope (operator):** as much as possible joins `0.8.0-alpha.6`, items that needed
  a product decision included, because every further release costs its own qualification,
  handoff, deployment and check on real devices, and work spread over several releases is
  rebuilt and retested. Joining: FEAT-UX-015, FEAT-UX-027, FEAT-UX-029, FEAT-UX-060, the small
  items BUG-UX-016, BUG-UX-019, CR-SVC-66, CR-SVC-67, CR-SVC-70, CR-SVC-71, TECH-TEST-016 and
  TECH-TEST-017, and the next in-range dependency slice. Staying out: CR-SVC-65 (splitting
  the central read service this close to the candidate) and CR-SVC-68, for the next release;
  the majors of TECH-DEPS-001, each its own slice.
- **D-092-75 Closed by decision (operator):** FEAT-UX-018 (approval of a child's work) and
  FEAT-UX-019 (Task Pass) are not built. The household keeps the freedom it has: anyone takes
  over, edits, postpones and records work for others, and the visible activity replaces an
  approval (simplified core, *People and rights*). Only the child role is restricted, and its
  restrictions stay as that table has them. FEAT-UX-028 (global search) is closed as covered:
  the task list has its text search, and no Nextcloud search provider is added.
- **D-092-76 Absences and holidays (operator):** a member's absence stays as it is (nothing
  suggested, a window wholly inside it neutral). The whole-household absence stays, and
  Q-092-06 is confirmed: no absence changes the cleanliness curve. Holidays are handled by
  putting tasks to sleep until a date, several at once (D-092-78); that also covers school
  holidays and seasons, which no household absence describes. **Not** chosen: a flag per task
  that rests during a household absence (a new column, and no help outside an absence), and a
  rule by category (the categories are the household's own list, and a task such as a
  homework plan fits none of them).
- **D-092-77 Languages and the tour right before the beta (operator):** FEAT-UX-061 and the
  wider guided tour of FEAT-UX-023 wait until texts and screens settle. Every further
  language multiplies the cost of each later change of a text, and a tour breaks with each
  change of a screen, so for these two an early start adds work.
- **Q-092-13 May a child leave the household on their own? → A.** No: adults and owners
  leave on their own, a child is removed by an owner as today. Rejected: (B) every role.
- **Q-092-14 Do the existing ranking consents cover the longer periods? → A.** Yes: no stored
  consent changes, and the consent text names the periods from now on. A period counts, per
  member, only weeks in which that member's consent already applied, weeks that were visible
  as the weekly ranking then. Rejected: (B) the update resets every consent.

Taken at the amendment:

- **D-092-78 Several tasks at once (FEAT-UX-029):** the task list gets a selection mode for
  adults and owners, the roles that may put a task to sleep (ADR-021 decision 7); a child
  does not see it. Its two actions are *Sleep until…* with an optional wake date and *Wake*.
  The client sends the existing command `PUT /room-tasks/{id}/sleep` once per selected task,
  one after the other, each with its own command id and expected version, and reads the rows
  and the rooms once at the end (today `setSleeping()` reads them after every command). No
  new route, no new command type: receipts, authorization and the answer of each task stay
  what they are. A task the server refuses (changed since it was shown, ended) stays selected
  and is counted in the result; the others keep their new state, because each command stands
  on its own and can be taken back. **Not** chosen: a bulk endpoint, which would be a new
  command type with one receipt for a list, for a household of under a hundred tasks.
  **Declined** from the backlog item: rescheduling overdue work in bulk. A task that is red
  cannot be postponed (ADR-021 decision 6), and a postponement is a choice per cycle with its
  limit of three, so there is nothing a bulk action could do there.
- **D-092-79 The printable week (FEAT-UX-027):** the calendar's week, as it is shown (whose
  week, the suggestion, the due days), prints through `@media print` rules and a *Print*
  button that opens the browser's print dialog. In print the Nextcloud header, the app
  navigation, the filter and every button are hidden, the colours are dark on white whatever
  the theme, a day is not split across pages where it fits, and a heading names the
  household, the week and whose week it is. No route, no read and nothing stored. The month
  grid gets no button.
- **D-092-80 Ranking over 4 and 12 weeks (FEAT-UX-060):** `GET /ranking?weeks=1|4|12`; without
  the parameter the answer is today's. A period is the current house week and the weeks
  before it. For each member a week counts only when it begins on or after the effective
  Monday of the member's current consent generation, so nothing from before a consent is
  ever counted (ADR-015 decision 2 unchanged), and a withdrawal with a new consent starts
  anew. Where a member's counted weeks begin after the period does, the entry carries that
  week and the panel says since when. The metric, the exact comparison, the ties, the
  neutral and the pending entries stay; a period that holds the open week is provisional as
  the week is today. The facts of the weeks are read in one recognition pass, the sources of
  the weekly read (`RecognitionFactsService::factsForWeek()`: stored occurrences before the
  house's `cycles_from`, cycles from it on); a test pins the statement count for 12 weeks.
  ADR-015 gets an amendment note; the consent text and the help entry name the periods
  (Q-092-14). The panel gets the period switch of the *Regularity* section.
- **D-092-81 Leaving the household (FEAT-UX-015):** `POST /users/leave` (`user#leave`) for
  the calling member. A child is refused (Q-092-13) and so is the last owner, both checked
  again on the locked house and membership rows (`HouseUserMapper::countOwnersForHouse()`);
  each refusal has a stable code and a translated message. The departure itself is the one
  of a removal: the block `removeHouseMember()` runs under the lock (unfulfilled reward
  requests cancelled and their reservations released, assignments, the preference row, the
  digest rows, pending pause requests) moves into one private method both paths call, with
  the leaving member as the actor of the reward hook. The wallet and every recorded fact
  stay, as for a removal; a new invitation attaches the wallet again. An audit entry
  `house.member.left`. Settings gets *Leave household* in the personal part, behind a
  confirmation that names what ends; afterwards the app shows the state it already has for
  an account without a membership. The route pin grows to 95.
- **D-092-82 The small items** are done as their backlog entries state, each with the test
  the entry asks for. Two are narrowed here. **Dependencies:** `semver` 7.7.4 under
  `@nextcloud/event-bus` (moderate, range parsing; reported since 2026-12-08) moves to 7.8.6
  in range. `minimatch` has no in-range fix on 2026-12-18: 9.0.9 is the last of its line and
  affected, and `webdav` 5.12.0 pins 11.0.3, which is affected as well (fixed from 11.0.8);
  it stays under the disposition of TECH-DEPS-001 and is read again at the runtime
  promotion. **BUG-UX-019** is fixed without a schema step: the stored day names what its
  read knew inside the placements it already stores. If TECH-TEST-016 finds a real schema
  difference and not a limit of the SQLite introspection, the step that repairs it is a new
  decision of the operator before any code.
- **D-092-86 What H1 to H3 found (2026-12-18):** `npm update semver` moves every 7.x copy
  to 7.8.6 and the 6.x copy of the Babel chain to 6.3.2, nothing else; afterwards
  `npm audit --omit=dev` reports 5 low and 2 moderate (`minimatch`, `webdav`), the full
  audit 6 low and 24 moderate, none higher. The schema check names no ChoreStrike table after
  P1 and P4 on MariaDB and PostgreSQL, nor after P4 on the AIO row; on SQLite it reports six
  lines that differ only in a column comment, because SQLite keeps none. That is the named
  exception of the proofs, not a step, so H1 went on without the operator. A creation
  supersedes the reads of its slice still in flight and starts them again instead of
  merging their answer (BUG-UX-016). `RewardRequestMapper::sumUnfulfilledPriceByWalletId`
  stays as the reconciliation oracle of two integration tests; three members the removals
  left without a caller went with them (CR-SVC-67).
- **D-092-87 Leaving and the selection (H4, H5, 2026-12-18):** `HouseService::leaveHouse()`
  and `removeHouseMember()` share `departUnderLock()`; the removal now also reads the
  member's row under its lock, so both paths take the wallet from the locked row. After
  leaving, the app resets its identity stores and reads the caller again, which shows the
  state without a membership. The rows take the selection of the task list by
  `provide`/`inject` (`useTaskSelection`) instead of a prop and an event through
  `TaskList` and `TaskGroupList`: only the list variant of `TaskRow` shows the box, and
  every other place that renders a row stays as it is. `taskCycle.setSleepingMany()` sends
  the commands one after another and rereads once; a refused command neither rereads nor
  stops the others.
- **D-092-88 The printable week (H6, 2026-12-18):** the print rules live in
  `src/styles/print.css` and hold only while the calendar shows a week
  (`body:has(.cs-print-week)`); every other page prints as the browser prints it. The
  heading is a paragraph hidden on screen. The browser test runs on Chromium, Firefox and
  WebKit.
- **D-092-89 The ranking's periods (H7, 2026-12-18):** `RecognitionFactsService::factsForWeeks()`
  reads the weeks of a period at once from the sources of `factsForWeek()`, which now calls
  it for one week; a period of 4 or 12 weeks costs 13 statements, the current week no more
  (`RankingPeriodTest`), while the house's cutover lies more than a year back; within a
  year of it every period asks once for the stored occurrences, and a period that reaches
  before the cutover reads their completions, members and shares too (14 and 17 statements
  in the test). The three batch reads of the facts send their ids in chunks of 500 (interim
  Full review of WP-H). The exact order moved into `RankingOrder`; the week key of the
  answer is now the house-local Monday, as the API reference has it (it was UTC's day, a
  Sunday east of UTC). One source of the periods: `EvaluationPeriods::WEEKS` on the server,
  `usePeriodSwitch.js` in the app with the switch all three sections use, and
  `definePeriodReadStore()` for the two stores that were copies (RF-092-05). The family seed
  takes `rankingEvidence=1` (consents through the real path, Mom 20 weeks back, Dad 2) for
  the browser test. `RankingConsentTest` bound the container's shared controller to its
  fixture house and left the binding behind; it builds a controller of its own now.

### Decisions of the interim Full review of WP-H (2026-12-18)

- **D-092-90 The effective Monday of a consent (operator, 2026-12-18):** a consent stored
  UTC's day of the midnight of the house-local Monday, which east of UTC is the Sunday
  before; such a consent took effect a day early and `countsFrom` named a Sunday. New
  consents store the house-local Monday, and `MemberPreference::effectiveMondayKey()` reads
  every stored day as the Monday of the week that begins the day after it, so the rows
  stored before `0.8.0-alpha.6` are read right without being rewritten and without a
  schema step. A consent takes effect at midnight of the house-local Monday, as ADR-015
  decision 2 says; `effectiveMonday` and `countsFrom` name that Monday.
- **D-092-91 The visibility of a cycle in the ranking (operator, 2026-12-18):** from the
  house's `cycles_from` on, a cycle counts while its definition is household-public, as
  since `0.8.0-alpha.5`; no value is frozen on a cycle. A task made public counts with
  the cycles of the shown period, a task made private drops them; only counts reach the
  ranking, never a task. Stored occurrences keep their frozen flag. ADR-015 and the API
  reference say so; no code change and no backlog item.
- **D-092-92 Refused tasks of the selection (operator, 2026-12-18):** a refused task stays
  selected and is counted in the result, as D-092-78 has it and the GUI review accepted;
  the acceptance criterion is worded so. One text per case with its counts (a singular
  for one refused task), the wake day offered up to the last one the server takes (366
  days), and a selected task whose row left the list leaves the selection.

### Decision for the runtime promotion (2026-12-18)

- **D-092-93 Production runs the latest stable AIO release (operator, 2026-12-18):** AIO
  updates itself whenever it starts, so nothing else can run there. The highest stable AIO
  release, which `test:runtime:check` reads already, is therefore the release in production,
  and the operator is not asked for versions. The exact PHP, Redis and PostgreSQL patches come
  from the image configuration of the stable channel
  (`ghcr.io/nextcloud-releases/aio-{nextcloud,redis,postgresql}:latest`, read without a pull),
  APCu and phpredis from the release's sources. This replaces the operator's report in
  D-092-10 and D-092-11; the check, its comparison at the pinned precision and the
  requalification of both rows stay. Because the release can move at any start, the promotion
  takes the latest one of its day and the check has to report `current` again right before the
  deployment.
- **D-092-94 The promoted runtime (2026-12-18):** AIO v15.3.2 ships Nextcloud 35.0.4, the latest
  upstream stable as well, so both rows keep one identity: Nextcloud 35.0.4 (internal
  35.0.4.3), PHP 8.4.29 and PostgreSQL 18.7 on both, Redis 8.12.2 on the AIO row; APCu 5.1.28,
  phpredis 6.3.0, Composer and MariaDB stay. The update source of both rows is Nextcloud
  35.0.3. With 35.0.2 its stale Notifications lock leaves the inventory: no artifact carries a
  recorded upstream limitation any more, and the warning fails closed on every row and patch.

### Decisions of the final Full review (2026-12-19)

- **D-092-95 A wallet keeps the memberships that ended (operator, 2026-12-19):** the rows a
  member caused name the membership by its id. After a departure nothing led from the account
  to that id, so deleting the account later left the id on those rows and the medals in place.
  A removal and a leave now store the id on the wallet, which outlives the membership, and the
  account erasure runs the same step for the current and for every ended membership. The step
  `Version1041` adds `wallets.former_member_ids` and fills it for members who left earlier from
  the rows that name wallet and membership together (the ledger and the rewards); somebody who
  left without such a row stays without an id. The column is a text column with a JSON list:
  SQLite loses the type of a JSON column added to an existing table, which P4 reported through
  the schema check (D-092-82). No payload carries the ids. This amends D-092-52: a third step
  after the two, with its data part in `postSchemaChange()`, because a fresh install has
  nobody who left.
- **D-092-96 The acting member is read again under the lock (operator, 2026-12-19):** deleting
  a room task, saving the own preferences and ticking a sub-task decided on the membership the
  request had resolved before it waited for the house lock. They now read it again under the
  lock through `AuthorizationService::liveMember()`, as the task commands did before, and
  refuse a member who left; the deletion of a room task also checks role and visibility there.
  The rule is written down in `security.md`.

### Decisions for the candidate (WP-G, 2026-12-19)

- **D-092-97 The candidate:** the app metadata moves to `0.8.0-alpha.6`. The changelog has one
  section for the version under *Unreleased*, marked as a candidate; it gets its dated heading
  once the deployment is verified. README and screenshots describe the candidate, while the
  roadmap, the documentation map and the deployment guide keep naming `0.8.0-alpha.5` as the
  installed build until the record of the deployment. The description in `appinfo/info.xml`
  still promised agreements, which left with `0.8.0-alpha.5`; it now names the due day, the
  buffer and the suggestion.
- **D-092-98 The republished PHP image (RF-092-06):** both rows take the new digest of
  `php:8.4.29-apache` from 2026-12-19. PHP, Nextcloud and every other component stay, so the
  inventory's selection changes only by that digest. The four images are rebuilt from it, and
  the qualification of the candidate runs on them.
- **D-092-99 What P4 counts (D-092-40):** the fixture of the app-upgrade proof had no cycle that
  an undo left behind, so the number was always missing. The source build now makes one with its
  own commands: the first round of a fixed weekly task done early and dated to yesterday, the
  next one done today, the first entry deleted. The candidate's pass of the update day leaves it
  alone, because its window is still to come; the first pass after that window records it as
  missed, once, for the member responsible and without moving Coins, and the summary of the proof
  names the number. For the installed household the deployment guide has a read-only query that
  gives the most rounds the first pass can record.
- **D-092-100 The moved index of the PHP image (RF-092-07, operator, 2026-12-19):** the
  difference is accepted for the candidate `605e398e`. It holds for this one drift only, as long
  as the tag still names the pinned `linux/amd64` image `bacabc3a…`; any other drift in the
  check right before the deployment stops it.
- **D-092-101 Export before the merge (operator, 2026-12-19):** after the qualification the
  operator approved the export of smoke run `mxu89zci` through the private exchange. The source
  commit stays on the implementation branch until its merge into `master`, a separate step; the
  handoff says so. Its limitations name the one AIO release the package is qualified for, the
  accepted difference, the expected data change of the three steps, the lower figures of
  cleanliness, the rounds an undo left behind, the downgrade boundary, BUG-UX-020 and the two
  bounded audit chains of TECH-DEPS-001.

### Decisions for the second candidate (WP-G, 2026-12-20)

- **D-092-102 The fix ships on its own (operator, 2026-12-20):** RF-092-08 goes out directly as
  `0.8.0-alpha.7` instead of waiting for the next planned release. The candidate holds that fix,
  the checks that go with it and the preparation of the release, no other app change. Export,
  deployment, merge and push stay separate steps.
- **D-092-103 The PHP image's index:** the inventory takes the index digest `54b559e3…`, whose
  `linux/amd64` image is the pinned `bacabc3a…`. The four images are rebuilt and the
  qualification runs on them, so the runtime check reports no drift and D-092-100 ends with
  `605e398e`.
- **D-092-104 What P4 proves:** the installed build is now `0.8.0-alpha.6`, so P4 updates from
  `605e398e`. This is its first update without a migration step; the runner requires exactly the
  candidate's unpinned steps instead of at least one. Both jobs are missing from Nextcloud's job
  list before the update and in it afterwards, every stored row is identical, and then
  Nextcloud's own `cron.php` does the first pass on a household whose jobs never ran: an
  untouched weekly task gets exactly its missed rounds and a sleeper past its wake day wakes, with
  its rounds one pass later; work, wallets and Coins stay.
- **D-092-105 The record before the candidate:** the operator's report on `0.8.0-alpha.6` is
  imported as preliminary, because P4's source, the pinned migrations and the handoff need the
  verified installed build. The production smoke and the second log check follow with the next
  report.
- **D-092-106 Export before the merge again (operator, 2026-12-20):** after both browser gates
  had passed, and knowing of the failed first primary run (`run-0kRaOz`), the operator approved
  the export of smoke run `mxvitvp7` through the private exchange. As with D-092-101, the source
  commit stays on the implementation branch until its merge into `master`, a separate step; the
  handoff says so, and also that the change since the final Full review has no separate review yet.

### Decisions of the closing review (2026-12-22)

- **D-092-107 The runtime check in CI (operator):** its proof leaves this plan and stays open in
  TECH-RUNTIME-004. The weekly workflow runs from `master`, so it can turn green only after the
  merge and the push, which are separate steps. The check itself and the inventory are done. Later
  the same day the check reported `moved-php-image` again, because the PHP tag's index gained a
  platform no row runs; the pinned `linux/amd64` image is unchanged. TECH-RUNTIME-004 holds that
  point too.
- **D-092-108 The app metadata (operator, against the recommendation to wait):** `info.xml` is
  corrected now, not with the next release (RF-092-10). The branch therefore differs from the
  installed `0.8.0-alpha.7` in that file. The change ships with the next planned release, and its
  candidate qualifies it on every row with the package smoke.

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
  promotion before the final review (D-092-11): the AIO row on the latest stable AIO release with
  its exact PHP, APCu, phpredis, Redis and PostgreSQL (D-092-93), the primary row on the latest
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

**GUI review 2026-12-18 (operator):** the picker with its level switch and topics and the
*Regularity* section of Insights accepted as shown, together with the GUI review of WP-S.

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
`tests/measure/` (D-092-60), the numbers in this plan (D-092-59) and in `testing.md`. If the statistics read is split, it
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

**GUI review 2026-12-18 (operator):** the chart (house, floor and room over 4 and 12 weeks,
the table view, the gap of a day without a pass) and the appearance (tiles in the task list
and the structure settings, the edit dialog of floors and rooms) accepted as shown, on the
canonical stack with the family seed and three cycles closed over the API so that
*Regularity* showed rows.

### WP-H Fold-ins (amendment of 2026-12-18; FEAT-UX-015, -027, -029, -060 and the small items)

WP-H adds no migration step and edits none: the two steps of WP-S stay as their interim
review leaves them. It starts after that review, so the package of WP-S is committed before
WP-H touches files both share (`HouseService`, `CommandService`, the task list, Insights).

**H0 Contracts (docs only, before code).** ADR-015 gets the amendment note for the periods
(D-092-80). `simplified-core.md`: the rights table gets *Leave the household* (child no,
adult yes, owner yes unless the last) and *Put several tasks to sleep* with the sleep right;
*Screens* names the selection mode, the printable week and the ranking's periods; the
absence paragraph names sleeping tasks as the way through holidays (D-092-76). The API
reference gets `POST /users/leave` and the `weeks` parameter. `ui-use-cases.md` marks
FEAT-UX-018, -019 and -028 as closed by decision and the four features as delivered with
this release. The user guide follows with each part.

**H1 Dependencies and tests of the release (TECH-DEPS-001 slice, TECH-TEST-016,
TECH-TEST-017).** `semver` in range and the recorded reading of `minimatch` (D-092-82), with
`npm audit --omit=dev` and the full audit in the plan. The proofs read Nextcloud's schema
check after the upgrade and after a fresh install on every provider and name no ChoreStrike
table, with a named exception where a provider's introspection is the cause; a real
difference stops H1 and goes to the operator (D-092-82). The two budget tests take their
days from one pinned house-local day.

**H2 Small defects (BUG-UX-016, BUG-UX-019, CR-SVC-71).** A creation supersedes the reads of
its slice that are in flight, and the list is read again. A room task the day's stored list
could not know joins today, whatever the second of its creation. `TaskMapper::findByIds()`
chunks like the reads beside it.

**H3 Clean-up without a change of behaviour (CR-SVC-66, CR-SVC-67, CR-SVC-70).** The pause
revisions are grouped once per read. Each method of the CR-SVC-67 list goes with its tests
after its callers were checked by type, or its caller is named in the item. The four methods
of CR-SVC-70 are split; `CommandService::runCommand()` is split on the state WP-S leaves.
Response shapes, statement budgets and the route pin do not change in H3.

**H4 Leaving the household (FEAT-UX-015, D-092-81).** The shared departure block in
`HouseService`, `leaveHouse()` with its two refusals on the locked rows, `UserController::leave`
(thin: the member from the session, no id from the client), the route, the audit entry; the
Settings action with its confirmation and the store action that ends in the existing state
for an account without a membership.

**H5 Several tasks at once (FEAT-UX-029, D-092-78).** A selection mode in the task list (its
own component for the bar and the dialog, so that `TaskManager.vue` and `TaskRow.vue`, both
above the file guideline already, grow by a property and an event each); the store action
that runs the commands in sequence with one reread; the result message with the count of
refused tasks. Keyboard and screen reader: the mode is a toggle button, each row's checkbox
is labelled with the task's name, and the result is announced.

**H6 The printable week (FEAT-UX-027, D-092-79).** A print style sheet for the calendar's
week and the *Print* button; no script beyond the call of the browser's dialog.

**H7 Ranking periods (FEAT-UX-060, D-092-80).** `RankingService::getRankingView()` takes the
period, counts each member's weeks from the effective Monday and names where they begin;
`RankingController::index` refuses any other value at the boundary like
`RegularityController`; the panel's switch, the note per entry, the consent text and the
help entry. The switch is the third period read after the statistics and the chart: it
shares their period handling instead of copying it (RF-092-05).

**Reviews.** The operator's GUI review of H4 to H7 on the canonical stack, then the interim
Full review of WP-H (routing, authorization and membership are touched) with its review
commit.

The final review added one schema step of its own later (D-092-95).

### Runtime promotion (before the final review, D-092-11)

The inventory and the derived compose/environment files move to the latest stable AIO release,
which is the one in production, and the latest upstream stable of that day; the exact AIO
components come from the images of AIO's stable channel and the release's sources (D-092-93).
Both rows are rebuilt and requalified (backend suites and browser gate), and
`test:runtime:check` reports `current`.

*Done 2026-12-19 (D-092-94):* the four images are built and verified without an upstream
limitation. The canonical stack moved from Nextcloud 35.0.3 to 35.0.4 on its kept volumes
through the official upgrade and matches the inventory. PHPUnit unit (2043 tests) and
integration (805, `--fail-on-skipped`) passed on MariaDB, PostgreSQL, SQLite and the AIO row
(matrix run `cs092rt`); the browser gate passed in full on both rows, 373 tests each without skips or retries (`run-xlmGnD` on the AIO row, `run-8q33S2` on the primary row).
Jest (2880 tests), lint and the documentation checks are green, and `test:runtime:check`
reports `current`. The proofs P1 to P4 and the check right before the deployment stay with WP-G.

The browser gate on the AIO row found two defects that depend on timing, not on the runtime.
Both are fixed, and both gates ran again in full afterwards:

- *The jump to the ranking (`run-f2rPzQ`):* `InsightsView.vue` brought the ranking into view
  before the two sections of this release above it, the cleanliness history (WP-S) and the
  regularity (WP-D), had their first answers. They then grew and pushed it out of view for
  whoever opened the old Leaderboard address. The view now brings it back once when both have
  an answer or failed (amends D-090-54). The browser test holds the two reads back, so it fails
  on the old build every time; three component tests cover the return, kept answers and a
  changed address.
- *The room choice of the browser tests (`run-sGMXkS`):* `chooseFormRoom()` counted the floors
  once, before they were loaded, and reported "no room". One scenario then failed on a disabled
  *Save*, and two would have ended early and passed without checking anything. The helper now
  waits for the floor, and a missing room fails the test. What the app shows in that moment is
  BUG-UX-020 in the backlog.

A third run on the AIO row with both fixes in (`run-k4XneP`) lost one test of
`leaderboard.spec.ts`: the browser got no connection to the container in the second in which
Windows reported that no temporary TCP port was free. No code changed for it; the complete
rerun passed. The evidence is in TECH-TRANSPORT-001.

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
| H | the leave rule: a member and an owner beside another owner leave, a child and the last owner are refused, another member's id cannot be sent; the shared departure block still serves the removal (`HouseServiceTest`); `UserControllerTest` and `RouteMatrixTest` (95); the ranking's period: weeks before the effective Monday never count, a new consent starts anew, the entry names where its weeks begin, `weeks` without a value answers as today, any other value is refused; the store action of several commands: order, one reread, a refused task stays selected and is counted; the selection bar and its dialog, the Settings action and its confirmation, the panel's switch, the *Print* button; the store test of BUG-UX-016 (a read that started before the creation lands after it); `TaskMapper::findByIds()` over more than one chunk; the pause grouping with a long history; the specs of the split methods unchanged | leaving on all providers: the cleanup equals a removal's, the wallet and the recorded facts stay, two owners leaving at once leave one (`HouseMemberRemovalIntegrationTest` pattern); the ranking over 12 weeks: membership, statement count, a consent that became effective inside the period; BUG-UX-019 with a task created in the second of the day's first read; `CycleCommandQueryBudgetTest` exact on every weekday and `DerivedCleanlinessTest` from one pinned day; the schema check in P1 and P4 on every provider; `FixtureCleanupTest`-style proof that a left membership leaves no row behind | an adult leaves and sees the state without a membership, a child finds no such action; several tasks put to sleep until a date and woken again from the task list, on a phone project too; the calendar week under `emulateMedia({ media: 'print' })` shows the days and hides navigation and buttons; the ranking's switch with a member whose weeks begin inside the period |
| Final review | one refresh that joins a running one; the figures of Insights after an undo; the scroll that stops for the reader; the ranking's announcement with its period; the week across a change of the clocks; the day recorded after a failing step | `FormerMemberStepTest`, `LostAccessGuardsTest`, an erasure after two departures; P4 with the third step | four specs that could not fail now can: the medals, the superseded read, the error handling, the console errors |
| G | the package scripts and the runtime inventory (`runPackageSmoke`, `exportPackage`, `buildPackage`, `testRuntime`, `appliedMigrations` specs) | four-row matrix, P1–P4; `BackgroundJobRegistrationTest` (RF-092-08), `AppInfoSchemaTest` (RF-092-10) | complete gates on both rows, package smoke |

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
          docs/engineering/testing.md, deployment.md;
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

WP-S (as reviewed in its interim Full review of 2026-12-18):

```
new:      lib/Migration/Version1039Date20261217000000.php (schema),
          Version1040Date20261217000000.php (data); lib/Db/RoomDay.php, RoomDayMapper.php;
          lib/Service/CleanlinessHistoryService.php, AppearanceCatalog.php;
          lib/Controller/CleanlinessHistoryController.php
new:      src/store/cleanlinessHistory.js; src/utils/cleanlinessChart.js, appearance.js;
          src/components/Insights/CleanlinessHistory.vue, CleanlinessChart.vue;
          src/components/Common/PlaceTile.vue, AppearancePicker.vue, PlaceEditDialog.vue
          (renamed from RoomRenameDialog.vue)
new:      docs/adr/ADR-025-cleanliness-history.md; tests/measure/HistoryReadsMeasure.php;
          tests/integration/Db/HistoryAndAppearanceStepTest.php, ReceiptHashStepTest.php,
          FloorMapperOrderTest.php; tests/integration/Service/CleanlinessHistoryTest.php,
          PlaceAppearanceTest.php; tests/unit/Controller/CleanlinessHistoryControllerTest.php;
          tests/unit/Service/AppearanceCatalogTest.php, CleanlinessHistoryServiceTest.php;
          tests/unit/components/AppearancePicker.spec.js, CleanlinessChart.spec.js,
          CleanlinessHistory.spec.js, PlaceTile.spec.js, PlaceEditDialog.spec.js (renamed);
          tests/unit/css/placeColors.spec.js; tests/unit/store/cleanlinessHistory.spec.js;
          tests/unit/utils/appearance.spec.js, cleanlinessChart.spec.js
modified: appinfo/routes.php; lib/BackgroundJob/TimelineJob.php;
          lib/Controller/FloorController.php, RoomController.php; lib/Db/CommandReceipt.php,
          CommandReceiptMapper.php, CycleMapper.php, Floor.php, FloorMapper.php, Room.php,
          RoomMapper.php; lib/Service/AccountErasureService.php, CommandService.php,
          FloorService.php, HouseSetupService.php, RoomService.php, TestDataService.php
modified: src/components/Settings/StructureSettings.vue; src/components/Tasks/RoomPicker.vue,
          TaskGroupList.vue, TaskMeta.vue, TaskRow.vue; src/components/Today/TodayBonusRow.vue;
          src/composables/useStoreReset.js; src/store/rooms.js; src/styles/tokens.css;
          src/utils/dateKeys.js, icons.js; src/views/InsightsView.vue, TaskManager.vue; l10n/
modified: scripts/test-runtime-preservation.ps1; tests/recovery/upgrade-cycles.php,
          upgrade-fixture.php; tests/e2e/insights-flow.spec.ts, settings.spec.ts,
          required-scenarios.json; the unit, component and integration tests of the touched
          classes, tests/integration/IntegrationTestCase.php,
          tests/integration/Db/SupportedDatabaseSchemaTest.php, tests/unit/RouteMatrixTest.php
modified: docs/adr/ADR-024 (note), README.md; docs/api/README.md;
          docs/concepts/household-statistics.md, house-setup-and-templates.md,
          ui-use-cases.md; docs/engineering/architecture.md, deployment.md, development.md,
          testing.md; docs/user-guide.md
```

WP-H (as reviewed in its interim Full review of 2026-12-18):

```
new:      lib/Exception/CannotLeaveAsChildException.php, CannotLeaveLastOwnerException.php;
          lib/Service/EvaluationPeriods.php, PauseHistory.php, RankingOrder.php
new:      src/components/Settings/LeaveHouseholdSettings.vue;
          src/components/Tasks/TaskSelectionBar.vue; src/composables/usePeriodSwitch.js,
          useTaskSelection.js; src/store/periodRead.js; src/styles/print.css
new:      tests/integration/Db/RecognitionBatchReadTest.php, TaskMapperBatchReadTest.php;
          tests/integration/Service/HouseLeaveIntegrationTest.php, RankingPeriodTest.php;
          tests/integration/Support/PinnedDay.php, PinnedDayTest.php;
          tests/unit/Db/Entity/MemberPreferenceTest.php;
          tests/unit/Service/PauseHistoryTest.php; LeaveHouseholdSettings.spec.js,
          TaskSelectionBar.spec.js, usePeriodSwitch.spec.js;
          tests/e2e/fixtures/task-selection.ts
modified: appinfo/routes.php; lib/Controller/RankingController.php, TestController.php,
          UserController.php; lib/Titles/TitleCatalog.php; lib/Db/CompletedTaskMapper.php,
          CompletionRevisionMapper.php, HouseUser.php, HouseUserMapper.php,
          MemberPreference.php, MemberPreferenceMapper.php, OccurrenceMemberMapper.php,
          PauseMapper.php, RewardRequest.php, RoomEventMapper.php, RoomTaskMapper.php,
          Task.php, TaskAssigneeMapper.php, TaskChecklistItemMapper.php, TaskMapper.php,
          WorkShareMapper.php
modified: lib/Service/AuthorizationService.php, CleanlinessHistoryService.php,
          CommandService.php, CompletionDateCommand.php, HouseService.php,
          PauseProjectionService.php, PreferenceService.php, RankingService.php,
          RecognitionFactsService.php, RecognitionPass.php, RegularityService.php,
          RewardConfigService.php, RoomService.php, RoomTaskEditService.php,
          RoomTaskService.php, SuggestionInputs.php, SuggestionService.php,
          TaskService.php, TestDataService.php
modified: src/components/Help/HelpGlossary.vue;
          src/components/Insights/CleanlinessHistory.vue, RankingPanel.vue,
          TaskRegularity.vue; src/components/Tasks/TaskRow.vue; src/main.js;
          src/store/cleanlinessHistory.js, game.js, ranking.js, regularity.js, rewards.js,
          roomTasks.js, taskCycle.js, tasks.js, user.js; src/styles/tokens.css;
          src/utils/minorUnits.js, sound.js; src/views/CalendarView.vue, Settings.vue,
          TaskManager.vue; l10n/
modified: package-lock.json; scripts/test-runtime-preservation.ps1;
          tests/e2e/calendar.spec.ts, mobile-core.spec.ts, ranking-consent.spec.ts,
          release-task-lifecycle.spec.ts, settings.spec.ts, required-scenarios.json,
          fixtures/database-fixtures.ts, fixtures/settings.ts;
          tests/integration/Support/CycleFixtures.php, QueryBudgets.php; the unit,
          component and integration tests of the touched classes
modified: docs/adr/ADR-006, ADR-010, ADR-011, ADR-015, ADR-022; docs/api/README.md;
          docs/concepts/simplified-core.md, ui-use-cases.md;
          docs/engineering/architecture.md, testing.md;
          docs/standards/guidelines/security.md; docs/user-guide.md
```

Runtime promotion (2026-12-19):

```
modified: docker/test-runtime.json, Dockerfile.test, compose.test.yml,
          compose.test-matrix.yml, compose.package-smoke.yml, README.md;
          scripts/test-runtime.js; testRuntime.spec.js, testRuntimeStage.spec.js;
          .github/workflows/full-matrix.yml, release-gate.yml; README.md;
          docs/engineering/deployment.md, development.md, testing.md;
          docs/release/roadmap.md; the project rules and the docker-dev skill
modified: src/views/InsightsView.vue and its spec; tests/e2e/core-functionality.spec.ts,
          fixtures/task-form.ts, task-completion.spec.ts, task-deep-links.spec.ts (the two
          findings of the promotion's browser gate)
```

Final Full review (2026-12-19):

```
new:      lib/Migration/Version1041Date20261219000000.php;
          tests/integration/Db/FormerMemberStepTest.php;
          tests/integration/Service/LostAccessGuardsTest.php
modified: lib/BackgroundJob/TimelineJob.php; lib/Db/HouseUser.php, RoomDayMapper.php,
          Wallet.php; lib/Service/AccountErasureService.php, AuthorizationService.php,
          CalendarService.php, ChecklistService.php, HouseService.php,
          PreferenceService.php, RankingService.php, RegularityService.php,
          RoomTaskAccess.php, RoomTaskCommand.php, RoomTaskService.php,
          WalletService.php, WeeklyGoalService.php
modified: src/components/Insights/RankingPanel.vue; src/components/Tasks/TaskSelectionBar.vue;
          src/composables/useTaskSelection.js; src/store/periodRead.js, roomTasks.js;
          src/views/InsightsView.vue; l10n/
modified: tests/e2e/error-handling.spec.ts, fast-core-tests.spec.ts, leaderboard.spec.ts,
          workflow-state-reconciliation.spec.ts, required-scenarios.json (two titles);
          tests/recovery/upgrade-cycles.php, upgrade-fixture.php; the unit, component and integration tests of the touched
          classes
modified: docs/README.md; docs/adr/ADR-014, ADR-022, README.md; docs/api/README.md;
          docs/concepts/gamification-and-rewards.md, household-statistics.md,
          task-model-and-sync.md, ui-use-cases.md; docs/engineering/architecture.md,
          deployment.md, development.md, testing.md;
          docs/standards/guidelines/security.md; docs/testing/release-test-plan.md
```

WP-G: both candidates, their deployment records and the closing review (2026-12-19 to 2026-12-22):

```
new:      tests/integration/BackgroundJobRegistrationTest.php (RF-092-08),
          AppInfoSchemaTest.php (RF-092-10); docs/backlog/archive/CODE_REVIEW_2026-12-22.md
modified: appinfo/info.xml; package.json, package-lock.json; CHANGELOG.md; README.md
modified: docker/test-runtime.json, Dockerfile.test, README.md, package-license-overrides.json,
          package-smoke-entrypoint.sh; scripts/build-package.js, export-package.js,
          package-target.js, run-package-smoke.js, test-runtime-preservation.ps1
modified: tests/migrations/applied-migrations.json (the three steps, with the deployment record
          and not before); tests/package/owner-smoke.cjs; tests/recovery/upgrade-cycles.php,
          upgrade-fixture.php; appliedMigrations.spec.js, buildPackage.spec.js,
          exportPackage.spec.js, runPackageSmoke.spec.js, testRuntime.spec.js;
          tests/integration/Service/AccountErasureTest.php (RF-092-11)
modified: docs/README.md, THIRD_PARTY.md; docs/concepts/household-statistics.md,
          simplified-core.md; docs/engineering/deployment.md, development.md, testing.md;
          docs/release/roadmap.md; docs/testing/release-test-plan.md; docs/plans/README.md and
          CS-PLAN-080; docs/screenshots/guide-my-day-phone.png, guide-undo-phone.png,
          my-day.png; the links of ADR-023 to ADR-025; the backlog files
```

Changed in earlier work packages and named only since the closing review (RF-092-09):
`lib/Service/TodayRows.php` (WP-A), `scripts/run-e2e-gate.js` (WP-A, WP-B, WP-E),
`tests/integration/Db/RoomMapperOrderTest.php` and `docs/standards/guidelines/logging.md` (WP-B),
`docs/standards/guidelines/design.md` and `i18n.md` with the skills `i18n` and `vue-frontend` (WP-E).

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
   of S3 and S4; interim Full review. (S1 to S3 and their part of S0 done 2026-12-17; the
   operator's pick 2026-12-17; S4 done 2026-12-18.)
8. WP-H by amendment and its own Standard A (2026-12-18), after the interim review of WP-S:
   H0; H1 to H3; H4 to H7; the operator's GUI review of H4 to H7; interim Full review.
9. Runtime promotion to the latest stable AIO release; both rows requalified (D-092-11, D-092-93).
   (Done 2026-12-19, D-092-94.)
10. Final Full review (done 2026-12-19, D-092-95, D-092-96); WP-G on the operator's approvals.

## 7. Risks & Mitigations

| Risk | Likelihood | Mitigation |
|------|-----------|------------|
| AIO images cannot be resolved to exact versions without pulling | Medium | Resolution path 2: compare at the precision the release pins, exact versions from the images of the stable channel (D-092-93); anything else fails closed; no deployment to an unnamed runtime |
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
| The release grows until it does not ship | Medium | WP-H is closed with this amendment: a further item needs a new decision of the operator; H1 to H3 change no behaviour and can be dropped one by one without touching H4 to H7; CR-SVC-65 and -68 stay out |
| A period shows work from before a member agreed to be ranked | Low, high impact | Weeks count from the effective Monday of the current generation only; unit and integration tests with a consent that begins inside the period and with a withdrawal; the security track of the interim Full review reads the filter |
| A household is left without an owner, or a member leaves by another member's request | Low, high impact | The member comes from the session, never from the request; the last-owner check runs on the locked rows; a test with two owners leaving at once |
| Extracting the departure block changes what a removal cleans up | Low | The removal's unit and integration tests stay unchanged and green; the leave tests compare the same rows |
| Some of several commands fail and the list is half changed | Medium | Each command stands on its own and can be taken back; the refused tasks stay selected and are counted; one reread at the end shows the state the server has |
| A method of the CR-SVC-67 list has a caller the scan by name missed | Medium | Each is checked by type before it goes; the unit, integration and browser gates run on the result |
| Print looks different in each browser | Medium | Plain rules only (hide, colours, page breaks); a browser test under the print media; the operator prints once in the GUI review |
| The schema check names a real difference on SQLite | Low | H1 stops and the operator decides on a new ordered step; no applied step is edited (D-092-82) |

## 8. Acceptance Criteria

- [x] *Today*, the task list, the calendar and the form name the due day; the buffer reads as a
      buffer; red stays for an ended window (FEAT-UX-072).
- [x] The suggestion follows Q-092-02 as answered.
- [x] Task, room, floor and house cleanliness follow ADR-024; every room payload carries the
      derived value and the stored one is no longer shown; Q-092-03..07 implemented as answered
      (FEAT-UX-071).
- [x] The operator accepted WP-A and WP-B in their GUI reviews. (WP-A 2026-12-09, WP-B
      2026-12-10.)
- [x] The runtime check reads AIO's floating pins and reports `current` against live metadata;
      the inventory names the latest stable AIO release, the one in production, and the
      latest upstream stable at the promotion (D-092-11, D-092-93); the advisories of WP-R are resolved in range.
      (The same report in CI, which runs the check from `master`, is rescoped to
      TECH-RUNTIME-004 by the operator, 2026-12-22, D-092-107. Locally `current` for both
      candidates and at the start of the closing review.)
- [x] Catalog content as picked by the operator; the level switch works in the picker
      (FEAT-UX-043).
- [x] Insights shows the first evaluations; the definitions are written down (FEAT-UX-058,
      first part).
- [x] BUG-I18N-002, BUG-API-002, BUG-UX-018, BUG-SEC-004, CR-SVC-69 and BUG-SEC-005 meet their
      criteria.
- [x] WP-S: two new ordered steps, and a third from the final review (D-092-95); no applied step edited; step tests, fresh/upgrade parity
      and P4 from `0.8.0-alpha.5` green on all supported providers; the expected data change
      of the update is in `deployment.md`.
- [x] Every unkeyed receipt hash is forgotten at the update and the comparison with it is
      gone (RF-092-02); the two index decisions are recorded with their numbers (RF-092-03,
      RF-092-04).
- [x] The timeline pass keeps each room's cleanliness of the day and never changes a past
      day; Insights shows the chart for house, floor or room over 4 or 12 weeks with a table
      view (FEAT-UX-058, complete).
- [x] Floors and rooms have an icon and a colour with defaults and a manual choice as picked
      by the operator from mockups; the palette passes contrast in both themes
      (FEAT-UX-055).
- [x] The operator accepted the chart and the appearance in the GUI review of WP-S.
      (2026-12-18, as shown.)
- [x] An adult or an owner who is not the last leaves the household on their own; a child and
      the last owner are refused; the cleanup equals a removal's and the wallet stays
      (FEAT-UX-015).
- [x] Adults and owners put several tasks to sleep until a date and wake them from the task
      list with the existing command; a refused task stays selected and is counted in the
      result (D-092-92); the bulk rescheduling of overdue work is declined with its reason
      (FEAT-UX-029).
- [x] The calendar's week prints without navigation and buttons, dark on white
      (FEAT-UX-027).
- [x] The ranking shows 1, 4 or 12 weeks and never counts a week from before a member's
      consent applied; ADR-015 carries the amendment; no stored consent changed
      (FEAT-UX-060).
- [x] BUG-UX-016, BUG-UX-019, CR-SVC-66, CR-SVC-67, CR-SVC-70, CR-SVC-71, TECH-TEST-016 and
      TECH-TEST-017 meet their criteria; `semver` is fixed in range and the reading of
      `minimatch` is recorded (D-092-82).
- [x] FEAT-UX-018, FEAT-UX-019 and FEAT-UX-028 are archived as closed by decision, and the
      concepts say so (D-092-75).
- [x] The operator accepted H4 to H7 in the GUI review of WP-H. (2026-12-18, as shown.)
- [x] Build gate green (`npm test` + lint + backend tests)
- [x] Required tests ran without new or unapproved skips
- [x] All implementation decisions and review questions resolved and recorded
- [x] All plan-owned review findings (§9) resolved or user-rescoped to `backlog.md`
- [x] Owning backlog items updated or archived according to their actual completion state
- [x] Durable concepts/decisions integrated into the permanent docs (`docs/concepts/`, `docs/adr/`, `docs/engineering/`, `docs/api/`, `docs/standards/`) — plans are temporary
- [x] Final Standard B or Full review is `PASS` or `PASS-WITH-FIXES`
- [x] `docs/backlog/ACTIVE_TASKS.md` updated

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
- [x] **RF-092-02 (WP-S, interim review of WP-E, major; BUG-SEC-004):** WP-E forgets the
      unkeyed receipt hashes of a house at an account erasure. An account erased before
      `0.8.0-alpha.6` keeps its hashes until another account of the same house is erased,
      which may never happen. Operator, 2026-12-10 (Q-092-11): a data step of WP-S replaces
      every unkeyed hash by the marker at the update, with a populated-upgrade test, and
      `CommandService` then no longer compares with the unkeyed hash; the API reference and
      `architecture.md` follow.
      **Resolved 2026-12-17 (S1, D-092-62):** `Version1040` with `ReceiptHashStepTest` and
      P4 from `0.8.0-alpha.5` on the three providers and the AIO row; the comparison,
      `unkeyedHash()` and the erasure's `forgetUnkeyedHashes()` are gone; the documents follow.
- [x] **RF-092-03 (WP-S, interim review of WP-E, minor):** `CycleMapper::findReopenedUnclosed()`
      runs once per batch of every timeline pass and is served by the index on
      `completed_tasks.room_task_id` alone. The WP-S amendment decides on an index on
      `(room_task_id, undone_at)`, or records with a measured budget why none is needed.
      Amendment of 2026-12-17: decided by the measurement of D-092-58, in S2.
      **Resolved 2026-12-17 (S2, D-092-59):** no index; the read stays under the threshold on
      every provider without it and is slower with it on SQLite. The numbers are recorded.
- [x] **RF-092-04 (WP-S, interim review of WP-C and WP-D, minor):**
      `CycleMapper::findClosedSince()` (the statistics read) is bounded by the work day of a
      completion and by the day a miss was recorded; no index serves either, so the statement
      walks the closed cycles of the house on every open of Insights. The WP-S amendment
      decides on an index (for example `cycles(house_id, created_at)` and the work day of
      the completions) or a stored closed-on day, or records with a measured budget why none
      is needed. Amendment of 2026-12-17: decided by the measurement of D-092-58, in S2; a
      stored closed-on day is not pursued, because it would repeat a fact the rows hold.
      **Resolved 2026-12-17 (S2, D-092-59):** the read asks once per outcome and `Version1039`
      adds the two indexes; six statements instead of five, pinned by `RegularityTest`.
- [x] **RF-092-05 (WP-H, interim Full review of WP-S, nit):** `src/store/cleanlinessHistory.js`
      repeats `src/store/regularity.js` but for its address, and `CleanlinessHistory.vue`
      the period switch of `TaskRegularity.vue` (the periods, the start on the kept answer,
      `choosePeriod`); `PERIODS = [4, 12]` stands in both services. Two copies are allowed;
      H7 (the ranking over 1, 4 and 12 weeks) would be the third period read. H7 shares the
      period handling (one store factory or composable and one source of the periods) instead
      of copying it a third time.
      *Fixed in H7 (D-092-89):* `EvaluationPeriods::WEEKS`, `usePeriodSwitch.js` with
      the periods and the switch of all three sections, and `definePeriodReadStore()`.
- [x] **RF-092-06 (WP-G, final Full review, minor):** during the final review Docker Hub
      republished `php:8.4.29-apache`, the same PHP with a new digest, so
      `test:runtime:check` reports `moved-php-image` a few hours after the promotion. The
      candidate of WP-G takes the new digest into `docker/test-runtime.json` and rebuilds the
      images before its gates, which run on both rows anyway; the check reports `current`
      again right before the deployment (D-092-93).
      *Taken 2026-12-19 (D-092-98):* the inventory names the new digest and the four images are
      rebuilt and verified; the check reported no drift.
- [x] **RF-092-07 (WP-G, the runtime check of the qualified candidate):** later on 2026-12-19
      the tag `php:8.4.29-apache` got another index digest (`54b559e3…`), so
      `test:runtime:check` reports `update-needed` with `moved-php-image` as its only drift.
      Compared entry by entry, the published index differs from the pinned one in armv5, armv7,
      ppc64le and s390x only; the `linux/amd64` image that every row runs is the pinned
      `bacabc3a…` in both. The release pipeline asks for `current`, so the operator decides
      before the export: accept the difference for this candidate (recommended), or take the new
      digest and repeat the qualification.
      *Accepted by the operator 2026-12-19 (D-092-100).*
- [x] **RF-092-08 (WP-G, operator's deployment report of 2026-12-19, major):** no ChoreStrike
      background job has ever been registered on an installation. `appinfo/info.xml` named them
      under `<backgroundjobs>`, and Nextcloud reads `<background-jobs>` only; the element is
      wrong since `25f49b92` and in every deployed version from `0.8.0-alpha.1` to
      `0.8.0-alpha.6`. Reproduced 2026-12-20 with the exported package on Nextcloud 35.0.4: an
      empty job list after the installation, both jobs registered by `occ upgrade` with the
      corrected element. No test noticed, because `chorestrike:trigger-jobs` and the job tests
      call the services directly.
      **Fixed on the branch 2026-12-20 (operator's order, no release yet):**
      the element; the package smoke requires every job class in Nextcloud's job list and a real
      `cron.php` run that stores the cleanliness of the day, and the export refuses a record
      without that evidence; `BackgroundJobRegistrationTest` reads the list through Nextcloud's
      parser; the statements in [`deployment.md`](../../engineering/deployment.md#background-jobs-before-the-fix-rf-092-08)
      are corrected, with the effects of the first pass.
      Verified the same day: the package smoke passed on both rows (35.0.4) from a disposable clone
      with these changes, both jobs started and one cleanliness row stored on each, and the new
      check rejects the exported `0.8.0-alpha.6` package; Jest 200 suites / 2902 tests. The full
      backend suites and the browser gate were not repeated; they belong to the next candidate.
      **Release:** on its own as `0.8.0-alpha.7` (operator, D-092-102), open until the operator's
      report on that version shows both jobs registered and `room_days` filled.
      **Closed 2026-12-22 (operator):** deployed 2026-12-20; the update registered both jobs, they
      ran 328 and 326 times in about 43 hours without another status, and `room_days` holds 16
      rooms on each of the three days
      ([record](../../engineering/deployment.md#update-to-080-alpha7-2026-12-20)).
- [x] **RF-092-09 (WP-G, closing review, minor):** the file manifest named none of the files
      WP-G changed, and eight files of WP-A, WP-B and WP-E were missing.
      **Fixed 2026-12-22:** a block for WP-G and a line for the eight.
- [x] **RF-092-10 (WP-G, closing review, minor):** `appinfo/info.xml` still held an element
      Nextcloud does not read, the same silent mismatch as RF-092-08: `default_language`, since
      `eb3333f5` (2026-07-30). The deployment guide promised a German default because of it;
      in Nextcloud 35.0.4 only the server setting of that name exists. The elements also stood in an
      order the schema refuses. The jobs, the commands and the navigation were read regardless.
      **Fixed 2026-12-22 (operator, D-092-108):** the element is gone, the order follows the
      schema and the guide says how the language is chosen. `AppInfoSchemaTest` checks the
      file against the schema of the Nextcloud under test and failed on the old file. Nextcloud's
      parser returns the same result for the old and the new file but for that element.
- [x] **RF-092-11 (closing review, nit, older than this plan):** `AccountErasureTest` counted
      the queued digest rows of an erased request by their number alone, over all houses and
      object types. It failed once on a fresh database, where nine rows of a pause of the seeded
      house carried the same number. The erasure is right: it deletes by house, type and number.
      **Fixed 2026-12-22:** the test reads the rows of its own house and adds a pause with the
      same number, which has to stay.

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

**Standard A of the WP-H amendment, 2026-12-18: `PASS-WITH-FIXES`.** The plan stays in
`active/`.

- **Scope:** the amendment of this plan for its fold-ins (the status and scope lines, the
  strategy, D-092-74 to D-092-82 with Q-092-13 and Q-092-14, section WP-H with H0 to H7, the
  tests row H, the manifest, the order, eight risks, seven acceptance criteria) with
  thirteen backlog items, three closures in the archive, `ui-use-cases.md` and
  `ACTIVE_TASKS.md`. Base HEAD `78f3b0be` on `feat/alpha6-round`; the worktree holds
  the uncommitted package of WP-S (S1 to S4) with two staged renames, which this review did
  not read as code (fingerprint `589515de` of the plan before this record). Checked
  against the code: `HouseService::removeHouseMember()` and its hooks, the member routes
  and `UserController`; `RankingService`, `RecognitionFactsService::factsForWeek()`,
  `MemberPreference::isEffectiveAt()` and ADR-015; the sleep and postpone commands
  (ADR-021 decisions 6 and 7), `taskCycle.js` and the task list's components; the
  calendar's week; `SuggestionService::todaysList()`; the task list's search field; the
  dependency tree of `semver`, `minimatch` and `webdav`. Record:
  [CODE_REVIEW_2026-12-18](../../backlog/archive/CODE_REVIEW_2026-12-18.md#standard-a---cs-plan-092-wp-h-amendment).
- **Fixed in the plan (9, one of them major):** the backlog item asked for rescheduling
  overdue work in bulk, which the rules refuse for every single task, so that part is
  declined and the bulk action is sleep and wake only (D-092-78). `setSleeping()` reads the
  rows and the rooms after every command; several commands read once. `minimatch` has no
  in-range fix although the audit offers one. The leaving member is the actor of the reward
  hook and comes from the session. WP-H waits for the interim review of WP-S, with which it
  shares files. The selection lives in its own component. The fix of BUG-UX-019 needs no
  column. A real schema difference found by TECH-TEST-016 would be a step and goes to the
  operator. The global search was planned as a new surface although the task list has one.
- **Checked without a finding:** no overlap with CS-PLAN-080; H1 to H7 can each be validated
  on their own and H1 to H3 dropped one by one; the operator's steps are named (the GUI
  review, the release approvals); no migration step is added or edited and no stored consent
  or other fact changes.
- **Decisions:** D-092-74 to D-092-77, Q-092-13 and Q-092-14 by the operator, each the
  recommended option; D-092-78 to D-092-82 taken here. No open question.
- **Gates:** docs only: `npm test` (with `docsDrift`, `repo-metadata` and the
  applied-migrations check), `backlog:check` with its link check, `docs:encoding`,
  `agents:check`, `git diff --check`, LF endings.
- **Commit:** none yet. The plan, `backlog.md`, `ACTIVE_TASKS.md` and `ui-use-cases.md`
  also carry the uncommitted text of WP-S, so the amendment cannot be committed on its own;
  it goes with the review commit of WP-S.
- **Next:** the operator's GUI review and the interim Full review of WP-S, then H0; no merge
  or push.

**Full (interim, WP-S), 2026-12-18: `PASS-WITH-FIXES`.** The plan stays in `active/`.

- **Scope:** WP-S (S1 to S4) as implemented and accepted in the operator's GUI review of
  2026-12-18: the steps `Version1039` and `Version1040`, the split statistics read, the
  cleanliness history with its pass, read and chart, the icons and colours of floors and
  rooms, with their tests, the measurement, the recovery fixture, `l10n/` and the documents.
  Base HEAD `78f3b0be` on `feat/alpha6-round`, two staged renames, fingerprint
  `65e2bf3fb0b292de` of the 121 changed paths before the fixes. Four reviewers in parallel;
  all four returned a valid result. Record:
  [CODE_REVIEW_2026-12-18](../../backlog/archive/CODE_REVIEW_2026-12-18.md#full-interim---cs-plan-092-wp-s).
- **Fixed (20 of 21):** a westward change of the time zone let the pass rewrite a finished
  day (D-092-83); the start of the history was read from the first stored day inside the
  period (D-092-84); the floors had four orders, which the automatic colours follow
  (D-092-85); every completion rendered every row again through new tile objects; the
  measurement gathered planner statistics on SQLite, where a real install has none, and
  measured again without them SQLite walks the done cycles of the house but stays at 9.3 ms
  (D-092-59 amended); a test of deletion through the services; `architecture.md` (the data
  model, the tree, a statement count); the update of a changed day in one statement; two long
  methods split; the day key from the injected calendar; the chart's labels and its
  measuring; one log line instead of two; docblocks; the claims of the step test.
- **Not changed (1):** the positional arguments of `RoomService::createRoom()`.
  **Plan-owned:** RF-092-05 for WP-H, the period handling shared by the third period read.
  **Security:** no finding.
- **Decisions:** D-092-83 to D-092-85 taken in the review; no question to the operator.
- **Gates:** Jest 2835 in 197 suites, ESLint, Stylelint, `l10n:check-keys`, the build,
  `php-cs-fixer`; PHPUnit unit 2040 and integration 787 on the canonical stack, integration
  787 on MariaDB, PostgreSQL and SQLite; the measurement on the three providers;
  the browser gate with its five projects (53 required specs, none skipped, failed or flaky); `backlog:check`, `docs:encoding`, `agents:check`, `git diff --check`. P4 not
  run again: no step changed since its green run; the final review runs it.
- **Commit:** the review commit carries WP-S with the fixes, the WP-H amendment with its
  Standard A and the record of the GUI review.
- **Next:** WP-H from H0; no merge or push.

**Full (interim, WP-H), 2026-12-18: `PASS-WITH-FIXES`.** The plan stays in `active/`.

- **Scope:** WP-H (H0 to H7) as implemented and accepted in the operator's GUI review of
  2026-12-18 (H4 to H7): the contracts, the dependency and release-test slice, BUG-UX-016,
  BUG-UX-019, CR-SVC-66, -67, -70 and -71, leaving the household, several tasks put to sleep
  at once, the printable week and the ranking's periods, with their tests, `l10n/` and the
  documents. Base HEAD `f90bd043` on `feat/alpha6-round`, nothing staged, fingerprint
  `50e259bf4170e9d3` of the 151 changed and new paths before the fixes. Four reviewers in
  parallel; all four returned a valid result. Record:
  [CODE_REVIEW_2026-12-18](../../backlog/archive/CODE_REVIEW_2026-12-18.md#full-interim---cs-plan-092-wp-h).
- **Fixed (28 of 28):** a consent stored the Sunday before its Monday east of UTC and took
  effect a day early (D-092-90); twelve weeks of facts went into unchunked `IN` lists; the
  statement budget held only far from the cutover (a second case, 14 and 17); a consent
  read again the period of the last answer; a reset lost the count of reads in flight; the
  period test read the wall clock; a stale row was refused without a log line; the leave
  had no audit test; three files over the guideline without a row; two long methods of
  `RankingService`; the print heading and the selection's result glued texts together;
  a refused task without a row stayed selected; the expected 403 after leaving was an error;
  the dependency between `PauseHistory` and `PauseProjectionService`; docblocks; and the
  documents (`security.md`, ADR-010, ADR-006, ADR-015, the API reference, the concepts,
  `architecture.md`, `testing.md`). The criterion of FEAT-UX-029 follows D-092-78
  (D-092-92). The visibility rule of cycles is written down (D-092-91).
- **Decisions:** D-092-90 to D-092-92 by the operator, each the recommended option.
- **Gates:** Jest 2875 tests, lint, Stylelint, build and l10n clean; PHPUnit unit 2043 and integration 805 with `--fail-on-skipped` on the canonical stack and on MariaDB, PostgreSQL and SQLite; the browser gate PASSED over 5 projects (53 required specs, 373 tests); backlog, encoding, adapter and whitespace checks green. P4 stays with the final review.
- **Commit:** the review commit carries WP-H with the fixes and the record of the GUI review.
- **Next:** the runtime promotion (the operator's read-only report of the AIO versions) and
  WP-G; no merge or push.

**Full (final), 2026-12-19: `PASS-WITH-FIXES`.** The plan stays in `active/`, because WP-G is
open.

- **Scope:** the whole branch against `master` (`175494e4`): HEAD `89696207`, 12 commits, 487
  files, the working tree clean, fingerprint `57abae5591ea7593`. Four reviewers in parallel;
  all four returned a valid result. They looked at how the parts fit together and read
  completely what came after the interim review of WP-H. Record:
  [CODE_REVIEW_2026-12-19](../../backlog/archive/CODE_REVIEW_2026-12-19.md#full-final---cs-plan-092-due-day-and-derived-cleanliness).
- **Fixed (39 of 40):** an account deleted after its departure stayed on the rows it had caused
  by the id of the ended membership (D-092-95); three mutations decided on the membership from
  before the lock (D-092-96); a reread that arrived during a running one was dropped; the
  figures of Insights after an undo; the ranking's second scroll against a reader who moved on;
  the day of the history after a failing step; the week in which the clocks change; a tick lost
  during a run over several tasks; the ranking's announcement without its period; four browser
  tests that could not fail; the JSON column of the new step on SQLite, found by P4; a mapper
  method without a caller; docblocks, two German texts and the documents.
- **Plan-owned (1):** RF-092-06 for WP-G, the new digest of the pinned PHP image.
- **Decisions:** D-092-95 and D-092-96 by the operator, each the recommended option.
- **Gates:** Jest 2891 tests, lint, Stylelint, build and l10n clean; PHPUnit unit 2047 and
  integration 811 with `--fail-on-skipped` on the canonical stack and on four fresh installs
  (MariaDB, PostgreSQL, SQLite, the AIO row); P4 from `0.8.0-alpha.5` on the same four; the
  browser gate PASSED on the primary row over 5 projects (53 required specs, 373 tests,
  `run-Frz8Pi`; the complete run before it lost one test to a single slow request without a known
  cause, TECH-TRANSPORT-001); backlog, encoding, adapter and whitespace checks green.
- **Commit:** the review commit carries the fixes, the third step and the records.
- **Next:** WP-G, each step with the operator's approval; no merge or push.

**Qualification, 2026-12-19 (WP-G): every test gate passed on `605e398e`; the runtime check
reports one drift, RF-092-07.** The plan stays active for that decision, the export, the
deployment, the record import and the closing review. (Decided and exported the same day,
D-092-100 and D-092-101.)

- **Candidate commit:** `605e398e1c90aaf0342606c11a388bcdc9633b3a` on `feat/alpha6-round`, clean
  tree, 0 behind `master`. It is the third commit of WP-G: `d0743a92` prepared the candidate,
  and the package build then failed twice before an archive existed. The source archive had
  outgrown the 16 MiB buffer of the build script (`768f97ee`), and the stored licence text of the
  icon package belonged to the version before (`605e398e`); each fix has a regression test. No
  app file changed between the three commits.
- **Runtime:** upstream 35.0.4, AIO 15.3.2 with Nextcloud 35.0.4, PHP 8.4.29, APCu 5.1.28,
  phpredis 6.3.0, Redis 8.12.2 and PostgreSQL 18.7, all as in the inventory. The check of
  2026-12-19 12:28 reports `update-needed` for the index of the PHP image alone (RF-092-07).
- **Frontend and style:** Jest 200 suites / 2893 tests, ESLint, docs encoding on `605e398e`;
  Stylelint, l10n, build and php-cs-fixer (0 of 578 files) on `d0743a92`, whose app files are the
  same.
- **Backend matrix `cs092g`:** fresh rows `cs082-cs092g-{mysql,pgsql,sqlite}` on
  `cs082-runtime-35.0.4-local` (`fbfbd716…`) and `cs082-cs092g-aio` on
  `cs082-runtime-35.0.4-aio-local` (`4ed5667d…`, Redis for sessions, cache and locking),
  inventory `de480f1b…`, each verified before its suites. Unit 2047 and integration 811 on all
  four rows, no failure, error or skip.
- **Preservation proofs:** P1 (the same build recreated) `173c21c9` MariaDB, `3e2ff9cf`
  PostgreSQL, `04564fa7` SQLite; P2 (Nextcloud 35.0.3.2 → 35.0.4.3) `a9751eb9`, `072d76fe`,
  `813b5385` and `6ecd2485` on the AIO row; P3 (whole-instance recovery) `e7326b29`, each with 35
  app table snapshots equal. P4 (`0.8.0-alpha.5` from `2fe6cc11` → `0.8.0-alpha.6`, unstamped)
  `07b16947`, `8db5bd82`, `61a94f9d` and `d299fd45` on the AIO row's image: 31 → 34 steps, 34
  other row sets identical in every stored column, one empty table and four empty columns added,
  a second `occ upgrade` without change. The round an undo had left behind was recorded as missed
  once by the first pass after its window (1 of 1, D-092-99).
- **Browser gates,** five projects each, `workers=1`, no retries, 373 tests each (chromium 105,
  chromium-serial-db 201, chromium-scheduling-owner 33, mobile-chromium 17, mobile-webkit 17),
  none failed, skipped or flaky: primary on the canonical stack `run-DLNozN`, AIO row on
  `cs082-cs092g-aio` `run-3iZ1sh`, one after the other on a quiet Docker host.
- **Package:** `test:package:build --verify-reproducible` from the clean candidate:
  `reproducible` (run `run-mxu86qpf`, 625 files). `test:package:smoke` run `run-mxu89zci`:
  `package-qualified` at 2026-12-19T09:46Z on `primary@35.0.4` and `aio@35.0.4` from the same
  extracted archive, setup and six owner cases per row, post-qualification rehash ok.
  `chorestrike.tar.gz` SHA-256
  `c6668fb7e8a91ef1ca41e0b576893d2802b0778734c8c797bb3e534eba4f1f38` (1,772,162 bytes).
- **Handoff (D-092-101):** smoke run `mxu89zci` exported 2026-12-19 as
  `handoff-605e398e1c90-a8eec952-f170-4c46-8d27-0f7cbf190c74`; archive and both manifests
  byte-identical with the qualified run, the exchange's rules read before the export, package and
  notes checked for private content. At the export the source commit was not yet on `master` or
  the public remote.
- **Next (done 2026-12-19 and 2026-12-20):** the operator's deployment and its verified record.

**Deployment record, 2026-12-19 (WP-G), imported 2026-12-20 as preliminary.** The plan stays
active for `0.8.0-alpha.7` and the closing review.

- **Deployment:** `0.8.0-alpha.5` → `0.8.0-alpha.6` on AIO 15.3.2 / Nextcloud 35.0.4, ChoreStrike
  the only updated app, the steps `1039` to `1041` executed, 34 applied steps, 35 app tables,
  every earlier column unchanged except `commands.payload_hash`, the queries as expected. No new
  baseline adoption; the three steps are immutable and pinned. Full record in
  [deployment.md](../../engineering/deployment.md#update-to-080-alpha6-2026-12-19).
- **Verification before import:** the report was read in full and holds no host, account, path or
  infrastructure detail. Checked independently: archive, manifest and identity hashes equal in the
  report, the exchange copy and the local run `mxu89zci`; the three installed SHA-256 equal the
  package manifest and Git at `605e398`; 625 files, 1406 source blobs and 315 directories; no
  change in `lib/` since; the missing job registration, reproduced with the exported package.
- **Not verifiable from here, recorded as operator-reported:** the installation, the snapshots, the
  query results, the log and the state of the job list on the instance.
- **Still open per the report:** the production smoke, a second log check after household use, the
  real-device checklist (CS-PLAN-080) and the release that registers the jobs (RF-092-08).

**Qualification of `0.8.0-alpha.7`, 2026-12-20 (WP-G): every gate passed on `3a279418`.** The plan
stays active for the export, the deployment, its record and the closing review.

- **Candidate commit:** `3a279418b86f3fdd0c163e7b8f91ef12a9d80690` on `feat/alpha6-round`, clean
  tree, 0 behind `master`. Compared with the exported `0.8.0-alpha.6`, the package differs in
  `appinfo/info.xml`, `README.md` and, only in the version and the build time,
  `js/chorestrike-main.js`.
- **Runtime:** `test:runtime:check` reports `current` without drift (upstream 35.0.4, AIO 15.3.2
  with Nextcloud 35.0.4). Images `ce9906c7…` (primary) and `dce42cc4…` (AIO), inventory
  `185f5cb3…` (D-092-103).
- **Frontend and style:** Jest 200 suites / 2903 tests, ESLint, Stylelint, l10n, build, docs and
  backlog checks, php-cs-fixer (0 of 579 files).
- **Backend matrix `cs092h`:** fresh rows on MariaDB, PostgreSQL, SQLite and the AIO row with
  Redis, each verified before its suites. Unit 2047 and integration 812 on all four, no failure,
  error or skip.
- **Preservation proofs,** run from a clone of the candidate commit beside the matrix: P1
  `f5f52531` MariaDB, `5f48899e` PostgreSQL, `5981ac8f` SQLite; P2 (Nextcloud 35.0.3.2 →
  35.0.4.3) `ec354184`, `e22b5b36`, `4e0e09bb` and `1264efbf` on the AIO row; P3 `13b9b114`,
  each of P1 and P2 with 35 app table snapshots equal. P4 (`0.8.0-alpha.6` from `605e398e` →
  `0.8.0-alpha.7`, unstamped) `c8508026`, `acaa0fa8`, `a9728359` and `40108ca4` on the AIO row's
  image: 34 → 34 steps, 36 row sets identical, both jobs registered by the update, and the first
  pass through `cron.php` as expected (D-092-104).
- **Browser gates,** five projects each, `workers=1`, no retries, 373 tests each (chromium 105,
  chromium-serial-db 201, chromium-scheduling-owner 33, mobile-chromium 17, mobile-webkit 17), none
  failed, skipped or flaky: primary on the canonical stack `run-ftYnvP`, AIO row on
  `cs082-cs092h-aio` `run-ZPZXD0`. The primary pass is
  the second complete run on the unchanged commit, alone on the Docker host. The first one,
  `run-0kRaOz`, ran beside the AIO gate and lost "insights renders stats cards, fairness table,
  and activity feed" of `insights-flow.spec.ts` to the closed connection of its seed request,
  before any assertion and absent from the access log (TECH-TRANSPORT-001, folded in).
- **Package:** `test:package:build --verify-reproducible`: `reproducible` (run `run-mxvipkko`, 625
  files). `test:package:smoke` run `run-mxvitvp7`: `package-qualified` on `primary@35.0.4` and
  `aio@35.0.4` from the same extracted archive, setup and six owner cases per row, both
  background jobs registered and started by a real cron run on each row, post-qualification rehash
  ok. `chorestrike.tar.gz` SHA-256
  `732979c9e5f65af4b9e418f0ce615638aa0b35e96bc974d28c67fb4f50445f75` (1,772,236 bytes).
- **Handoff (D-092-106):** smoke run `mxvitvp7` exported 2026-12-20 as
  `handoff-3a279418b86f-8af103e3-0a64-4902-9ab7-87433483d6c1`; archive and both manifests
  byte-identical with the qualified run, the exchange's rules read before the export. At the
  export the source commit was not yet on `master` or the public remote.
- **Next (deployment and record done 2026-12-20 and 2026-12-22):** the operator's deployment and
  its verified record, then the closing review. Merge and push remain separate steps.

**Deployment record, 2026-12-20 (WP-G), imported 2026-12-22 as final.** RF-092-08 is closed; the
plan stays active for the closing review.

- **Deployment:** `0.8.0-alpha.6` → `0.8.0-alpha.7` on AIO 15.3.2 / Nextcloud 35.0.4, ChoreStrike
  the only updated app, no step executed, 34 applied steps, the 35 app tables identical. Both
  jobs registered by the update and running, the cleanliness history filled on each day, the
  first digest delivered. Full record in
  [deployment.md](../../engineering/deployment.md#update-to-080-alpha7-2026-12-20).
- **Verification before import:** the report was read in full and holds no host, account, path or
  infrastructure detail. Checked independently: archive, manifest and identity hashes equal in the
  report, the exchange copy and the local run `mxvitvp7`; 625 files, 1407 source blobs and 315
  directories; the two package manifests differ in exactly the three named files; no change in
  `lib/` between the two commits. The reading of 0 missed rounds and of the skipped digest agrees
  with `WindowService::missedCycles()` and `DigestService`.
- **Not verifiable from here, recorded as operator-reported:** the installation, the comparison, the
  query results, the runs of the jobs, the digest, the smoke and the log on the instance.
- **Not taken over literally:** the report calls the two digest slots of the first passes slots "for
  the same day". The job keeps one slot per member for today and one for tomorrow, and the later
  figures of the report fit that.
- **Closed with it:** the production smoke and the second log check of `0.8.0-alpha.6`.
- **Still open per the report:** a log check under everyday use and the real-device checklist
  (CS-PLAN-080). Not in the report: the weekly receipts after 2026-12-21, the first week that closed
  with the jobs running. The log check and the receipts are part of the field use in RELEASE-002.
- **P4's source stays `0.8.0-alpha.6`:** its fixture checks this very update. Source and fixture move
  together with the next candidate, as for this one (D-092-104).

**Closing Standard B, 2026-12-22: `PASS-WITH-FIXES`.** Closing review; the plan moves to `done/`.

- **Scope:** the whole plan on `feat/alpha6-round`, base HEAD
  `122a93ad4310ea64cb4a1095642745c6fc5e991c`, clean index and worktree, in its pinned worktree.
  The implementation had its final Full review on 2026-12-19 (four reviewers,
  `PASS-WITH-FIXES`), the Full review the criteria ask for. Delta since that review's commit
  `3fd1c17a`: nine commits, 41 files, none under `lib/`, `src/`, `templates/` or `l10n/`; its
  code (the metadata, the package and proof tooling, one new test) was read in full. Record:
  [CODE_REVIEW_2026-12-22](../../backlog/archive/CODE_REVIEW_2026-12-22.md#standard-b-closing---cs-plan-092-due-day-and-derived-cleanliness).
- **Verified:** the 303 paths the manifest names, against `HEAD` (only the two removed or renamed
  components are gone); every test named in section 4; D-092-01 to D-092-108 and Q-092-01 to
  Q-092-14 recorded; RF-092-01 to RF-092-11 resolved; 95 routes; ADR-023 to ADR-025 accepted and
  indexed; the 34 applied steps pinned; the stored evidence of `3a279418` (matrix `cs092h`, the
  browser reports, the first passes of P4, the package qualification).
- **Findings:** RF-092-09 to RF-092-11, all fixed. Outside the plan and routed to the backlog:
  `run-tests.js` without arguments can pass without loading a test (TECH-TEST-018).
- **Decisions (operator):** D-092-107 and D-092-108.
- **Backlog:** 23 owning items archived. Open remain TECH-RUNTIME-004 (the check in CI),
  TECH-DEPS-001 (the majors) and RELEASE-002 (later stages, with CS-PLAN-080).
- **Gates:** Jest 200 suites / 2903 tests, `npm run lint`, `stylelint`, `l10n:check-keys` (1494
  keys), `backlog:check`, `docs:encoding`, `agents:check`, `test:runtime:validate`, php-cs-fixer.
  `test:runtime:check` was `current` at the start and reports `moved-php-image` since the index of
  the PHP tag gained a platform no row runs (TECH-RUNTIME-004). PHPUnit on Nextcloud 35.0.4 with PostgreSQL: unit 2047, integration 813, the
  latter in four parts on separate databases; the first run had the one failure of RF-092-11,
  and that part passed on a fresh database after the fix. The three affected test classes also
  passed on MariaDB, SQLite and the AIO row.
- **Not repeated:** the browser gates, the proofs, the package smoke and the complete suites on
  the other rows. Only the metadata and two tests changed since `3a279418`; the next candidate
  runs them all.
- **Transition:** `active/` to `done/`. The worktree stays while it holds the qualified runs and
  the proof evidence and serves the canonical stack. One scoped review commit; no merge, push or
  tag.
