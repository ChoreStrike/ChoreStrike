# Code Review Record — 2026-12-17

## Full (interim) - CS-PLAN-092 WP-C and WP-D

**Outcome:** `PASS-WITH-FIXES`. The plan stays in `active/`.

### Scope and capture

- Tier: Full, interim, owning plan
  `docs/plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md`. Four read-only
  reviewers in parallel: correctness, architecture, security and data flow, performance and
  code quality. All four returned a valid result.
- Base HEAD `c8be124b` on `feat/alpha6-round` in its pinned worktree; nothing staged;
  fingerprint `396486f4` of the uncommitted diff with the untracked files after the
  fixes. The package has 50 changed paths, fourteen of them untracked.
- WP-C, the catalog (FEAT-UX-043): `lib/Templates/TaskTemplates.json` and `RoomTypes.json`,
  `TemplateService`, `scripts/check-l10n-keys.js`, the setup store and
  `Tasks/TaskTemplateFill.vue`. WP-D, the first statistics (FEAT-UX-058):
  `RegularityService`, `RegularityController`, `CycleMapper::findClosedSince()`,
  `appinfo/routes.php`, the store and the utility `regularity.js`,
  `Insights/TaskRegularity.vue`, `RegularityRow.vue` and `InsightsView.vue`. With them the
  unit, integration and browser tests, `l10n/`, the new concept
  `household-statistics.md`, `house-setup-and-templates.md`, the API reference, the user
  guide, `ui-use-cases.md`, `architecture.md`, `testing.md`, the test-id conventions, the
  plan and the tracking files.

### Findings

46 findings in four reports, 41 after merging what two tracks both found. The table groups
related ones: its 31 rows hold the 41.

| ID | Severity | Area | Issue | Resolution |
|---|---|---|---|---|
| F1 | major | `RegularityService`, the definitions | A miss counted on the last day of its window, but a fixed cycle is only missed once its next window opens. A monthly task with a short window is recorded about four weeks after that day, so its misses never reached the four-week view, and the statistics looked more regular than the household was | Operator: a miss counts on the day it was recorded (D-092-48); the read bounds missed cycles by that day; integration test with the monthly case and both edges of the period |
| F2 | minor | `RegularityService::outcomeOf()`, `CycleMapper::findClosedSince()` | The day of a completion was worked out from its instant in the cycle's zone. The class of the completion, and so *late*, is decided from the stored work day, which a date correction moves: one row was decided from two day sources | The read takes the work day and bounds done cycles by it; the zone conversion, the objects it built per cycle and the second day source are gone; unit and integration tests (a backdated completion) |
| F3 | minor | `RegularityController` | The period was only checked in the service, and the catch that turned its exception into a `400` covered the membership check and every read: an argument error from elsewhere on the path would have reached the client as a validation message | Operator: refused at the controller before anything is read (D-092-50); only that answers `400`; controller tests for both |
| F4 | minor | `household-statistics.md` | A task with one assignee has a row that is in effect that person's record, also for a cycle missed during an absence; the concept did not consider it | Operator: shown like every task, to whoever sees the task in the task list (D-092-49); the concept says so |
| F5 | minor | `CycleMapper::findClosedSince()` | No index serves the bound of the read; it walks the closed cycles of the house on every open of Insights | Plan-owned for WP-S (RF-092-04); the concept and the service state the cost |
| F6 | minor | `RegularityService::taskRows()` | It repeated `RoomTaskReadService::getHouseRoomTasks()` with the mapper injected for one call | It calls that read; the mapper dependency is gone |
| F7 | minor | D-092-45, the concept | Both said bonus and sleeping tasks do not count; a task that sleeps now keeps the row of the cycles it closed before | Worded as implemented; integration test |
| F8 | minor | `TaskRegularity.vue`, the store | The switch started on four weeks while the kept answer of twelve still showed; `loading` was written and never read, so nothing marked the lists busy | The section starts on the period the kept answer shows; `aria-busy` while a read runs; component test |
| F9 | minor | `RegularityTest` | The fixture took the day in `setUp` and the service read the clock again: a run across midnight would have failed | The test passes one instant |
| F10 | minor | `RegularityServiceTest`, `RegularityTest` | Nothing pinned that a completion on the first day of the period counts | Integration test of both sides of the first day, for done and for missed cycles |
| F11 | minor | `RegularityTest` | Only a private task seen by its owner and an adult was covered | Owner-only and private tasks in the rows and category figures of the owner, an assigned member and a child |
| F12 | minor | `l10n/de.json` | *Feed the plants* read as animal feed in German; the text is copied into the saved task | "Die Pflanzen düngen." |
| F13 | minor | route ledgers, backlog | The API reference and `ui-use-cases.md` did not record the new route; the status line of FEAT-UX-043 still listed delivered parts as open; FEAT-UX-058 named the occurrence history as its source; the concept named the section differently from the interface | Updated |
| F14 | nit | catalog, service, store, picker | Identifiers and the API said `theme`, every text said topic | `topic` and `topics` throughout, also in the catalog file and the API |
| F15 | nit | `TemplateService` | The task catalog was read and decoded twice per catalog request | One decode per file; the path is a constant |
| F16 | nit | `CycleMapper::findClosedSince()` | An `ORDER BY` nothing depends on | Removed |
| F17 | nit | `RegularityService` | The name tie-break compared bytes: lower case and umlauts after `Z` | `strnatcasecmp`; unit test |
| F18 | nit | `RegularityService`, the controller | Constants without a docblock; the message hard-coded the periods | Docblock; the message takes the periods from the constant |
| F19 | nit | `appinfo/routes.php` | The route stood inside the ranking group and split its comment from its routes | Beside the other reads of the house |
| F20 | nit | the store | The stale-read counter was called `generation`; its siblings say `requestSeq` | Renamed |
| F21 | nit | `RegularityRow.vue` | The bar's accessible name repeated the name and the counts that stand in text beside it | The bar is hidden from assistive technology; the text carries the counts |
| F22 | nit | `RegularityRow.vue`, `TaskRegularity.vue` | The outline of *missed* was a raw border, not the design token of a track | `--cs-graphic-track-outline` |
| F23 | nit | `TaskTemplateFill.vue` | A refused read of the kept level was swallowed without a log line | `logger.warn`; component test |
| F24 | nit | `l10n/de.json` | Three template texts were unidiomatic, the hint of the section hard to parse, *Zeitraum* meant both a cycle's window and the evaluation period, and the group of room types was labelled *Rooms* | Reworded; *Auswertungszeitraum*; the group is *Room types* |
| F25 | nit | `insights-flow.spec.ts` | The scenario could have picked a bonus or sleeping task, whose completion closes no cycle | It picks a task with a cycle key |
| F26 | nit | `release-task-templates.spec.ts` | The kept level was asserted on the same component instance, which shows the value in memory | Asserted in a new form after a reload |
| F27 | nit | `architecture.md`, the plan | The controller list lacked the new controller; the manifest lacked ten touched files | Added |
| F28 | nit | `TaskRegularity.vue`, `RegularityRow.vue` | The four fills are defined in both components | Not changed: two places, and a comment names the other; a third gets shared classes |
| F29 | nit | `RegularityService::taskRows()` | The visibility read covers every room task of the house, also those without a closed cycle in the period | Not changed: it is the one read every list uses, at five statements whatever the period |
| F30 | nit | `InsightsView.vue` | The section mounts after the two reads of the page, so its read starts after them | Not changed: the section stands below the first screen, and its own read and error state stay separate |
| F31 | major, as reported | `TaskRegularity.spec.js` | Reported as a red test: the expectation left out outcomes at zero | No defect: the figures were changed to name only what occurred while the track was reading; code, component test and browser scenario agree and are green |

