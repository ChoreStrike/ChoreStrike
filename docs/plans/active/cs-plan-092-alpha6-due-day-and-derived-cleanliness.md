# CS-PLAN-092: 0.8.0-alpha.6 — Due Day as the Target, Derived Cleanliness and Everyday Polish

> **Status:** Active — Standard A `PASS-WITH-FIXES` 2026-12-08 on `feat/alpha6-round`,
> Q-092-01 to Q-092-07 answered by the operator (each the recommended option); WP-0 written
> 2026-12-08 (ADR-023, ADR-024, concepts, API reference; D-092-05 to D-092-09); WP-R implemented
> 2026-12-08 (the check reads AIO's floating tags, the read-only token in CI, the in-range dependency
> slice; D-092-10), the runtime promotion moved before the final review (D-092-11). Interim
> Standard B of WP-0 and WP-R `PASS-WITH-FIXES` 2026-12-08 (Q-092-08, Q-092-09). WP-A implemented
> 2026-12-09 (D-092-12 to D-092-18) and accepted by the operator in the GUI review of the same day,
> with a shorter buffer label (D-092-12) and the order of *Today* (D-092-18); interim Full review
> of WP-A `PASS-WITH-FIXES` 2026-12-09 (RF-092-01 open for WP-B). WP-B is started and not wired
> yet (D-092-17, D-092-19). This plan covers the part of `0.8.0-alpha.6` without a schema step. The schema part
> joins the same release later by an amendment of this plan (WP-S, D-092-02).
> **Effort:** L — about 25–32 engineering days, plus the operator's GUI review and the release
> steps, each with its own approval
> **Priority:** P2
> **Depends on:** `0.8.0-alpha.5` on the retained baseline in production (deployed 2026-11-24);
> the production AIO on v15.2.0 since 2026-12-07 (operator, 2026-12-08)
> **Related backlog items:** WP-R TECH-RUNTIME-004 (new), TECH-DEPS-001 (in-range slice) ·
> WP-A FEAT-UX-072 (new) · WP-B FEAT-UX-071 · WP-C FEAT-UX-043 (catalog part) · WP-D FEAT-UX-058
> (first evaluations) · WP-E BUG-I18N-002, BUG-API-002, BUG-UX-018, BUG-SEC-004, CR-SVC-69 ·
> WP-G RELEASE-002 (`0.8.0-alpha.6` slice) · **reserved for WP-S:** FEAT-UX-055 and the stored
> daily cleanliness of FEAT-UX-058's chart · **not in scope:** the majors of TECH-DEPS-001,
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
6. **WP-S Schema part (reserved):** planned by an amendment with its own Standard A before it
   starts (D-092-02).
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
  past its due day is put to the operator's GUI review of WP-B.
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

- **D-092-17 A rule step is measured forward:** *c* of a cycle that no completion anchors
  (D-092-08) lies as many days before *X1* as *X2* lies after it. A fixed rule has no rule day
  before its anchor and a month step has no single length, so the distance to the next due day
  is the one step every rule defines (ADR-024 decision 1).
- **D-092-19 A fixed task that was never done does not start the curve again:** its *X1* is the
  first rule day from the anchor on, not the latest cycle the window derivation has moved to.
  A weekly task created three weeks ago and never done is at 0, as an after-completion task
  would be and as a done task is whose later rule days were missed. Rejected: the current
  cycle's centre, which would hold a neglected task between 50 and 100 for good. ADR-024
  decision 1 says so now; found in the interim review of WP-A, and open to the GUI review of
  WP-B with D-092-06.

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
  `houseHealth`, `cleanRooms` and `dirtyRooms` fields carry the derived values; payload shapes
  unchanged except that a room without counted tasks sends `null`. The clean threshold of 50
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

**Started 2026-12-09, not wired yet.** `CleanlinessService` holds the curve, the rule of which
tasks count, the weighted mean of a room, the mean of rooms, the rounding and the threshold
(`CleanlinessServiceTest`, D-092-17 and D-092-19); `WindowService::anchorKey()` is public for
it (RF-092-01) and `CycleRule::withoutEnd()` yields the due day after a bounded rule's last
cycle. No payload
reads it yet: the serialization, the statistics, the removal of the reset and the frontend
follow after the interim review of WP-A.

### WP-C Catalog (FEAT-UX-043, catalog part)

- First a content proposal for the operator: the Putzteufel superset with equal or higher
  frequencies, sets for pets and garden, and candidates (plants, laundry, car/bike); the
  operator picks before code.
