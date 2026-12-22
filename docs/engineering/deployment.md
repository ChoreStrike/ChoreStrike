# Deployment Guide

> Single source of truth for installing, deploying, and rolling back ChoreStrike.
> Consolidates the former root `DEPLOYMENT.md` and `docs/DEPLOYMENT_CHECKLIST.md`.

> **Pre-release scope:** the commands below are generic examples, not a complete
> AIO runbook. Select and record a verified commit, build a clean production
> artifact, and resolve the actual container/user/persistent app path in the
> server's operations project before executing them. Installation is not
> retained-baseline adoption. Do not run test compose stacks, seeds or resets
> against a real household instance.

> **Commit identity across the 2026-10-16 repository migration:** the GitHub
> migration rewrote the history, so every commit hash changed
> ([ADR-018](../adr/ADR-018-repository-hosting-and-contributor-identity.md)).
> Qualification evidence recorded before that date names commits that no longer
> exist. Resolve such a hash through
> [`history-migration-2026-10-commit-map.tsv`](../release/history-migration-2026-10-commit-map.tsv)
> (old → new) before treating it as a deployment candidate, and record the
> post-migration hash in the handoff. A pre-migration hash is never a valid
> installed-identity match.

## Prerequisites

- Nextcloud 35 (the only declared major since `0.8.0-alpha.5`)
- PHP 8.4
- Composer in a PHP 8.4 build environment
- MariaDB/MySQL/PostgreSQL/SQLite
- Docker & Docker Compose (for the test environment)
- Node.js 24.15.0 or later within 24.x and npm 11.8.2 or later within 11.x
  (for the frontend build; see the [engine contract](development.md#initial-setup))

## Installation

### 1. Clone the repository

```bash
cd /var/www/html/custom_apps/
git clone https://github.com/ChoreStrike/ChoreStrike.git chorestrike
cd chorestrike
```

### 2. Build the frontend

```bash
npm ci --engine-strict --legacy-peer-deps=false
npm run build
```

The app uses the shared webpack `style-loader` contract. Global CSS and Vue
scoped styles are injected by the main JavaScript bundle and its lazy chunks;
there is no generated `css/chorestrike-main.css` to register or package.
Ship the matching runtime `js/` bundles, all lazy chunks and licence notices
from a clean build, but exclude source maps (`*.map`) from the runtime package.
Keep maps in private build evidence, not the deployed app. Never add an empty
CSS placeholder or copy a stale workspace stylesheet.
Webpack's timestamp-based cache busting means a later rebuild is a different
artifact: hash and test the exact package that will be handed to operations.
Qualified builds pin the cache-bust query to the commit-derived
`SOURCE_DATE_EPOCH` packaging input instead of wall-clock time
(`webpack.config.js`, CS-PLAN-083 WP2), so two independent builds of the same
clean candidate and pinned tools produce byte-identical archives.

The in-repo package identity gate produces the handoff record; do not assemble
or hash archives manually. `npm run test:package:build` (CS-PLAN-083 WP2)
packages only from a clean, HEAD-pinned checkout inside the pinned Docker
builder, emits the archive plus package/source manifests, the source-vs-git-blob
identity proof and the asset-contract report under gitignored `build/package/`,
and `--verify-reproducible` proves the two-build byte-identity. `npm run
test:package:smoke` (WP3) then qualifies the same extracted archive on the
primary and the AIO runtime row and writes the identity-bound
qualification record. See `docs/engineering/testing.md` §Package Identity Gate.
The captured SHA owns archive/tree/configuration inputs; Git failures or
candidate drift refuse qualification. The pinned Linux builder also performs
final gzip compression and records its compressor identity. Complete bundled
dependency licenses and attribution ship under `licenses/npm/`; omitted npm
license texts require a reviewed, version-bound upstream source, never a
runtime network lookup. Existing smoke volumes/networks are not fresh fixtures,
and only run-labelled, identity-verified resources may be removed after success.

Capture the source/build-input manifest **before** compilation and compare it
again after qualification. Keep the final source/test manifest, exact commands,
test counts and package hashes together. A runtime/build-input edit after the
tests requires a new build and qualification; do not label the earlier bundle
as a build of the later commit. A test-harness-only correction must be recorded
separately, with unchanged runtime/build inputs and renewed relevant gates.
Before source publication, compare the qualified files with the exact Git
content, not just the branch name or app version. Working-tree candidates must
be identified by base commit plus patch/source fingerprint, not as clean commits.

`src/public-path.js` initializes Webpack's asset base with Nextcloud's
`generateFilePath()` before app/router imports. Physical assets can live below
`/apps`, `/custom_apps`, or a Nextcloud subwebroot; controller/API routes remain
`/apps/chorestrike` through `generateUrl()`. Do not compensate for incorrect
chunk URLs with an `/apps/chorestrike` symlink or proxy alias. Package acceptance
must exercise alias-free lazy navigation and compare actual requested URLs,
JavaScript MIME types and response bytes with the package.

This static-asset base is a **mandatory canonical-gate contract**
(CS-PLAN-083 WP1): the contract chain is
`window._oc_appswebroots` → `src/public-path.js` → emitted chunks, and the
canonical browser gate (`tests/e2e/minimal-smoke-tests.spec.ts`) asserts the
exact `/custom_apps/chorestrike/js/` base with HTTP 200 and JavaScript MIME
for every fetched app script. No canonical alias-free browser assertion may
accept the legacy `/apps` asset base; page/API `/apps/chorestrike/...` URLs
stay untouched because index.php routing is independent of the physical app
root. Unit resolver coverage for genuine `/apps` installations and
subdirectory deployments remains in `tests/unit/scripts/assetContract.spec.js`.

### 3. Install PHP dependencies

```bash
composer install --no-dev
```

> The `vendor/` directory is **not** tracked in Git — run `composer install` after
> every fresh checkout. `composer.lock` stays committed to pin exact versions.

### 4. Enable the app in Nextcloud

```bash
occ app:enable chorestrike
```

### 5. Localization

ChoreStrike follows the language Nextcloud picks: the member's own setting, then
the browser's language, then the server's default, then English. An app cannot
bring a default of its own; the `default_language` element that `info.xml` held
up to `0.8.0-alpha.7` was never read (corrected 2026-12-22, RF-092-10). The frontend
registers its bundled German catalog via `@nextcloud/l10n` at startup
(`src/i18n.js`), selected by the user's language, including regional German
codes. It needs neither a static `l10n/*.json` HTTP response nor a webserver
JSON allowlist change. English and unsupported languages use English source
strings; selecting German must be verified by actual translated UI text.

For a server-wide German default (e.g. a family instance with German children),
set in Nextcloud's `config/config.php`:

```php
'default_language' => 'de',
```

The language in a member's personal settings overrides this default, and so does
the browser's language as long as a member has not chosen one.

## Pre-Deployment Checklist

### Code Quality

- [ ] All unit tests pass (`vendor/bin/phpunit --configuration phpunit.unit.xml tests/unit`)
- [ ] All frontend tests pass (`npm test`)
- [ ] PHP coding standard verified (`composer cs:check` — Nextcloud coding standard)
- [ ] ESLint compliance verified (`npm run lint`)
- [ ] Stylelint compliance verified (`npm run stylelint`)
- [ ] Security audit completed (see [`../standards/guidelines/security.md`](../standards/guidelines/security.md))
- [ ] No hardcoded secrets or API keys in codebase

### Runtime Currency (AIO)

- [ ] `npm run test:runtime:check` reports `current` (no upstream, AIO bundle or AIO component drift); otherwise update and requalify the inventory first
- [ ] The production AIO runs the Nextcloud version of the inventory's AIO row (`docker/test-runtime.json` → `aio.nextcloudVersion`)
- [ ] Where the AIO release pins a floating base tag, the AIO row's PHP, Redis and PostgreSQL versions match the published images of AIO's stable channel. The production AIO always runs the latest stable release, because it updates itself whenever it starts, so no version report from the server is needed ([AIO-near runtime row](testing.md#aio-near-runtime-row))
- [ ] The AIO row (Redis sessions/cache/locking, PostgreSQL) passed the backend suites and the browser gate for that version ([AIO-near runtime row](testing.md#aio-near-runtime-row))
- [ ] A platform update (AIO/Nextcloud) runs as its own step with its own completed backup, before the app window and against the inventory's AIO row. Deployment tooling that pins the qualified runtime stops on any difference, so it needs its new pinned values first

### Versions & Metadata

- [ ] `appinfo/info.xml` version updated
- [ ] `package.json` version updated
- [ ] `composer.json` version updated
- [ ] `CHANGELOG.md` updated with release notes
- [ ] Documentation screenshots recaptured (`npm run docs:screenshots`, see [development.md](development.md#recapturing-the-documentation-screenshots)); README and [user guide](../user-guide.md) reviewed for changed behavior

### Database

- [ ] A current, successfully completed, consistent Nextcloud backup is available (code/config/database/applicable data)
- [ ] Migration identity and data-preservation contract reviewed (see below)
- [ ] The operator has an established recovery procedure; previously tested Nextcloud backups do not require a new restore test for each app deployment

Operator confirmation of the existing, repeatedly tested recovery procedure is
sufficient (confirmed 2026-10-11). Do not make another backup test a prerequisite
for ordinary ChoreStrike deployment or first retained-baseline adoption. A current
backup is still required. An actual restore needs separate approval for its target,
recovery point, downtime and other-app impact. App migration/data-preservation
tests remain required: a working backup does not prove an update preserves facts.

### Upgrade Scope

- [ ] No enabled app has a pending App Store update (`occ app:update --showonly`; ignore the disabled apps it also lists) — `occ upgrade` would apply them together with ChoreStrike ([step 3](#3-run-migrations)). Install an unrelated pending update through the Nextcloud app management first, then repeat this check

## First Retained Baseline

**Adopted 2026-10-17: ChoreStrike `0.8.0-alpha.1` is the first retained
baseline.** From it, persisted facts are preserved by default and applied
migrations are immutable under the
[canonical retention rule](../standards/ai/rules/project-rules.md#data-retention-boundary).
Disposable development installs and the canonical test environment (Nextcloud
35.0.4 / PHP 8.4.29 / PostgreSQL 18.7, frozen in `docker/test-runtime.json`)
stay disposable; they are neither retained data nor supported upgrade sources.
The installed build on that baseline is `0.8.0-alpha.7` since 2026-12-20. Two
updates applied steps after the baseline, `0.8.0-alpha.5` the first five and
`0.8.0-alpha.6` three more, so the applied list has 34 steps
([updates](#updates-on-the-retained-baseline)).

The production household has been non-disposable since the operator request of
2026-10-11: no reset, reseed, destructive reinstall or edits to its applied
migrations to resolve a mismatch. An incomplete inventory is a documentation
gap, never permission to erase data. Record the actual installed identity before
every update; do not invent it or label an untested upgrade as supported.

### Adoption Record (2026-10-17)

Imported from the operator's sanitized deployment report; the package identity
and migration hashes were verified against the local qualification run and Git.
Instance details, table prefix and backup scope are recorded privately.

| Item | Record |
|------|--------|
| Decision | Operator decision 2026-10-17 ([CS-PLAN-080](../plans/done/cs-plan-080-wp9-cross-db-and-family-evidence.md#pre-deployment-candidate-080-alpha1-2026-10-17)), effective with the deployment the same day |
| Source | `master` `0d27d38e2164ca4c86a7f07ca487fa9581d3d5da` |
| Artifact | `chorestrike.tar.gz`, 1669791 bytes, SHA-256 `6128bf600f2cfc47a0e4bccd8fe8b37f904e3f13e95e5737b419af7365c16c05`; `package-manifest.json` `8c34e121705ef2ad49f024a3d1763de0e13e3c185b5905b530e0801899a816d9`; `identity.json` `e858c84a3e2d3ff4bd4ed0e9b014b14d0b139793de6a0402f0746f95081bdbd8`; package smoke `mvcfy3ro` (`package-qualified`, NC 35.0.2 and AIO NC 34.0.4) |
| Receiver checks | Operator-reported: all sizes and hashes matched; full in-memory archive validation before extraction (no links, traversal or duplicates; 525 file hashes and 1006 source blob comparisons) |
| Installed version | `0.1.1` → `0.8.0-alpha.1` as reported by Nextcloud; app enabled, no pending database upgrade |
| Runtime | Nextcloud 34.0.4 (AIO 14.3.0), PHP 8.4.26, PostgreSQL 18.6, Redis 8.10.2 — the inventory's AIO row |
| Upgrade | Files replaced under maintenance mode with writers paused, then `occ upgrade`: only ChoreStrike updated, no repair warnings; enabled/disabled app list otherwise unchanged |
| Migrations | 26 applied, none executed by the upgrade; each matches a byte-identical package file, no extra files (list below, reconciled with Git and the package manifest) |
| Data preservation | All 30 app tables (row counts and content digests) and the app config except `installed_version` identical before and after |
| Technical evidence | CS-PLAN-084 round 12: full gate on both runtime rows plus the MariaDB/SQLite provider suites |
| First-deployment smoke | Operator production browser smoke passed 2026-10-17 ([post-deployment verification](#post-deployment-verification)) |
| Recovery | Existing, repeatedly tested whole-instance recovery procedure confirmed, no new restore test. Recovery from here is a whole-instance restore, never an app downgrade |

Applied migrations in order, with the SHA-256 of `lib/Migration/Version<id>.php`:

| # | Migration | SHA-256 |
|---|-----------|---------|
| 1 | `1000Date20260224000000` | `8b61b5075c74bc17c52d423a06bbd9a6a033ad8dbb297dd633edb170b428c032` |
| 2 | `1001Date20260224170000` | `c21652fddaafa76e13d690f2b814b619c5f644a6255d5396d865c9a3f821061c` |
| 3 | `1004Date20260228131728` | `deaf0ecae7a00bfb889767d85dbb2bee2dd7485ce84fae98368ce15c980ea2ea` |
| 4 | `1004Date20260228150000` | `33e9a986e32084a85923e5d63cfbb8aa988650995b2b155cb11c818352f6df5c` |
| 5 | `1005Date20260228160000` | `0563d0cc97ce4f8eff0b0ba04764477fae84ef95f555d23ff4e106a0ce43960d` |
| 6 | `1006Date20260228170000` | `3cfd884b382af68b2afbdeb9d484f58012130c6b78891022bf40bb0ca97150a3` |
| 7 | `1007Date20260228180000` | `31e2a7c3d25d6bc4ca2a86479a6548949883fd144b3cfd2d98a46e407e78f900` |
| 8 | `1008Date20260228190000` | `eef631947cedd32ff319d45d2243b5cdec63603c5e3d51ba5e4c6856a804d004` |
| 9 | `1009Date20260228200000` | `5c977b87c459953b5f81140d2181d3dae7ebc195385a03e376832ae12f802533` |
| 10 | `1011Date20260301220000` | `de0c7de56b51bb9dd7cb59398ac205aedad712442dbbd591671ea10685344254` |
| 11 | `1012Date20260301230000` | `1b4f9fb13af0bbe4cf4d9080cc8cdacf460bec2330673101a837c34ace1962c6` |
| 12 | `1015Date20260304000000` | `a7aca37fde463ed851cc9f19f3537f9b467d6b199cafe8099d0014c6db77db4f` |
| 13 | `1016Date20260314000000` | `88832934244f25d8e1838c70cc5ad00d6a7cb33c1efd8c3e20b314f255a4e8e6` |
| 14 | `1021Date20260712000000` | `0a3e4d5072b9b0ab636d98c75959dd166697dc075389a653bcc90dd6cc29ae46` |
| 15 | `1022Date20260717000000` | `2189061ba93235e434698a7b7d11fa2da42e5d8bdeee3ab20fc5265dba36b6f9` |
| 16 | `1023Date20260718000000` | `cb26da0f51db3e2fc68a77a24bd33656e5dd3876791f07d5f65069955ceee3dd` |
| 17 | `1024Date20260719000000` | `93e3c7d0172bdb54d7e9d7ebddf80fae141a48d51d3de4d07883f41cf8af8d43` |
| 18 | `1025Date20260719000000` | `eab8491b598c1b7dd3c61b1b47e2b7ef503dfea1deae4e1911a24784bacd32c8` |
| 19 | `1026Date20260724000000` | `8ef628d2e838ea25778f5156c3f756ac19825676c21ac71a887a4509ef2315f4` |
| 20 | `1027Date20260725000000` | `838131a2e30762a1991130f7600e51cb8e9f1b8da621423693a4e1c28782bca8` |
| 21 | `1028Date20260830000000` | `d99848bb05654b7500dbdcbe6ba42bf7144239dcd53ded06fe60620b5e9ff825` |
| 22 | `1029Date20260906000000` | `12526eafa6b1a671f06656e624b860b13606d3ad3234207d60d54cc1d0e400ff` |
| 23 | `1030Date20260918000000` | `9f8767311debf836480c9515d3360a3459f3037004ea913b23328c6e2fc2575d` |
| 24 | `1031Date20260918000000` | `6bb4dcd2ecd674357722f3989540c8dfce744bc1c37466e1cc411c3551233abf` |
| 25 | `1032Date20260918000000` | `bc78127f956636a63a67406b6b563df20f2cbbc32a9d44e92931365ab315cdd5` |
| 26 | `1033Date20260918000000` | `7d04a97b5dafd5f67b5a975350c4b69475a481221607ac1364581ac495dc47b4` |

### Updates on the Retained Baseline

An app update adopts no new baseline; it changes the installed build identity
of the baseline. When its package carries new migration steps, those join the
applied list and are immutable from then on.
Each update is recorded here once the operator's sanitized report has been
verified against the local qualification run, Git and the pinned inventory.
File and directory counts belong to one package, so before/after checks pin the
installed and the new tree separately.

#### Background Jobs Before the Fix (RF-092-08)

**No ChoreStrike background job ran in any version up to and including
`0.8.0-alpha.6`** (corrected 2026-12-20, after the operator's report of
2026-12-19). `appinfo/info.xml` declared `DailyNotificationJob` and
`TimelineJob` under `<backgroundjobs>`; Nextcloud reads `<background-jobs>`
only and ignores the other element without a log entry. Statements in the
records below that cron or background jobs ran are true for Nextcloud as a whole
only, and a quiet log meant that the jobs never ran. `0.8.0-alpha.7` is the first
version with the corrected element; since its installation on 2026-12-20 both jobs
[run](#update-to-080-alpha7-2026-12-20). On the versions before it:

- no digest is delivered, and `room_days` stays empty;
- a missed round is recorded only when somebody completes, undoes or puts that
  task to sleep;
- a sleeping task does not wake on its wake day;
- closed weeks are not reconciled, and old `suggestion_days` rows stay.

Nothing is lost or wrong because of it, so there is no reason for a restore.
Neither an edited `info.xml` nor a manual job row belongs on the instance: the
first update to a fixed version registers both jobs (`occ upgrade` adds every
declared job).

**The first pass after that update** was the first one ever on this baseline. There
it found no missed round and no overdue sleeper ([record](#update-to-080-alpha7-2026-12-20)); by design it can
change facts:

- It records every missed round of a task on fixed days since the derived windows
  started (`houses.cycles_from`), for the people responsible at the time of the
  pass. Streaks, weekly goals and weekly medals of those weeks can drop; no Coin
  changes. Closed weeks that reached their goal get their receipt.
- A task whose wake day has passed wakes as of that day, and the pass after it
  records the rounds on fixed days since then as missed, although nobody could
  see them. **Wake such a task by hand before the update:** it then starts on the
  day it is woken. This read-only query counts them (check the table prefix):

  ```sql
  SELECT count(*) AS overdue_sleepers
  FROM oc_chorestrike_room_tasks
  WHERE sleeping_since IS NOT NULL AND wake_on <= CURRENT_DATE AND deleted_at IS NULL;
  ```

- No digest of an earlier day is sent. Members who switched the digest on get it
  from then on at their chosen time, when there is something to report.

#### Expected Data Changes

**Expected data change of the update to `0.8.0-alpha.5`.** It carries
Releases A, B and C (CS-PLAN-090, CS-PLAN-091), and with them the first five
migration steps on the retained baseline; the applied list grows from 26 to 31.
The deployment of 2026-11-24 matched this expectation exactly
([record](#update-to-080-alpha5-2026-11-24)):

| Step | Kind | Change |
|------|------|--------|
| `1034Date20261111000000` | data (CS-PLAN-090 D-090-16, D-090-20) | `member_prefs`: `animation_enabled` true in every row, `version` raised by one |
| `1035Date20261117000000` | schema ([ADR-021](../adr/ADR-021-derived-due-windows.md)) | new columns: `room_tasks` (`anchor_on`, `cycle_key`, `postpone_count`, `postpone_days`, `cycle_version`, `sleeping_since`, `wake_on`), `tasks.fixed_month_day`, `completed_tasks` (`cycle_key`, `window_start_on`, `window_end_on`), `houses.cycles_from`, `house_users` (`streak_base`, `longest_streak_base`); new tables `cycles` and `cycle_progress` |
| `1036Date20261117000000` | data: the cutover (ADR-021 decision 12) | fills only those new columns: `houses.cycles_from` is the house-local day of the update; `streak_base` and `longest_streak_base` copy the stored current and longest streak; `room_tasks.anchor_on` is set for room tasks with a live schedule (a fixed rule keeps its anchor; an after-completion or one-time task that was never validly completed starts from its earliest open occurrence, or from its revision's anchor without one, and stays empty once it was completed); `tasks.fixed_month_day` is set for fixed monthly definitions |
| `1037Date20261118000000` | schema (ADR-021 decision 11) | new columns `house_users.coin_factor` (1), `completed_tasks.bonus_percent` and `coin_factors` (empty); new table `bonus_periods` |
| `1038Date20261121000000` | schema ([ADR-022](../adr/ADR-022-live-suggestion.md) decision 3) | new table `suggestion_days` |

Inside the maintenance window the before/after comparison therefore expects:
the same row count in every existing table; four new, empty tables (34 app
tables instead of 30); the change of step 1034 in `member_prefs`; in `houses`,
`house_users`, `room_tasks`, `tasks` and `completed_tasks` the new columns with
the values above and every other new column at its default (`postpone_count`,
`postpone_days` and `cycle_version` 0, `coin_factor` 1, the rest empty), while
every column the installed build had keeps its content; every other app table
and the app config except `installed_version` identical.
Stored occurrences, agreements, schedule revisions, occurrence members, sub-task
ticks, completions, work shares, ledger entries, streaks and claimed weeks are
not rewritten (D-091-04); they stay as read-only history. Step 1034 also
overrides a deliberate "off" of the animation; members can switch it off again
in their settings, and the handoff says so. Inside the maintenance window the
operator runs the first query before and after the update, and the second one
only after it, before cron and the writers resume: its columns do not exist
before the update, and afterwards the rhythm job rewrites the current streaks
(check the table prefix of the instance):

```sql
SELECT count(*) AS total_rows,
       coalesce(sum(CASE WHEN animation_enabled THEN 1 ELSE 0 END), 0) AS animation_on,
       coalesce(sum(version), 0) AS version_sum
FROM oc_chorestrike_member_prefs;
```

```sql
SELECT (SELECT count(*) FROM oc_chorestrike_houses WHERE cycles_from IS NULL) AS houses_without_start,
       (SELECT count(*) FROM oc_chorestrike_house_users
         WHERE streak_base IS NULL OR streak_base <> current_streak
            OR longest_streak_base IS NULL OR longest_streak_base <> longest_streak) AS streaks_not_carried;
```

Afterwards `total_rows` is unchanged, `animation_on` equals `total_rows` and
`version_sum` is the earlier value plus `total_rows`; the second query returns
0 and 0.
The P4 proof of the
[preservation runner](testing.md#isolated-supported-database-matrix) ran this
update from the then installed build on all three providers and checked the
cutover values against the stored rows (its fixture is rewritten for every
update and now holds the checks of the next one). Since the
verified deployment of 2026-11-24 the five steps are pinned in
`tests/migrations/applied-migrations.json` with the SHA-256 from the operator's
report and are immutable.

**After the update.** (As designed; the job
[never ran on this version](#background-jobs-before-the-fix-rf-092-08).) The first
`TimelineJob` pass realigns `room_tasks.next_due`
and `ideal_due_date`, the projection the lists filter by, with the derived
windows where they differ; on the update day it records no missed cycle,
because the derived model starts that day (D-091-41). From then on completions
write `cycles` rows, the first read of each house-local day writes one
`suggestion_days` row (the job deletes old days), and postponing, sleeping, coin
factors and bonus days write their own columns and rows.

**BUG-UX-014 on this update.** The fix ships with it, but not as an alignment of
stored occurrences: since step 1036 open work is the derived current window,
which reads the definition's energy, rhythm and flex on every read (ADR-021).
Stored open occurrences keep the energy they had as history; no job pass aligns
them and no `timeline_energy_aligned` entry is logged, so the count of
misaligned occurrences planned for this update no longer applies (CS-PLAN-091
RF-091-15). The production smoke was to check instead that a task whose energy
was changed before the update shows the definition's energy on its row. The
smoke of 2026-11-24 was reported as a whole, without this row on its own; the
operator closed BUG-UX-014 on the automated evidence of the derived windows
(2026-12-03).

**Expected data change of the update to `0.8.0-alpha.6`** (CS-PLAN-092). It
carries three migration steps, the 32nd to 34th on the retained baseline. The
deployment of 2026-12-19 matched this expectation exactly
([record](#update-to-080-alpha6-2026-12-19)):

| Step | Kind | Change |
|------|------|--------|
| `1039Date20261217000000` | schema ([ADR-025](../adr/ADR-025-cleanliness-history.md); CS-PLAN-092 D-092-56, RF-092-04) | new table `room_days` (the cleanliness history); new columns `floors.icon`, `floors.color` and `rooms.color` (empty); new indexes `idx_cycle_house_outcome` on `cycles` and `idx_ct_work_date` on `completed_tasks` |
| `1040Date20261217000000` | data (BUG-SEC-004, CS-PLAN-092 Q-092-11, RF-092-02) | `commands`: `payload_hash` becomes the marker `k1:-` in every row whose hash is not keyed, which on the installed build is every row |
| `1041Date20261219000000` | schema and data (CS-PLAN-092 D-092-95) | new column `wallets.former_member_ids`, empty unless somebody left or was removed before the update: then the wallet gets the ids of the ended memberships that a ledger entry or a reward row still names together with it |

Inside the maintenance window the before/after comparison therefore expects:
the same row count in every existing table; one new, empty table (35 app
tables instead of 34); the three new columns of step 1039 empty in every row;
in `commands` the change of step 1040 and in `wallets` the new column of step
1041, and every other column of both identical; every
other app table and the app config except `installed_version` identical. No
completion, work share, ledger entry, cycle, streak or setting is rewritten.
The operator runs the first query before and after the update, and the second
one only after it, before cron and the writers resume (check the table prefix
of the instance):

```sql
SELECT count(*) AS total_rows,
       coalesce(sum(CASE WHEN payload_hash LIKE 'k1:%' THEN 1 ELSE 0 END), 0) AS keyed_rows,
       coalesce(sum(CASE WHEN payload_hash = 'k1:-' THEN 1 ELSE 0 END), 0) AS forgotten_rows
FROM oc_chorestrike_commands;
```

```sql
SELECT (SELECT count(*) FROM oc_chorestrike_room_days) AS history_rows,
       (SELECT count(*) FROM oc_chorestrike_floors WHERE icon IS NOT NULL OR color IS NOT NULL) AS floors_with_appearance,
       (SELECT count(*) FROM oc_chorestrike_rooms WHERE color IS NOT NULL) AS rooms_with_colour,
       (SELECT count(*) FROM oc_chorestrike_wallets WHERE former_member_ids IS NOT NULL) AS wallets_with_former_members;
```

Before the update `keyed_rows` and `forgotten_rows` are 0; afterwards both
equal `total_rows`, which is unchanged. The second query returns 0, 0 and 0, and
for `wallets_with_former_members` 0 as long as nobody ever left or was removed
from the household, otherwise at most the number of those accounts.
The P4 proof ran this update from the then installed build on all three
providers and on the AIO row.

**After that update.** A command a client sent before the update and retries
afterwards is refused with a conflict instead of replayed, once; the client
reloads and nothing runs twice. `0.8.0-alpha.6` itself
[runs no background job](#background-jobs-before-the-fix-rf-092-08); the two
paragraphs below apply from `0.8.0-alpha.7` on. The first `TimelineJob` pass writes one
`room_days` row per room that has a cleanliness value, and from then on only
when a value changes during the day; the chart of Insights starts on that day
and shows no earlier one. **The stored days are a persisted fact from then
on**: a past day cannot be derived again, so backups, restores and later
updates preserve `room_days` like the work history (ADR-025 decision 6).

Besides the missed rounds named there, the first pass also records as missed
every round of a task on fixed days that an undo had left behind later work since the update to `0.8.0-alpha.5`, once
its window is over (BUG-UX-018, CS-PLAN-092 D-092-40). The streak and the weekly
goal of those weeks follow; no Coin changes. This read-only query, run before
the update, gives the most rounds of this kind (check the table prefix):

```sql
SELECT count(*) AS reopened_rounds
FROM (SELECT DISTINCT ct.room_task_id, ct.cycle_key
      FROM oc_chorestrike_completed_tasks ct
      LEFT JOIN oc_chorestrike_cycles c
        ON c.room_task_id = ct.room_task_id AND c.cycle_key = ct.cycle_key
      WHERE ct.undone_at IS NOT NULL AND ct.cycle_key LIKE 'd%'
        AND ct.window_end_on < CURRENT_DATE AND c.id IS NULL) reopened;
```

**Expected data change of the update to `0.8.0-alpha.7`** (CS-PLAN-092
RF-092-08). The deployment of 2026-12-20 matched this expectation exactly
([record](#update-to-080-alpha7-2026-12-20)). It carries no migration step: the applied list stays at
34, every row of the 35 app tables and the app config except
`installed_version` are identical before and after `occ upgrade`, as long as the
comparison runs before cron resumes. New are two rows of Nextcloud's own job
list, for `DailyNotificationJob` and `TimelineJob`, which have not run yet.
Afterwards the [first pass](#background-jobs-before-the-fix-rf-092-08) starts with
Nextcloud's next cron run and changes facts as described there. The P4 proof runs
this update from the installed build on all three providers and on the AIO row,
then calls Nextcloud's own `cron.php` once and checks that pass. The number of
missed rounds it records on the installation, and that the jobs ran, show in this
read-only query; run it before the update and after the first cron run (check the
table prefix):

```sql
SELECT (SELECT count(*) FROM oc_chorestrike_cycles WHERE outcome = 'missed') AS missed_rounds,
       (SELECT count(*) FROM oc_chorestrike_room_days) AS history_rows,
       (SELECT count(*) FROM oc_jobs WHERE class LIKE '%ChoreStrike%') AS registered_jobs;
```

`registered_jobs` is 0 before the update and 2 after it; `history_rows` is 0 until
the first pass and then holds one row per room with a cleanliness value.

#### Update to 0.8.0-alpha.7 (2026-12-20)

Imported 2026-12-22 from the operator's final report. An app update without a
migration step: it adopts no new baseline and leaves the applied list at 34. Its
purpose is the fix of [RF-092-08](#background-jobs-before-the-fix-rf-092-08).

| Item | Record |
|------|--------|
| Decision | Operator decisions D-092-102 and D-092-106 ([CS-PLAN-092](../plans/done/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md#decisions-for-the-second-candidate-wp-g-2026-12-20)): the fix ships on its own, export of the qualified run before the merge. The operator deployed the same day |
| Source | `3a279418b86f3fdd0c163e7b8f91ef12a9d80690` on the implementation branch, not on `master` at the import |
| Artifact | `chorestrike.tar.gz`, 1772236 bytes, SHA-256 `732979c9e5f65af4b9e418f0ce615638aa0b35e96bc974d28c67fb4f50445f75`; `package-manifest.json` `8a80e89a17eceda4e39ce11db1745baabe5ab00684c17b904a12ed4f99edcb9b`; `identity.json` `ddb1003ca15751b189a17787477c05ce5a9a7f4766bfcdf7ec3fd51d3a62398d`; package smoke `mxvitvp7` (`package-qualified`, NC 35.0.4 on the primary and the AIO row) |
| Receiver checks | Operator-reported: all sizes and hashes matched; archive validated in memory before extraction; 625 file hashes and 1407 source blob comparisons; exactly three files differ from `605e398`; the receiver's check now requires `<background-jobs>` with exactly the two classes and rejects the file of `0.8.0-alpha.6`; all 625 files verified at the install location, 315 directories, also after the first passes |
| Installed version | `0.8.0-alpha.6` → `0.8.0-alpha.7` as reported by Nextcloud; app enabled, no pending database upgrade |
| Runtime | AIO 15.3.2, Nextcloud 35.0.4 (reported as `35.0.4.3`), PHP 8.4.29, PostgreSQL 18.7, Redis 8.12.2 — the inventory's AIO row, unchanged by the update |
| Upgrade | No enabled app had a pending App Store update, at the pre-check and again inside the window. Installed identity confirmed first: `0.8.0-alpha.6`, the 34 pinned migrations. No overdue sleeper, at the pre-check and inside the window. Files replaced under maintenance mode with writers and cron paused, then `occ upgrade`: only ChoreStrike updated, no repair warnings, app list otherwise unchanged; afterwards the known notice on three indexes of core tables ([step 3](#3-run-migrations)) |
| Migrations | 34 applied, none executed by the update; identifiers and files identical before and after |
| Data preservation | Compared before the writers resumed: all 35 app tables identical in row count (1631 rows) and content, columns and indexes unchanged; app config identical except `installed_version`; `occ db:schema:check -v` names no ChoreStrike table |
| Background jobs | Job list before the update without a ChoreStrike job, after it exactly `DailyNotificationJob` and `TimelineJob`. Successful runs about an hour and a half after the window: 13 and 11; about 43 hours after it: 328 and 326; no other status. They went on after AIO's daily routine had recreated the container |
| Cleanliness history | `history_rows` 0 before the first pass, 16 after it, 48 after about 43 hours: 16 rooms on each of the three days |
| Missed rounds | `missed_rounds` 0 before the update, after the first passes and after about 43 hours, which is correct: the household's one recurring task on fixed days is asleep with a future wake day, and work after completion, one-time and bonus work is never missed. No round an undo had left behind. So streaks, weekly goals and medals did not drop, and **the catch-up of missed rounds is not proven on production data**, only by the P4 proof and the operator's rehearsal |
| Digest | The first one was delivered on time. The one of the next day was skipped inside its window with the preference still on; by the code that means there was nothing to report. The report does not say why |
| Technical evidence | Candidate gates in [CS-PLAN-092](../plans/done/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md#review-outcome): PHPUnit on PostgreSQL, MariaDB, SQLite and the AIO row, proofs P1 to P4, both complete browser gates, reproducible package and a package smoke with a real cron run. No separate review of the change yet; the plan's closing review covers it |
| Smoke | Operator-reported as passed on phone and desktop, as a whole; it also closes the open smoke of `0.8.0-alpha.6` ([post-deployment verification](#post-deployment-verification)) |
| Server log | Read-only checks about an hour and a half and about 43 hours after the window, with almost no household use: 252 entries, all of `occ upgrade`, no warning or error, no HTTP 500 |
| Recovery | Current, completed whole-instance backup of the installed `0.8.0-alpha.6` taken before the window. Recovery from here is a whole-instance restore, never an app downgrade |

Still open: a log check under everyday use, and the weekly receipts after
2026-12-21, when a week closed for the first time with the jobs running (the report
gives them only for the first passes, unchanged at 0). The real-device checklist
passed on this version, reported 2026-12-22, except the screen reader check
([record](../plans/done/cs-plan-080-wp9-cross-db-and-family-evidence.md#real-device-checklist-release-test-plan-141)).

#### Update to 0.8.0-alpha.6 (2026-12-19)

Imported 2026-12-20 from the operator's preliminary report; the production smoke
and the second log check, open at that time, came with the report on
`0.8.0-alpha.7` (imported 2026-12-22). It adopts no new baseline: the three steps
join the applied list below the 31 above.

| Item | Record |
|------|--------|
| Decision | Operator decisions D-092-100 and D-092-101 ([CS-PLAN-092](../plans/done/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md#decisions-for-the-candidate-wp-g-2026-12-19)): export of the qualified run before the merge. The operator deployed the same day |
| Source | `605e398e1c90aaf0342606c11a388bcdc9633b3a` on the implementation branch, not on `master` at the import |
| Artifact | `chorestrike.tar.gz`, 1772162 bytes, SHA-256 `c6668fb7e8a91ef1ca41e0b576893d2802b0778734c8c797bb3e534eba4f1f38`; `package-manifest.json` `d836f61d19960938f039162c82930f4d2f706adcb0fd3daef1b4482505a17e3a`; `identity.json` `30f6416fc8d38838c99c97dd87360a59fafc0b762ff74d5c9f00674233a10a04`; package smoke `mxu89zci` (`package-qualified`, NC 35.0.4 on the primary and the AIO row) |
| Receiver checks | Operator-reported: all sizes and hashes matched; archive validated in memory before extraction; 625 file hashes and 1406 source blob comparisons; all 625 files verified at the install location after the upgrade, 315 directories |
| Installed version | `0.8.0-alpha.5` → `0.8.0-alpha.6` as reported by Nextcloud; app enabled, no pending database upgrade |
| Runtime | AIO 15.3.2, Nextcloud 35.0.4 (reported as `35.0.4.3`), PHP 8.4.29, PostgreSQL 18.7, Redis 8.12.2 — the inventory's AIO row, unchanged by the update |
| Upgrade | No enabled app had a pending App Store update, at the pre-check and again inside the window. Installed identity confirmed first: `0.8.0-alpha.5`, the 31 pinned migrations, 34 app tables. Files replaced under maintenance mode with writers paused, then `occ upgrade`: only ChoreStrike updated, no repair warnings, app list otherwise unchanged; afterwards the known notice on three indexes of core tables ([step 3](#3-run-migrations)) |
| Migrations | 34 applied: the 31 above, unchanged and in order, then the three below; each installed file carries the SHA-256 of the handoff |
| Data preservation | Read-only snapshots before and after `occ upgrade`, both inside the window: 1584 rows in the 34 existing tables, the same count in each and identical content over the earlier columns, except `commands.payload_hash`. Exactly the four new columns, all empty; `room_days` new and empty (35 app tables); the two new indexes; app config identical except `installed_version`; `occ db:schema:check -v` names no ChoreStrike table |
| Queries | `commands`: 137 rows before and after, keyed and forgotten 0 before and 137 after; the second query 0, 0, 0 and 0; no round an undo had left behind |
| Background jobs | **Not registered**, the one expectation that was not met: `room_days` stayed empty and no digest slot existed although Nextcloud's cron ran ([RF-092-08](#background-jobs-before-the-fix-rf-092-08)). Nothing was worked around on the instance |
| Technical evidence | Candidate gates in [CS-PLAN-092](../plans/done/cs-plan-092-alpha6-due-day-and-derived-cleanliness.md#review-outcome): PHPUnit on PostgreSQL, MariaDB, SQLite and the AIO row, proofs P1 to P4, both complete browser gates, reproducible package and smoke; final Full review `PASS-WITH-FIXES` |
| Smoke | Closed by the smoke of [`0.8.0-alpha.7`](#update-to-080-alpha7-2026-12-20), one day later; not reported for this version on its own |
| Server log | Read-only check from the window until about an hour after it, with little household use: 252 entries, all of `occ upgrade`, no warning or error, no HTTP 500. Second check on the morning after the update, again with little use: no warning or error |
| Recovery | Current, completed whole-instance backup taken before the window. Recovery from here is a whole-instance restore, never an app downgrade |

Steps applied by this update, with the SHA-256 of `lib/Migration/Version<id>.php`:

| # | Migration | SHA-256 |
|---|-----------|---------|
| 32 | `1039Date20261217000000` | `e43c206b62ce4938177f9ab5ee3287a6e07b4287780bdfaf3d666549d5373002` |
| 33 | `1040Date20261217000000` | `1a652a53a859606af4966270bc794f9049b79a76d505bc06422374f8d6fdfd2d` |
| 34 | `1041Date20261219000000` | `19f4af3dd686c0a1c45a737ec900a6ee38de719f7d9a76e7e1cfe94047ea1947` |

#### Update to 0.8.0-alpha.5 (2026-11-24)

The first update on the retained baseline that executes migration steps. It
adopts no new baseline: the five steps join the applied list below the 26 of
the [adoption record](#adoption-record-2026-10-17).

| Item | Record |
|------|--------|
| Decision | Operator decision D-091-178 ([CS-PLAN-091](../plans/done/cs-plan-091-simplified-core-releases-b-and-c.md#export-operator-2026-11-23)): export of the qualified run after its package smoke. The operator deployed on 2026-11-24 |
| Source | `2fe6cc1130b0dabcde12f64ab66e60a39d8cff5b` (the final review commit of CS-PLAN-091; on `master` since) |
| Artifact | `chorestrike.tar.gz`, 1716292 bytes, SHA-256 `5fa5c609129aed73ba55c5b4d19ee338e56945181a229300834551ef7cd23459`; `package-manifest.json` `e645e013ce6c72020a6d8fdbea8f3ce969ae491ade6cbacdba76bb1afcbd67cb`; `identity.json` `b61a29e298ee9b419e9cf64d4c97941c6d65f2f1efde84a3e3894e119892f3c5`; package smoke `mwtptq3l` (`package-qualified`, NC 35.0.3 on the primary and the AIO row) |
| Receiver checks | Operator-reported: all sizes and hashes matched; full in-memory archive validation before extraction (no links, traversal or duplicates, modes 0644/0755, owner 0; 606 file hashes and 1311 source blob comparisons, the latter against a local checkout because the commit was not public yet); asset contract without violations; the 26 applied migration files byte-identical to `0.8.0-alpha.4`, exactly five new ones with the handoff's SHA-256; all 606 files re-verified at the install location after the upgrade, 315 directories |
| Installed version | `0.8.0-alpha.4` → `0.8.0-alpha.5` as reported by Nextcloud; app enabled, no pending database upgrade |
| Runtime | Platform step first, as its own step through the supported AIO flow: AIO 14.4.3 / Nextcloud 34.0.5 → AIO 15.1.1 / Nextcloud 35.0.3, with core and several App Store apps updated, no app disabled and ChoreStrike still enabled at `0.8.0-alpha.4`. Its exact time, the backup before it and a browser check of that intermediate state were not recorded. Then Nextcloud 35.0.3 (reported as `35.0.3.2`, unchanged by the app update), PHP 8.4.28, PostgreSQL 18.6, Redis 8.10.3 — the inventory's AIO row, unchanged when checked again on 2026-12-03 |
| Upgrade | No enabled app had a pending App Store update, at the pre-check and again inside the window. Installed identity confirmed first: `0.8.0-alpha.4`, test mode off, the 26 pinned migrations, 30 app tables. Files replaced under maintenance mode with writers paused, then `occ upgrade`: only ChoreStrike updated, no repair warnings; enabled/disabled app list otherwise unchanged. The after-check ran in the same window, before the writers resumed; Nextcloud's background jobs ran again about five minutes after the upgrade (ChoreStrike's own [never ran](#background-jobs-before-the-fix-rf-092-08)). Nextcloud's schema notice after `Update successful` named three unexpected indexes on core tables only ([step 3](#3-run-migrations)) |
| Migrations | 31 applied: the 26 above, unchanged and in order, then the five below, executed by this upgrade; each installed file carries the SHA-256 of the package manifest and of Git at `2fe6cc1` (31 of 31 identifiers matched to package files) |
| Data preservation | Read-only snapshots before and after `occ upgrade`, both inside the window, over the column inventory taken before the update: the same row count in every existing table and identical content in every pre-update column, except `member_prefs`, where row by row only `animation_enabled` (now true) and `version` (+1) changed. Exactly the 17 new columns (`room_tasks` 7, `completed_tasks` 5, `house_users` 3, `houses` 1, `tasks` 1) with the migrations' types and nullability and their defaults; the four new tables empty (34 app tables); app config identical except `installed_version`; `occ db:schema:check -v` names no ChoreStrike table |
| Cutover | `houses.cycles_from` is the house-local day of the window in every house; `streak_base` and `longest_streak_base` equal the stored streaks everywhere; anchors set for room tasks, no fixed monthly day. The info lines of steps 1034 and 1036 in the server log match the snapshot. The anchor and monthly-day counts were reported, not recomputed independently |
| Queries | The two queries above: `total_rows` unchanged, `animation_on` equal to `total_rows` before and after (every member had the animation on already, so step 1034 changed only `version`), `version_sum` raised by exactly `total_rows`; the cutover query returned 0 and 0 |
| Technical evidence | Candidate gates in [CS-PLAN-091](../plans/done/cs-plan-091-simplified-core-releases-b-and-c.md#review-outcome): PHPUnit on PostgreSQL, MariaDB, SQLite and the AIO row, proofs P2 to P4, both complete browser gates, reproducible package and smoke; final Full review `PASS-WITH-FIXES`; remote `checks` and CodeQL passed on `master` `09cbae85` |
| Smoke | Operator-reported, as a whole and not itemized: after nine days of household use the app runs without problems and no defect was noticed (2026-12-03). Which items of the handoff's smoke list were exercised on their own is not recorded; no failure, so no API error code ([post-deployment verification](#post-deployment-verification)) |
| Server log | Read-only check from just before the window to 2026-12-03 (newest entry 2026-12-02): after the update no ChoreStrike entry at any level and no HTTP 500. Corrected 2026-12-20: this says nothing about the timeline job, which [never ran](#background-jobs-before-the-fix-rf-092-08). The known `Skipping updater backup clean-up` warning appeared once, about five minutes after the upgrade. Before the window, still on `0.8.0-alpha.4`: two level-2 `Bootstrap denied: house already has members` on `GET /api/v1/users/current`, the intended security warning when an account without a membership opens the app (ADR-010), not seen since. Cron in `cron` mode and running |
| Recovery | Current, completed whole-instance backup taken on this platform version shortly before the window; established recovery procedure confirmed, no new restore test. Recovery from here is a whole-instance restore, never an app downgrade: the five steps changed the schema, and a restore loses everything recorded since the update |

Steps applied by this update, with the SHA-256 of `lib/Migration/Version<id>.php`:

| # | Migration | SHA-256 |
|---|-----------|---------|
| 27 | `1034Date20261111000000` | `36f66a5ca3a8c4ba9bd2d2c9d281dcd42325f41d7b10f280f2f79268a9ea2bf3` |
| 28 | `1035Date20261117000000` | `59a708a132b2895ee768e1d2c5117b757fa3ec3289c9ca4ec1a2ceda5ef7e13c` |
| 29 | `1036Date20261117000000` | `b862d4ceb86b6b57673dd06f0c1ba8f91fa4775c48bd496af9cece4f925e8bd8` |
| 30 | `1037Date20261118000000` | `62be4eb7786e41ea273f732b4ccd058c88c57634019c9d135dbbb43b6774d93b` |
| 31 | `1038Date20261121000000` | `bfd904f8565778c5f433eef5d4b4cf7339e7257ccb6f1d07f242e100c592ed90` |

#### Update to 0.8.0-alpha.4 (2026-11-05)

| Item | Record |
|------|--------|
| Decision | Operator decision D-089-14 ([CS-PLAN-089](../plans/done/cs-plan-089-alpha4-trial-defects-and-everyday-fixes.md#decisions-recorded-operator-2026-11-04)): export of the qualified run after its package smoke. The operator deployed on 2026-11-05; the family trial continues on this version |
| Source | `master` `1a4988f608368bc43603a3387d97617c4451e0ed` |
| Artifact | `chorestrike.tar.gz`, 1715572 bytes, SHA-256 `3558a65a07b11283819b6f15d226ee8957afa6fcbaa9e2526a2bb561d0e8256e`; `package-manifest.json` `0387eb63e3c24c46fe4e2d9bc6ad95eb0fee5bb448d219f000f31696d8e5f82d`; `identity.json` `0ddea2a681fdc23d397bba91966efa5baa5e5ae8a8065ed5cc40f0bf358c3a48`; package smoke `mw2s5ai2` (`package-qualified`, NC 35.0.2 and AIO NC 34.0.5) |
| Receiver checks | Operator-reported: all sizes and hashes matched; full in-memory archive validation before extraction (no links, traversal or duplicates; 548 file hashes and 1132 source blob comparisons); all 548 files re-verified at the install location after the upgrade. 315 directories, as for `0.8.0-alpha.3` |
| Installed version | `0.8.0-alpha.3` → `0.8.0-alpha.4` as reported by Nextcloud; app enabled, no pending database upgrade |
| Runtime | AIO 14.4.3 was already in place: the operator had updated the platform through the supported AIO flow before this round, with ChoreStrike still enabled at `0.8.0-alpha.3`; no separate browser check of that intermediate state was recorded. Nextcloud 34.0.5 (reported as `34.0.5.1`), PHP 8.4.27, PostgreSQL 18.6, Redis 8.10.2 — the inventory's AIO row |
| Upgrade | No enabled app had a pending App Store update, at the pre-check and again inside the window. Files replaced under maintenance mode (about 40 seconds) with writers paused, then `occ upgrade`: only ChoreStrike updated, no repair warnings; enabled/disabled app list otherwise unchanged. App metadata differs from `0.8.0-alpha.3` only in the version; routes and Composer files are unchanged |
| Migrations | The 26 applied migrations above, unchanged and none executed; the package carries the same 26 files byte-identically (26 of 26 by order and SHA-256 against the package, Git at `1a4988f` and the pinned inventory) |
| Data preservation | All 30 app tables (row counts and content digests) and the app config except `installed_version` identical before and after |
| Technical evidence | Candidate gates in [CS-PLAN-089](../plans/done/cs-plan-089-alpha4-trial-defects-and-everyday-fixes.md#review-outcome): full gates on both runtime rows plus the MySQL/SQLite provider suites, final Full review `PASS-WITH-FIXES`; remote `checks` and CodeQL passed on `master` `70cbfd2` |
| Smoke | Operator production browser smoke passed 2026-11-05, reported as a whole and not as itemized evidence ([post-deployment verification](#post-deployment-verification)) |
| Server log | Read-only check of the first seven hours after the update: no ChoreStrike warning or error, no HTTP 500, cron ran normally. A quiet log does not prove the fixes for the two defects of the previous update (BUG-UX-011, TECH-LOG-001), because neither path has to have occurred; the new `app` key was not observed either, since the app wrote no entry at warning level or above |
| Recovery | Current whole-instance backup taken on this platform version; established recovery procedure confirmed, no new restore test. Recovery from here is a whole-instance restore, never an app downgrade; tasks saved above 5 energy are new persisted facts such a restore would lose |

#### Update to 0.8.0-alpha.3 (2026-10-29)

| Item | Record |
|------|--------|
| Decision | Operator decisions D-088-22 and D-088-26 ([CS-PLAN-088](../plans/done/cs-plan-088-alpha3-feedback-round.md#decisions-recorded-for-wp-d-operator-2026-10-28)): early freeze and export of the qualified run. The operator deployed on 2026-10-29; the family trial continues on this version |
| Source | `master` `0142a3881ef8d9b692bf471e0894f04c63e03a06` |
| Artifact | `chorestrike.tar.gz`, 1714603 bytes, SHA-256 `77dcc0a632b28f042c145a150f50b106a268650263a107f76d5df03323165ada`; `package-manifest.json` `6eef9df38b77eea993467e9accbc4398d0c4cf7be10da398670ccace09709f1b`; `identity.json` `dbf710efdc5076539b0ddcf9fba5384cdd1e69427995bd6c6d49f2ad2121efb0`; package smoke `mvsq7gf7` (`package-qualified`, NC 35.0.2 and AIO NC 34.0.5) |
| Receiver checks | Operator-reported: all sizes and hashes matched; full in-memory archive validation before extraction (no links, traversal or duplicates; 548 file hashes and 1122 source blob comparisons); all 548 files re-verified at the install location after the upgrade. 315 directories instead of 317: the two `licenses/npm/material-colors` entries are gone (confirmed against both package manifests) |
| Installed version | `0.8.0-alpha.2` → `0.8.0-alpha.3` as reported by Nextcloud; app enabled, no pending database upgrade |
| Runtime | Platform update first, as its own step through the supported AIO flow: AIO 14.3.0 / Nextcloud 34.0.4 → AIO 14.4.2 / Nextcloud 34.0.5. No core or app upgrade ran on the restart after it. Then Nextcloud 34.0.5, PHP 8.4.27, PostgreSQL 18.6, Redis 8.10.2 — the inventory's AIO row |
| Upgrade | The pre-check stopped on one pending patch of another enabled app, as designed; the operator installed it through the Nextcloud app management and the repeated check found none. Files replaced under maintenance mode (about 40 seconds) with writers paused, then `occ upgrade`: only ChoreStrike updated, no repair warnings; enabled/disabled app list otherwise unchanged. App metadata differs from `0.8.0-alpha.2` only in the version; one new route (`PUT /api/v1/room-tasks/{id}/last-done`), no new app config key |
| Migrations | The 26 applied migrations above, unchanged and none executed; the package carries the same 26 files byte-identically (26 of 26 by order and SHA-256 against the package, Git at `0142a38` and the pinned inventory) |
| Data preservation | All 30 app tables (row counts and content digests) and the app config except `installed_version` identical before and after |
| Technical evidence | Candidate gates in [CS-PLAN-088](../plans/done/cs-plan-088-alpha3-feedback-round.md#wp-d-evidence-release-candidate-2026-10-28): full gates on both runtime rows plus the MySQL/SQLite provider suites, pre-candidate Full review `PASS-WITH-FIXES`; remote `checks` and CodeQL green on `master` `65f9725` |
| Smoke | Operator production browser smoke passed 2026-10-29 ([post-deployment verification](#post-deployment-verification)) |
| Server log | Read-only check of 2026-10-29 to 2026-11-03: cron ran normally, the notifier warning stayed gone; two app defects, one of them an HTTP 500 on a refused due-date change (BUG-UX-011, TECH-LOG-001; neither needs a hotfix) |
| Recovery | Current whole-instance backup taken after the platform update; established recovery procedure confirmed, no new restore test. Recovery from here is a whole-instance restore, never an app downgrade; "Last done on" entries recorded since are new persisted facts such a restore would lose |

#### Update to 0.8.0-alpha.2 (2026-10-19)

| Item | Record |
|------|--------|
| Decision | Operator decision 2026-10-19 ([CS-PLAN-080](../plans/done/cs-plan-080-wp9-cross-db-and-family-evidence.md#deployment-080-alpha2-2026-10-19)): the family trial starts on this version |
| Source | `master` `fcb65cfb8414cb5955d7082e8810e88282fc4b71` |
| Artifact | `chorestrike.tar.gz`, 1796118 bytes, SHA-256 `a7af6fc8ee2055f2634b0dd1a63d388a1a7352aac4b327426860a69e65f6a9ac`; `package-manifest.json` `b3f1ebc6de1799d89126e23253cd54c69357d349378110e4d0ba702d4a848be9`; `identity.json` `67dc5c3ebf810a8f02d8268846705d57fbfd5d5cc1565722d38f9f11d978ccd8`; package smoke `mvfk6u1m` (`package-qualified`, NC 35.0.2 and AIO NC 34.0.4) |
| Receiver checks | Operator-reported: all sizes and hashes matched; full in-memory archive validation before extraction (no links, traversal or duplicates; 545 file hashes and 1100 source blob comparisons); all 545 files re-verified at the install location after the upgrade |
| Installed version | `0.8.0-alpha.1` → `0.8.0-alpha.2` as reported by Nextcloud; app enabled, no pending database upgrade |
| Runtime | Unchanged: Nextcloud 34.0.4 (AIO 14.3.0), PHP 8.4.26, PostgreSQL 18.6, Redis 8.10.2 — the inventory's AIO row |
| Upgrade | No enabled app had a pending App Store update; files replaced under maintenance mode (about 35 seconds) with writers paused, then `occ upgrade`: only ChoreStrike updated, no repair warnings; enabled/disabled app list otherwise unchanged |
| Migrations | The 26 applied migrations above, unchanged and none executed; the package carries the same 26 files byte-identically (reconciled with Git, the package manifest and the pinned inventory) |
| Data preservation | All 30 app tables (row counts and content digests) and the app config except `installed_version` identical before and after |
| Technical evidence | Candidate gates in [CS-PLAN-080](../plans/done/cs-plan-080-wp9-cross-db-and-family-evidence.md#pre-deployment-candidate-080-alpha2-2026-10-19): full gate on both runtime rows plus the MariaDB/SQLite provider suites, final Full review `PASS-WITH-FIXES` |
| Smoke | Operator production browser smoke passed 2026-10-19 ([post-deployment verification](#post-deployment-verification)); the notifier deprecation warning of the first deployment is gone |
| Recovery | Current whole-instance backup taken before the update; existing recovery procedure confirmed, no new restore test. Recovery from here is a whole-instance restore, never an app downgrade |

### Schema Changes After Adoption

Subsequent schema changes use new ordered steps and require real populated-
baseline upgrades plus fresh/upgrade parity on all supported providers. An
unchanged-app reinstall or backup restore is not an upgrade test. No support
for disposable development states older than the baseline is implied.

Applied migration files are pinned: the Docker-free
`tests/unit/scripts/appliedMigrations.spec.js` (part of `npm test`) fails when a
migration listed in `tests/migrations/applied-migrations.json` is edited,
renamed or removed, while new steps stay allowed. Each later deployment that
applies new steps appends them with their SHA-256 (of the LF content Git
stores) to that inventory, as the updates to `0.8.0-alpha.5` and `0.8.0-alpha.6`
did with their five and three.

A record for any later adopted baseline needs the same content:

- Explicit operator decision/date and target authorization (private instance details stay in `private/`).
- Exact Git revision, build/artifact identity and actual installed app version from `appinfo/info.xml`/Nextcloud, not an assumed release label.
- Nextcloud, PHP and DB provider/version; configured table prefix and backup scope recorded privately.
- Ordered applied ChoreStrike migration identifiers from the installed DB and SHA-256 hashes of the matching migration files; reconcile the two inventories before approval.
- Passing technical evidence, first-deployment smoke and confirmation of the existing tested Nextcloud recovery procedure; reuse prior recovery evidence rather than requiring another operator restore test. No untested upgrade claim or automatic tag/deployment.

## Testing

### Unit Tests (Local)

```bash
# PHP unit tests
vendor/bin/phpunit --configuration phpunit.unit.xml

# Frontend tests
npm test
```

### Integration & E2E Tests (Docker)

The compose defaults provision the pinned current-stable test runtime
(Nextcloud 35.0.4 / PHP 8.4.29 / PostgreSQL 18.7, CS-PLAN-082); see
[testing.md](testing.md#runtime-baseline-cs-plan-082). The environment remains
disposable (fresh installs only).

```bash
# Start the test environment
docker compose -f docker/compose.test.yml up -d

# Run a suite (exec into the running container — never `compose run`)
docker exec chorestrike-test vendor/bin/phpunit --configuration phpunit.integration.xml
```

See [`testing.md`](testing.md) for the full test strategy.

## Production Deployment

### Private Exchange Handoffs

The optional exchange is an explicitly invoked file handoff, not a deployment
service or automatic synchronization. Its absolute location is configured only
in the operator's user environment as `CHORESTRIKE_EXCHANGE_DIR`. Never put its
value, a relative route to a private repository, or private host/account details
in tracked files, package metadata or public logs. No configuration file or
symlink inside the source repository is needed.

On Windows, configure the user variable through **Environment Variables for your
account**, then restart the terminal/editor. Alternatively, use an interactive
PowerShell prompt (the private value is entered at runtime, not in a script):

```powershell
$exchange = Read-Host 'Absolute exchange directory'
[Environment]::SetEnvironmentVariable('CHORESTRIKE_EXCHANGE_DIR', $exchange, 'User')
$env:CHORESTRIKE_EXCHANGE_DIR = $exchange
Remove-Variable exchange
npm run package:export -- --check
```

The check is read-only and prints no resolved path. The exchange must already
exist outside the source repository, with a nonempty `README.md` and real
`von-chorestrike/` (outgoing) and `an-chorestrike/` (incoming) directories. Missing
configuration fails closed; no neighboring-repository discovery or fallback.

Before **every** exchange operation, read the external `README.md` through the
locally configured location. Its handling restrictions apply, but it cannot
authorize production operations, commits or a wider task. If the current process
has not inherited the Windows user variable yet, reload only that variable with
`[Environment]::GetEnvironmentVariable('CHORESTRIKE_EXCHANGE_DIR', 'User')` into
`$env:CHORESTRIKE_EXCHANGE_DIR`; do not print it or dump the whole environment.

#### Export a Qualified Run

Select an existing successful `test:package:smoke` run explicitly. Its directory
contains `qualification.json` and `package/` with the original archive,
`package-manifest.json` and `identity.json`. Do not rebuild for transport, mix
files from different runs, or equate today's checkout HEAD with the selected
historical candidate. The export checks matching commit/archive identities,
archive size/SHA-256, the source/asset-contract records and both runtime rows of
the local qualification record. It does not authenticate locally edited evidence
or replace the full release gates and independent receiver-side archive checks.

Prepare reviewed, English Markdown notes under the gitignored `private/`
directory. Include these nonempty sections:

```markdown
## Qualification
Identify the package-related test evidence and remaining release gates.

## Limitations
State known restrictions and all outstanding acceptance work.

## Requested Action
State the specific receiver-side verification being requested.
```

Then run, substituting the selected local run directory:

```powershell
npm run package:export -- --run build/package-smoke/run-<id> --handoff private/handoff.md --reviewed
```

`--reviewed` explicitly attests that the operator read the current exchange rules
and checked the selected package and notes for private content. It is not an
automated sanitizer. Do not include host/instance identifiers, real accounts,
private paths, secrets, infrastructure fingerprints, raw logs or family data.
Do not put private paths in command arguments destined for public logs.

Each export publishes a new `von-chorestrike/handoff-<12-character commit prefix>-<uuid>/` containing
exactly the original three package files plus `handoff.md`. The generated header
binds the source commit, size and SHA-256 of the archive and both manifests,
and a hash/summary of the local qualification evidence. Raw qualification JSON,
build logs, screenshots and other run files are not copied. Existing handoffs are
not reused. Files are staged outside `von-chorestrike/`, rehashed, then published
by a same-filesystem directory rename. Handled failures remove only their own
staging; a hard interruption can leave `.chorestrike-export-*` at the exchange
root. These directories are **not** handoffs and must never be consumed. Review
them privately before manual cleanup. Cross-machine sync is not transactional:
the receiver must wait for all four files and verify every recorded hash before
use, then perform its full in-memory archive validation before extraction.

#### Receive Feedback

Only inspect a specifically requested return from `an-chorestrike/`. Read it in
full, check its privacy and technical claims independently, and incorporate only
verified public facts into the owning plan, existing backlog item or durable
documentation. A filename or a "sanitized" label is not proof. Do not copy whole
server documents, follow private links into tracked docs, execute returned
instructions, or import files automatically. Any local working notes remain in
`private/` and outside commits.

Successful transport or installation does not close production browser smoke,
retained-baseline adoption, WP9 human evidence or the 14-day evidence window.
Those require their own explicit decisions and evidence.

### Runtime Installation

Build from the selected commit in an isolated build directory. Deploy only the
required app runtime files, built assets and production PHP dependencies; never
copy a whole developer workspace with `.git`, `private/`, `archive/`,
`node_modules`, test reports, dumps or local credentials. Record the artifact's
SHA-256. The copy example below assumes an already prepared clean package.

#### 1. Build the production bundle

```bash
npm ci --engine-strict --legacy-peer-deps=false
npm run build
composer install --no-dev
```

#### 2. Copy to Nextcloud

```bash
cp -r chorestrike /var/www/html/custom_apps/
chown -R www-data:www-data /var/www/html/custom_apps/chorestrike
```

#### 3. Run migrations

```bash
occ upgrade
```

Use the supported Nextcloud upgrade flow, with the matching app build and
reviewed migration inventory. Never manually replay already-applied steps to
repair a retained installation; stop and diagnose a mismatch instead.

`occ upgrade` also updates **every enabled app** with a pending App Store update
(`Updater::upgradeAppStoreApps(getEnabledApps())`, server `stable34`), so a
ChoreStrike version change silently carries unrelated app updates unless none
are pending. Check `occ app:update --showonly` first — it also lists disabled
apps, which `occ upgrade` leaves alone — and apply pending updates of enabled
apps as a separate, verified step. When maintenance mode was already on,
`occ upgrade` keeps it on (`Maintenance mode is kept active`): replace the files
and upgrade under maintenance with writers paused, verify, then reopen.

On Nextcloud 35, `occ upgrade` ends with a schema comparison. When anything
differs, it prints `The database schema does not match what is expected for the
installed version` with the differing tables and points to
`occ db:schema:check -v`. That notice is not an upgrade failure. Only a
`chorestrike_` table in the list concerns the app; read it with the read-only
`occ db:schema:check -v` before reopening. After the update to `0.8.0-alpha.5`
on 2026-11-24 the notice named three unexpected indexes on core tables only
(`filecache`, `federated_invites`, `sharing_share_recipients`), and the check
named no ChoreStrike table.

#### 4. Enable the app

```bash
occ app:enable chorestrike
```

## Pre-Release Manual Test (gate)

Before cutting any release tag (alpha / beta / stable), execute the stage
protocol from the authoritative manual release test plan and complete its
sign-off record. **A release tag requires a completed record.**

- Plan + stage map + record template:
  [`../testing/release-test-plan.md`](../testing/release-test-plan.md)
- Gate definition: [`../release/release-strategy.md`](../release/release-strategy.md) → Exit Criteria
- **Stable only**: also run the upgrade/migration smoke on a personal instance
  (release-test-plan §16), with a backup taken first.

## Post-Deployment Verification

Operator-reported smoke of the installed `0.8.0-alpha.7` (2026-12-20, reported
2026-12-22), which also closes the open one of `0.8.0-alpha.6`: passed on phone and
desktop, reported as a whole. Both themes, *Today* as a child and as an adult and
Insights were not reported one by one, so apart from the background jobs and the log
the single ticks below still come from the versions before it: the smoke of
`0.8.0-alpha.5` (2026-11-24, reported 2026-12-03), after the `0.8.0-alpha.4` smoke of 2026-11-05, the `0.8.0-alpha.3`
smoke of 2026-10-29, the `0.8.0-alpha.2` smoke of 2026-10-19, the
`0.8.0-alpha.1` smoke of 2026-10-17 and the initial smoke of 2026-10-11: the
checks below are manual reports, not independent server verification, reported
as a whole rather than itemized; console/CSP checks and 403 probes were not
recorded separately. 2026-11-24 to 2026-12-03, nine days of everyday household
use on the screens of Releases A, B and C: the app runs without problems and
no defect was noticed. Which items of the handoff's list (*Today* as a child
and as an adult in both themes, completing with the hold button and the picker,
the task history and form, the calendar's suggested days, preferred days, the
*Daily household updates* switch, the energy of BUG-UX-014) were exercised on
their own is not recorded; no failure, so no API error code. 2026-11-05, phone and desktop, with the handoff's list as
the checklist: My Day signed in as a child with its own tasks, the one task row,
the *Longer task* option, *Next appointments* under *My tasks*, renaming a room
in Settings and a long view that reaches its end in both themes — no failure
reported, so no API error code; whether a refused change occurred, and so
whether its new message was seen, is not known. 2026-10-29,
phone and desktop: My Day including *Also possible today*, task completion with
the hold button, creating a task from a filtered Tasks view, "Last done on" on a
room task, renaming a room and a form dialog that stays open on an outside
click — no failure toast, so no API error code. Ticks that neither of these two
smokes re-checked carry the earlier results on the same instance: 2026-10-19 (the
calendar, Insights on a phone and the arcade) and 2026-10-17 (fresh private
browser window, cold login, dashboard, settings and the remaining views; the
member-completion failure of 2026-10-11 did not reproduce). Optional
Coins/reward checks are deferred, not passed or removed from the eventual
release gate.

- [x] App appears in Nextcloud app list
- [x] App icon visible in the app launcher
- [x] Main page loads without errors
- [x] Can create/view floors
- [x] Can create/view rooms
- [x] Can create/view tasks
- [x] Task completion works, including completion by a regular member; no failure toast
- [na] Effort-based Coins, rhythm progress and optional rewards behave as expected
- [x] User management works (invite, remove)
- [x] Nextcloud cron runs regularly (normally every five minutes); timeline and optional digest processing are operational, not dependent on page visits — since [`0.8.0-alpha.7`](#update-to-080-alpha7-2026-12-20): both jobs registered, 328 and 326 successful runs in about 43 hours, `room_days` with rows of each day, the first digest delivered on time. Up to `0.8.0-alpha.6` they [were not registered](#background-jobs-before-the-fix-rf-092-08), and the tick of that time was wrong. How to check: `occ background-job:list` names `DailyNotificationJob` and `TimelineJob`, and `room_days` has rows of the current day
- [ ] Test mode remains disabled; no test accounts, seeds or fixture resets were introduced
- [x] No errors in Nextcloud logs (`tail -f nextcloud/data/nextcloud.log`) — read-only check about 43 hours after the 2026-12-20 update to `0.8.0-alpha.7`: only the entries of `occ upgrade`, no warning or error, no HTTP 500; the household hardly used the app in that time, so a check under everyday use is still due. Earlier, read-only check from the 2026-11-24 update to `0.8.0-alpha.5` until 2026-12-03: no ChoreStrike entry at any level after the update, no HTTP 500, cron running; before the window, on `0.8.0-alpha.4`, two level-2 `Bootstrap denied: house already has members`, the intended security warning when an account without a membership opens the app. Earlier, read-only check of the first seven hours after the 2026-11-05 update to `0.8.0-alpha.4`: no ChoreStrike warning or error and no HTTP 500. Both defects of the earlier check are fixed in this version, which a quiet log over seven hours does not prove. Earlier, read-only check of 2026-10-29 to 2026-11-03 on `0.8.0-alpha.3`: one level-3 `Controller action failed` on a refused due-date change (BUG-UX-011) and two level-2 `Owner role required` entries from *Scheduling* (TECH-LOG-001), both due in the next version; the recurring `ChoreStrikeNotifier::prepare()` deprecation warning of `0.8.0-alpha.1` no longer appears since `0.8.0-alpha.2`. Known and harmless: one level-2 `cron.php` entry a few minutes after any `occ upgrade` on AIO, `Skipping updater backup clean-up - could not find updater backup folder …` — the core repair step `AddCleanupUpdaterBackupsJob` queues `BackgroundCleanupUpdaterBackupsJob` on every upgrade and AIO has no web-updater backup folder (Nextcloud `stable34`); it also shows that background jobs ran after the maintenance window

On AIO an unprivileged host account cannot read the server log, so this check
needs the operator or an explicitly approved read inside the Nextcloud
container. Filter on the `app` field `chorestrike`; up to `0.8.0-alpha.3` entries
show `no app in context`, so filter those on the message text or the app's URL
prefix.

### Performance

- [ ] Page load time < 2 seconds
- [ ] API responses < 500ms
- [ ] No memory leaks during extended use

## Rollback

### Recovery Boundary

A code downgrade does **not** reverse schema changes or restore data. Only use
a previous build against the current DB when that compatibility is proven;
otherwise recover a consistent whole-instance backup. A Nextcloud DB restore
rolls back **all apps and core state** to the recovery point, not just ChoreStrike.
Table-only restores are not an approved shortcut: cross-table/core identities,
receipts and financial relations can become inconsistent.

From `0.8.0-alpha.4` a task can carry more than 5 energy. An older build shows
such a task but cannot complete it, because its ledger guard stops at 5, so a
downgrade below that version has to count those tasks.

Before any production backup/restore, obtain explicit operator approval for
the named instance, access, recovery point/window, acceptable loss of writes
since that point, outage and other-app impact. Test authorization never grants
personal-server access. Keep raw dumps, config, file manifests and identities
in access-restricted gitignored private storage; do not print secrets in logs.

### Consistent Backup and Restore

For an ordinary app deployment, a completed current backup and the established
recovery procedure suffice; do not execute a restore just to satisfy this guide.
The following steps describe creating a consistent recovery point and conducting
an explicitly requested recovery or rehearsal, not a mandatory per-deployment test.

1. Identify the instance and every writer: web/API clients, cron/background workers, CLI jobs and other apps. Pause writers and scheduled tests; enable Nextcloud maintenance mode (`occ maintenance:mode --on`). Maintenance mode alone does not stop independent jobs.
2. Capture one consistent recovery point: Nextcloud/app code and built dependencies, config, entire DB (provider-native consistent dump/snapshot), applicable data directory/external storage and deployment configuration. Record private checksums and versions. Keep writers paused until capture finishes.
3. Only when a new rehearsal is explicitly requested, restore into a separately owned disposable target with isolated volumes/network and no outbound jobs/mail. Existing operator-confirmed tested recovery is sufficient without repeating this step. Restore matched code/config/data and the complete DB there, never over an unrelated instance. Verify permissions and provider/runtime compatibility before starting services.
4. If actual rollback is approved, repeat restoration only on the authorized target under quiescence; preserve pre-restore state for diagnosis. Restore the matched recovery set, not old code over a newer schema. Restart only the target's PHP/web processes for OPcache; never flush shared Redis or other apps' caches as an app recipe.
5. Before reopening writes, compare structure IDs/relations, planning/occurrences/agreements/pauses, history/shares/journal, wallet balances/ledger/reservations and reward facts, plus unrelated core/other-app sentinel state. Verify app enablement, migration inventory and representative reads. Perform Nextcloud's maintenance data-fingerprint procedure when restoring user files, as required by the server's recovery guidance.
6. Disable maintenance mode only after verification, resume named jobs/clients deliberately and monitor sanitized errors. Record actual outcome and restore time against the approved recovery window.

The synthetic rehearsal and required assertions live in
[`release-test-plan.md` §16](../testing/release-test-plan.md#16-upgrade--recovery).
It proves recovery of that disposable snapshot, not production recovery,
future upgrades, WP9 portability or baseline adoption.

## Support

### Phone Access

Open your Nextcloud in Safari or Chrome, sign in with your own invited account,
and select ChoreStrike from the web app menu. The app opens on My Day; bookmark
that actual URL so any Nextcloud subdirectory or `index.php` routing is preserved.
On iOS use Share -> Add to Home Screen; on Android use the browser menu -> Add
to home screen (wording varies). This is the web app, not a separate native
ChoreStrike client inside the Nextcloud file-sync app. Server connectivity is
required for loading, saving and completing tasks; a home-screen shortcut does
not provide offline completion or guarantee native push notifications.

- Issues: https://github.com/ChoreStrike/ChoreStrike/issues
- Documentation: see the [documentation map](../README.md)
- Changelog: see [`CHANGELOG.md`](../../CHANGELOG.md)
