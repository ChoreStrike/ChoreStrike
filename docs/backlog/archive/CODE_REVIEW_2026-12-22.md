# Code Review Record — 2026-12-22

## Standard B (closing) - CS-PLAN-092 due day and derived cleanliness

**Outcome:** `PASS-WITH-FIXES`. Closing review; the plan moves to `done/`.

### Scope and capture

- Tier: Standard B. The implementation had its final Full review on 2026-12-19 (four
  reviewers, `PASS-WITH-FIXES`), which is the Full review the plan's criteria ask for. Owning
  plan: `docs/plans/active/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md`, the only active
  plan for this branch.
- Base HEAD `122a93ad4310ea64cb4a1095642745c6fc5e991c` on branch `feat/alpha6-round`, in its
  pinned worktree, clean index and worktree, 22 commits ahead of `master` and none behind. A
  clean tree proves nothing about completion, so the review covered the whole plan: manifest,
  tests, criteria, findings, decisions, owning backlog items, durable docs and the deployment
  records.
- Delta after the final Full review's commit `3fd1c17a`: `d0743a92`, `768f97ee`, `605e398e`,
  `b7226613`, `b8a43dc1`, `d3d8c2c1`, `3a279418`, `b6d78717` and `122a93ad`, 41 files, nothing
  under `lib/`, `src/`, `templates/` or `l10n/`. It had no review of its own before; the code
  in it (app metadata, package, export, smoke and proof tooling, the job registration test and
  the specs) was read in full.
- No production access.

### Findings

| ID | Severity | Area | Issue | Resolution |
|---|---|---|---|---|
| RF-092-09 | minor | Documentation | The file manifest named none of the files of WP-G and left out eight files of WP-A, WP-B and WP-E | Fixed: one block and one line |
| RF-092-10 | minor | App metadata | `appinfo/info.xml` held `default_language`, which Nextcloud does not read, and its elements stood in an order the schema refuses; the deployment guide promised a German default because of it | Fixed on the operator's decision (D-092-108): the file is valid, `AppInfoSchemaTest` holds it so, the guide is corrected |
| RF-092-11 | nit | Tests | `AccountErasureTest` counted queued digest rows by number alone and failed once where a pause carried the same number as its reward request | Fixed: the test reads its own house and proves that the other row stays |
| TECH-TEST-018 | minor | Tests | `run-tests.js` without arguments trusts PHPUnit's exit code, which is 0 when Nextcloud's handler catches an exception before the first test | Out of scope, routed to the backlog |

No authorization, input, logging, i18n or architecture finding in the delta.

One observation without a finding: `TimelineJob` stores the cleanliness of the day also after a
failing step, so that value alone, which the package smoke reads, does not show that the
earlier steps passed. Proof P4 covers those steps.

### Verification

- Manifest: 303 named paths checked against `HEAD` by script; only `DangerZoneSettings.vue`
  and `RoomRenameDialog.vue` are gone, as the manifest says. Every test file section 4 names is
  present, except the spec that went with the first of the two.
- Decisions D-092-01 to D-092-108 and Q-092-01 to Q-092-14 recorded; RF-092-01 to RF-092-11
  resolved.
- Routes: 95. No public page, raw `console.*`, `v-html` or `HACK` added.
- ADR-023, ADR-024 and ADR-025 accepted and indexed. Migrations: `1039` to `1041` are the only
  new steps; the 34 applied ones are pinned and match `lib/Migration/`.
- Stored evidence of the candidate `3a279418`, read again: matrix `cs092h` (unit 2047 and
  integration 812 on four rows, no failure, error or skip), browser gates `run-ftYnvP` and
  `run-ZPZXD0` (373 expected each, none unexpected, flaky or skipped), the first pass through
  `cron.php` in all four P4 runs, package smoke `mxvitvp7` (`package-qualified` on both rows).
- `info.xml`: checked against `resources/app-info.xsd` of Nextcloud 35.0.0, 35.0.4 and its
  development branch and against the public schema of the App Store. The new test failed on the old
  file. Nextcloud's parser returns the same jobs, commands, navigation and dependencies for the
  old and the new file; only `default_language` is missing.
- RF-092-11: reproduced on a fresh database with the same part of the suite. The nine rows
  belonged to pause 2 of the seeded house, the request of the test was number 2 as well, and
  `DigestChangeMapper::deleteByObjectIds()` deletes by house, type and number.

### Questions and decisions

Two questions, answered by the operator on 2026-12-22:

- **D-092-107:** the proof that the weekly runtime check is green in CI moves to
  TECH-RUNTIME-004. It has failed on `master` in each of the last six runs (2026-11-16 to
  2026-12-21); the fix is on this branch. After the merge the check also needs an answer to the
  moved index (see Gates).
- **D-092-108:** `info.xml` is corrected now. The recommendation was to correct the guide now and
  the file with the next release, so that the branch stays equal to the installed package.

### Gates

Jest 200 suites / 2903 tests, `npm run lint`, `stylelint`, `l10n:check-keys` (1494 keys),
`backlog:check`, `docs:encoding`, `agents:check`, `test:runtime:validate`, php-cs-fixer,
`git diff --check`.

`test:runtime:check` reported `current` (35.0.4, AIO 15.3.2) at the start of the review and
`moved-php-image` as its only drift at the end. In between the tag `php:8.4.29-apache` got the index
`1811802e…`, which adds `linux/riscv64`; every other image, the pinned `linux/amd64` one
`bacabc3a…` included, is the same, so nothing the rows run has changed. No deployment is
pending. Folded into TECH-RUNTIME-004.

PHPUnit on Nextcloud 35.0.4 / PHP 8.4.29 with PostgreSQL: unit 2047, integration 813. The
integration suite ran in four parts on four separate databases, every one of its 115 classes
exactly once. The first run had one failure (RF-092-11); after the fix the part concerned
passed completely on a fresh database, the other three had passed and are not touched by it. The
classes `AccountErasureTest`, `AppInfoSchemaTest` and `BackgroundJobRegistrationTest` also passed
on MariaDB, SQLite and the AIO row.

Not repeated: the complete suites on the other rows, the browser gates, the proofs and the
package smoke. Since `3a279418` only the metadata and two tests changed besides documentation;
the next candidate runs all of them.

### Transition

`active/` to `done/`; 23 owning backlog items archived. TECH-RUNTIME-004 keeps the check in CI,
TECH-DEPS-001 the majors and RELEASE-002 its later stages with CS-PLAN-080. The corrected
metadata ships with the next planned release; the installed `0.8.0-alpha.7` works with the old
file. The worktree stays while it holds the qualified runs and the proof evidence and serves the
canonical stack. One scoped review commit; no merge, push or tag.
