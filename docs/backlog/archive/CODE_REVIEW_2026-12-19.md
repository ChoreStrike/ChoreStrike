# Code Review Record — 2026-12-19

## Full (final) - CS-PLAN-092 due day and derived cleanliness

**Outcome:** `PASS-WITH-FIXES`. The plan stays in `active/`, because WP-G (the release) is
still open.

### Scope and capture

- Tier: Full, final, owning plan
  `docs/plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md`. Four read-only
  reviewers in parallel: correctness, architecture, security and data flow, performance and
  code quality. All four returned a valid result.
- The whole branch `feat/alpha6-round` in its pinned worktree against `master` (`175494e4`):
  HEAD `89696207`, 12 commits, 487 files, the working tree clean at the capture;
  fingerprint `57abae5591ea7593` of the diff.
- WP-0 to WP-E, WP-S, WP-H and the runtime promotion. The work packages had their own
  interim reviews, so the tracks looked at how the parts fit together and read completely
  what came after the last interim review (the promotion, the ranking's scroll, the browser
  test helper).

### Findings

46 findings in four reports, 38 after the duplicates across tracks; F39 and F40 came from
the gates of the fixes.

| ID | Severity | Area | Issue | Resolution |
|---|---|---|---|---|
| F1 | minor | `AccountErasureService` | Whoever left the household and deleted the account later stayed on the rows they had caused by the id of the ended membership, and their medals stayed. Only their own wallet and user id were cleared | Operator: fix now (D-092-95). The wallet keeps the ids of ended memberships, the erasure treats them like the current one, the step `Version1041` fills them for members who left earlier; tests of the erasure after two departures and of the step |
| F2 | minor | `RoomTaskService::deleteRoomTask()` | Membership, role and visibility were decided before the house lock | Operator: fix all three (D-092-96). `AuthorizationService::liveMember()` under the lock, with role and visibility; `LostAccessGuardsTest` |
| F3 | minor | `PreferenceService::updateOwnPreferences()` | The same; a first save after a removal left a row without a member | As F2 |
| F4 | nit | `ChecklistService::toggleItem()` | The same for a tick | As F2 |
| F5 | minor | `task-model-and-sync.md` | An erasure was said to forget payload hashes | The update did that once (`Version1040`) |
| F6 | minor | `store/roomTasks.js` | A reread that arrived during a running one was dropped with what it asked for, for example the rows after several tasks were put to sleep | It joins one following reread; three store tests |
| F7 | minor | `InsightsView.vue` | After an undo in the activity list the figures, the chart, the regularity and the ranking kept their old values | All of them are read again, the ranking also after a corrected split; view tests |
| F8 | minor | `InsightsView.vue` | The second scroll to the ranking pulled back a reader who had moved on | Wheel, touch, pointer or key ends it; component test |
| F9 | nit | `TimelineJob` | A failure in an earlier step skipped the day of the cleanliness history, which no later pass can fill in | The day is recorded in any case and the failure still reaches the job runner; unit test |
| F10 | nit | `RankingService`, `WeeklyGoalService` | Seven days added to a moment in UTC are an hour off in the week the clocks change; a consent given in that autumn week stored the Sunday | `CalendarService::nextWeekStart()` counts in the house's zone; unit tests over the change |
| F11 | nit | `TaskSelectionBar.vue` | A task ticked while several others were being put to sleep lost its tick | Only the changed tasks leave the selection; test |
| F12 | nit | `CleanlinessHistoryTest`, `RegularityTest` | The fixture day came from the clock, the services read it again | The pinned day of TECH-TEST-017 |
| F13 | minor | `RankingPanel.vue` | The live region did not name the period, so a switch could stay silent for a screen reader | It names the period; component test |
| F14 | minor | `error-handling.spec.ts` | Assertions that could never fail | Real ones against the seed and the page |
| F15 | minor | `leaderboard.spec.ts` | The medal check passed without a medal | The medals come from a fixed answer and have to show |
| F16 | minor | `workflow-state-reconciliation.spec.ts` | The superseded read carried the same rows as the newer one | The held answer is empty, so an overwrite fails the test; no fixed wait |
| F17 | nit | `fast-core-tests.spec.ts` | Up to four console errors passed | None passes, page errors included |
| F18 | minor | `release-test-plan.md` | No row for the additions of `0.8.0-alpha.6` | Rows for each of them |
| F19 | minor | `docs/api/README.md` | The cost of the ranking over 12 weeks was promised without its condition | The condition (the cutover more than a year back) with the other number |
| F20 | minor | `household-statistics.md` | Six statements for the history read | Seven (D-092-84) |
| F21 | minor | `RegularityService` | The docblock described the read before its index | Rewritten |
| F22 | minor | `gamification-and-rewards.md` | Task Pass and approvals were still said to have owners in the backlog | Closed by decision (D-092-75) |
| F23 | minor | `docs/README.md` | `simplified-core.md` was called not implemented | Its state as shipped |
| F24 | minor | the plan's manifest | WP-H was still *expected* | The exact sets of WP-H, the promotion and this review |
| F25 | minor | `deployment.md` | The test environment named the runtime before the promotion | 35.0.4, 8.4.29, 18.7 |
| F26 | nit | `architecture.md` | Two rows and the narrative of the size inventory | Measured again |
| F27 | nit | `architecture.md` | The source tree missed the units of this round | Added |
| F28 | nit | `architecture.md` | The precedence of absences was placed in `PauseProjectionService` | `PauseHistory` |
| F29 | nit | `docs/api/README.md` | The route history missed `POST /users/leave` | Added |
| F30 | nit | `docs/api/README.md` | The audited operations still named the reset | Removed |
| F31 | nit | `docs/adr/README.md` | ADR-015 without its amendment | Added |
| F32 | nit | ADR-022 | The stored format missed the entry of the known room tasks | Added |
| F33 | nit | `gamification-and-rewards.md` | The ranking described by the week only | The periods and where a member's weeks begin |
| F34 | nit | `ui-use-cases.md` | UC-16 without the two new sections | Added |
| F35 | nit | `development.md` | The lock table missed the leave | Added, with the rereads of F2 to F4 |
| F36 | nit | `RoomDayMapper::findDay()` | No caller in production | Removed |
| F37 | nit | `HouseUser` | Comments named the retired reset | Rewritten |
| F38 | nit | `l10n/de.json` | Two texts used the formal address | *du* like the rest |
| F39 | major | `Version1041` (new with F1) | P4 on SQLite: a JSON column added to an existing table loses its type there, and Nextcloud's schema check names the table | A text column with a JSON list; the step was nowhere deployed and was edited on the branch; P4 repeated on every row |
| F40 | minor | `docker/test-runtime.json` | During the review Docker Hub republished `php:8.4.29-apache`: the same PHP with a new digest. `test:runtime:check` reports `moved-php-image`; it was `current` at the promotion a few hours earlier | Plan-owned: RF-092-06, taken with the candidate of WP-G, whose gates run on both rows anyway |