- `lib/Templates/TaskTemplates.json`, `TemplateService`, the level switch in
  `TaskTemplateFill.vue` (default: the level the setup wizard chose), `l10n/` and the template
  `.pot`.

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

### WP-E Defects (as the backlog items state)

- BUG-I18N-002: one shared rule for placeholders rendered as Vue text (`escape: false`), no
  `v-html`.
- BUG-API-002: both member routes accept the user IDs Nextcloud allows; the client encodes.
- BUG-UX-018: the two corrections of a fixed rhythm, tested on PostgreSQL, MySQL and SQLite.
- BUG-SEC-004 with CR-SVC-69 (same erasure transaction): receipt hashes no longer derivable from
  an erased user ID while existing receipts keep replaying; the coin-factor and cycle rewrites
  of the erasure are batched and filtered.

### WP-S Schema part (reserved)

Planned by amendment (D-092-02). Until then nothing in WP-0..WP-E adds a migration step.

### Runtime promotion (before the final review, D-092-11)

The inventory and the derived compose/environment files move to the AIO release in production
and the latest upstream stable of that day; the exact AIO components come from the operator's
read-only report (`php -v` in the Nextcloud container, `redis-server --version`, `postgres
--version`). Both rows are rebuilt and requalified (backend suites and browser gate), and
`test:runtime:check` reports `current`.

### WP-G Release (RELEASE-002 slice)

Candidate commit, full gates on both rows, the four-row matrix, proofs P1–P4 (P4: populated
`0.8.0-alpha.5` → `0.8.0-alpha.6`), reproducible package build and smoke, changelog, the private
handoff with limitations derived from the candidate, export, deployment by the operator, record
import. Each step needs the operator's approval; nothing lands on `master` between qualification
and deployment.

## 4. Tests

| WP | Unit (PHPUnit / Jest) | Integration (Docker) | Browser (Playwright) |
|----|-----------------------|----------------------|----------------------|
| R | parser: floating and exact pins compared at their precision (D-092-10), fail closed, token sent only to `api.github.com`; existing runtime specs | `test:runtime:validate`; `test:runtime:check` against live metadata (drift until the promotion, `current` after it) | full gate on both promoted rows (D-092-11) |
| A | `windowLabels.spec.js` (each state, week boundary), `TaskRow`, `taskDisplay`, the task-list grouping and filter specs (`taskFilters`, `TaskGroupList` by due date) for the new buffer class, `CalendarAgenda`, `TaskWindowNote`; `SuggestionPlannerTest` (due day before preferred buffer days, buffer only when nothing fits, overload on the centre or today, team and child limits unchanged) | `SuggestionServiceTest`, `WorkflowQueryBudgetTest` unchanged | *Today* due-day and buffer badges, calendar mark, mobile projects |
| B | `CleanlinessServiceTest`: after completion, fixed weekday, month day clamped, never done, postponement ignored, absences ignored, excluded task kinds, a bounded rule's last cycle, priority weights, rooms without tasks, rounding, threshold 50 on the rounded value; `DangerZoneSettings`/`HouseSettings` specs and `house.spec.js` without the reset | every route that returns a room carries the derived value (completion and undo included); room, floor and house payloads on all providers; query budget of the list and Insights reads; `POST /house/reset` answers 404; `HouseServiceTest`, `HouseControllerIntegrationTest`, `OwnerCommandAuthorizationTest` and `RoomReplayConcurrencyTest` without `resetHouse()` | Tasks by room headings, Insights cards, a completion updates its room's value; `settings.spec.ts` and `room-management.spec.ts` without the reset |
| C | catalog invariants (superset, frequencies ≥, keys translated), `TemplateServiceTest`, picker spec | template fill into the form | template picker with the switch |
| D | evaluation definitions, due day from the stored window, visibility filter in task and category figures | route and membership checks on all providers; query budget over 12 weeks | Insights section |
| E | per item: entity escaping cases, route patterns, the two corrections, receipt hash, batched erasure | three providers for BUG-UX-018; erasure statement count | member edit with a space and an apostrophe |
| G | — | four-row matrix, P1–P4 | complete gates on both rows, package smoke |

The light and dark contrast of the buffer accent is checked by `color-contrast.spec.ts`.
`npm test`, `npm run lint`, `l10n:check-keys`, `backlog:check`, `docs:encoding`, `agents:check`
and the backend suites stay green at every review commit.

## 5. File Manifest