Found before the review, in the first browser run: a template comment before the root element
made `RegularityRow` a fragment in the built app, which dropped the caller's `data-testid`
without a warning while Jest still saw it. The comment moved inside the root, and the test-id
conventions name the trap.

Security and data flow, beyond F3 and F4: the route is `@NoAdminRequired`, resolves the house
and the member on the server and checks membership before any read; the statement binds every
value and is scoped to the house of the cycles; task rows and category figures come from the
visibility read every task list uses, so a hidden task shows in neither; task, room and
category names reach no `v-html`; the browser keeps only the chosen level. Nothing in the change
resets or drops a persisted fact, and no migration step was added.

Open after the review: none in WP-C and WP-D. Plan-owned for WP-S: RF-092-04 (F5).

### Decisions

The operator's four answers of 2026-12-17, each the recommended option; a security finding is
not fixed without one: a miss counts on the day it was recorded (D-092-48, F1); every member
sees the statistics of the tasks they see, also of a task with one assignee (D-092-49, F4); the
period is refused at the controller (D-092-50, F3); the picker starts in Putzteufel and the
browser keeps the choice, with no stored level of the household (D-092-43). Taken in the
review: D-092-45 to D-092-47 as amended. Open for the operator's look at the interface, not
for this review: the two household templates that also show under their topic (D-092-42).

### Gates

On the reviewed and fixed state: Jest 2737 in 189 suites; ESLint; Stylelint; the production
build; `l10n:check-keys` (1404 keys); PHPUnit unit 1965; integration 769 without a skip on the
canonical stack (PostgreSQL 18.6) and on the MariaDB 11.8.6, PostgreSQL and SQLite rows of the
provider matrix; `php-cs-fixer` (dry run, no file to fix); `backlog:check` with its link
check, `docs:encoding`, `agents:check`, `git diff --check`, LF endings. The browser gate passed with 365 tests in five
projects and no skip (`run-J8ViMo`); it has two tests more than after WP-E, the picker with its
level switch and topics and the statistics section. A first run (`run-0pC4I7`) failed in one
test: the household journey still expected the wizard's task counts of the old catalog (8, 5
and 13; now 11, 6 and 17). The new integration test of the monthly miss was run with the old
bound, the window's end, and failed.

### Transition

None: the plan stays in `active/`. One scoped review commit on `feat/alpha6-round`; no merge or
push.
