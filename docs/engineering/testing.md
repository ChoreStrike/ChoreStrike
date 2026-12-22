# Test Environment Setup

This guide explains how to set up a Docker-based test environment for ChoreStrike that includes all Nextcloud dependencies required for PHPUnit tests.

> **Evidence hashes from before 2026-10-16:** the GitHub migration rewrote the
> history, so every commit hash changed
> ([ADR-018](../adr/ADR-018-repository-hosting-and-contributor-identity.md)).
> Run labels, archive prefixes and test counts are unaffected, but a commit SHA
> quoted as qualification evidence in an older plan, review record or backlog
> archive must be resolved through
> [`history-migration-2026-10-commit-map.tsv`](../release/history-migration-2026-10-commit-map.tsv)
> before it can be checked out or compared.

## Prerequisites

### Preferences and Digest Evidence (WP5)

The [notification pipeline](notifications.md) is covered by
`PreferenceServiceTest`/`PreferenceControllerTest` (self-only transport and the
merged validation matrix), `DigestScheduleServiceTest` (real calendar DST
gap/fold, UTC control, windows, cutoff and retained-history spacing), and
`DigestServiceTest` (dispatch-time relevance, current visibility, source-state
checks, quiet hours, pre-claim retry and uncertain outcomes).

`DigestDeliveryTest` verifies real-DB expiry/coalescing and a takeover queue
write sabotaged after insertion: the source completion and queue roll back
together, then the same receipt succeeds once and replays without another row.
`DigestConcurrencyTest` uses pipe barriers and a held house lock, never sleep
timing, with separate Nextcloud worker processes for materialization, claims,
crash-after-claim, preference toggles/time changes and timezone changes.
Preference/departure/erasure/schema extensions remain in their existing suites.

`quiet-digest.spec.ts` replaces the retired award-bell scenario and belongs to
`chromium-serial-db`: silent defaults and the Settings save, one combined
task/organizational digest with replay suppression, quiet/missed-window
suppression, and opted-in free/recognized-paused days with an eligible-delivery
positive control in the same job pass. A passing subset is not the release gate; run
`npm run test:e2e:gate` for all required scenarios in all gate projects.