Expected; the interim reviews record the exact set.

```
new:      docs/adr/ADR-023-due-day-as-the-target.md
new:      docs/adr/ADR-024-derived-cleanliness.md
new:      lib/Service/CleanlinessService.php
new:      lib/Service/RegularityService.php (WP-D, name open)
new:      src/components/Insights/TaskRegularity.vue (WP-D, name open)
new:      tests/unit/Service/CleanlinessServiceTest.php and the integration and spec files above
modified: scripts/test-runtime.js, .github/workflows/runtime-check.yml, docker/test-runtime.json,
          tests/unit/scripts/testRuntime.spec.js
modified: package.json, package-lock.json
modified: src/utils/windowLabels.js, src/utils/taskDisplay.js
modified: src/components/Tasks/TaskRow.vue, CalendarAgenda.vue, CalendarDayCell.vue,
          TaskWindowNote.vue, TaskGroupList.vue, TaskTemplateFill.vue
modified: src/components/Insights/HouseStatsCards.vue, src/views/InsightsView.vue,
          src/components/Settings/DangerZoneSettings.vue, src/store/rooms.js
modified: lib/Service/SuggestionPlanner.php, RoomService.php, FloorService.php,
          HouseService.php, TemplateService.php, CommandService.php,
          AccountErasureService.php
modified: lib/Service/CompletionReadModel.php, lib/Service/TestDataService.php
modified: lib/Controller/HouseController.php, RoomTaskController.php, appinfo/routes.php
modified: lib/Db/Room.php, lib/Db/CompletedTaskMapper.php, lib/Db/CycleMapper.php
modified: src/store/house.js; the tests named in §4 that use the reset
modified: lib/Templates/TaskTemplates.json, l10n/de.json, l10n/en.json,
          l10n/templates/chorestrike.pot
modified: docs/concepts/simplified-core.md, gamification-and-rewards.md,
          house-setup-and-templates.md; docs/api/README.md; docs/user-guide.md;
          docs/engineering/testing.md, deployment.md; CHANGELOG.md;
          docs/adr/ADR-014, ADR-021, ADR-022 (notes only), docs/adr/README.md;
          docs/concepts/energy-and-balancing.md, ui-use-cases.md
```

## 6. Implementation Order

1. Standard A; questions Q-092-01..07 answered; plan to `active/` (done 2026-12-08).
2. WP-0, then WP-R (the check, the token, the dependency slice; the rows move in step 8,
   D-092-11); interim review.
3. WP-A with the operator's GUI review; interim review.
4. WP-B with the operator's GUI review; interim review.
5. WP-E; interim review.
6. WP-C after the operator picked the content; WP-D; interim review.
7. WP-S by amendment and its own Standard A; implementation; interim review.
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
| A dependency bump changes bundled behaviour | Low | In range only; full browser gates in WP-G; majors stay in TECH-DEPS-001 |

## 8. Acceptance Criteria

- [ ] *Today*, the task list, the calendar and the form name the due day; the buffer reads as a
      buffer; red stays for an ended window (FEAT-UX-072).
- [ ] The suggestion follows Q-092-02 as answered.
- [ ] Task, room, floor and house cleanliness follow ADR-024; every room payload carries the
      derived value and the stored one is no longer shown; Q-092-03..07 implemented as answered
      (FEAT-UX-071).
- [ ] The operator accepted WP-A and WP-B in their GUI reviews.
- [ ] The runtime check reads AIO's floating pins and reports `current` against live metadata
      in CI; the inventory names the AIO release in production and the latest upstream stable at
      the promotion (D-092-11); the advisories of WP-R are resolved in range.
- [ ] Catalog content as picked by the operator; the level switch works in the picker
      (FEAT-UX-043).
- [ ] Insights shows the first evaluations; the definitions are written down (FEAT-UX-058,
      first part).
- [ ] BUG-I18N-002, BUG-API-002, BUG-UX-018, BUG-SEC-004 and CR-SVC-69 meet their criteria.
- [ ] WP-S planned and delivered, or explicitly rescoped by the operator.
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

- [ ] **RF-092-01 (WP-B, interim review of WP-A, nit):** `CleanlinessService::fixedPoints()`
      repeats how `WindowService::fixedCycles()` finds the start of the fixed-rule walk, and
      `WindowService::anchorKey()` is public only for it. Give `WindowService` one helper for
      "the first rule day that is not done yet" when WP-B wires the derivation, and make
      `anchorKey()` private again if nothing else needs it.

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