Open after the review: RF-092-06 (WP-G).

### Decisions

D-092-95 (the wallet keeps the memberships that ended, with a third schema step) and D-092-96
(the acting member is read again under the lock), each the recommended option of the
operator's answer on 2026-12-19.

### Gates

- Jest `npm test`: 200 suites, 2891 tests; `npm run lint`, Stylelint, the build and
  `l10n:check-keys` (1494 keys) clean; php-cs-fixer 0 of 578 files.
- PHPUnit unit 2047 and integration 811 (`--fail-on-skipped`) on the canonical stack and in
  the matrix run `cs092fr` on four fresh installs: MariaDB, PostgreSQL, SQLite and the AIO
  row. The full run on the canonical stack came before the column of the new step became a
  text column (F39); the affected classes ran there again, and the matrix has the final step.
- Proof P4 from `0.8.0-alpha.5` with the three steps on SQLite, MariaDB, PostgreSQL and the
  AIO row: PASS on each, and no ChoreStrike table in Nextcloud's schema check. The first run
  on SQLite found F39.
- Browser gate on the fixed state, primary row (`run-Frz8Pi`): PASSED, 5 projects, 53 required
  specs, 373 tests, nothing skipped, failed or flaky. The complete run before it
  (`run-OYn84g`) failed on one test of `family-core-ux.spec.ts`: one request took 5.4 s on the
  server instead of about 0.4 s. No code changed between the two runs and the cause is not
  known (TECH-TRANSPORT-001). The AIO row passed before the fixes (`run-xlmGnD`) and runs
  again with the candidate of WP-G.
- `npm audit --omit=dev`: 5 low, 2 moderate (`minimatch`, `webdav`), no fix in range
  (TECH-DEPS-001). `test:runtime:check`: `moved-php-image` (F40).
- `backlog:check`, `docs:encoding`, `agents:check`, `git diff --check` and LF endings green.
  No drift against `master` (`175494e4`, 0 behind).

### Transition

None: the plan stays in `active/` for WP-G, whose steps each need the operator's approval.
The review commit carries the fixes, the third step and the records. No merge or push.