The [automated family evidence boundaries](../testing/release-test-plan.md#122-automated-family-evidence-boundaries)
pin the neutral day, fixed/relative recurrence, same-browser login, real keyboard
execution and reduced-motion proofs. Shared-device tests own fresh login
sessions so logout cannot invalidate the gate's saved authentication states.
Reduced-motion tests observe transient canvas insertions and include an
opted-in positive control, rather than accepting a late empty DOM snapshot.

`family-rewards.spec.ts` (CS-PLAN-070 WP8, CS-PLAN-079) also belongs to
`chromium-serial-db`: it flips the catalog gate, roles and wallets against
the shared family seed and drives the reward UI flows through the browser
(owner administration while the catalog is off, child request → approval →
delivery, adult self-approval/cancellation/correction, funding hold,
privacy/identity boundaries, uncertain-command replay, and the
mobile/keyboard/EN-DE proof). APIs only set up data and stimulate
concurrent changes; the measured actions run in the UI.

### All Platforms (Windows, Linux, macOS)

- **Docker**: Version 20.10 or higher
  - Windows: [Docker Desktop](https://docs.docker.com/desktop/install/windows-install/)
  - Linux: [Docker Engine](https://docs.docker.com/engine/install/)
  - macOS: [Docker Desktop](https://docs.docker.com/desktop/install/mac-install/)

- **Git**: For cloning the repository

## Quick Start

### Runtime baseline (CS-PLAN-082)

`docker/test-runtime.json` is the single machine-readable frozen runtime
inventory. CS-PLAN-082 promoted the current-stable baseline on 2026-10-06: the
canonical `docker/compose.test.yml` stack now provisions **Nextcloud 35.0.4
(internal 35.0.4.3, source revision
`35fbfa08a0a68ab6eb940aaec12356160acebf82`) / PHP 8.4.29 / PostgreSQL 18.7**
(was: Nextcloud 31 / PHP 8.2 / MariaDB 10.6; PHP 8.4.25 → 8.4.26 with AIO
v14.3.0, CS-PLAN-084 D-084-09; NC 35.0.1 → 35.0.2, D-084-11; PHP 8.4.26 → 8.4.27 with
AIO v14.4.2, CS-PLAN-088 RF-088-11; AIO v14.4.3 keeps Nextcloud 34.0.5 and its components,
CS-PLAN-089; NC 35.0.2 → 35.0.3, and the AIO row to Nextcloud 35.0.2 and Redis
8.10.3 with AIO v15.0.2, CS-PLAN-090 RF-090-12; PHP 8.4.27 → 8.4.28, and the AIO row to
Nextcloud 35.0.3 with AIO v15.1.1, CS-PLAN-091 RF-091-16; both rows to Nextcloud 35.0.4,
PHP 8.4.29 and PostgreSQL 18.7, and the AIO row to Redis 8.12.2, with AIO v15.3.2,
CS-PLAN-092 D-092-94). `docker/Dockerfile.test` build
defaults are pinned to the inventory (PHP image `php:8.4.29-apache` by digest,
Composer 2.9.5 by digest, pinned server/notifications/viewer git revisions), so
a plain `docker compose -f docker/compose.test.yml up --build` always builds
this pinned runtime. The old disposable NC31 canonical stack was retired on
2026-10-06 after recording evidence; the names
`chorestrike-test`/`chorestrike-db` and port 8080 are reused by the new stack.
Promotion is a test-runtime default only — the canonical environment remains
disposable (fresh installs only); it is not the retained baseline adopted in
production on 2026-10-17 ([record](deployment.md#first-retained-baseline)).

The inventory `status` is `qualified` since 2026-10-15 (CS-PLAN-084 D-084-10):
both rows passed backend, full browser and package gates under that exact
inventory. The status is part of every selection hash (image labels,
`Dockerfile.test` default, pinned Jest hashes, gate and package bindings), so
it never changes on its own: a runtime update sets the new versions and the
status together, rebuilds all four images and reruns the gates. Tooling only
reports the status and never upgrades a `candidate`.

```powershell
# Offline validation; ordinary unit tests use frozen official-response fixtures.
npm run test:runtime:validate
# Read-only official discovery: exit 0 = no drift, 2 = update needed,
# 3 = unknown/error. Never rewrites inventory or running environments.
npm run test:runtime:check
# Asserts the running canonical chorestrike-test/chorestrike-db stack matches
# the frozen inventory.
npm run test:runtime:canonical
```

The `runtime-check` GitHub Actions workflow (`.github/workflows/runtime-check.yml`)
runs weekly and via manual dispatch for pre-release checks. It uses the same
inventory/checker and fails visibly on drift or unavailable/malformed metadata.
Discovery compares official server and AIO release metadata separately,
source-tag revisions and registry index/platform digests. Runtime execution
uses only the frozen identities; it does not query mutable aliases while
building or between browser pools. An image identity match is not an
installed-provider, browser, populated-update or recovery pass. The maintainer
must qualify and explicitly promote a newer baseline; the scheduled check never
builds, deploys, commits or updates it.

### Coherent Browser and OCC Targets

The browser/OCC helpers share `scripts/test-target.js`. A non-default
`NEXTCLOUD_URL` requires explicit `NEXTCLOUD_CONTAINER`; custom targets must use
a numeric loopback origin, publish exclusively on loopback interfaces, belong
to a `cs082-*` Compose project and a named
`nextcloud-mysql`, `nextcloud-pgsql` or `nextcloud-sqlite` service. Before a
seed/reset/job, the read-only preflight verifies both test-mode flags, the
container's published HTTP port, installed CLI/HTTP version and readiness.
Missing, ambiguous or mismatched targets fail before mutation. The HTTP test
API's authenticated test-mode gate remains required in addition to this guard.

Saved browser authentication is scoped by HTTP origin and OCC target under
`build/.playwright-auth/<target-hash>/`; a staged target cannot reuse canonical
sessions. Existing canonical local/CI names remain supported only when the
default origin has one unambiguous running candidate. Configured target URLs
must not contain credentials, query strings or fragments.

The existing service-container CI transport is a separate explicit exception:
`CI=true`, `NEXTCLOUD_CONTAINER=nextcloud`, `http://nextcloud:80`, both server
test markers and the `org.chorestrike.test-ci=chorestrike-e2e` container label
are required. Its probed HTTP peer address must match the inspected container's
network address/alias before any mutation. No arbitrary non-loopback URL is
accepted. Legacy `localhost:8080` routing requires both address families to map
to the inspected canonical container; numeric origins avoid DNS ambiguity.
Mutation callers use the validated normalized origin, never a raw URL prefix.

### Run Tests with Docker Compose

#### Alias-Free Runtime Packages

The ordinary test entrypoint (`docker/test-entrypoint.sh`, CS-PLAN-083 WP1)
provisions **alias-free**: it configures the complete `apps_paths` array
(`/apps` read-only + `/custom_apps` writable) atomically before any
app-dependent OCC/version/upgrade call, asserts that no `/apps/chorestrike`
alias exists and fails closed on unexpected existing configuration — every
ordinary gate run now proves the production layout. The populated
container-recreation flow keeps the previously imported configuration
without reseeding; the legacy symlink lived in the container filesystem, so
recreating the owned container removes it while config/data/DB volumes are
retained.

Before handing off a runtime archive, additionally qualify its extracted
bytes in a separate fresh, loopback-only PostgreSQL project on each
supported Nextcloud runtime.

Use `docker/package-smoke-entrypoint.sh` instead of `test-entrypoint.sh`, mount
the extracted app read-only at `/var/www/html/custom_apps/chorestrike`, and set
both `NEXTCLOUD_TEST_MODE` and `NEXTCLOUD_TEST_ENV` to `false`. The fixture
imports complete `apps_paths` atomically and refuses an existing `/apps` alias.
It creates a synthetic non-admin Nextcloud account, not app memberships/data;
no seed/reset/test API is called. Never point this fixture at production or an
existing household. Preserve failed fixtures for diagnosis rather than reset
them into a passing first-install result.

`tests/package/owner-smoke.cjs` accepts a private target JSON (`project`,
`container`, `url`, `image`, frozen `internalVersion`), extracted app directory, new private report path
and explicit `setup` or `verify` action:

```bash
node tests/package/owner-smoke.cjs target.json unpacked/chorestrike setup.json setup
node tests/package/owner-smoke.cjs target.json unpacked/chorestrike owners.json verify
```

The target must be a `cs082-*` Compose project with a `nextcloud-pgsql` service,
`org.chorestrike.package-smoke=true` container label, only numeric IPv4 loopback
bindings, matching HTTP port/image, both test markers false and the exact
read-only package mount. These checks precede account-setting/UI mutations;
this runner never weakens `scripts/test-target.js`'s test-mode requirement.
Both entry paths use `scripts/package-target.js`, reject conflicting markers
and URL credentials/query/fragment, and directly compare numeric-loopback HTTP
status with OCC (installed, frozen internal version, no maintenance or pending
DB upgrade). HTTP probes bypass proxies and never follow redirects.

`setup` asserts zero houses/members/floors/rooms before the normal **Today**
entry, requires successful daily/overdue reads, and then drives the real
wizard, which opens there for the first owner, to one owner, floor and room;
one weekly task created through the API gives that room a cleanliness value.
`verify` opens the old `#/dashboard` address, which must lead to Today, requires that
persisted state and tests 390x844/1440x900 with browser locales `de-DE`, `de` and
`en`. Native Nextcloud selects its `de` user catalog for the German cases;
unit tests separately exercise exact regional `getLanguage()` inputs. Do not
claim the core emitted `de-DE` when its actual language was `de`.

Checks include translated text, global/scoped styles, real inner/control
widths, timezone save/reload/restore, cancellation of floor deletion, and
Today/Settings lazy navigation. Every requested app script must use
the exact `custom_apps` URL, HTTP 200, JavaScript MIME and matching package
bytes. No l10n JSON request, scoped resource/console/page error or CSP violation
is accepted. The runner also rejects console warnings and records sanitized
API request/response ordering and error codes in its private reports, including
failed attempts. Before an intentional timezone-check reload, it waits for
outstanding reads to finish rather than filtering aborted requests into a pass.
Requests begun on a preceding login page are not attributed to the app scope.
Reports/screenshots remain private. Separately inventory/hash
all packaged chunks/licences; observed navigation alone does not fetch every
possible chunk. This supplements, not replaces, the full browser gate.

#### Package Identity Gate (CS-PLAN-083 WP2/WP3)

`npm run test:package:build` packages only from a **clean, HEAD-pinned
checkout** (a dirty or detached tree is a hard failure). The production
webpack bundle (locked `npm ci`) and the production Composer autoloader
(locked `composer install --no-dev`) are built inside the digest/platform-pinned
builder image `docker/Dockerfile.package` (pins in `docker/package-build.json`)
from a captured commit-SHA archive stream, including builder/configuration
inputs; unsuccessful Git probes and mid-run candidate drift fail closed. Host-OS path separators, ignored workspace
outputs and host timestamps can never leak into a qualified package. An
explicit commit-derived `SOURCE_DATE_EPOCH` feeds `webpack.config.js`; the
runtime archive is assembled with sorted entries, `0:0` ownership,
`0644/0755` modes and a fixed mtime. Final gzip compression also runs inside
the pinned Linux builder (recorded Node/zlib/platform identity, gzip mtime 0),
not the host's compressor, so `--verify-reproducible`
proves two independent builds byte-identical. The gate emits a package
manifest (per-file SHA-256), a source manifest (source-vs-git-blob comparison
with documented CRLF/LF provenance; non-line-ending drift fails) and an
asset-contract check (every template/controller-referenced asset is emitted;
every emitted chunk is reachable from the entrypoint chunk graph or an
explicitly named, reviewed exception). All artifacts land in gitignored
`build/package/<run-id>/`.

`scripts/package-licenses.js` inventories dependency packages from the actual
Webpack module graph and includes complete license texts, package attribution
and a hash inventory under runtime `licenses/npm/`. SPDX/comment notices alone
are insufficient. Missing standard copyleft/Apache texts use named locked
dependency sources; three npm distributions missing their MIT text use the
version-specific, immutable-upstream provenance in
`docker/package-license-overrides.json`. Unknown missing texts fail packaging;
the collector never fetches licenses at build time. Builder containers carry a
unique ownership token and are removed by verified ID after a client timeout.

`npm run test:package:smoke` is the one-command pre-handoff qualification:
build-package → safe extraction of the manifest-verified archive → per
runtime row (primary and AIO, from
`docker/test-runtime.json`) an owned `cs082-pkg-*` Compose project
(`docker/compose.package-smoke.yml`, both test markers false, read-only
package mount, `org.chorestrike.package-smoke=true`) → fail-closed package
target validation (separate from the true-marker test-target guard) →
alias-absence proof → `owner-smoke.cjs setup` (cold first bootstrap) →
`verify` (six owner cases) → background jobs → evidence identity checks → owned
teardown.
Both rows consume the same extracted, hash-verified archive bytes; the
qualification record binds candidate/input/archive/runtime/run identities
before and after the browser checks. The background job check (RF-092-08) requires every class in the package's
`lib/BackgroundJob/` in Nextcloud's job list, then runs the real `cron.php` once
and requires that it started each job and stored the cleanliness of the day. It
is the only check of that registration on an installed package:
`chorestrike:trigger-jobs` and the job tests call the services directly and pass
without it. The fixture uses native cron, so no page visit runs a job first, and
an export refuses a qualification record without this evidence.
Failed fixtures and evidence are
retained; cleanup only touches resources created and verified for that run.
Freshness checks refuse pre-existing containers, named volumes and networks,
including orphaned resources without containers. Every created resource carries
a unique run label; its inspected identity must remain unchanged before
volume-removing teardown. Extraction uses a new directory, rejects links and
unsafe/duplicate members, and verifies the complete file/directory inventory,
not merely manifest-listed hashes. Candidate identity must match the package
manifest and remain unchanged throughout qualification.
The frozen runtime images must exist (`node scripts/test-runtime.js build
--runtime=<row> cs082-runtime-<version>-local`). This gate supplements, never
replaces, the full canonical browser gate.

```bash
# Build and provision the test environment (this does not run tests)
docker compose -f docker/compose.test.yml up --build

# Or with legacy docker-compose:
docker-compose -f docker/compose.test.yml up --build
```

### Using the Test Script (Linux/macOS/WSL)

```bash
# Make the script executable
chmod +x scripts/run-tests.sh

# Run tests
./scripts/run-tests.sh
```

**Note for Windows users**: Use Git Bash/WSL for the shell wrapper, or invoke the Node runner directly from PowerShell.

The shell wrapper delegates to `node scripts/run-tests.js` (also usable directly
from PowerShell). It waits for full Compose health, verifies the frozen canonical
runtime, then runs both complete PHPUnit suites with skips forbidden. It stops
on the first failure and preserves its exit code. It uses the normal build cache
and leaves the canonical environment running; it never tears down shared resources.
Canonical config/data volumes and the database survive container recreation.
Set `TEST_RUNTIME_PRESERVATION=true` for a same-build recreate that must not
reseed existing facts; the default ordinary test provisioning deliberately seeds
the selected disposable profile. Keep preservation proofs separate from tests.
Only an explicitly authorized disposable-environment reset may remove these volumes.

After a primary Nextcloud patch promotion the kept volumes still hold the old
installation, and an ordinary start aborts on the version mismatch by design.
Move them with the official upgrade path instead of a reset, then recreate
normally (example from CS-PLAN-084 D-084-11, 35.0.1 → 35.0.2):

```bash
TEST_DB_PROFILE=family TEST_RUNTIME_PRESERVATION=true TEST_RUNTIME_UPGRADE_FROM=35.0.1.1   docker compose -f docker/compose.test.yml up -d --build --wait --wait-timeout 900
TEST_DB_PROFILE=family docker compose -f docker/compose.test.yml up -d --force-recreate --wait --wait-timeout 900
npm run test:runtime:canonical
```

An app version bump (`appinfo/info.xml`) on kept volumes needs no such step
(TECH-TEST-006): ordinary provisioning sees Nextcloud waiting for the app's
upgrade, runs `occ upgrade` before configuration and seed, and then reseeds as
usual. The core version check above still applies first, so this never updates
Nextcloud itself. Preservation mode never upgrades implicitly.

A migration step added **without** an app version bump would stay pending on
kept volumes, because Nextcloud applies an app's steps only when its version
changes (CS-PLAN-091 RF-091-01). Ordinary, seeded provisioning therefore
applies the app's own pending steps through the framework's migration service
once the app is enabled and before the seed; an installation that is current
is left alone. Preservation mode never does this: it proves the real upgrade
path.

All three GitHub Actions browser workflows build application assets before provisioning.
Their canonical startup awaits the app/seed readiness healthcheck and verifies
the frozen runtime before mutation. The companion profile/browser matrix uses
that same runtime: the mutable `nextcloud:35-apache` distribution image was
observed with PHP8.5.11, outside the verified PHP8.4 support contract, and is not
a substitute. Neither the companion matrix nor the source-built runtime claims
AIO packaging equivalence. Companion uploads contain only fixed-schema numeric
counts/status from `scripts/playwright-summary-reporter.js`; raw reports,
authenticated traces and attachments must stay local. The release gate retains
its existing sanitized per-scenario summaries.

## Manual Setup (Detailed)

### 1. Clone Repository

```bash
git clone https://github.com/ChoreStrike/ChoreStrike.git
cd ChoreStrike
```

### 2. Build Test Environment

```bash
# Build the Docker image (first time takes ~3-4 minutes)
docker compose -f docker/compose.test.yml build --no-cache
```

### 3. Run Tests

> Always `docker exec` into the **running** `chorestrike-test` container — never `docker compose run` (a fresh container skips the entrypoint, so Nextcloud is not installed and PHPUnit dies with `Exception: Not installed`).

```bash
# Make sure the environment is up
docker compose -f docker/compose.test.yml up -d

# Run all unit tests
docker exec chorestrike-test vendor/bin/phpunit --configuration phpunit.unit.xml

# Run all integration tests
docker exec chorestrike-test vendor/bin/phpunit --configuration phpunit.integration.xml

# Run a specific test file
docker exec chorestrike-test vendor/bin/phpunit tests/unit/Service/TaskServiceTest.php

# Run a specific test method
docker exec chorestrike-test vendor/bin/phpunit --filter testCreate_ValidData_ReturnsCreatedTask
```

### Isolated Supported-Database Matrix

`docker/compose.test-matrix.yml` is a **standalone companion**, not an override
to merge with the canonical compose file. It reuses the test image and shared
entrypoint, but has no fixed container names or published ports. Each provider
has independent Nextcloud config/data volumes and its own database where needed.
The `family` profile is mandatory in this matrix; SQLite uses the installed
Nextcloud database on disk, not an in-memory substitute.

Choose a new project name for each fresh-install run. Confirm that it has no
existing volumes first. Start providers sequentially because Composer installs
into the shared source mount; once provisioning finishes, their independent
databases may be tested in parallel. Never overlap two mutation suites on one
provider, and never use this companion to reset the canonical browser database.

```powershell
# Replace this example identity with a new, exclusively owned run identity.
docker volume ls --filter label=com.docker.compose.project=cs-wp9-example
docker compose -p cs-wp9-example -f docker/compose.test-matrix.yml --profile mysql --profile pgsql --profile sqlite config --quiet
docker compose -p cs-wp9-example -f docker/compose.test-matrix.yml --profile mysql up -d --build --wait --wait-timeout 600
docker compose -p cs-wp9-example -f docker/compose.test-matrix.yml --profile pgsql up -d --wait --wait-timeout 600
docker compose -p cs-wp9-example -f docker/compose.test-matrix.yml --profile sqlite up -d --wait --wait-timeout 600

# Repeat these gates for nextcloud-mysql, nextcloud-pgsql and nextcloud-sqlite.
docker compose -p cs-wp9-example -f docker/compose.test-matrix.yml exec -T nextcloud-pgsql vendor/bin/phpunit --configuration phpunit.unit.xml --fail-on-skipped --do-not-cache-result
docker compose -p cs-wp9-example -f docker/compose.test-matrix.yml exec -T nextcloud-pgsql vendor/bin/phpunit --configuration phpunit.integration.xml --fail-on-skipped --order-by=default --do-not-cache-result
docker compose -p cs-wp9-example -f docker/compose.test-matrix.yml exec -T nextcloud-pgsql composer cs:check

# Capture candidate/image/runtime identities and results BEFORE owned cleanup.
docker image inspect chorestrike-wp9-test:local --format "{{.Id}}"
docker compose -p cs-wp9-example -f docker/compose.test-matrix.yml --profile mysql --profile pgsql --profile sqlite down -v
```

#### Running the staged targets in parallel (TECH-TEST-009)

`scripts/run-tests.js --matrix` runs both complete PHPUnit suites on staged
targets that already exist (the staged rows of `test-runtime-stage.js`, see
[Current-Stable Candidate Staging](#current-stable-candidate-staging)) and
keeps the evidence a summary line loses:

```powershell
node scripts/run-tests.js --matrix --run-id <id> `
  cs082-<run>-mysql:mysql:cs082-runtime-35.0.4-local:8183 `
  cs082-<run>-pgsql:pgsql:cs082-runtime-35.0.4-local:8182 `
  cs082-<run>-sqlite:sqlite:cs082-runtime-35.0.4-local:8184 `
  cs082-<run>-aio:pgsql:cs082-runtime-35.0.4-aio-local:8185:aio
```

- Targets are `project:provider:runtime:port[:primary|aio]`. Every target first
  passes the read-only `test-runtime-stage.js verify`; one failed verification
  stops the run before any suite starts. The mode never provisions, seeds,
  resets or cleans anything, and the staged rows must have been started from the
  checkout that runs the matrix (they bind-mount it).
- Independent targets run in parallel; the unit and integration suite of one
  target run in sequence, never overlapping on one database.
- Each suite passes `--log-junit` and keeps its complete stdout/stderr under
  `build/test-reports/<run-id>/<runtime>-<row>/<provider>/` as `<suite>.junit.xml`
  and `<suite>.log` (gitignored; the report names a failing test even when the
  run only prints a total). Two targets can never share a report directory.
- The aggregate fails on a failed or interrupted process (its exit code is
  preserved), a missing or unreadable report, or any failure, error or skip in a
  report; `--fail-on-skipped` stays on. There are no retries: a failed attempt
  stays as evidence and is attributed to a regression test or reported as an
  unresolved finding, never discarded.
- Closing an unattributed failure as *not reproduced* needs three complete clean
  four-target runs (primary MySQL/MariaDB, PostgreSQL, SQLite and the AIO row)
  on one unchanged source and runtime set. That bounds the observation; it is not
  a root-cause fix.

Health is fail-closed: validated selector/settings and PDO driver, authenticated
DB readiness, successful Nextcloud installation on the expected provider, app
enablement, HTTP readiness and successful required seed all precede the ready
marker. `TEST_DB_TYPE` accepts `pgsql` (canonical default), `mysql` or `sqlite`;
Nextcloud stores the latter as `sqlite3` and reports PostgreSQL as `postgres`.
No native PostgreSQL/SQLite client is required: probes use the actual PDO driver.
`TestEnvironmentProvisioningTest` checks selector refusal and readiness failure
paths; `SupportedDatabaseSchemaTest` verifies the real migrated schema, applied
migration identities, provider, family reset/bindings and quiet defaults.

A healthy install or green schema subset is **not** a full matrix pass. WP9 still
requires the complete no-skips integration suite and the separately owned
browser/human evidence. Preserve failed attempts and do not replace full gates
with filtered reruns. The current portability findings/evidence live in
[CS-PLAN-080](../plans/active/cs-plan-080-wp9-cross-db-and-family-evidence.md).

Workflow query budgets retain their MariaDB ceilings. The provider checks pin
PostgreSQL's exact `SELECT lastval()` count (7/3/1/2 for completion, undo,
postpone and date correction) and SQLite's exact self-assignment lock count
(7/7/2/5); only those documented transport/locking statements are added to the
corresponding raw query ceiling (`QueryBudgets::assertPortableWriteBudget()`).
No arbitrary provider allowance or dropped result/lock assertion is permitted.

#### Current-Stable Candidate Staging

The canonical stack is the promoted CS-PLAN-082 baseline (see
[Runtime baseline](#runtime-baseline-cs-plan-082) above); the old canonical/WP9
resources remain historical evidence, not the default. The staging procedure
below stays the way to run isolated, exclusively owned staging targets against
the frozen inventory. `docker/test-runtime.json` pins the primary row (the latest upstream stable
Nextcloud) and the separate AIO row (the Nextcloud release of the operator's
AIO, 35.0.4 since AIO v15.3.2, 35.0.3 with AIO v15.1.1, 35.0.2 with AIO v15.0.2, Nextcloud 34
before). Since
AIO v15.1.1 both rows hold the same patches, so their selections share one
identity; the image names stay row-aware, and the AIO stage adds Redis.
`test-runtime.js check` checks
upstream, the AIO bundle and every row's source/image identity without
rewriting anything. Exit 2 means update-needed; malformed/unavailable metadata
exits 3, never green. For the PHP, Composer and database images and Redis it
compares the image of the inventory's platform (`linux/amd64`), not the digest of
the tag's index: the index also moves when another platform is rebuilt or added,
which changes nothing the rows run (operator, 2026-12-22, TECH-RUNTIME-004).

```powershell
npm run test:runtime:validate
npm run test:runtime:check
node scripts/test-runtime.js build cs082-runtime-35.0.4-local
node scripts/test-runtime.js verify-image cs082-runtime-35.0.4-local

# Use distinct fresh projects and unused loopback ports; start sequentially.
node scripts/test-runtime-stage.js up cs082-example-pgsql pgsql cs082-runtime-35.0.4-local 8182
node scripts/test-runtime-stage.js up cs082-example-mysql mysql cs082-runtime-35.0.4-local 8183
node scripts/test-runtime-stage.js up cs082-example-sqlite sqlite cs082-runtime-35.0.4-local 8184

# Read-only verification of the installed, enabled, seeded provider target.
node scripts/test-runtime-stage.js verify cs082-example-pgsql pgsql cs082-runtime-35.0.4-local 8182
docker exec cs082-example-pgsql-nextcloud-pgsql-1 vendor/bin/phpunit --configuration phpunit.unit.xml --fail-on-skipped --do-not-cache-result
docker exec cs082-example-pgsql-nextcloud-pgsql-1 vendor/bin/phpunit --configuration phpunit.integration.xml --fail-on-skipped --order-by=default --do-not-cache-result
```

The stage runner uses the matrix companion plus an in-memory override. It pins
immutable app-image IDs and database digests, publishes only numeric loopback,
and refuses pre-existing labelled or name-colliding resources before pulling or
provisioning. A failed run retains its own resources for diagnosis; rerunning
`up` requires a new project, not automatic cleanup or reuse. `verify` never
seeds/resets. PostgreSQL 18 mounts the owned database volume at
`/var/lib/postgresql` and sets `PGDATA=/var/lib/postgresql/18/docker`; the old
PostgreSQL 16 data-directory mount is rejected, never reused or upgraded here.

Frozen code/PHP versions, installed configuration version and matching HTTP
readiness precede the seed. After provisioning, actual source/runtime/provider
versions, database image identity/layout, enabled app and complete health must
match the inventory. The real configured connection must use the fixed matrix
host/port/database and resolve to the owned companion on the project network;
SQLite must use the fixed path below the checked owned data volume. Matching
mutable configuration/environment selectors cannot certify an unused companion.
Browser mutation preflights also require an exact matching
CS082 runtime row, not merely equal older HTTP/CLI versions. Browser calls use
`NEXTCLOUD_URL=http://127.0.0.1:8182` and
`NEXTCLOUD_CONTAINER=cs082-example-pgsql-nextcloud-pgsql-1` together; authentication
state is scoped to both. A port change alone must never reroute OCC implicitly.

For the named AIO row, add `--runtime=aio` to image build/verification and the
final `aio` argument to the stage runner, with a distinct image/project/port.
Both rows can hold the same Nextcloud patch (the AIO row's release is then the
primary row's update source), so an AIO image carries `-aio` in its name:
`node scripts/test-runtime.js selection --runtime=<row> --patch=<patch>` prints
the name the tooling expects.
The row tests the Apache-based app runtime, not AIO packaging or production.

#### AIO-Near Runtime Row

The project rule ([Runtime Currency](../standards/ai/rules/project-rules.md#runtime-currency-nextcloud-aio))
requires the exact Nextcloud release of the operator's current AIO in every
deployment gate. `test:runtime:check` therefore reads the official AIO
container sources of the highest stable AIO release tag and reports drift separately
for the bundled Nextcloud (`aio-bundle`) and each subcomponent the app runs
against: PHP (`aio-php`), APCu (`aio-apcu`), phpredis (`aio-phpredis`), Redis
(`aio-redis`) and PostgreSQL (`aio-postgres`). Unparsable sources fail closed.
Since v15.2.0 AIO pins its base images by floating tags (`php:8.4-fpm-alpine3.24`,
`redis:8.12-alpine`, `postgres:18-alpine`), and its published containers carry channel and
build-date tags, none named after a release. The check therefore compares at the precision the
release pins: PHP and Redis at least to the minor, PostgreSQL at least to the major, APCu and
phpredis exactly. A pin that no longer holds the inventory's exact version is drift; a coarser
pin (`php:8-fpm`, `redis:latest`) fails closed.
The production AIO always runs the latest stable AIO release, because AIO updates itself
whenever it starts (operator, 2026-12-18); nobody has to report its versions. When the row is
promoted, its exact PHP, Redis and PostgreSQL patches come from the published images of the
stable channel, read without a pull (`PHP_VERSION`, `REDIS_VERSION` and `PG_VERSION` in the
output); APCu and phpredis come from the release's sources, as the check reports them:

```bash
docker buildx imagetools inspect ghcr.io/nextcloud-releases/aio-nextcloud:latest --format '{{json .Image}}'
docker buildx imagetools inspect ghcr.io/nextcloud-releases/aio-redis:latest --format '{{json .Image}}'
docker buildx imagetools inspect ghcr.io/nextcloud-releases/aio-postgresql:latest --format '{{json .Image}}'
```

The `NEXTCLOUD_VERSION` of the first image must be the one the check reports for the release
(`aioNextcloud`); if it differs, the channel is moving and the promotion waits. In CI the check sends
the workflow's read-only `GITHUB_TOKEN` to `api.github.com` only, because unauthenticated API
reads from a shared runner hit the rate limit; a failed read names host and status, never the
token.
Upstream Nextcloud and AIO are both the highest stable `vX.Y.Z` entry of the
release list, never GitHub's `releases/latest`: that is the most recently
*published* release, and Nextcloud publishes backport patches after the newest
branch (2026-10-15: 35.0.2, 34.0.5, then 33.0.10) while AIO also publishes
`helm-chart-*` releases.

The AIO row stage (`node scripts/test-runtime-stage.js up <project> pgsql
cs082-runtime-<aio-version>-aio-local <port> aio`) adds a pinned Redis companion
(`cache.redis` in the inventory) on the project network. The entrypoint then
mirrors the AIO Nextcloud container: PHP sessions in Redis with session
locking, `memcache.distributed` and `memcache.locking` on Redis, APCu as
`memcache.local`. `verify` proves a real cache round trip through Nextcloud's
cache factory, the Redis session handler and the owned, pinned, healthy Redis
peer. The primary row and the canonical stack stay APCu-only.

```powershell
node scripts/test-runtime.js build cs082-runtime-35.0.4-aio-local --runtime=aio
node scripts/test-runtime.js verify-image cs082-runtime-35.0.4-aio-local --runtime=aio
node scripts/test-runtime-stage.js up cs082-<run-id>-aio pgsql cs082-runtime-35.0.4-aio-local 8185 aio
docker exec cs082-<run-id>-aio-nextcloud-pgsql-1 vendor/bin/phpunit --configuration phpunit.unit.xml --fail-on-skipped --do-not-cache-result
docker exec cs082-<run-id>-aio-nextcloud-pgsql-1 vendor/bin/phpunit --configuration phpunit.integration.xml --fail-on-skipped --order-by=default --do-not-cache-result
```

Residual differences that remain unmodeled (named, not hidden): PHP-FPM behind
AIO's Apache httpd/Caddy proxy instead of mod_php, igbinary serializers,
memcached/imagick extensions, Redis authentication/TLS, notify_push, Imaginary
and AIO's other optional containers.

The frozen rows carry no upstream limitation since 2026-12-18. A reviewed one is
recorded in `UPSTREAM_BUILD_CONDITIONS` rather than hidden by changing upstream vendor
trees, and `verify-image` reports it as `upstreamLimitations`, never as a clean
dependency gate. The last one, the stale root lock in the Notifications pin of Nextcloud
35.0.2, left the inventory when 35.0.3 became the update source of both rows
(CS-PLAN-092 D-092-94): 35.0.3 and 35.0.4 ship a current lock, so the dry run of every
pin must stay free of warnings. Installed production packages must equal the lock (19 on
every row), and production dry-run warning sets must match exactly.

The `lcobucci/clock` 3.0.0 platform failure of Nextcloud 34 on PHP 8.4
(approved 2026-10-06, D-084-09) left the inventory with that major version on
2026-11-12 (CS-PLAN-090 RF-090-12): every 3rdparty platform check must pass now,
and its return fails closed.

Extra, changed, **or missing** platform failures/warnings fail closed. A newer
upstream artifact requires requalification and review of these exact assertions
in `UPSTREAM_BUILD_CONDITIONS`; remove a disposition only after the replacement
artifact passes its native platform/lock gates and the affected runtime matrix.
Do not broaden the allowlist or suppress diagnostics during a promotion.

Neither ordinary seeded staging nor a same-build recreate proves a genuine
populated update or whole-instance recovery. Keep P1/P2/P3 fixtures separate;
populated preservation, real runtime update and whole-instance recovery proofs
run through `scripts/test-runtime-preservation.ps1` (documented below).

The Windows PowerShell preservation runner uses fresh, synthetic, owned targets:

```powershell
powershell -NoProfile -File scripts/test-runtime-preservation.ps1 -SelfTest
powershell -NoProfile -File scripts/test-runtime-preservation.ps1 -Proof p1 -Provider pgsql -Port 8198
powershell -NoProfile -File scripts/test-runtime-preservation.ps1 -Proof p2 -Provider pgsql -Port 8198
powershell -NoProfile -File scripts/test-runtime-preservation.ps1 -Proof p2 -Provider pgsql -Row aio -Port 8198
powershell -NoProfile -File scripts/test-runtime-preservation.ps1 -Proof p3
powershell -NoProfile -File scripts/test-runtime-preservation.ps1 -Proof p4 -Provider mysql
powershell -NoProfile -File scripts/test-runtime-preservation.ps1 -Proof p4 -Provider pgsql -Row aio
```

Run sequentially with an unused port. P1/P2 support `mysql`, `pgsql` and `sqlite`;
P1 uses the primary row, P2 supports either pinned row, and P3 is primary PostgreSQL.
Build and verify both frozen patch images before P2 (add `--patch=previous` to
the source build/verification). P1 recreates the same build on retained volumes;
P2 uses the official Nextcloud upgrade on populated facts without reseeding.
The preservation operation verifies the complete pinned source installation,
owned mounts, database peer and HTTP/test-mode target before any teardown, then
verifies the target after recreation. A passing P1/P2 tears its project down
with `--remove-orphans` (the AIO Redis peer comes from the stage script's overlay,
not the matrix file) and fails unless no container, volume or network with the
project label remains. Fixture ownership tests exercise the actual PHP
predicate; the PowerShell self-test covers routing, cleanup, teardown residue
and UTF-8 logs.

P3 captures code/config/data plus PostgreSQL database and role/authentication
state, and restores into a fresh owned cluster after stopping/disconnecting the
source. Database dumps alone do not recreate PostgreSQL roles. Raw artifacts,
including role credentials, stay under gitignored `private/`; never publish them.
The proof checks whole-database rows, file hashes, app/core sentinels, migration
identity and post-restore mutations. Negative controls separately test pipeline
failure, corrupted-file checksum rejection, data divergence and wrong code version.
Cleanup must report failures and remove owned networks as well as containers.
These synthetic proofs neither adopt a retained baseline nor prove production AIO
backup configuration. Never run ordinary reseeding suites on populated proof targets.

P4 is the app update itself (CS-PLAN-090 WP-F): P1 to P3 keep the app build
and so never run a new migration step. It installs the build of the retained
baseline (`$UpgradeSource` in the runner: version and release commit, exported
with `git archive`) on an owned target, checks that this build ships exactly
the pinned migrations, and populates it through that build's own services:
next to the family seed room tasks on a fixed weekly, a fixed monthly and a
one-time rule and one that sleeps, preference rows with their command
receipts (one of them without an actor, as an account erasure leaves it),
pause rows in every stored state, a coin factor, a bonus day, a completion
that closed its cycle, a fixed cycle that an undo left behind later work,
today's stored suggestion, an icon and colours of places and a member who left.
Two weekly tasks stand for an installation whose jobs never ran (RF-092-08): one
nobody touched for 24 days, and one that still sleeps 20 days after its wake day;
the fixture moves their days through the database layer, because no command acts in
the past. Then it replaces the files with the candidate under maintenance mode
and runs `occ upgrade`, as a deployment does. `tests/recovery/upgrade-fixture.php`
sits next to the app because it runs on both builds. It must fail on the state
before the update, and afterwards find the expected change and nothing else: the
app tables of the source build and the app config (except `installed_version`) are
compared row by row in every column that build had. The runner also requires that
the update applied exactly the candidate's unpinned migration steps.
The update from `0.8.0-alpha.6` to `0.8.0-alpha.7` has none, so every row is
identical, and the expected change is Nextcloud's job list: the source build has
no ChoreStrike job in it, the candidate both. A second `occ upgrade` finds no work
and changes nothing, and the read-only schema parity cases pass on the upgraded
database. Then the runner calls Nextcloud's own `cron.php` once. That first pass
starts both jobs, records the three missed rounds of the untouched task, wakes the
sleeper as of its wake day and stores today's cleanliness once per room; the pass
after it records the sleeper's two missed rounds. Work, wallets, Coins, closed
cycles and the stored days stay as they are, no digest slot of an earlier day
appears, and a third pass changes nothing. Last the candidate's services run on the household: a command of
before the update and a new one replay, the statistics count the cycle the source
build closed, a completion closes its cycle and the stored day follows the live
reading (`upgrade-cycles.php`), and the first pass after the window of the cycle
the undo left behind records it as missed, once and without moving Coins
(D-092-40). The fixture is rewritten for every release: the checks of the update to
`0.8.0-alpha.6` (the new table and columns, the forgotten payload hashes) left
with it.
P4 supports
`mysql`, `pgsql` and `sqlite` on the primary row, and `pgsql` on the AIO row's
Nextcloud and PHP image, there without the Redis peer. Move `$UpgradeSource`
with every verified deployment. A candidate that still carries the installed
version cannot be updated to; before the release's version bump pass
`-StampVersion <next version>`, which changes the version in the owned copy only
and is recorded as `versionStamped` in the summary. A release qualification
runs unstamped.

After the fresh install of P1, the Nextcloud upgrade of P2 and the app update
of P4 the runner reads Nextcloud's own schema comparison
(`occ db:schema:check -v`, logged as `schema-check-<stage>.log`) and fails on
any line that names a ChoreStrike table (TECH-TEST-016). Core tables may
differ; they are not the app's. The one named exception is a line that differs
only in its column comment on SQLite: SQLite keeps no column comments, so the
comparison reports them on a fresh install and an upgraded one alike. A
difference of type, default, length or index fails on every provider, and a
real one is fixed by a new ordered step, never by an edited applied one. The
filter has its own case in `-SelfTest`.

A new migration step that arrives before the release's version bump is not
applied to kept canonical volumes, because Nextcloud sees no app update. Until
the bump, staged matrix projects (fresh installs) carry it; on the canonical
stack apply it once through the migration runner
(`(new \OC\DB\MigrationService('chorestrike', $connection))->migrate()` as
`www-data`) instead of resetting the volumes.

Nextcloud 31's `QBMapper` binds mutable `date` properties using datetime
parameters. SQLite therefore may retain a midnight suffix where MariaDB and
PostgreSQL normalize a DATE column. Raw fixture queries and the day bounds of
`OccurrenceMapper` use half-open local-day boundaries (`>=` the day, `<` the
next day) rather than date-string equality, an inclusive textual upper bound or
an exclusive textual lower bound; entity/schema date semantics remain unchanged.
`OccurrenceDayBoundsTest` writes its rows through the entity on fixed days, so
the provider suites prove every bound on any weekday (RF-090-57). The optional closed-week family
evidence seed keeps its overdue example before that completed week, without
fabricating a pause or a successful completion. Digest concurrency workers
bootstrap/capture stale inputs before the parent holds SQLite's database write
lock, then use a two-way go/attempt barrier to exercise the locked mutation.

The portable bootstrap, completion, house-mutation, setup, task-creation and
planner races use `tests/integration/Support/QueryBarrier.php`. The existing
live DBAL SQL-logger seam releases the holder only when the contender reaches
its required INSERT or locking statement. SQLite uses the production mapper's
first-write primitive, not `FOR UPDATE`. Real-service pair races pause the
helper immediately before its outer commit, after its real writes and locks;
publishing a start signal alone cannot prove overlapping transactions. Require
the contender marker, persisted competing effects and a normal helper exit with
empty stderr. The barrier has bounded missing-signal/worker-exit controls and
restores the previous logger; polling delays are not the ordering proof.

Integration fixture cleanup is ownership-scoped, not a database reset.
`IntegrationTestCase` discovers service/worker-created floors, rooms, mounts and
completions beneath its registered fixture roots before deleting any parents.
It removes completion shares/revisions, source-free room events, checklist
progress, timelines and wallet entries before the corresponding parent rows.
Do not delete completion or structure rows in subclass teardown ahead of this
discovery. Task definitions are not owned merely because a fixture mounts them:
register genuinely new service-created definitions with `registerCreatedTask()`.
Setup controller tests override only instance routing to use an owned house,
leaving the installed instance household intact. `Support/FixtureCleanupTest`
executes the affected suites' real teardown and compares every app table with
its pre-test snapshot, including unrelated fixtures, shared definitions and
repeated/empty cleanup. This is fixture isolation evidence, not a substitute
for a fresh-volume installation or the full provider suite.

### 4. Interactive Development

#### Native User-Rate Limits

The disposable test image installs APCu and the entrypoint configures
`memcache.local` plus `ratelimit.protection.enabled=true`. Nextcloud 31's native
rate-limiter uses its distributed-cache factory, which falls back to the local
cache. A `NullCache` cannot retain attempts across requests and is not valid
evidence for a 429 boundary. Production operators must likewise provide a
working request-shared Nextcloud cache; the app does not implement a replacement
limiter or assume that an unconfigured cache enforces the annotations.

`family-membership-hardening.spec.ts` owns fresh synthetic NC accounts through
OCC, verifies all three 60-calls/300-second endpoint boundaries and both
identity/endpoint isolation, then deletes only those accounts. It runs solely
in `chromium-serial-db`, without cache flushing or shortened limit windows.
`settings.spec.ts` also owns the serial pool: its populated reset proof compares
setup/structure, task/occurrence facts, completion allocation/history, wallet
reservations, reward terms and earned recognition after cancel, failure, retry
and receipt replay. Never run either spec concurrently with another DB writer.

For interactive debugging or running commands inside the container:

```bash
# Start a shell in the test container
docker exec -it chorestrike-test bash

# Then inside the container:
vendor/bin/phpunit --filter testCreate_ValidData_ReturnsCreatedTask
```

#### Rebuilt Bundles and GUI Reviews (TECH-DEV-002)

Nextcloud serves app scripts as immutable for half a year under a `?v=` made of
the app version and the theming cache buster. The app version stays the same
between builds on a development stack, so an open browser used to keep the old
entry bundle and load the new lazy chunks next to it. The test entrypoint holds
the theming cache buster at the build time of `js/chorestrike-main.js`: it sets
it before the stack reports ready and follows every later build within about
two seconds (`npm run build` or `npm run dev`), each with a line in the
container log, so a normal reload fetches the new bundle. Under
`npm run watch` the lazy chunks keep the address of the first build, so any
rebuild that changes a lazy chunk needs a forced reload or a fresh
`npm run dev`. The rule runs in the entrypoint: if the address does not follow
a build, the container predates it, and `docker restart chorestrike-test`
re-runs the entrypoint, which reprovisions and reseeds the disposable stack.
For a GUI review: build, wait until the stack is healthy, seed, and check that
the page's `chorestrike-main.js?v=` ends with the bundle's build time
(`stat -c %Y js/chorestrike-main.js` in the container); no forced reload is
needed. Installs are not affected: a release changes the app version.

## Platform-Specific Notes

### Windows

#### Docker Desktop + WSL2 (Recommended)

1. Install [Docker Desktop](https://docs.docker.com/desktop/install/windows-install/)
2. Enable WSL2 backend in Docker Desktop settings (Settings → General → Use WSL 2)
3. Enable Virtualization in BIOS (if not already enabled)
4. Install [WSL2](https://docs.microsoft.com/en-us/windows/wsl/install):
   ```powershell
   wsl --install
   ```
5. Clone and run tests from WSL:
   ```bash
   wsl
   cd /mnt/c/path/to/ChoreStrike
   docker compose -f docker/compose.test.yml up --build
   ```

#### Docker Desktop + PowerShell (Alternative)

1. Install Docker Desktop
2. Open PowerShell
3. Run:
   ```powershell
   docker compose -f docker/compose.test.yml up --build
   ```

### Linux

```bash
# Install Docker (example for Ubuntu/Debian)
sudo apt update
sudo apt install docker.io docker-compose-plugin

# Add user to docker group (requires logout/login)
sudo usermod -aG docker $USER

# Run tests
docker compose -f docker/compose.test.yml up --build
```

### macOS

```bash
# Install Docker Desktop
brew install --cask docker

# Run tests
docker compose -f docker/compose.test.yml up --build
```

## Troubleshooting

### "Cannot connect to Docker daemon"

- **Linux**: Ensure your user is in the `docker` group and Docker service is running:
  ```bash
  sudo systemctl start docker
  ```
- **Windows/macOS**: Ensure Docker Desktop is running

### "Class OCP\* not found"

This means the test is running outside the Docker environment or Nextcloud core is not properly loaded. Always use `docker compose -f docker/compose.test.yml` to run tests.

### "Failed to open stream: No such file or directory"

The Nextcloud server clone might have failed. Rebuild the image:
```bash
docker compose -f docker/compose.test.yml down --rmi all
docker compose -f docker/compose.test.yml build --no-cache
```

### Permission Denied Errors

```bash
# Fix permissions on Linux/WSL
sudo chown -R $USER:$USER .
```

### Slow Test Execution

On Windows without WSL2, file operations can be slow. Enable WSL2 backend in Docker Desktop for better performance.

### Interrupted DB Jobs and Fixture Diagnosis

A client/tool timeout does **not** prove that container-side PHPUnit or its
helper processes stopped. Before another integration, seeding, recovery or
browser mutation job, inspect `docker top chorestrike-test -eo pid,ppid,etime,args`
and verify that the previous PHPUnit/OCC/helper writers have exited. Wait for
bounded owned workers or stop only positively identified test-owned processes;
never start a second writer on the assumption that losing the Docker client
cancelled the first. The CS-PLAN-081 DB-free timeout probe demonstrated this
survival mechanism, not overlap during its historical failing run.

Preserve each failed attempt's command, candidate identity, output/test names,
stacks, ordering, timestamps and process state before rerunning. PHPUnit's
`depends,defects` cache can reorder later runs. For an order-independent
diagnostic comparison, explicitly use `--order-by=default --do-not-cache-result`
alongside `--fail-on-skipped`; a green rerun is neither root-cause proof nor
permission to discard the earlier failure. Probe both DBAL nesting and native
transaction state without committing/rolling back unknown inherited state.
The integration base cleans its owned app fixtures but retains Nextcloud
accounts; new-account provisioning and reuse therefore exercise different paths.

Concurrency helpers must prove successful commit **and normal exit** before
parent cleanup or final assertions. A pre-commit readiness signal proves only
that the worker reached that point. `OwnerCommandAuthorizationTest` and
`HouseMutationConcurrencyTest` hold a second connection at a query barrier;
`CycleTimelineTest` starts two job workers on one go signal and adds up what
each of them wrote. An aborted independent row-holder transaction does not
explain disappearance of other tests' house/member fixtures.

Time-sensitive tests should use existing explicit-clock seams and fixed
expectations. At Sunday 22:30 UTC in summer (23:30 in winter), Berlin and UTC
can select different calendar weeks. `TimezoneDayBucketingTest` now pins both
same-week offsets and these cross-week cases through
`WeeklyGoalService::progressForWeek`; comparing live current-week starts as if
they always differ by only one or two hours is invalid.

## Continuous Integration

### Retained-Baseline and Recovery Evidence

The [canonical retention rule](../standards/ai/rules/project-rules.md#data-retention-boundary)
is active since the first retained baseline (`0.8.0-alpha.1`, adopted
2026-10-17, [record](deployment.md#adoption-record-2026-10-17)); disposable dev
installs stay fresh-install-only. Exercise every new migration against a
populated copy of that recorded baseline on all supported providers; assert preserved identifiers,
relations, planning/history and financial facts and fresh/upgrade schema parity.
An unchanged-app reinstall, edited already-applied step, or restore of the same
build does not prove an upgrade. `npm test` rejects an edited, renamed or removed
applied step against the pinned inventory `tests/migrations/applied-migrations.json`
(`tests/unit/scripts/appliedMigrations.spec.js`).

The first such step is `Version1034` (CS-PLAN-090 WP-F, data only). Its proof
has two parts: `tests/integration/Db/AnimationDefaultStepTest.php` runs the
step on every provider inside a transaction that is rolled back (every row on,
version plus one, nothing else, an empty table left alone, a recorded step not
applied again), and the P4 proof of the
[preservation runner](#isolated-supported-database-matrix) runs the real app
update from the installed build. A fresh install applies schema steps only, so
a data-only step does not run there; `PreferenceDefaultsTest` shows that new
rows get the same default. `SupportedDatabaseSchemaTest` and
`FreshInstallMigrationSmokeTest` skip a step that inherits `changeSchema()`.

Recovery runs need exclusive ownership, with no integration/browser/cron mutation
jobs overlapping the backup point or assertions. Use separately named disposable
containers/volumes and isolated network; never restore into the personal server,
the canonical browser pool or unrelated volumes. Capture matched code/config,
whole DB and applicable data while writers are paused, then compare ChoreStrike
facts **and unrelated Nextcloud sentinel state** after restoration. Test a
deliberate post-backup divergence to show restoration actually replaced state.
Raw artifacts/manifests remain private/gitignored. See the
[release recovery record](../testing/release-test-plan.md#16-upgrade--recovery)
for exact assertions and actual sanitized evidence; the
[deployment procedure](deployment.md#rollback) owns operator approval and scope.

The authoritative CI workflow is `.github/workflows/release-gate.yml` (GitHub
Actions, run manually from the Actions tab — CS-PLAN-085 D-085-04). It is the
single source of truth for blocking gate commands; the Docker-free subset runs
automatically on every push in `.github/workflows/checks.yml`.

### Blocking gate commands

| Command | Purpose |
|---------|---------|
| `npm run lint` | ESLint, 0 errors required |
| `npm run stylelint` | Stylelint, 0 errors required (`src/` Vue/CSS/SCSS) — CS-026 |
| `npm test` | Jest (Vue components, stores, API contract) |
| `npm run build` | Webpack production build |
| `composer validate --strict` | `composer.json` sanity |
| `composer cs:check` | PHP coding standard (Nextcloud CS), 0 diff required — CS-026 |
| `vendor/bin/phpunit --configuration phpunit.unit.xml` | Backend unit tests — Entity/Service/Controller/BackgroundJob/Command/Contract/Notification/Migration/l10n suites (via Docker) |
| `vendor/bin/phpunit --configuration phpunit.integration.xml` | Backend integration tests (via Docker) |
| `npm run test:e2e:gate` | Canonical sequential browser gate (CS-PLAN-068 D1): manifest discovery check + chromium → chromium-serial-db → chromium-scheduling-owner sequentially, `workers=1 --retries=0 --forbid-only`, fails on any skipped/failed/flaky required scenario (via Docker) |

### Non-blocking (advisory)

| Command | Reason |
|---------|--------|
| _(none — stylelint + PHP CS were promoted to blocking in CS-026, 2026-08-12; stylelint still emits ~26 `use-logical` warnings, deferred → backlog TECH-LINT-004)_ |

> **Unit-gate scope (CS-PLAN-020, 2026-07-29):** `phpunit.unit.xml` now runs the
> full green unit set — Controller + Service + Entity(Db) + BackgroundJob +
> Command + Contract + Notification + Migration + l10n suites. The migration mock deps
> (`ISchemaWrapper`/`IOutput`/`SimpleMigrationStep`) were added to
> `bootstrap-entity.php` so the Migration suite runs in the CI unit gate, and a
> `FreshInstallMigrationSmokeTest` guards the recurring `changeSchema() return
> null` defect class. The 4 stale controller-test excludes that once lived in
> the former umbrella `phpunit.xml` are resolved (the umbrella config was
> removed in CS-PLAN-069; `composer test` now runs `phpunit.unit.xml`
> directly): `GameControllerTest`/`RoomControllerTest`/
> `RoomTaskControllerTest` re-included after drift repair,
> `PageControllerTest` archived (framework wiring covered by E2E).
> CS-PLAN-023 (2026-08-04) added the **Command** suite (OCC commands;
> Symfony Console surface mocked under `tests/__mocks__/Symfony/`) and the
> **Contract** suite (`RouteMatrixTest`, which previously lived in no suite;
> now incl. the route-shadowing guard).

### E2E in CI (blocking, CS-PLAN-020)

E2E is a **blocking job** in `.github/workflows/release-gate.yml`. Since
CS-PLAN-068 it runs the canonical sequential runner `npm run test:e2e:gate`
(scripts/run-e2e-gate.js) instead of a raw `playwright test` invocation.
The runner:

1. **Discovery** — `playwright test --list --reporter=json` per project and
   validates the required-file/scenario manifest in the script: every
   required spec must be selected by exactly its manifest owner (a deleted
   or unselected required test is a selection gap; two pools owning one
   spec is a duplicate-ownership error). The only multi-owner row is the
   phone core set, which both device projects must select.
2. **Execution** — the three Chromium pools and the two phone projects run
   SEQUENTIALLY with `--workers=1 --retries=0 --forbid-only` against one
   disposable database (`family` seed): `chromium`, `chromium-serial-db`,
   `chromium-scheduling-owner`, then `mobile-chromium` and `mobile-webkit`.
3. **Result check** — zero skipped, failed, flaky or interrupted tests in
   any required spec; a missing test environment FAILS instead of skipping
   (no-op fixtures were removed by CS-PLAN-068 §3.2).

**Phone core set (CS-PLAN-084 WP-G).** `mobile-core.spec.ts` runs in
`mobile-chromium` (Pixel 7 descriptor) and `mobile-webkit` (iPhone 14
descriptor with a current iOS user agent — the descriptor's iOS 16 agent is
redirected to Nextcloud's unsupported-browser page). Each scenario seeds the
family profile, signs people in on the project's device (viewport, touch,
mobile user agent; `createUserContext` does not inherit the project device)
and ends without horizontal overflow: Today hold-complete and undo, the
takeover of overdue work in the picker, recording the work of someone else,
postpone and history in a tapped-open row, reassignment through the one form, the paged task list with
collapsed filters, Today's status line and overdue block with a room of the task list, and Settings through the
phone navigation. `arcade-mobile.spec.ts` (CS-PLAN-086 WP-C) joins the set
in both projects: the DOM games played by tapping (Spot Sprint and Sock
Match, tiles at least 44 px), the canvas games steered with the on-screen pad
(Crumb Snake, Dust Runner) and one whose squeegee follows a finger on the
board (Tile Breaker); the locked games run after the owner opens the arcade gate. Both projects reset the database, so run them one at a time
(`--project=mobile-chromium`, then `--project=mobile-webkit`), never next to
another reset-owning pool. Holds use the shared `holdToConfirm` helper (mouse
events on a touch context yield the same pointer events as a held finger).
Real-device behavior (vibration, VoiceOver/TalkBack, OS dark mode) stays the
operator checklist in `release-test-plan.md`.

The runner self-test (`node scripts/run-e2e-gate.js --self-test`) feeds
synthetic discovery/report fixtures through the same checks (selection gap,
duplicate ownership, synthetic skip/flaky/failure) without launching a
browser. The full browser matrix (firefox/webkit) stays in
`.github/workflows/test.yml` and is a documented follow-up once the
chromium gate proves stable in CI. The authorisation-denial wire contract
(plain HTTP 403, not a 200 OCS envelope) is verified by the E2E specs
`admin-only-tasks.spec.ts` and `overdue-task-claiming.spec.ts`.

### Running the gate locally

```bash
# Frontend
npm ci
npm run lint
npm test -- --ci
npm run build

# Backend (Docker)
docker compose -f docker/compose.test.yml up -d
docker compose -f docker/compose.test.yml exec nextcloud-test \
  bash -c "cd /var/www/html/custom_apps/chorestrike && \
    vendor/bin/phpunit --configuration phpunit.unit.xml && \
    vendor/bin/phpunit --configuration phpunit.integration.xml"

# Browser gate (Docker env up, canonical sequential runner)
# Stabilization (CS-PLAN-068): disable the AJAX job scheduler first — under
# AJAX cron, background jobs execute inline with page loads and cause
# periodic slow windows that flake the pools (the gate never depends on
# scheduled jobs; time-travel specs trigger jobs explicitly via
# `occ chorestrike:trigger-jobs`).
docker compose -f docker/compose.test.yml exec -T nextcloud-test \
  su -s /bin/bash www-data -c "cd /var/www/html && php occ background:cron"
npm run test:e2e:gate
docker compose -f docker/compose.test.yml down
```

### Contract tests (Phase 2 of CS-PLAN-007)

- `tests/unit/RouteMatrixTest.php` — every route in `appinfo/routes.php`
  resolves to a public method on the corresponding controller class.
  Catches the "missing controller method" and "unrouted implemented method"
  drift patterns.
- `tests/unit/store/apiContract.spec.js` — every API endpoint called by
  the Pinia stores (`src/store/*.js`) via the shared `api` client matches at
  least one declared route. Derived from the same `appinfo/routes.php` source.
  Also asserts no store uses the deprecated `/index.php/apps/chorestrike`
  prefix form (single canonical prefix `/apps/chorestrike` only).
- `tests/unit/services/api.spec.js` — shared API client (`src/services/api.js`)
  contract: URL prefix construction, `{ success, data, error }` envelope
  unwrap, `!success` / HTTP-error → `ApiError`, and method-verb mapping.

These tests are part of the blocking gate.

### Timezone / day-boundary tests (CS-PLAN-057)

Calendar-day semantics bucket in the house timezone (ADR-009), so a fresh
schema (`down -v` + `up -d`) is required when a timezone migration is added
— an existing test DB has no `migrations:execute` command on Nextcloud 31.

- `tests/unit/Service/CalendarServiceTest.php` — pins the
  `dayBounds`/`weekStart`/`dayKey` primitives around DST transitions in
  UTC, Europe/Berlin and Pacific/Auckland (spring-forward 23h /
  fall-back 25h windows, Sunday week-start semantics).
- `tests/integration/Service/TimezoneDayBucketingTest.php` — real-DB pins:
  a completion at 22:30 UTC (00:30 Berlin) counts for the NEXT Berlin day
  in the duplicate guard and the streak/freeze window; the Berlin weekly
  window differs from UTC's; the minigame weekly leaderboard follows the
  house week (D3 fix).
- `tests/unit/utils/dateKeys.spec.js` — frontend `dateKeyInZone` pins
  (midnight crossings, epoch/invalid guards, DST overlap).

The E2E container runs UTC; timezone behavior is covered at the
unit/integration level above.

## E2E Tests with Playwright

End-to-end tests run against a full Docker-based Nextcloud instance with the ChoreStrike app enabled.

### Prerequisites

- Docker and Docker Compose
- Node.js 24.15.0 / npm 11.12.1 minimum within the supported major ranges; see
  [the build prerequisites](development.md) and `package.json` engines.
- Playwright browsers installed: `npx playwright install chromium`

### Setting up the Test Environment

#### 1. Start Docker Test Environment

```bash
# Start the test environment (Nextcloud + PostgreSQL)
docker compose -f docker/compose.test.yml up -d

# Wait for services to be ready (~30 seconds)
docker compose -f docker/compose.test.yml logs -f nextcloud-test
```

The test environment includes:
- **PostgreSQL 18.7** (`chorestrike-db`): Database with healthchecks
- **Nextcloud Test** (`chorestrike-test`): Apache + PHP 8.4 with Nextcloud 35.0.4
  (pinned runtime; see [Runtime baseline](#runtime-baseline-cs-plan-082))
- **Auto-setup**: Nextcloud installs automatically, ChoreStrike app is linked and enabled

#### 2. Verify Environment is Ready

```bash
# Check containers are running
docker ps

# Check Nextcloud is accessible
curl http://localhost:8080/apps/chorestrike/

# Check logs if issues occur
docker compose -f docker/compose.test.yml logs nextcloud-test
docker compose -f docker/compose.test.yml logs chorestrike-db
```

#### 3. Run E2E Tests

```bash
# Run all E2E tests
npx playwright test tests/e2e/ --project=chromium

# Run specific test file
npx playwright test tests/e2e/3-floor-house.spec.ts --project=chromium

# Run with UI mode for debugging
npx playwright test tests/e2e/ --ui

# Run in headed mode (visible browser)
npx playwright test tests/e2e/ --project=chromium --headed
```

### E2E Test Structure

> The full, current list of spec files is the source of truth — run
> `git ls-files 'tests/e2e/*.spec.ts'` (or `ls tests/e2e/*.spec.ts`) for it.
> The groupings below are a navigational aid, not an exhaustive contract.

| Test File | Coverage |
|-----------|----------|
| `minimal-smoke-tests.spec.ts`, `fast-core-tests.spec.ts` | Fast smoke coverage for boot, shell, hash deep-links, and key pages (lean auto-waiting smoke layer, CS-PLAN-050) |
| `validation.spec.ts`, `error-handling.spec.ts`, `today-view.spec.ts` | Data validation, error handling, and daily-task flows (Today view) |
| `core-functionality.spec.ts`, `fast-core-tests.spec.ts` | Landing page and cross-view navigation coverage |
| `task-deep-links.spec.ts` | The task list's address contract (`/tasks?visibility=private`, `/tasks?status=overdue&scope=all`); successor of the Dashboard specs, which went with the Dashboard (CS-PLAN-090 WP-B). Runs in `chromium-serial-db` (it creates tasks) |
| `room-management.spec.ts`, `3-floor-house.spec.ts` | Room/floor CRUD in Settings, full-house scenarios |
| `task-grouping.spec.ts` | The task list by due date, by room and by person: the switch and its address, a room heading's facts, *New* with the template picker, the date dialog and *Last cleaned*; successor of `room-detail.spec.ts`, which went with the room page (CS-PLAN-090 WP-C) |
| `task-manager.spec.ts`, `task-completion.spec.ts`, `task-completion-full-flow.spec.ts`, `task-checklist-and-features.spec.ts` | Task management, creation, checklist, and completion flows |
| `settings.spec.ts`, `core-household-journey.spec.ts` | Settings (personal and household areas with categories that start closed; specs open one through `fixtures/settings.ts`, CS-PLAN-090 WP-D) and the canonical empty-house UI-only setup/invite/create/plan/complete/undo journey |
| `leaderboard.spec.ts`, `ranking-consent.spec.ts`, `title-selection.spec.ts` | Gamification: the opt-in/closed ranking, a section of Insights since CS-PLAN-090 WP-E (WP4), the consent lifecycle (owner enable → join pending → withdraw, serial pool), and the single-series title surface (no pack selection) |
| `private-tasks.spec.ts`, `admin-only-tasks.spec.ts`, `teamwork-rewards.spec.ts` | Visibility (private/admin-only) and teamwork-bonus rewards (CS-PLAN-005) |
| `overdue-task-claiming.spec.ts`, `multi-user-interactions.spec.ts` | Overdue takeover in the completion picker (the claim dialog went with CS-PLAN-091 WP-B6) and multi-user/family interactions |
| `time-travel-overdue.spec.ts`, `time-travel-streak-notification.spec.ts` | Time-travel flows (CS-PLAN-023): overdue via seeded past due-date, streak-freeze + at-risk notification via `trigger-jobs --as-of` |
| `snake-game.spec.ts` | Minigame (Snake arcade) coverage — the arcade is its own opt-in surface under `#/arcade` (CS-PLAN-070 WP6), no longer a Dashboard section |
| `calm-core-ui.spec.ts` | Calm core UI (CS-PLAN-070 WP6, CS-PLAN-090 WP-B): every role lands on Today and the old `#/dashboard` address leads there, Today shows the own Coins and no arcade, catalog or ranking surface, the optional arcade hiding together with its navigation entry while `arcadeVisible` is off, and the absence journey of ADR-020 (a child enters an absence, everyone sees it, the owner deletes it). Runs in `chromium-serial-db` (preference/pause state is seed-mutating) |
| `scheduling.spec.ts`, `flex-window-scheduling.spec.ts`, `availability-settings-flow.spec.ts` | Planning and the live suggestion (CS-PLAN-091 WP-C, ADR-022): the own days, energy and preferred days under Settings → Planning; the owner's editor of every member under Settings → Household → *Planning of the members* (a member's preferred days and daily limit, the category's address surviving a reload); the calendar's week as a list of days with the suggestion, its filter, today's own energy and the note where the suggestion ends; `#/scheduling` landing on the calendar; the suggestion read for the 14 days from today and refused outside them. No planner, preview or apply, and the retired preview and apply routes answer 404 while the preferences stay (WP-B1) |
| `calendar.spec.ts` | The calendar: week and month toggle, navigation and range label, the week as a list of days with the suggestion, *My tasks* first and *Everyone* on request, the month grid |
| `family-rhythm.spec.ts` | Derived-cycle client contract (CS-PLAN-091 WP-B1, ADR-021): a UI completion carries the full receipt (`commandId`/`cycleKey`/`expectedVersion`) and the answer the next cycle; a closed cycle, a second completion the same day (`SAME_DAY`) and a stale receipt after a definition edit (`STALE_TARGET`) conflict 409 without a second effect, a replay returns the original identity, a wrong key and the retired occurrence fields are a 400; work completes before its window opens and after it ended; one overdue card per task on My Day; a non-UTC house; an absence and a house pause leave rows and cycles in place; work above a child's daily limit is accepted; private-task 404; the rhythm read contract |
| `self-availability-member.spec.ts` | Non-owner scheduling surface: "My Availability" self-service toggles, hidden owner grid, persist/reload round-trip (CS-PLAN-032; runs in default `chromium` as `admin`, ignored by firefox/webkit) |
| `color-contrast.spec.ts` | WCAG AA text contrast (axe) and the non-text probe (3:1) in the light and dark Nextcloud themes: every main view on *Standard*, and two views (Today, Settings → Appearance) per colour scheme and theme (CS-PLAN-090 WP-K). The palettes' pairs are computed by `tests/unit/css/colorSchemes.spec.js` |
| `color-schemes.spec.ts` | A colour scheme chosen in Settings holds after a reload (initial state), colours a dialog teleported to the body and leaves the Nextcloud header alone; a high-contrast Nextcloud theme keeps the standard colours (CS-PLAN-090 WP-K; runs as `grandma`, whom no other spec of the parallel pool uses) |

> **Archived (CS-PLAN-015, 2026-07-26):** `phase-3-user-management.spec.ts`
> (retired group-assignment UI) and `phase-4-advanced-mechanics.spec.ts` (phantom
> components) were moved to `archive/2026-07/e2e-legacy/`. The scheduling trio
> (`scheduling`, `flex-window-scheduling`, `availability-settings-flow`) was
> also archived but has been **revived by CS-PLAN-016** (2026-07-28) and is
> active again — see the table above.

### E2E Auth & Stable Selectors (CS-PLAN-015 / 015b)

- **Auth via per-user `storageState`:** the Playwright `setup` project
  ([`tests/e2e/auth.setup.ts`](../../tests/e2e/auth.setup.ts)) logs in the admin
  plus every **`family`** user once and saves the browser contexts to
  `build/.playwright-auth/<target-hash>/{userId}.json` (gitignored `build/` tree). Auth is
  **decoupled from
  `TEST_DB_PROFILE`**: the setup always seeds + authenticates the `family`
  identities every spec consumes (mom/dad/teen/kid/grandma/friend), while
  `TEST_DB_PROFILE` only controls the per-test seed DATA (re-seeded by the
  `seededData` fixture). This keeps family-pinning specs green under every CI
  matrix row (`empty`/`minimal`/`family`). Accounts survive re-seeding
  (`TestDataService::reset()` touches only `chorestrike_*` tables, never
  `oc_users`). The browser projects depend on setup and start authenticated as
  admin, so specs that run as admin need **no login call** — just navigate.
- **Multi-user auth patterns** (see
  [`e2e-testid-conventions.md`](../standards/guidelines/e2e-testid-conventions.md) §6):
  - Single-user describe → `test.use({ storageState: userStatePath('mom') })`.
  - Per-test / multi-user → `createUserContext(browser, 'teen')` from
    [`tests/e2e/fixtures/auth-contexts.ts`](../../tests/e2e/fixtures/auth-contexts.ts).
  - **No-logout rule:** no spec may navigate to or fetch `/logout` — it
    invalidates the shared server-side session for every parallel worker.
- **Seed-race containment:** the runner's file/project registry and frozen
  scenario inventory below are the current ownership contract. Reset
  consumers use the serial DB or scheduling-owner pools; no other project
  may call either destructive fixture entry point. The original
  CS-PLAN-015b seven-spec inventory is historical, not the current selection.
- **Seed/test-endpoint auth (CS-PLAN-019 + CS-PLAN-023):** the test endpoints
  require an authenticated session (no `@PublicPage`). The E2E fixtures
  (`database-fixtures.ts`) and `auth.setup.ts` therefore authenticate with the
  admin account via Basic auth and use POST for seed/reset. The time-travel
  specs additionally shell out to `occ` via `tests/e2e/fixtures/occ-runner.ts`.
- **Scheduling owner-context (CS-PLAN-018 Phase 3b):** `scheduling.spec.ts` and
  `availability-settings-flow.spec.ts` run in a dedicated
  `chromium-scheduling-owner` project as `dad`
  (`storageState: userStatePath('dad')`, `fullyParallel: false`,
  `workers: 1`). Root cause: admin is a lone `member` (house 418) with no
  owner-only availability data; owners are `dad`/`mom` (house 420). The
  parallel pool excludes these specs via `testIgnore`.
- **Stable selectors:** prefer `getByRole`/`getByLabel`, fall back to
  `getByTestId`. Never use `text=` or positional CSS selectors. No
  `waitForTimeout` — use auto-waiting locators/assertions. See
  [`docs/standards/guidelines/e2e-testid-conventions.md`](../standards/guidelines/e2e-testid-conventions.md).
- **Flake acceptance run:** the live config retries twice, which masks flakes —
  verify with `npx playwright test --retries=0` across the full matrix
  (chromium + firefox + webkit + chromium-serial-db + chromium-scheduling-owner).
  CS-PLAN-018 Phase 7 (2026-07-29) proved the suite flake-free: 3× full-matrix
  `--retries=0`, 0 failed.

### Full-Matrix Verification (CS-PLAN-051, BUG-E2E-004)

The blocking release gate stays chromium-shaped (`chromium` +
`chromium-serial-db`, see `.github/workflows/release-gate.yml`). The full
browser matrix is verified two ways:

1. **Manually (acceptance):** bring up the Docker env, reseed the family
   profile, then run `npx playwright test --retries=0 --reporter=line` with
   `TEST_DB_PROFILE=family` and `NEXTCLOUD_TEST_MODE=true`. Acceptance = two
   **consecutive** green runs. A full matrix run takes ~10–13 min locally.
2. **Manual CI (non-blocking):**
   [`.github/workflows/full-matrix.yml`](../../.github/workflows/full-matrix.yml)
   runs the whole matrix on `workflow_dispatch` (the weekly schedule it carried
   on the previous forge was dropped with the GitHub migration, D-085-04)
   with `--retries=0`, uploads the Playwright report as an artifact, and never
   blocks a release. Treat red scheduled runs as flake leads, not gate
   failures: reproduce the failing spec standalone (3× `--retries=0` in the
   failing browser), then under load (run it alongside fast-core + release
   specs) before diagnosing.

Full-matrix stabilization history (CS-PLAN-051, 2026-08-26):

- `InsightsView.vue` renders the shared `ErrorState` with retry for **both**
  failed fetches (stats → `insights-error`, members → fairness section); a
  transient fetch failure never surfaces as a false "No members yet" hint.
- `TaskList.vue` carries `data-testid="visibility-lock-icon"` on private rows
  (mirror of the crown testid); the icon specs assert API-created fixture rows
  (`tests/e2e/fixtures/visibility-fixtures.ts`) instead of seed-content
  regexes, and no longer use `waitForLoadState('networkidle')`.
- `icons.js` fluent components render via `h()` (the runtime `template:`
  string needed the compiler the esm-bundler build does not ship), and the
  webpack asset rule no longer double-handles the Fluent SVGs — before this
  fix every fluent icon rendered empty under production bundling.
- `snake-game.spec.ts` pause test starts and pauses in one renderer task
  (`evaluate`: click + synchronous `keydown`), with a bounded retry that
  clicks whichever start/play-again button is present.
- `task-checklist-and-features.spec.ts` moved to `SEED_DEPENDENT_SPECS` —
  it mutates seed state and uses seed-coupled row locators.

### Test Architecture

The Playwright suite runs against the real Vue frontend inside the Docker-based Nextcloud test environment.

Important implications:

- **Selectors must match the current Vue components** (`src/views/*`, `src/components/*`).
- **Form flows matter**. One form creates and edits a task (`TaskForm.vue`, CS-PLAN-091 WP-B6), opened from the task list and from the opened task row (`TaskRow.vue` → `TaskRowDetails.vue`).
- **Release confidence comes from wired views**, not from orphaned or legacy-only components.

When changing task or room flows, update these layers together:

- `src/views/TaskManager.vue`
- `src/components/Tasks/TaskGroupList.vue`
- `src/components/Tasks/TaskList.vue`
- `src/components/Tasks/TaskRow.vue` and `TaskRowDetails.vue`
- `src/components/Tasks/TaskForm.vue` and its field components
- the affected Playwright specs

### Troubleshooting E2E Tests

**Timeout waiting for today-view:**
- Ensure Docker containers are running: `docker ps`
- Check Nextcloud logs: `docker logs chorestrike-test`
- Verify app is enabled: `docker exec chorestrike-test occ app:list | grep chorestrike`

**Database connection errors:**
- Check the PostgreSQL database container is healthy: `docker compose -f docker/compose.test.yml ps`
- Restart environment: `docker compose -f docker/compose.test.yml restart`

**Test flakiness:**
- Increase timeouts in `playwright.config.ts`
- Run with `--workers=1` for sequential execution
- Specs run on the real clock: use relative dates (`houseDateOffset` in `tests/e2e/fixtures/house-clock.js`), never calendar literals. A literal starts failing the day it passes, without any code change.

### Stopping the Test Environment

```bash
# Stop and remove containers
docker compose -f docker/compose.test.yml down

# Stop and remove containers + volumes (clean slate)
docker compose -f docker/compose.test.yml down -v
```

---

## Test Results

Do not treat hardcoded suite counts in this document as authoritative. The repository evolves quickly. Use the commands below as the source of truth and update this document whenever the release-gate interpretation changes.

### Current Automated Test Inventory

### Playwright E2E

```bash
# Canonical gate: discovery check + three sequential pools (requires the
# Docker environment running)
npm run test:e2e:gate

# Targeted single-pool run (local development only — NOT the release gate)
npx playwright test tests/e2e/ --project=chromium
```

Repository status (CS-PLAN-068 refresh):

- The blocking browser gate is `npm run test:e2e:gate` — see "E2E in CI"
  above. The runner manifest (`scripts/run-e2e-gate.js`, `REQUIRED_SPECS`)
  pins every required spec file, its owning pool and its required scenario
  titles; a required test that disappears or a spec selected by two pools
  fails discovery before any browser launches.
- The canonical household journey lives in `core-household-journey.spec.ts`
  (`chromium-serial-db`, `emptyhouse` profile): one test with named
  `test.step` phases covering first owner bootstrap, wizard setup,
  invitations (adult + child), custom/template task creation with
  instructions/checklist/assignees, the members' planning in the
  settings and the calendar's week,
  child execution on My Day, completion receipts with exact credited
  deltas, queued undo (live + after reload) and identity/visibility
  authority on re-entry. The retired `gui-scratch-flow` spec is archived
  under `archive/2026-09/wp9-deterministic-coverage/`.
- Test-mode and DB fixtures fail loudly: `seededData` only runs in the
  reset-owning pools (`chromium-serial-db`, `chromium-scheduling-owner`),
  and a missing test mode is an error, not a skip. The no-op
  `fixtures/test-fixtures.ts` shim is gone — read-only specs import
  Playwright directly, and `visibility-fixtures.ts` throws a sanitized
  diagnostic instead of enabling a runtime skip.
- Localization coverage is gated by `npm run l10n:check-keys`, which now
  scans ALL `src/**` and `lib/**` `t()` literals against en.json, de.json
  and the POT template (exclusions per `i18n.md` D2 §5).

### Jest Frontend Tests

```bash
npm test
```

Repository status:

- For the current Jest spec count, run `git ls-files 'tests/unit/**/*.spec.js' | wc -l` (the count grows as coverage expands).
- Coverage includes:
  - Vue components
  - Pinia stores
  - routed views
  - localization consistency checks

### PHPUnit Unit and Integration Tests

```bash
docker compose -f docker/compose.test.yml exec nextcloud-test \
  vendor/bin/phpunit --configuration phpunit.unit.xml

docker compose -f docker/compose.test.yml exec nextcloud-test \
  vendor/bin/phpunit --configuration phpunit.integration.xml
```

> `phpunit.unit.xml` runs unit tests only; `phpunit.integration.xml` runs
> integration tests only (real Nextcloud + DB bootstrap). The former umbrella
> `phpunit.xml` was removed in CS-PLAN-069 — `composer test` runs
> `phpunit.unit.xml` directly (including the mock-based `Db/Entity` +
> `Db/Mapper` suites, no-DB-safe per CS-PLAN-022). The dedicated configs are
> the canonical per-suite commands.
> Run via `exec` against the running container: `docker compose run --rm`
> overrides the entrypoint, so its fresh container has no installed
> Nextcloud and the integration bootstrap fails with `Not installed`.

Repository status:

- For the current integration test count, run `git ls-files 'tests/integration/**/*Test.php' | wc -l` (the count grows as coverage expands).
- Coverage includes controller, API, family, and extended room-task service scenarios.
- Controller integration tests require the Docker/Nextcloud environment.

#### Derived windows and absences test surface (CS-PLAN-091 WP-B1, ADR-021)

The canonical proof surfaces — extend these instead of duplicating their
fixtures or lock choreography elsewhere:

- `tests/unit/Service/WindowServiceTest.php` — the window math directly:
  every rule mode, flex, month-end clamping, the first date, one-time and
  bonus tasks, time zones and DST, the fixed-cycle walk and the projected
  cycles of a range. `RecurrenceCalculatorTest` pins the calendar helpers.
- `tests/integration/Service/CycleTimelineTest.php` — the real services on the
  real database: the first cycle and the facts a completion freezes, late
  work, the coded conflicts of a stale or repeated receipt, rule/flex edits
  that move the open cycle, the `next_due` projection after **every**
  window-changing command (creation, assignees, rule, flex, first date,
  completion, undo, house zone, job pass), missed fixed-day cycles written
  exactly once — repeated and concurrent job passes — never before the
  cutover day and never for an after-completion rule, the older of two
  cycles done early whose entry is deleted (missed once its frozen window
  ended, open again when the later entry goes too), an entry deleted after
  its cycle's unmoved window ended and both entries of two cycles deleted in
  turn (the cycle is current again with its own postponement), a cycle done
  and deleted twice (the window of its latest entry counts; BUG-UX-018), sub-task
  ticks per cycle with partly ticked work kept, and bonus tasks without a
  cycle.
- `tests/integration/Service/RecordingForOthersTest.php` — recording for
  someone else with the recorder kept on the entry, the default split of a
  hold, a private task crediting only who may see it, the takeover of a red
  entry with its digest receipt (and late work recorded for its assignee,
  which is none), and two members completing one cycle at once: one entry,
  one closed cycle.
- `tests/integration/Service/PostponeAndHistoryTest.php` — the postpone
  command (half the flex days, three times, every member, the refusals, the
  replay, the count frozen on the completion and reset for the next cycle,
  and an undo after the next cycle was postponed, which gives the reopened
  cycle its own window and presses back under a fixed and an
  after-completion rule; BUG-UX-018),
  the date correction with what hangs on the day (class, closed cycle, room
  event, next window, the follower of an older entry, weekly goal and
  rhythm, the neighbour rule), the narrowed rights of members, and the recent
  activity with the title withheld from a viewer who may not see the task.
  Both use `tests/integration/Support/CycleFixtures.php`, as
  `CycleTimelineTest` does.
- `tests/integration/Db/CycleCutoverStepTest.php` — the data step
  `Version1036` on rows as the occurrence timeline left them (raw fixtures
  from `Support/StoredTimelineFixtures`): the anchor of every situation, the
  cutover day per house zone, the streak bases, nothing stored moves, the
  step is safe to repeat, and the first window of each room task read
  through `CycleService`. Like `AnimationDefaultStepTest` it runs the
  whole-table step inside a transaction it rolls back.
- `tests/integration/Service/RecognitionSourcesTest.php` — the week before,
  of and after the cutover read from stored occurrences, cycles or both
  without a double count, and the rhythm continuing from the streak base.
- `tests/unit/Service/{PauseService,PauseProjectionService}Test.php` — the
  absence lifecycle gates and the projection math: per-group revision
  precedence over the FULL persisted history (multi-shortening boundaries,
  pending/rejected govern nothing, saved-zone midnight/DST boundaries, group
  independence — RF-073-WP2-23), windows entirely inside an absence
  (`walletsAbsentThroughout`: entered later, deleted, back to back, house
  scope) and the viewer-projection field whitelist (RF-073-WP2-28).
- `tests/integration/Service/PauseAbsenceTest.php` — DB-backed absences and
  what they mean for the work: neutral on read for the absent member only,
  nothing written on the work, pending and rejected requests without effect,
  shortening and deletion freeing the following days while today stays
  excused, an absence entered after a window ended, the role gates and the
  revision-staleness conflicts.
- `tests/integration/Service/EnergyEditTest.php` and
  `SuccessorOwnershipTest.php` — an energy, rule or flex edit reaching open
  work at once while completed work keeps its value; who owns the next cycle
  after a takeover or a reassignment, and the list/range status rules.
- `tests/integration/RoleGuardApiTest.php` — the role/visibility matrix on
  the real HTTP surface; fix round: the pinned `GET /pauses` wire response
  proving the field whitelist (personal reason/illness marker are
  self/owner-only in every state, unrelated adults and children receive
  neutral facts only, RF-073-WP2-28). A mocked-controller test cannot prove
  field filtering.
- Query-budget pins: `WorkflowQueryBudgetTest` (the completion flow budget
  includes the pause-independent appointment stamping, RF-073-WP2-20; the
  daily read of *Today* with the live suggestion and the range read of the
  calendar cost the same statements for 10 and for 100 tasks).
- `tests/integration/Service/SleepAndBonusTest.php` — sleeping and bonus tasks
  (ADR-021 §7 and §8): sleep and wake by command, by the job on the wake date
  and by a completion, the wake anchor per rule, no missed cycle for the time
  asleep; a bonus task paying each person once per house-local day, also on
  the owner's change of people, and counting for no recognition; the bonus
  rows of *Today* with `creditedToday`.
- `tests/integration/Service/CoinMultiplierTest.php` — the coin factor and the
  bonus periods (ADR-021 §11): owner-only commands, coins in exact minor units
  with both multipliers, frozen through attribution, undo and a cancelled
  period, the recognitions untouched, erasure of the frozen wallet id.
- `tests/integration/Db/CoinMultiplierStepTest.php` — the schema step
  `Version1037` on a populated household: members read × 1 from the column
  default, a completion stored before the step is corrected at the rate it was
  paid, the step adds nothing a second time and the runner does not apply it
  again. The upgrade from the retained baseline is proof P4.
- The live suggestion (CS-PLAN-091 WP-C, ADR-022):
  `tests/unit/Service/SuggestionPlannerTest.php` pins the placement rules on
  frozen days (order, preferred and unavailable days, absences, overload, team
  tasks, the child's limit, overdue work, the stored day with its joiners, the
  cycles after the current one, determinism).
  `tests/integration/Service/LiveSuggestionTest.php` runs them from real
  inputs: preferences, absences, visibility, today's work; one stored row per
  house and day, the list of another first read, the lost insert inside a
  transaction, what leaves (done, postponed, asleep, deleted, handed over) and
  what joins (work created since, and work due only today that was handed
  over or edited onto today); the read contract with its visibility filter, the loads of the
  viewer and of the owner, the projected cycles of the horizon and the range
  validation; the deletion of old days.
  `tests/integration/Service/ChildDailyLimitTest.php` covers the limit as the
  child's second budget on *Today*.
  `tests/integration/Db/SuggestionDayStepTest.php` — the schema step
  `Version1038`: it adds nothing a second time, and the runner leaves a
  populated household and its snapshot as they are. Proof P4 carries a
  suggestion day the source build stored through the update unchanged
  (`tests/recovery/upgrade-cycles.php`).
  In the browser, `today-view.spec.ts` pins that today's suggestion stays
  when the energy changes during the day and that work created since joins,
  the calendar's week with the own energy and everyone's work on request, and
  a preferred day chosen in the settings taking the work before a roomier
  day, and (CS-PLAN-092 WP-A, ADR-023) the due-day states of *Today*, the
  task list's buffer group and the calendar's marks with the buffer before
  the work due today. The due-day bound of the placement is pinned in
  `SuggestionPlannerTest` and `LiveSuggestionTest`, a child's limit keeping
  the buffer work in `TodayRowsTest`, the labels and the order of the
  sections in `windowLabels.spec.js` and `todaySections.spec.js`; `insights-flow.spec.ts` shows an overloaded day on *Today* and in the
  calendar instead of refused work; `mobile-core.spec.ts` hands work due
  today to another member, who finds it on their list at once, and fits the
  week on both phones; `family-core-ux.spec.ts` pins that unassigned work is
  suggested to one member and stays possible for the others. The Jest specs
  `calendarAgenda.spec.js` and `CalendarAgenda.spec.js` build the week from
  fixed day keys, `todaySections.spec.js` sorts the daily read.
- The template catalog (CS-PLAN-092 WP-C, FEAT-UX-043):
  `tests/unit/Service/TaskTemplateCatalogTest.php` reads the shipped JSON and
  pins its invariants: Putzteufel a strict superset of Putzmuffel with the
  same or a shorter rhythm (in days) and at least the same minutes, unique
  IDs, known categories, room types and topics, a home for every template,
  room-type lists that match the templates, a Putzmuffel template in every
  room type and topic, and German copy for every catalog text.
  `TemplateServiceTest` pins the topics of the catalog payload and that a
  topic matches no room type; `HouseSetupIntegrationTest` sets up a house
  with a room of every type and finds one task per room-type template and
  none of a topic. `TaskTemplateFill.spec.js` pins the level switch (which
  templates, which rhythm, the level kept in the browser and its fallback)
  and the topics of the select; `release-task-templates.spec.ts` switches
  the level and fills the form from a topic in the browser.
- The household statistics (CS-PLAN-092 WP-D, FEAT-UX-058):
  `tests/unit/Service/RegularityServiceTest.php` pins the definitions (each
  outcome at its boundary days, the period and its start at `cycles_from`,
  the order of the tasks, the categories in the order of the household's
  list, a hidden task in no row and no category).
  `tests/integration/Service/RegularityTest.php` runs a household with known
  cycles on the real database at a fixed instant: both periods and their
  first day, late work counted on its work day (also a backdated one), a
  miss counted on the day it was recorded (the monthly case), private and
  owner-only tasks in the rows and category figures of the owner, an
  assigned member and a child, a deleted and a sleeping task, six
  statements for 4 and for 12 weeks (two for the cycles, one per outcome,
  since CS-PLAN-092 RF-092-04), and the route for a member (200),
  another period (400) and a non-member (403).
  `RegularityControllerTest` pins the envelope and that a failure gives no
  detail. `TaskRegularity.spec.js` and `regularity.spec.js` pin the section
  and its store (the latest read wins); `insights-flow.spec.ts` completes a
  task and finds it with its counts in both periods.
- The cleanliness history (CS-PLAN-092 WP-S, ADR-025):
  `tests/unit/Service/CleanlinessHistoryServiceTest.php` pins the rules of the
  pass (the first pass stores every value for the house-local day, a later
  one only what differs, a room without a value loses today's row, nothing
  before a house exists) and of the read (both periods, stored days in whole
  percent rounded half up, today live and today's row unread, a gap, a
  deleted room in the house of its day and on no floor, another period
  refused). `tests/integration/Service/CleanlinessHistoryTest.php` runs it on
  the real database: five statements for a pass without a difference and six
  for a completion that changes the row of its room only, a lost value, a past
  day that a completion and a date correction leave alone, the deletion of a
  room and a floor through their services, which keeps their past days, and
  the read with its seven statements for 4 and for 12 weeks. `CleanlinessHistoryControllerTest`
  pins the envelope, the refused period and that a failure gives no detail;
  `TimelineJobTest` that the history is the job's last step and that the day
  is stored even when a step before it failed.
  `tests/integration/Db/HistoryAndAppearanceStepTest.php` pins the schema
  step `Version1039` (the table with its keys, the three appearance columns,
  the two indexes of the statistics read; the runner leaves a populated
  household as it is) and `ReceiptHashStepTest.php` the data step
  `Version1040` (every unkeyed hash forgotten, a receipt without an actor
  included, no keyed one touched, nothing on a second run).
  `cleanlinessChart.spec.js` pins the geometry (a gap splits the line, a day
  alone is a dot, the labels thin out on a narrow chart),
  `CleanlinessChart.spec.js` the slider over the days with pointer, touch
  and keyboard, `CleanlinessHistory.spec.js` the section (period, the choice
  of house, floor or room, the table, the start of the history, the fallback
  when the structure cannot be read) and `cleanlinessHistory.spec.js` its
  store. `insights-flow.spec.ts` reads the seeded five weeks in the browser:
  today's values equal the room payloads, the gap splits the line, the
  keyboard reads a day, a room's line and table, and the longer period says
  where the values begin. Proof P4 runs the first pass and a completion on
  the upgraded household.
- Icons and colours of floors and rooms (CS-PLAN-092 WP-S, FEAT-UX-055):
  `AppearanceCatalogTest` pins the catalog (33 icons, 12 colours, every icon
  a room type stores, keys that fit their columns) and `changes()` (a field
  left out, the empty value as automatic, a room's empty icon and every
  value outside the catalog refused); `appearance.spec.js` compares the
  client's lists with the server's, checks that every icon is in the
  registry and has a name, and pins what a place shows without a choice
  (a floor by its position, a room like its floor, a stored icon outside
  the catalog). `placeColors.spec.js` reads `tokens.css`: every colour key
  has a tile and an icon value in the light theme and in both dark blocks,
  and the icon and the app's text reach 4.5:1 on the tile.
  `RoomControllerTest`, `FloorControllerTest` and `HouseSetupServiceTest`
  pin the rules of the routes (400 without a write for an unknown value,
  only the named fields reach the service), `RoomServiceTest` and
  `FloorServiceTest` what an update stores and that a changed appearance
  is reported as a change. `tests/integration/Service/PlaceAppearanceTest.php`
  runs the services on the real database (stored and read back in the
  payloads, automatic as no value, a member refused without a change) and
  `HouseSetupIntegrationTest` the setup. `PlaceTile.spec.js`,
  `AppearancePicker.spec.js` and `PlaceEditDialog.spec.js` cover the tile,
  the two radio groups and the dialog that sends only what changed; the
  specs of the structure settings, the grouped task list, the task row and
  the room picker that the tiles stand there. `settings.spec.ts` chooses an
  icon and a colour as the owner in the browser and finds the tile in the
  settings, the task list by room, the room choice and a row of *Today*,
  for a child as well, with an unknown value and a child's write refused.
  Proof P4 reads the floors and rooms of `0.8.0-alpha.5` as automatic and
  chooses, resets and refuses on the upgraded household.
- Leaving the household (CS-PLAN-092 WP-H, D-092-81): `HouseServiceTest` pins
  who leaves (a member, an owner beside another owner), who is refused before
  any write (a child, the only owner, a non-member) and the refusal under the
  lock when the other owner left first; `UserControllerTest` that the route
  takes the house only and maps each refusal, `RouteMatrixTest` the 95th
  route. `tests/integration/Service/HouseLeaveIntegrationTest.php` runs it on
  the real database: the cleanup equals a removal's table by table, the wallet
  and the recorded work stay, open reward requests are cancelled with the
  member as actor, the refusals write nothing, and two owners leaving at once
  leave one owner behind. `LeaveHouseholdSettings.spec.js`, `Settings.spec.js`
  and `user.spec.js` pin the action and its confirmation; `settings.spec.ts`
  leaves as an adult in the browser and finds no way out as a child.
- What a departure leaves for a later account deletion (CS-PLAN-092 D-092-95):
  `AccountErasureTest` removes a member, adds them again, lets them leave and
  deletes the account: no row of the household names either membership, and the
  shared facts stay.
  `tests/integration/Db/FormerMemberStepTest.php` pins the step `Version1041`
  on populated rows: a wallet gets the ended memberships that the ledger and the
  rewards name with it, a current membership is never stored, and a second run
  changes nothing.
- The acting member after the lock (CS-PLAN-092 D-092-96):
  `tests/integration/Service/LostAccessGuardsTest.php` changes the membership
  after the caller resolved it: deleting a room task, saving the own
  preferences and ticking a sub-task are refused and write nothing.
- Several tasks put to sleep (CS-PLAN-092 WP-H, D-092-78): `taskCycle.spec.js`
  pins `setSleepingMany()` (one command after another, one reread at the end,
  a refused task kept and counted), `TaskSelectionBar.spec.js`,
  `TaskRow.spec.js` and `TaskManager.spec.js` the bar, its dialog with
  the wake days the server takes, the one result text in the singular and
  the plural, a selected task whose row left the list, the box of a row and
  that a child sees no selection; `tasks.spec.js` the reread of the
  definitions after a creation overtook a read, also across a reset. `mobile-core.spec.ts` and
  `release-task-lifecycle.spec.ts` put two tasks to sleep until a day and
  wake them in the browser, on the desktop and both phone projects.
- The printable week (CS-PLAN-092 WP-H, D-092-79): `CalendarView.spec.js`
  pins the *Print* button of the week only, the browser's dialog without a
  read and the heading; `calendar.spec.ts` emulates print media on
  Chromium, Firefox and WebKit and finds the days under the heading, dark on
  white, without navigation, filter or buttons.
- The ranking's periods (CS-PLAN-092 WP-H, D-092-80): `RankingServiceTest`
  pins the period (each member counted from the effective Monday, a new
  consent starting anew, the first counted week named inside the period),
  the refused period, the house-local week key and the house-local Monday a
  consent stores east of UTC; `MemberPreferenceTest` reads the Sunday that
  consents stored there before `0.8.0-alpha.6` as the Monday after, effective
  at its midnight (D-092-90); `RankingControllerTest` the current week
  without a parameter and the 400 before any read.
  `tests/integration/Service/RankingPeriodTest.php` runs, on the clock of a
  pinned day, a household with a consent that became effective inside the
  period over 12, 4 and 1 weeks; 13 statements for 4 and for 12 weeks while
  the cutover lies more than a year back, and 14 and 17 for a household that
  switched inside the 12 weeks (the stored occurrences before it: one read
  for every period within a year of the cutover, three more where it finds
  some); a consent in Berlin stored and read as the Monday, also from a row
  stored the old way; and the route for a member, another period and a
  non-member. `tests/integration/Db/RecognitionBatchReadTest.php` pins
  the three batch reads of the facts at one statement per 500 ids.
  `ranking.spec.js`, `RankingPanel.spec.js` and `usePeriodSwitch.spec.js`
  pin the store (the latest read wins, a consent reads again the period the
  switch shows), the panel's switch and note and the one source of the
  periods;
  `ranking-consent.spec.ts` switches the periods in the browser on the family
  seed with `rankingEvidence=1` (Mom joined 20 weeks back, Dad 2).
- The derived cleanliness (CS-PLAN-092 WP-B, ADR-024):
  `tests/unit/Service/CleanlinessServiceTest.php` pins the curve on frozen
  days for every rule kind (after completion, fixed weekdays, a clamped month
  day, never done, a bounded rule's last cycle), what does not move it
  (postponements, absences), which tasks count, the priority weights, rooms
  without a value, the rounding, the threshold of 50 on the rounded value and
  the rooms that need cleaning (from the day after a due day, also when the
  room is clean).
  `tests/unit/Service/RoomCleanlinessTest.php` pins the read (one per house
  or room, one statement when there is no room task, the ended tasks only
  where rooms are serialized) and the one room payload
  without the stored caches; `roomTasks.spec.js` and `taskCycle.spec.js` pin
  that a created, saved, deleted, sleeping or woken task rereads the loaded
  rooms; `RoomTest` pins the keys of the plain room
  serialization. `tests/integration/Service/DerivedCleanlinessTest.php` runs
  a household with known values through every route that returns a stored
  room: the floor read with its statistics, `GET /house/stats` (also for a
  house without a value, and with a clean room that needs cleaning), room create and rename, and a completion, its date
  correction, its attribution and its undo, each answering the room's value
  after the write; the same statement counts for 10 and for 100 tasks pin the
  cost. `RouteMatrixTest` keeps `POST /house/reset` retired, and
  `RoomReplayConcurrencyTest` builds the retained `reset` entries it replays
  as fixtures (`StoredTimelineFixtures::insertStoredReset()`). In the
  browser, `task-completion-full-flow.spec.ts` completes a seeded Kitchen
  task and reads the room's exact value before and after, in the heading and
  from the API; `multi-user-interactions.spec.ts` compares the Insights card
  with the statistics read and pins two seeded rooms; `settings.spec.ts`
  pins that the reset, its category and its route are gone. The seed answer
  carries no cleanliness: specs read it from `GET /floors/with-rooms`
  (`listRoomValues()` in `fixtures/rooms.ts`).
- The defects of CS-PLAN-092 WP-E:
  - *Names in translated text (BUG-I18N-002).* `tests/unit/utils/l10n.spec.js`
    runs the real `@nextcloud/l10n` behind the app's `t()`: names with `&`, an
    apostrophe, `<` and markup come back unchanged, a Vue text binding shows
    them as typed, and no file under `src/` uses `v-html`.
    `tests/unit/utils/toast.spec.js` pins that a toast escapes its text once.
    Specs that assert the arguments of the library's `translate` expect the
    plain-text options.
  - *Member routes (BUG-API-002).* `RouteMatrixTest` pins the three routes'
    requirement on every character Nextcloud allows in a user ID and on what
    it refuses, a space at either end included;
    `tests/integration/Controller/MemberUserIdRouteTest.php`
    generates and matches the URLs with Nextcloud's own router, as a request
    with the route's verb, and runs the three services for a member named
    with a space and an apostrophe; `ArcadeAccessServiceTest` and
    `CoinMultiplierTest` pin that a padded ID, which MariaDB compares as
    equal, acts on the member as stored;
    `scheduling.spec.js` pins the encoded path, and `members-owner.spec.ts`
    edits, rewards and resets such a member in the browser (a required
    scenario of the gate).
  - *Last cleaned (BUG-SEC-005).* `CleanlinessServiceTest` and
    `RoomCleanlinessTest` pin the day per room and the payload;
    `DerivedCleanlinessTest` completes a private and an owner-only task in a
    room and reads no day for it while the journal's column moved, and still
    reads the day of an ended one-time task; `RoomTest` pins that the plain
    serialization carries no `lastCleaned`; `TaskGroupList.spec.js` shows the
    day key.
  - *Receipt hashes (BUG-SEC-004).* `CommandServiceTest` pins that the stored
    hash is not the digest of the payload alone and that a receipt from
    before the keyed hash conflicts instead of replaying, with the forgotten
    marker and with an unkeyed hash alike (CS-PLAN-092 RF-092-02: the update
    forgot those hashes, `ReceiptHashStepTest`); `AccountErasureTest` shows
    that an erasure leaves the hashes of the house alone. Unit tests
    build the service with `tests/unit/Service/KeyedTestCrypto.php`.
  - *Erasure rewrites (CR-SVC-69).* `AccountErasureTest` erases an account
    with 520 completions and 520 closed cycles that name its wallet and 15
    that do not: two reads and two writes per table, both reads filtered in
    the statement, and fewer statements for the whole erasure than the wallet
    has rows. The suite runs it on PostgreSQL, MariaDB and SQLite; PostgreSQL
    compares the JSON column as text.
  - *Two corrections of a rhythm (BUG-UX-018).* The integration tests
    named above, on PostgreSQL, MariaDB and SQLite, and
    `tests/unit/Service/CycleCorrectionsTest.php` for the rules alone: the
    days and presses a frozen window tells (after a completion only what
    presses can have moved), the restore while the unmoved window is open and
    after it ended, the cases that leave the stored postponement alone, and
    which reopened cycles are behind valid work.
- Browser layer: `family-rhythm.spec.ts`, describes *"Family rhythm —
  derived cycles"* (the receipt and its coded conflicts) and *"Family rhythm
  — absences, limits & visibility"* (absences and a house pause leaving the
  work in place, denied child approvals, a child's limit refusing nothing,
  owner 404 on private tasks); `release-task-lifecycle.spec.ts` and
  `scheduling.spec.ts` pin the 404 of the retired routes. Titles are pinned
  in `tests/e2e/required-scenarios.json`.

#### WP3 work-accounting test surface (CS-PLAN-074, ADR-014)

The WP3 package added the canonical proof surfaces for the ledger, the room
journal and the correction aggregates — extend these instead of duplicating
the lock choreography:

Unit (mock-based, `phpunit.unit.xml`):

- `tests/unit/Service/CompletionServiceTest.php` — the completion/undo/
  attribution aggregate seams (frozen facts, exact union deltas incl. the
  departed-wallet union, deviation-review gate, wallet lock order, recognition
  recompute, post-commit isolation).
- `tests/unit/Service/RoomReplayServiceTest.php` — the journal fold: the
  documented clamp example, undo invalidation (the correction time never
  becomes `last_cleaned`), reset authority over earlier corrections,
  `(effective_at, id)` ordering, batched cursor paging, the reset writer's
  command identity, retained `manual_delta` and `last_done` entries folding.
- `tests/unit/Service/{WalletService,RhythmService,WeeklyGoalService,
  EffortAllocationService,CommandService}Test.php` — exact minor-unit math,
  safe-integer/negative gates, cached-balance + funding-hold maintenance,
  streak derivation (neutral pending days, corrected-record shrinking), the
  due∪completed weekly evaluation, command replay/conflict identity.
- `tests/unit/Service/ActivityServiceTest.php` — the viewer-scoped
  `canCorrect` authority pins (completer/owner vs participation-only vs
  undone).
- `tests/unit/Controller/CompletionControllerTest.php` — the closed-set
  correction payloads (undo/attribution) and the shared validation helper.
- `tests/unit/utils/minorUnits.spec.js` — exact minor-unit formatting incl.
  negatives, sub-unit trimming and the signed safe-integer boundaries.

Integration (real Nextcloud + DB, `phpunit.integration.xml`):

- `tests/integration/Service/CompletionCorrectionTest.php` — the correction
  contract end to end: attribution rewrites the selected allocation with
  exact union deltas, the frozen work facts and the room journal stay
  byte-identical, undo reverses the LATEST selected revision once, the
  deviation requires the explicit review confirmation, participants without
  authority are rejected, a departed audit actor renders the placeholder
  (no 500), and the departed participant's retained wallet is reversed
  exactly (no payout beyond the frozen total).
- `tests/integration/Service/RoomReplayConcurrencyTest.php` — replay through
  the real services: completion + undo folds, retained manual deltas (seeded
  as stored rows since CS-PLAN-091 WP-B7) replaying their REQUESTED value with
  clamps, the reset command's replay no-op (never re-resets over later work),
  reset authority after an undone completion.
- `tests/integration/Service/RhythmProjectionTest.php` — streaks and the
  weekly goal re-derive from the valid history inside the aggregates
  (multi-day runs, corrected-record shrinking C3g, neutral pending days,
  50→100→undo percent re-evaluation, empty-week zero).
- `tests/integration/Service/HouseMemberRemovalIntegrationTest.php` — the
  removal cascade plus the WP3 §3.6 regression: departure preserves the
  wallet, and a later owner attribution reverses the departed wallet exactly.
- Browser layer: `insights-flow.spec.ts` *"owner corrects a recorded work
  split from the activity history (WP3 §3.6)"* — the feed correction action,
  the reused participation form pre-fill, the receipt-protected PUT and the
  versioned read model (pinned in `tests/e2e/required-scenarios.json`).

#### WP7 reward catalog & request test surface (CS-PLAN-070 WP7 / CS-PLAN-078)

Unit (mock-based, `phpunit.unit.xml`):

- `tests/unit/Service/{RewardService,RewardRequestService}Test.php` — the
  catalog scopes/validation, the versioned gate command, the C4 actor/state
  matrix, immutable frozen terms, one-shot money effects, role rebase,
  departure/erasure hooks and the digest recipient matrix.
- `tests/unit/Service/WalletServiceTest.php` — the WP7 reserve/release/
  settle/refund primitives incl. the C3.10 hold arithmetic.
- `tests/unit/Controller/{RewardController,RewardRequestController}Test.php`
  — strict payload validation and the 400/403/404/409 HTTP mapping.
- `tests/unit/Service/HouseServiceTest.php` — role-revision provenance
  (real change vs no-op write) and the departure-hook ordering.
- `tests/unit/Service/DigestServiceTest.php` — `reward_request` relevance
  (current revision, superseded rows, demoted owners, purged requests).
- `tests/unit/Service/AccountErasureServiceTest.php` — the WP7 purge order
  (reward data before the wallet dies, both erasure paths).
- `tests/unit/RouteMatrixTest.php` — the 94-route pin + the WP7 surface
  contract (no item-delete, no wallet/ledger dump routes).

Integration (real Nextcloud + DB, `phpunit.integration.xml`):

- `tests/integration/Service/RewardLifecycleTest.php` — the C4.1-9
  lifecycle against the real DB: exact wallet/ledger reconciliation, audit
  chain, role rebase, departure/rejoin, gate/archive/drift rules,
  idempotent replay.
- `tests/integration/Service/RewardConcurrencyTest.php` — C4.11-14
  two-connection races: fulfill vs cancel exactly-once, approval vs role
  rebase, mid-aggregate rollback, idempotent refund retries.
- `tests/integration/Controller/RewardApiTest.php` — the HTTP contract
  through real controllers (scopes, DTO whitelists, gate endpoint,
  placeholder rendering).
- `tests/integration/Service/CommandServiceTest.php` — the WP7 guard seam
  on execution and replay.
- `tests/integration/Db/FamilyRhythmSchemaTest.php` — the Version1033
  tables/indexes/defaults + `role_revision`.
- Browser layer: `family-reward-api.spec.ts` (serial pool — gate flip,
  catalog scopes, the full request lifecycle through the real HTTP seam)
  and the `title-selection.spec.ts` read-availability pin; titles are
  pinned in `tests/e2e/required-scenarios.json`.

## Without Docker (Limited)

> **Not applicable on the main development machine** — Docker Desktop is installed there and is the canonical test path (see project-rules §2 "Test Environment (Docker)"). This fallback exists **only for machines without any Docker installation**. AI agents must not treat a failed `docker` probe as a reason to use this section; diagnose the daemon first.

Running tests without Docker is possible but **limited**:

```bash
# Install PHP 8.2+ locally (winget on Windows, apt on Linux, brew on macOS)
winget install PHP.PHP.8.3  # Windows example

# Install Composer (see https://getcomposer.org/download/)
php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
php composer-setup.php

# Install dependencies
php composer.phar install

# Run tests (many will fail due to missing OCP classes)
vendor/bin/phpunit
```

**Note**: Tests requiring Nextcloud core classes (OCP\*) will fail. Use Docker for full test coverage.

## Continuous Integration

The Docker test environment is also used in CI/CD pipelines. See the
**Continuous Integration** section above for the authoritative
`.github/workflows/release-gate.yml` workflow and blocking gate commands.

## Security Regression Test Pack (Recommended)

After security-related backend changes, run these tests first:

```bash
# House-scoped scheduling authorization checks
php vendor/bin/phpunit tests/unit/Service/SchedulingServiceTest.php

# House-scoped task sync authorization checks
php vendor/bin/phpunit tests/unit/Service/TaskSyncServiceTest.php
```

Then run the core domain confidence suite:

```bash
php vendor/bin/phpunit tests/unit/Db/TaskTest.php
php vendor/bin/phpunit tests/unit/Db/RoomTaskTest.php
php vendor/bin/phpunit tests/unit/Service/GameLogicServiceTest.php
php vendor/bin/phpunit tests/unit/Service/HouseServiceTest.php
php vendor/bin/phpunit tests/unit/Service/RoomServiceTest.php
php vendor/bin/phpunit tests/unit/Service/FloorServiceTest.php
```

## Docker Cleanup and Manual Validation

Yes, you can test manually in Docker. If old test containers are still running, stop and clean them before a fresh run.

### 1) Check running containers

```bash
docker ps -a
```

### 2) Stop stale test containers

```bash
docker stop <container_id_1> <container_id_2>
```

### 3) Optional: remove stopped containers

```bash
docker rm <container_id_1> <container_id_2>
```

### 4) Optional: remove outdated test image

```bash
docker images
docker rmi <image_id>
```

### 5) Run manual test session in container

```bash
docker exec -it chorestrike-test bash

# inside container
vendor/bin/phpunit tests/unit/Service/SchedulingServiceTest.php
vendor/bin/phpunit tests/unit/Service/TaskSyncServiceTest.php
```

## Test Database Profiles

ChoreStrike supports three test database profiles for different testing scenarios:

### Available Profiles

| Profile | Users | Floors | Rooms | Tasks | Use Case |
|---------|-------|--------|-------|-------|----------|
| `empty` | 0 | 0 | 0 | 0 | Clean slate, scratch flows |
| `minimal` | 2 (adult, kid) | 1 | 1 | 0 | Basic smoke tests |
| `family` | 6 (mom, dad, teen, kid, grandma, friend) | 3 | 6 | 12 | Multi-user interactions |

### Using Profiles

#### Docker Compose

```bash
# Run with minimal profile (default)
docker compose -f docker/compose.test.yml up

# Run with family profile
TEST_DB_PROFILE=family docker compose -f docker/compose.test.yml up

# Run with empty profile
TEST_DB_PROFILE=empty docker compose -f docker/compose.test.yml up
```

```powershell
# PowerShell 5.1 equivalent (the dev machine's shell) — VAR=value prefix syntax does not work there:
$env:TEST_DB_PROFILE='family'; docker compose -f docker/compose.test.yml up
```

#### OCC Command (canonical seed path)

```bash
# Seed database with specific profile
docker exec chorestrike-test php occ chorestrike:test-data:seed --profile=family

# Reset database
docker exec chorestrike-test php occ chorestrike:test-data:seed --reset
```

#### API Endpoint

> **CS-PLAN-019 (security hardening):** the HTTP test endpoints require an
> authenticated Nextcloud session (`@NoAdminRequired`, no `@PublicPage`) and
> are gated by `isTestMode()`. Test mode is active **only** when the explicit
> `NEXTCLOUD_TEST_MODE=true` environment variable is set on the PHP process —
> a generic `CI` env var no longer activates it. The canonical seed path is
> the `occ` command above; the HTTP endpoints are a secondary convenience for
> authenticated test tooling.

```bash
# Seed via HTTP (requires authenticated session + NEXTCLOUD_TEST_MODE=true)
curl -X POST "http://localhost:8080/apps/chorestrike/api/v1/test/seed/family"

# Reset database
curl -X POST "http://localhost:8080/apps/chorestrike/api/v1/test/reset"

# Get available profiles
curl "http://localhost:8080/apps/chorestrike/api/v1/test/profiles"
```

### Playwright Integration

Use the database and auth fixtures in your E2E tests:

```typescript
import { test, expect } from './fixtures/database-fixtures'
import { createUserContext, userStatePath } from './fixtures/auth-contexts'

// Single-user describe: all tests run as mom
test.describe('Mom tests', () => {
  test.use({ databaseProfile: 'family' })
  test.use({ storageState: userStatePath('mom') })

  test('mom sees tasks', async ({ page }) => {
    await page.goto('/apps/chorestrike/')
    // ... test code
  })
})

// Multi-user flow: create owned contexts
test('two users see same house', async ({ browser }) => {
  const mom = await createUserContext(browser, 'mom')
  const teen = await createUserContext(browser, 'teen')
  try {
    // ... test code with mom.page and teen.page
  } finally {
    await mom.context.close()
    await teen.context.close()
  }
})
```

### Family Profile Details

The `family` profile creates a realistic family scenario:

**Users:**
- `mom` (owner) - Full availability, kitchen/laundry preferences
- `dad` (owner) - Full availability, garage/yard preferences
- `teen` (child) - Weekend only, bedroom/bathroom preferences
- `kid` (child) - Weekend only, toys/pets preferences, max 2 daily tasks
- `grandma` (member) - Limited availability, kitchen/living room
- `friend` (member) - Saturday only, max 1 daily task

**Rooms:**
- Ground Floor: Kitchen (75% clean), Living Room (60%), Master Bathroom (70%)
- First Floor: Master Bedroom (80%), Kids Bedroom (40%), Kids Bathroom (50%)
- Second Floor: (empty, for expansion)

**Cleanliness history (CS-PLAN-092 WP-S):** five weeks of stored days for the
six rooms that have tasks, a steady wave per room, with one day left out (the
ninth before today) and no row for today, so the chart of Insights has a line
and a gap.

**Tasks (12 total):**
- Daily: Dishes, counters, trash, toys, beds
- Weekly: Vacuum, dust, laundry, toilets, sinks

**Time-travel seeds (CS-PLAN-023):**
- `mom` carries the streak state: `currentStreak=5`, `streakFreezes=0` (no
  completions exist in the seed) — the at-risk/freeze flow target.
- "Take out trash" (assigned to `dad`) is seeded with a due-date three days
  in the past — immediately overdue against the real clock.

### CI/CD Integration

The manually dispatched `.github/workflows/test.yml` runs tests with all
profiles:

```yaml
strategy:
  matrix:
    profile: [empty, minimal, family]
    browser: [chromium, firefox]
```

---

## Mapper-Level Real-DB Regression Tests

Mock-based mapper/service tests can only pin the *query shape* — they stub
`IDBConnection`/mappers and by construction cannot catch real SQL errors
(wrongly quoted aggregate expressions → SQLSTATE 1054/42S22, broken joins,
day-boundary drift across SQLite/MariaDB/PostgreSQL). Whenever a mapper query
is fixed or its semantics are behavior-critical, add a **real-DB regression
test** in `tests/integration/Db/` extending `IntegrationTestCase` (Docker,
family profile):

- Seed the full FK chain via the base-class helpers (`createHouse` →
  `createFloor` → `createRoom` → `createTask` → `assignTaskToRoom` →
  `addHouseMember`); insert auxiliary rows (e.g. completions) with an explicit
  tracked-ID helper and clean them up in `tearDown` (the base cleanup does not
  know them). Precedents: `BatchQueryRegressionTest`, `WriteBatchRegressionTest`,
  `RoomTaskMapperDailyTest`, `CompletedTaskMapperEnergyTest`.
- Pin the semantics that mocks cannot see: empty-result defaults, sums/aggregates,
  half-open day boundaries (`[00:00, +1d)`), cross-user/cross-house isolation.
- Extend this suite for new mapper fixes; do not re-cover a method that already
  has a real-DB regression test.

## Workflow Query Budgets & Executed-Query Counting (CS-PLAN-067 §4.1)

Performance budgets are enforced as **literal, frozen statement counts** in
`tests/integration/Db/WorkflowQueryBudgetTest.php`, measured with
`tests/integration/Support/QueryCounter.php` against the real MySQL/MariaDB
profile of the pre-promotion (NC31-era) canonical Docker stack.

**Counting seam (slice-1 verification):** the bundled DBAL 3.10.4 marks
`Configuration::setSQLLogger()` deprecated in favor of connection-time
middleware — but middleware cannot be retrofitted onto the already-constructed
Nextcloud connection, while the logger IS still consulted at call time by
`Connection::executeQuery()/executeStatement()` and `Statement::execute()`
(DBAL 3.10.4 source lines 1089/1197/1384/1496/1546/1625, Statement:183).
`QueryCounter::attach()` installs that logger (no deprecation is emitted —
doctrine/deprecations is inert unless explicitly enabled) and `detach()` in a
`finally` MUST follow every install so a later test is never observed.
`doctrine/dbal` internals were not patched and no debug endpoint was added.

**Observed-statement accounting:** the counter logs transaction control too
(`"START TRANSACTION"` / `"COMMIT"`), so budgets include them. Frozen budgets
(reasoning documented per test):

| Workflow | Budget | Composition |
|---|---|---|
| House-wide instance read | 3 | house-scoped fetch + batched task definitions + batched assignees; CONSTANT in row count (Q(100) = Q(10)) |
| Empty house read | 1 | mapper fetch only — no enrichment |
| House list with its cycles | 5 | the house-wide read (3) + the two completion-input reads of the cycle derivation; CONSTANT in row count — the list hands its definitions and the house zone on |
| A further recognition week of one pass | 3 | the stored occurrences of that week, its closed cycles and their work shares; the open work and the absences come from the `RecognitionPass` |
| `complete()` | 87 | command receipt read/INSERT + ADR-011/071 house-first locks (house → room_task → room → house_user → wallets) + the current cycle derived under lock (ADR-021) + the bonus periods of the work day (the frozen multipliers) + the work evidence/shares/audit trio + wallet entries and contribution recache + room journal replay + the cycle close (savepoint-guarded insert-if-absent, version bump, `next_due` projection) + rhythm re-derivation on re-loaded members + post-commit weekly-goal cluster + response `cycle` block |
| `undo()` | 72 | same house-first gate/lock structure + under-lock completion re-read and re-authorization + negative ledger entries from the stored share rows + work-share-driven contribution recache + journal replay + the cycle reopen (closed row deleted, projection re-derived) + rhythm re-derivation over both recognition sources + compact-response hydration |
| Task history read | 8 | the room task with its definition and assignees (the one visibility decision), the entries, the members, the room, the selected shares and the latest valid entry; CONSTANT in entry count (Q(50) = Q(10)) |
| `postpone()` | 20 | guard and aggregate under the house lock, the receipt, the cycle derivation (one completion read for both derivations) and the fresh row of the answer |
| Date correction | 82 | a correction aggregate without a ledger effect: the entry and its neighbours, the audit row, the room journal replay, the closed cycle and the cycle that follows, the rhythm and the answer |
| Activity read with events | 14 | completions, their count, the task events (receipts and audit rows), one membership read, one visibility decision for both lists, the rooms, the shares, the latest valid entries and the absences of the period (the groups with a revision in it, then their chains); CONSTANT in row count (Q(30) = Q(3), with as many absences) |
| A sub-task of a completion | 1 | one tick write per sub-task marked inside the command |
| Bonus rows of *Today* | 11 | the visible room tasks with their definitions, assignees and rooms, the cycle inputs, and whom each paid today with the members it maps to; CONSTANT in the number of bonus tasks (Q(30) = Q(3)) |
| Sleep command | 22 | guard and aggregate under the house lock, the receipt, the fixed cycles already missed recorded first, and the fresh row of the answer |
| Wake command | 20 | the same frame with the fresh anchor of the wake day |
| Bonus completion | 74 | `complete()` without a cycle to close, with the per-person rule of the day and the bonus periods of the work day; the version stays (D-091-84) |
| Completion of a sleeping task | 88 | `complete()` with the wake inside the target resolution |
| Bonus period of the house payload | 1 | `CoinMultiplierService::runningOrNext()`: one read of the periods ending from today |

> **CS-PLAN-091 WP-B1 note:** derived windows (ADR-021) replaced the occurrence
> timeline: `complete()` closes and `undo()` reopens one cycle row, and the
> retired `updateDueDate` route took its budget with it. Both budgets were
> re-measured on the canonical Docker stack (fresh family profile).
> WP-B2 and WP-B3 kept both numbers (sub-tasks marked inside the command, the
> correction rights) and added the two read budgets above (RF-091-03,
> RF-091-04, D-091-58).
>
> **CS-PLAN-091 WP-B4/WP-B5 note (RF-091-07, RF-091-08):** the correction
> commands share one skeleton and one recognition tail, and the repeated reads
> of the command paths went, so `complete()` fell from 91 to 87 and `undo()`
> from 83 to 72 although the completion now reads the bonus periods of its
> day. `CycleCommandQueryBudgetTest` pins the history read, the postpone
> command, the date correction, the activity read with events and the cost of
> a sub-task. The literals are the statement counts without provider overhead:
> `QueryBudgets::assertPortableWriteBudget()` pins that overhead separately —
> one `lastval()` read per insert with a generated id on PostgreSQL, one
> self-assignment write per row lock on SQLite — so one literal holds on every
> supported provider.
>
> **Interim Full review of WP-B4 and WP-B5 (D-091-80):** the activity budget
> had been measured without an absence; with as many absences as rows it is 14
> (the second statement of the absence read). The review pinned the WP-B4/WP-B5
> paths in `CycleCommandQueryBudgetTest` (the last six rows above), measured on
> the canonical stack; the provider matrix of the WP-G qualification confirms
> them on the other providers. No index for the per-person bonus rule: it filters
> by the indexed `room_task_id` and a bonus task has a few rows per day.

**Rules:** every budget test also asserts exact result IDs or state (a lower
count must never be bought with wrong data); budgets are re-measured on the
canonical Docker stack before any change; a regression fails CI, an
improvement should tighten the number.

Frontend counterpart: `tests/unit/views/requestCounts.spec.js` (real Pinia
stores, mocked API boundary — exactly one house-wide list request in the
TaskManager init set) and `tests/e2e/workflow-request-budgets.spec.ts`
(real HTTP boundary — the TaskManager load issues exactly ONE
`GET /api/v1/room-tasks` without a `roomId` param; *Today* reads its three
projections once each and no suggestion of its own; the calendar's week reads
one range and one suggestion per shown week, and its filter reads nothing).

---

### History reads after three years

Statement counts are pinned by tests; times are measured, not asserted.
`tests/measure/HistoryReadsMeasure.php` belongs to no suite. Run by path on a
disposable database, it builds one household with 30 tasks that close a cycle
every day for 1095 days (every 20th cycle missed, every 50th completion
undone) and ten rooms with a stored day each, prints the median of seven runs
per read and removes its rows again. It gathers planner statistics the way a
production install has them: on MariaDB and PostgreSQL it asks for them after
the bulk load (InnoDB and autovacuum gather them on their own); on SQLite it
removes any, because SQLite gathers none unless asked and Nextcloud never
asks:

```bash
vendor/bin/phpunit --configuration phpunit.integration.xml tests/measure/HistoryReadsMeasure.php
```

On the schema as shipped (2026-12-18, the frozen runtime images on one
developer machine that was busier than in the run of 2026-12-17, median in
ms):

| Read | Rows | MariaDB | PostgreSQL | SQLite |
|------|------|---------|------------|--------|
| Timeline pass: reopened cycles without a closed row | 0 | 16.5 | 23.0 | 8.3 |
| Statistics, 4 weeks (both statements) | 812 | 4.9 | 19.1 | 3.0 |
| Statistics, 12 weeks (both statements) | 2492 | 17.5 | 21.5 | 9.3 |
| Cleanliness history, the pass's rows from a day on | 10 | 0.5 | 0.6 | 0.3 |
| Cleanliness history, the first stored day | 1 | 0.4 | 0.6 | 0.3 |
| Cleanliness history, 12 weeks | 830 | 1.9 | 1.5 | 0.9 |

The calmer run of 2026-12-17 gave 6.9, 10.4 and 4.2 ms for the pass read and
3.0 to 9.7 ms for the statistics, its SQLite column with statistics the
measurement had gathered. Without statistics SQLite's planner starts the done
statement of the statistics read from `cycles(house_id, outcome, created_at)`
and walks the done cycles of the house instead of the range on
`completed_tasks(work_date)` (`EXPLAIN QUERY PLAN`, Interim Full review of
CS-PLAN-092 WP-S): 9.3 ms after three years, far under the threshold, so the
read and the indexes stay as they are.

An earlier run of the same script, with the candidates created and dropped
around the reads, decided the indexes of `Version1039` (CS-PLAN-092
D-092-58: an index joins when it takes a read from a scan of the history to a
range and the read is slower than 50 ms without it). The machine was busier
during that run, so its figures compare with each other and not with the
table above:

- **The statistics read** as one statement over cycles and completions, without
  an index for its period, took 111.6 ms (4 weeks) and 82.4 ms (12 weeks) on
  MariaDB, 39.4 and 39.3 ms on PostgreSQL, 19.9 and 21.7 ms on SQLite. Neither
  the indexes alone (73.7 and 72.3 ms on MariaDB) nor the split alone (76.1 and
  92.2 ms) helped. Split into one statement per outcome **and** with
  `cycles(house_id, outcome, created_at)` and `completed_tasks(work_date)` it
  took 6.2 and 13.3 ms on MariaDB, 11.5 and 16.8 ms on PostgreSQL, 2.6 and
  8.7 ms on SQLite. So the read was split and both indexes added (RF-092-04).
- **The pass's read of reopened cycles** took 23.6 ms on MariaDB, 27.3 ms on
  PostgreSQL and 10.9 ms on SQLite without an index on
  `completed_tasks(room_task_id, undone_at)`, and 3.4, 19.2 and 16.4 ms with
  it: under the threshold everywhere and slower on SQLite. No index was added
  (RF-092-03).

## Time-Travel Testing (CS-PLAN-023)

Time-dependent flows — "task overdue after N days", streak-freeze
consumption, and the streak-at-risk notification — are testable in Docker
**without waiting real time**. The three BackgroundJobs
(`DailyNotificationJob`, `StreakFreezeJob`, `StreakRestockJob`) are thin
delegates: they derive "yesterday" from the injected `ITimeFactory` and
hand the pass to services (`StreakAtRiskService`, `StreakFreezeService`,
`StreakRestockService`). Time is injectable at the logic level, and the
`occ` trigger below calls the same services directly.

### `occ chorestrike:trigger-jobs` (test mode only)

```bash
# Run one job type now (yesterday = the real yesterday)
docker exec chorestrike-test su -s /bin/bash www-data -c \
  "cd /var/www/html && php occ chorestrike:trigger-jobs streak-freeze"

# Simulate "a day passed": --as-of sets the reference day, and
# "yesterday" is derived as as-of minus one day (as-of=tomorrow ⇒
# yesterday=today). Zero clock trickery.
docker exec chorestrike-test su -s /bin/bash www-data -c \
  "cd /var/www/html && php occ chorestrike:trigger-jobs streak-freeze --as-of=$(date -d '+1 day' +%Y-%m-%d)"

# All three passes. Order is deterministic: daily-notification runs
# BEFORE streak-freeze so the at-risk reminder fires while the streak is
# still positive (resolves the 06:00 ordering race noted in info.xml).
docker exec chorestrike-test su -s /bin/bash www-data -c \
  "cd /var/www/html && php occ chorestrike:trigger-jobs all"
```

- `<type>` ∈ `daily-notification | streak-freeze | streak-restock | all`.
- Guarded by `TestDataService::isTestMode()` (`NEXTCLOUD_TEST_MODE=true`),
  mirroring `TestDataSeed` — it refuses to run in production.
- `[--user=UID]` is accepted but not yet scoped in the services; the
  command logs a notice and runs the full pass.
- `streak-restock` is **time-independent** (it sets freezes to the
  configured weekly value) — triggering it once is sufficient and it
  ignores `--as-of`.

### Seeded time-travel state (`family` profile)

- **Overdue:** one room task ("Take out trash", assigned to `dad`) is
  seeded with a due-date three days in the past, so the overdue flow is
  live against the real clock — no shift needed.
- **Streak/at-risk:** `mom` is seeded with a 5-day streak and zero
  freezes (and no completions exist in the seed), so
  `daily-notification` + `streak-freeze` with `--as-of=tomorrow`
  exercise the reminder + reset within seconds.

E2E coverage: `tests/e2e/time-travel-overdue.spec.ts` and
`tests/e2e/time-travel-streak-notification.spec.ts` (both in the
`chromium-serial-db` project). The specs trigger the jobs via
`tests/e2e/fixtures/occ-runner.ts` (`docker exec`, container
auto-detected; override with `NEXTCLOUD_CONTAINER`).

### Optional: `libfaketime` (not wired, demoted)

A whole-container clock shift (`LD_PRELOAD` libfaketime) is only needed
for global multi-day transitions that cannot be encoded as `--as-of` or
seeded past dates. It is **off by default and not wired** into
`docker/Dockerfile.test`. Rule if it is ever introduced: never combine
`libfaketime` with time-relative seeded dates in one assertion —
"yesterday" and seeded due-dates drift inconsistently under a shift.
Prefer seed + `--as-of` (no clock shift) as the default.

---

## Coverage Measurement (CS-PLAN-022 Phase 1)

Coverage is generated with built-in tooling only (no nyc/c8/istanbul). CI emits
artifacts non-blocking; thresholds are added in Phase 6 once the baseline is stable.

### PHPUnit coverage (PCOV)

The Docker test image (`docker/Dockerfile.test`) includes the PCOV extension.
Generate reports locally:

```bash
docker exec chorestrike-test bash -c "composer test:coverage"
```

Artifacts: `build/coverage/phpunit-clover.xml` + `build/coverage/phpunit-html/`.

### Jest coverage

```bash
npm run test:coverage
```

Artifacts: `build/coverage/jest/` (HTML + lcov).

### Baseline (2026-07-30, CS-PLAN-022 Phase 1+4)

| Metric | PHPUnit (unit gate) | Jest |
|--------|-------------------|------|
| Statements | 54.3% (5310/9787) | 90.3% |
| Branches | — | 80.4% |
| Methods | 47.2% (395/837) | 68.3% |
| Lines | 54.3% | 90.3% |
| Tests | 760 | 667 |

PHPUnit coverage uses `processUncoveredFiles="false"` (only files loaded during
tests are measured; loading all `lib/` files fails on unmocked OCP dependencies).

---

## Program Baseline (CS-PLAN-059 WP0, 2026-09)

Point-in-time inventory recorded as the CS-PLAN-058 program baseline. It is
date-stamped, not self-updating: later work packages refresh their rows as
part of their own documentation integration.

### PHPUnit Skip Inventory (CS-PLAN-080 Refresh, 2026-10-05)

The unit and integration suites have no `markTestSkipped` call sites. The
former MySQL-only guards are removed: MariaDB/PostgreSQL row-lock races and
SQLite write-serialization races execute against independently installed
Nextcloud databases. The standalone SQLite lock helper remains supplemental,
not a replacement for service-level proofs. Run both full configurations with
`--fail-on-skipped`; see the [isolated matrix](#isolated-supported-database-matrix)
for commands and [CS-PLAN-080](../plans/active/cs-plan-080-wp9-cross-db-and-family-evidence.md)
for dated results and remaining acceptance limits.

Closed by CS-PLAN-068 (WP9): the eight unconditional
`FamilyIntegrationTest` skips (rewritten as real-DB `CompletionService`
scenarios), the two `GameControllerIntegrationTest` skips (`checkMedals`
against real persisted awards; the obsolete `handleTaskCompletion` case
deleted — the route prune is pinned by
`RouteMatrixTest::testPrunedCS055RoutesAreNotReintroduced`). New WP9 suites:
`MinigameControllerIntegrationTest` (all nine minigame routes),
`TestModeApiTest` (all disabled routes/enabled dispatch), `TestModeHttpTest`
(anonymous HTTP denial and authenticated disabled-server denial with a
test-owned web-server environment, no process-only substitute), `TestDataSeedTest`
(four seed profiles, idempotent reseeding).

The former CR-053-22 deferrals (Minigame controller integration suite,
`TestDataSeedTest`, and Jest specs for 8 uncovered components — ActivityFeed,
HouseStatsCards, MemberFairnessTable, WeekBudgetGrid, RoomPicker, BoostShop,
SnakeGame, SnakeLeaderboard) are **delivered**; the release gate requires
zero newly skipped core-workflow tests (CR-WF-05).

### Playwright project split

`playwright.config.ts` defines six projects:

| Project | testMatch | testIgnore | Notes |
|---|---|---|---|
| `setup` | `*.setup.ts` | — | Auth bootstrap: logs in every `family` role once and saves per-user storageState. |
| `chromium` | all specs | seed-dependent + scheduling-owner spec lists | Default parallel pool, admin storageState; part of the blocking release gate. |
| `firefox` / `webkit` | all specs | seed-dependent + scheduling-owner + self-availability spec lists | Full browser matrix (advisory; weekly full-matrix run). |
| `chromium-serial-db` | seed-dependent spec list (incl. `core-household-journey.spec.ts`) | — | `fullyParallel: false`, `workers: 1`; reset-owning pool; blocking gate. |
| `chromium-scheduling-owner` | scheduling-owner spec list | — | `workers: 1`, runs as `dad` (owner storageState); reset-owning pool (its specs reseed); blocking gate. |

Reset-owning pools are exactly `chromium-serial-db` and
`chromium-scheduling-owner`, and they run SEQUENTIALLY behind the gate. The
`DatabaseManager` enforces this in both `seed()` and `reset()`, including
direct fixture calls: a mutation attempt from any other project fails
before a request. Setup provisioning is mandatory; missing test mode, seed
errors and login failures fail setup. Runtime guard regressions live in
`tests/unit/scripts/databaseFixtures.spec.js`.

The runner's file/project registry and the reviewed
`tests/e2e/required-scenarios.json` pin the exact scenario selection.
`node scripts/run-e2e-gate.js --write-manifest` is an explicit authoring
operation; inspect its diff when changing intended coverage. The normal
gate never learns a new baseline. Discovery errors, missing owner reports,
empty attempts, expected failures, skipped/interrupted/flaky results and
retries all fail. `browserGate.spec.js` exercises the actual main pipeline
as well as pure validators; `--self-test` remains a lightweight CLI smoke.

Every run gets a fresh `build/e2e-gate/run-*/` directory, so stale reports
cannot satisfy a new subprocess failure. Raw JSON and retained-on-failure
traces are local debugging material that may contain browser/network data;
never publish or commit them. CI uploads only sanitized `summary-*.json`
containing file/title/status/attempt metadata. Failure traces do not depend
on a retry (the gate always has `--retries=0`).

### Core-journey E2E specs (WP9 delivered the deterministic journey)

`gui-scratch-flow.spec.ts` was retired by CS-PLAN-068 §3.3 (archived under
`archive/2026-09/wp9-deterministic-coverage/`). The canonical household
journey is `core-household-journey.spec.ts` (`chromium-serial-db`,
`emptyhouse` profile, ONE test with named `test.step` phases) — see the
Playwright inventory above for its phase list. Focused specs at the WP9
boundary: setup wizard (`release-setup-wizard`, `setup-wizard-journey`),
task creation/assignment (`task-manager`, `task-grouping`), scheduling
(`scheduling`, `flex-window-scheduling`, `availability-settings-flow`
in `chromium-scheduling-owner`), My Day
(`today-view`), completion/undo (`task-completion`,
`task-completion-full-flow` with the strengthened exact-receipt
assertions), lifecycle (`release-task-lifecycle`), members/roles
(`members-owner`, `release-visibility-roles`), insights (`insights-flow`
— controlled per-day capacity), checklist (`task-checklist-and-features`).
The calendar's week is built from fixed day keys in `calendarAgenda.spec.js`;
the weekly plan's `ScheduleCalendar.spec.js` went with its component
(CS-PLAN-091 WP-C).
`WindowServiceTest` covers the day boundary in zones east and west of UTC and
both Berlin DST transitions; `CalendarServiceTest` pins the bucketing
primitives underneath.

The canonical journey selects exact wizard room types/level, compares
preview/persisted counts, pins template materialization, proves preview
does not write due dates/assignees, and checks Calendar/My Day re-entry.
It chooses a curated timezone through the real Settings UI so the long
journey is several hours from local midnight. Fresh wizard rooms exercise
the cleanliness cap; the focused completion flow separately proves the
unsaturated `75 -> 95` delta. Both retain exact wallet/contribution and
recorded-inverse evidence; checklist progress is checked after undo/reload.
`family-core-ux.spec.ts` additionally changes the real Nextcloud user
language and verifies DE/EN rendering while restoring the test preference.

## Remaining Coverage Gaps

The biggest remaining gaps are no longer basic component or store tests. Those areas now have meaningful automated coverage. The highest-value remaining work is here:

### 1. Pipeline and Coverage Ownership

- The blocking release workflow builds app assets in the E2E job and runs
  all three Chromium pools and the two phone projects sequentially. Desktop
  Firefox/WebKit remain the separately owned advisory matrix, not an
  exception to this gate.
- The old Snake/BoostShop/leaderboard and test-tooling deferrals are covered
  by the component/HTTP/runner suites above. Missing new required evidence
  is a plan blocker, never a reason to restore a fixture-dependent skip.
- Pruned reward-config and task-sync routes are not missing live UI coverage.
  Reintroducing them requires its own product/API scope and tests.
- The assertion-free combo smoke in `task-completion.spec.ts` was replaced
  by the exact false/false/true combo receipt sequence in
  `task-completion-full-flow.spec.ts`; no live combo behavior was dropped.

### 2. Remaining Product Work

Open product/security/release work lives in `docs/backlog/backlog.md`;
in-scope review findings stay with their owning plan. Historical test
counts and deferred-route lists are not evidence of current gaps.

### 3. Cross-Layer Contract Changes

- Task and room flows are sensitive to payload-shape drift between:
  - backend room-task payloads
  - Pinia stores
  - `TaskList.vue`
  - `TaskGroupList.vue`
  - `TaskManager.vue`
  - Playwright selectors
- Whenever these contracts change, add or refresh both unit regressions and E2E smoke coverage in the same change.

### 4. Release Validation Order

Before manual server testing or production rollout, prefer this order:

```bash
# 1. Frontend unit coverage
npm test

# 2. Backend unit and integration coverage in Docker
docker compose -f docker/compose.test.yml exec nextcloud-test vendor/bin/phpunit --configuration phpunit.unit.xml
docker compose -f docker/compose.test.yml exec nextcloud-test vendor/bin/phpunit --configuration phpunit.integration.xml

# 3. Canonical browser gate (all pools and phone projects sequentially)
npm run test:e2e:gate
```
