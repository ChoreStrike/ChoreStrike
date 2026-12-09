# Code Review Record — 2026-12-09

## Full (interim) - CS-PLAN-092 WP-A

**Outcome:** `PASS-WITH-FIXES`. The plan stays in `active/`.

### Scope and capture

- Tier: Full, interim, owning plan
  `docs/plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md`. Four read-only
  reviewers in parallel: correctness, architecture, security and data flow, performance and
  code quality. All four returned a valid result.
- Base HEAD `3924416d` on `feat/alpha6-round` in its pinned worktree, 0 behind `master`; index
  empty; 47 modified and 2 untracked files at capture (fingerprint of the tracked diff
  `73339933` for code and tests, `00258148` for the documents).
- WP-A (FEAT-UX-072): `SuggestionPlanner`, `TodayRows`; `windowLabels.js`, `taskDisplay.js`,
  `taskFilters.js`, `taskGrouping.js`, `calendarAgenda.js`, `todaySections.js`; `TaskRow.vue`,
  `TaskRowDetails.vue`, `TaskWindowNote.vue`, `CalendarAgenda.vue`, `TaskManager.vue`,
  `TodayView.vue`, the help texts; `l10n/`; the unit, integration and browser tests with the
  gate manifest; ADR-023, the API reference, the user guide, two concepts, the plan and the
  tracking files.
- The unwired start of WP-B was read with it: `CleanlinessService`, its test,
  `WindowService::anchorKey()` and ADR-024. WP-B gets its own interim review once it is wired.
- The operator's GUI review of WP-A preceded the review (2026-12-09): accepted, with a shorter
  buffer label (D-092-12) and the order of the rows of *Today* (D-092-18).

### Findings

| ID | Severity | Area | Issue | Resolution |
|---|---|---|---|---|
| F1 | major | `taskDisplay.js` `dueClass()` | A second copy of the due-state rule that never checked the window's end: on a page left open over midnight a row read *Due today* under the class and the group of the buffer | `dueClass()` reads `dueDayState()`; regression case in `taskDisplay.spec.js` |
| F2 | minor | `TodayRows`, `todaySections.js` | The order of D-092-18 was made on the server for two groups, but the client's filter builds the sections: under *My tasks* a row suggested to someone else stood before the viewer's own buffer work | The client orders both sections by `dueDayState()` (`todaySections.js`, two cases); the read keeps its order |
| F3 | minor | `TodayRows::suggestedTo()` | A child's limit cut by overload alone, so the documents promised more than the code did | The limit ranks fitting work before overload and inside both the buffer first; ADR-023, the API reference and `architecture.md` say exactly that; two cases in `TodayRowsTest` |
| F4 | minor | `CalendarAgenda.vue` | A third copy of the rule in the template; an entry without a due day would have carried the buffer accent | `buildAgendaDays()` marks an entry with `dueDayState()`; the template binds the marks; `windowRangeLabel()` takes the entry's due day |
| F5 | minor | `color-contrast.spec.ts` | The probe tasks were removed only after a passing assertion; a failure left them in the pool's shared database | Removed in `finally`, without throwing, and asserted softly |
| F6 | minor | `CleanlinessService::fixedPoints()`, ADR-024 §1 | For a fixed task that was never done the code and the ADR's wording differed (first rule day from the anchor on against the current cycle), without a test | D-092-19: the code's reading holds; ADR-024 says so; a case in `CleanlinessServiceTest` |
| F7 | minor | `architecture.md`, `testing.md`, API reference, `energy-and-balancing.md`, user guide, plan | The planner's description was the alpha.5 one; the member order, the overload day, the symmetric window of a suggestion entry and the new tests were missing; the plan's WP-A list named superseded wording | Updated |
| F8 | nit | `LiveSuggestionTest` | The preferred-day case could not fail on the due-day bound: every day had the same energy | The preferred buffer day is the roomier one |
| F9 | nit | `CycleCommandQueryBudgetTest` | The date budget is an upper bound whose statement count depends on the weekday | Older than WP-A and outside its scope: TECH-TEST-017 |
| F10 | nit | `SuggestionPlanner::choose()`, `TaskRow.vue`, `taskGrouping.js` | The due day was derived once per candidate; a row computed today's key and its due class more than once per render; `groupByDue()` classified every row once per class | Hoisted; computed once per row; one pass |
| F11 | nit | `CleanlinessService` | `curve()` did not document `$day`; `roomValues()` did not say what a caller must batch; `unbounded()` rebuilt a `CycleRule` outside it | Documented; `CycleRule::withoutEnd()` |
| F12 | nit | `CleanlinessService::fixedPoints()` | It repeats the start of `WindowService::fixedCycles()`, and `anchorKey()` is public only for it | Plan-owned: RF-092-01, with the wiring of WP-B |
| F13 | nit | `l10n/de.json` | "due day" read *Fälligkeitstag* in the opened row and *Fälligkeit* in the form; the calendar said "fällig Mi." where a row says "Fällig am Mi." | *Fälligkeitstag* and "fällig am" throughout |
| F14 | nit | `windowLabels.js` | The exported state constants had no reader | `taskDisplay.js`, `todaySections.js` and `calendarAgenda.js` use them |
| F15 | nit | `TaskRow.vue`, `taskDisplay.js` | 350 and 333 lines against the guideline of about 300 (316 and 321 before) | Not changed: the growth is the styles of the due states and the row has no second part that stands on its own |

Security and data flow: no finding. No route, controller or permission changed; the rows a
viewer or a child can read are the same as before.

Open after the review: RF-092-01 in the plan (WP-B). Routed to the backlog: TECH-TEST-017.
BUG-UX-019 was found while preparing the GUI review and is older than WP-A.

### Decisions

D-092-12 to D-092-16 accepted by the operator in the GUI review, D-092-12 with the shorter
buffer label; D-092-18 from the same review, refined by F2 and F3 (the client orders the
sections, a child's limit follows the same order). D-092-19 taken in this review for WP-B and
open to its GUI review with D-092-06. No question was left for the operator.

### Gates

On the reviewed and fixed state: Jest 2699 in 186 suites; ESLint; Stylelint; the production
build; `l10n:check-keys` (1309 keys); PHPUnit unit 1920 and integration 735 on the canonical
stack; `composer cs:check`; `backlog:check` with its link check, `docs:encoding`,
`agents:check`, `git diff --check`, LF endings. The browser gate passed with 363 tests in five
projects and no skip (`run-LK1ecM`). The run before it (`run-n8euAS`) failed one scenario: the
test's own GET `/users/current` in `core-household-journey.spec.ts` ended in `socket hang up`
before its assertion and never reached the web server (TECH-TRANSPORT-001, folded in); the
other four projects passed. Before the review fixes the same gate had passed on the GUI-review
state (plan, WP-A).

### Transition

None: the plan stays in `active/`. One scoped review commit on `feat/alpha6-round`; no merge or
push.
