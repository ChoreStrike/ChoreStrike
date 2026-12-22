#!/usr/bin/env node
/** Frozen candidate execution is deliberately separate from read-only discovery. */
const fs = require('node:fs')
const path = require('node:path')
const crypto = require('node:crypto')
const { spawnSync } = require('node:child_process')

const ROOT = path.resolve(__dirname, '..')
const INVENTORY_PATH = path.join(ROOT, 'docker/test-runtime.json')
const CANONICAL_CONTAINER = 'chorestrike-test'
const CANONICAL_DB_CONTAINER = 'chorestrike-db'
const VERSION = /^\d+\.\d+\.\d+$/
const REVISION = /^[a-f0-9]{40}$/
const DIGEST = /^sha256:[a-f0-9]{64}$/
const RUNTIME_FIELDS = "'nextcloud' => $OC_VersionString, 'internalVersion' => implode('.', $OC_Version),"
	+ "'revision' => trim(shell_exec('git -C /var/www/html rev-parse HEAD')),"
	+ "'notificationsRevision' => trim(shell_exec('git -C /var/www/html/apps/notifications rev-parse HEAD')),"
	+ "'viewerRevision' => trim(shell_exec('git -C /var/www/html/apps/viewer rev-parse HEAD')),"
	+ "'php' => PHP_VERSION, 'sqlite' => (new PDO('sqlite::memory:'))->query('select sqlite_version()')->fetchColumn(),"
	+ "'pcov' => phpversion('pcov'), 'apcu' => phpversion('apcu'), 'phpredis' => phpversion('redis')"

function requireValue(condition, field) {
	if (!condition) throw new Error(`Invalid runtime inventory: ${field}`)
}

function validateRuntimeShape(value) {
	requireValue(value?.schemaVersion === 1, 'schemaVersion')
	requireValue(['candidate', 'qualified'].includes(value.status), 'status')
	requireValue(value.platform === 'linux/amd64', 'platform')
	requireValue(/^\d{4}-\d{2}-\d{2}$/.test(value.verifiedAt)
		&& new Date(value.verifiedAt).toISOString().slice(0, 10) === value.verifiedAt, 'verifiedAt')
	for (const key of ['nextcloud', 'previous']) {
		const release = value[key]
		requireValue(VERSION.test(release?.version), `${key}.version`)
		requireValue(release?.ref === `v${release.version}`, `${key}.ref`)
		requireValue(REVISION.test(release?.revision), `${key}.revision`)
		requireValue(new RegExp(`^${release.version.replaceAll('.', '\\.')}\\.\\d+$`).test(release.internalVersion), `${key}.internalVersion`)
	}
	requireValue(value.notifications?.ref === value.nextcloud.ref && REVISION.test(value.notifications?.revision), 'notifications')
	requireValue(value.viewer?.ref === value.nextcloud.ref && REVISION.test(value.viewer?.revision), 'viewer')
	if (value.patches !== undefined) {
		requireValue(Object.keys(value.patches).sort().join() === 'previousNotifications,previousViewer', 'patches')
		requireValue(value.patches.previousNotifications?.ref === `v${value.previous.version}`
			&& REVISION.test(value.patches.previousNotifications?.revision), 'patches.previousNotifications')
		requireValue(value.patches.previousViewer?.ref === `v${value.previous.version}`
			&& REVISION.test(value.patches.previousViewer?.revision), 'patches.previousViewer')
	}
	for (const [key, prefix, versionPattern] of [
		['php', 'php', VERSION], ['composer', 'composer', VERSION],
		['databases.mysql', 'mariadb', VERSION], ['databases.pgsql', 'postgres', /^\d+\.\d+$/],
		['cache.redis', 'redis', VERSION],
	]) {
		const image = key.split('.').reduce((item, part) => item?.[part], value)
		requireValue(versionPattern.test(image?.version), `${key}.version`)
		requireValue(typeof image?.image === 'string'
			&& new RegExp(`^${prefix}:${image.version.replaceAll('.', '\\.')}(-[a-z0-9.-]+)?$`).test(image.image), `${key}.image`)
		requireValue(DIGEST.test(image?.digest) && DIGEST.test(image?.platformDigest), `${key}.digest`)
	}
	requireValue(VERSION.test(value.databases?.sqlite?.version), 'databases.sqlite.version')
	for (const key of ['pcov', 'apcu', 'phpredis', 'phpunit', 'codingStandard']) requireValue(VERSION.test(value.tools?.[key]), `tools.${key}`)
	requireValue(VERSION.test(value.aio?.version) && VERSION.test(value.aio?.nextcloudVersion), 'aio')
	return value
}

function validateInventory(value) {
	validateRuntimeShape(value)
	requireValue(value.previous.version.split('.').slice(0, 2).join('.') === value.nextcloud.version.split('.').slice(0, 2).join('.')
		&& compareVersions(value.previous.version, value.nextcloud.version) < 0, 'previous must be a real older same-major patch')
	if (value.compatibility !== undefined) {
		requireValue(Object.keys(value.compatibility).join() === 'aio', 'compatibility rows')
		const row = value.compatibility.aio
		requireValue(row?.nextcloud?.version === value.aio.nextcloudVersion, 'compatibility.aio bundle')
		requireValue(Object.keys(row).sort().join() === 'nextcloud,notifications,patches,previous,viewer', 'compatibility.aio fields')
		validateInventory({ ...value, ...row, compatibility: undefined })
	}
	return value
}

function readInventory(row) {
	const inventory = validateInventory(JSON.parse(fs.readFileSync(INVENTORY_PATH, 'utf8')))
	return row ? selectRuntime(inventory, row) : inventory
}

function selectRuntime(inventory, row = 'primary') {
	validateInventory(inventory)
	requireValue(['primary', 'aio'].includes(row), 'runtime selector')
	if (row !== 'primary') requireValue(inventory.compatibility?.[row], 'missing compatibility row')
	const { compatibility, patches, ...runtime } = inventory
	if (row === 'primary') return validateRuntimeShape(runtime)
	const { patches: rowPatches, ...rowRuntime } = compatibility[row]
	return validateRuntimeShape({ ...runtime, ...rowRuntime })
}

/** Exact P2 update-source selection: the row's real older patch with its own app pins. */
function selectRuntimeSource(inventory, row = 'primary', patch = 'current') {
	const runtime = selectRuntime(inventory, row)
	requireValue(['current', 'previous'].includes(patch), 'patch selector')
	if (patch === 'current') return runtime
	const patches = row === 'primary' ? inventory.patches : inventory.compatibility?.[row]?.patches
	requireValue(patches?.previousNotifications?.ref === `v${runtime.previous.version}`
		&& REVISION.test(patches.previousNotifications?.revision)
		&& patches?.previousViewer?.ref === `v${runtime.previous.version}`
		&& REVISION.test(patches.previousViewer?.revision), 'previous app pins')
	return validateRuntimeShape({ ...runtime, nextcloud: runtime.previous,
		notifications: patches.previousNotifications, viewer: patches.previousViewer })
}

/** Stable identity hash of an exact (row/patch-)selected runtime. */
function selectionHash(selection) {
	requireValue(selection?.compatibility === undefined && selection?.patches === undefined, 'exact selected runtime')
	return crypto.createHash('sha256').update(JSON.stringify(validateRuntimeShape(selection))).digest('hex')
}

function compareVersions(left, right) {
	const a = left.split('.').map(Number)
	const b = right.split('.').map(Number)
	return Math.sign(a[0] - b[0] || a[1] - b[1] || a[2] - b[2])
}

function stableRelease(value, name) {
	requireValue(isStableRelease(value), `${name} stable release metadata`)
	return value.tag_name.slice(1)
}

function isStableRelease(value) {
	return value?.draft === false && value?.prerelease === false && /^v\d+\.\d+\.\d+$/.test(value?.tag_name)
}

/**
 * Highest stable `vX.Y.Z` release of a GitHub release list. `releases/latest`
 * is the most recently published release, not the highest version: Nextcloud
 * publishes backport patches after the newest branch (35.0.2, 34.0.5, then
 * 33.0.10) and AIO also publishes `helm-chart-*` releases. Drafts,
 * prereleases and other tags are skipped; no stable entry fails closed.
 */
function highestStableRelease(list, name) {
	requireValue(Array.isArray(list), `${name} release list`)
	const versions = list.filter(isStableRelease).map(item => stableRelease(item, name))
	requireValue(versions.length > 0, `${name} stable release metadata`)
	return versions.reduce((highest, version) => compareVersions(version, highest) > 0 ? version : highest)
}

function tagRevision(output, ref) {
	const lines = output.trim().split(/\r?\n/).map(line => line.split(/\s+/))
	const revision = lines.find(([, name]) => name === `refs/tags/${ref}^{}`)?.[0]
		|| lines.find(([, name]) => name === `refs/tags/${ref}`)?.[0]
	requireValue(REVISION.test(revision), 'source tag response')
	return revision
}

/**
 * Digest of the image a tag holds for the platform the rows run. The digest of
 * the tag's index is no identity of what runs: it moves whenever any other
 * platform is rebuilt or added (TECH-RUNTIME-004).
 */
function registryIdentity(manifest, platform) {
	const [os, architecture] = platform.split('/')
	const row = manifest?.manifests?.find(item => item.platform?.os === os && item.platform?.architecture === architecture)
	requireValue(DIGEST.test(manifest?.digest) && DIGEST.test(row?.digest), 'registry manifest/platform')
	return row.digest
}

function execute(command, args, expectedMetadata = '') {
	const result = spawnSync(command, args, { cwd: ROOT, encoding: 'utf8', timeout: 60000, maxBuffer: 4 * 1024 * 1024, stdio: ['ignore', 'pipe', 'pipe'] })
	if (result.error || result.status !== 0 || (result.stderr.trim() && result.stderr.trim() !== expectedMetadata)) throw new Error(`Read-only runtime probe failed or emitted diagnostics: ${probeLabel(command, args, result)}`)
	if (result.stderr.trim()) process.stderr.write(result.stderr)
	return result.stdout
}

/**
 * What a failed probe was and how it ended, so the operator sees which
 * ref or image moved, timed out or met a rate limit. The probes read
 * public sources only; the first line of stderr is bounded.
 */
function probeLabel(command, args, result) {
	const target = [command, ...args].filter(arg => !String(arg).startsWith('--') && !String(arg).startsWith('{{')).join(' ')
	const ending = result.error ? `error ${result.error.code ?? result.error.message}` : result.signal ? `signal ${result.signal}` : `exit ${result.status}`
	const firstLine = String(result.stderr ?? '').trim().split(/\r?\n/)[0].slice(0, 160)
	return `${target} (${ending}${firstLine ? `: ${firstLine}` : ''})`
}

/** Fail-tolerant probe for assertions that inspect non-zero exits themselves. */
function probe(command, args) {
	const result = spawnSync(command, args, { cwd: ROOT, encoding: 'utf8', timeout: 120000, maxBuffer: 4 * 1024 * 1024, stdio: ['ignore', 'pipe', 'pipe'] })
	if (result.error) throw new Error('Runtime probe execution failed')
	return { status: result.status, stdout: result.stdout, stderr: result.stderr }
}

const PLATFORM_PROBE_NOTES = {
	core: 'No vendor dir present, checking non-dev platform requirements from the lock file',
	'3rdparty': 'Checking non-dev platform requirements for packages in the vendor dir',
}

/**
 * Exact recorded upstream artifact conditions (RF-082-02/RF-082-04 dispositions),
 * keyed by row and patch. The current entries are the operator-approved candidate
 * dispositions; the previous entries are the recorded P2 update-source artifact
 * states of the same named upstream shapes. A failure listed here is a named,
 * visible upstream packaging limitation, never a passed dependency gate; any
 * deviation (extra, different or missing entries) fails closed so the disposition
 * is re-reviewed instead of drifting silently. Every recorded artifact is clean
 * since the stale notifications lock of Nextcloud 35.0.2 left the inventory
 * (2026-12-18, D-092-94); the lists stay so that a new condition needs a review.
 */
const UPSTREAM_BUILD_CONDITIONS = {
	primary: {
		current: {
			'3rdpartyFailures': [],
			notificationsWarnings: [],
		},
		previous: {
			'3rdpartyFailures': [],
			notificationsWarnings: [],
		},
	},
	aio: {
		current: {
			'3rdpartyFailures': [],
			notificationsWarnings: [],
		},
		previous: {
			'3rdpartyFailures': [],
			notificationsWarnings: [],
		},
	},
}

function rowConditions(row, patch = 'current') {
	const conditions = UPSTREAM_BUILD_CONDITIONS[row]?.[patch]
	if (!conditions) throw new Error(`Unknown runtime row/patch for upstream conditions: ${row}/${patch}`)
	return conditions
}

/**
 * Request headers of one metadata read. A set `GITHUB_TOKEN` (the read-only
 * workflow token in CI) goes only to the GitHub API over HTTPS, whose
 * unauthenticated limit a shared runner exhausts (TECH-RUNTIME-004); no other
 * host ever receives it.
 */
function metadataHeaders(url, env = process.env) {
	const headers = { 'User-Agent': 'ChoreStrike-runtime-check' }
	const target = new URL(url)
	if (env.GITHUB_TOKEN && target.protocol === 'https:' && target.hostname === 'api.github.com') {
		headers.Authorization = `Bearer ${env.GITHUB_TOKEN}`
	}
	return headers
}

/** One metadata read; a failure names the host and status, never the request headers. */
async function fetchMetadata(url, env = process.env) {
	const response = await fetch(url, { signal: AbortSignal.timeout(30000), headers: metadataHeaders(url, env) })
	if (!response.ok) throw new Error(`Official runtime metadata unavailable: ${new URL(url).hostname} ${response.status}`)
	return response.text()
}

/**
 * A PECL extension version as AIO pins it since v14.4.1: `ARG <NAME>=x.y.z`,
 * counted only while the extension's source download still consumes that pin.
 */
function aioExtensionVersion(dockerfile, arg, sourceUrl) {
	const version = dockerfile.match(new RegExp(`^ARG ${arg}=(\\d+\\.\\d+\\.\\d+)\\s*$`, 'm'))?.[1]
	return dockerfile.includes(`${sourceUrl}$${arg}.tar.gz`) ? version : undefined
}

/**
 * A base image version as an AIO Dockerfile pins it, exact (`php:8.4.28-fpm…`,
 * before v15.2.0) or floating (`php:8.4-fpm-alpine3.24`, `postgres:18-alpine`).
 * A pin coarser than `minParts` components (`php:8-fpm`, `redis:latest`) says
 * too little to compare and does not parse.
 */
function aioBaseVersion(dockerfile, image, variant, minParts) {
	const version = dockerfile.match(new RegExp(`^FROM ${image}:(\\d+(?:\\.\\d+){0,2})-${variant}\\S*\\s*$`, 'm'))?.[1]
	return version?.split('.').length >= minParts ? version : undefined
}

/**
 * Versions of the AIO subcomponents the app runs against, parsed from the
 * official AIO container sources of one release tag, at the precision the
 * release pins them: PHP and Redis at least to the minor, PostgreSQL at least
 * to the major, the extensions exactly. AIO's published containers carry
 * channel and build-date tags, none named after a release, so the sources are
 * the only per-release record (D-092-10). Every value must parse; unknown or
 * malformed metadata fails closed instead of reporting "current".
 */
async function aioComponents(io, aio, nextcloudFile) {
	const source = file => io.fetchMetadata(`https://raw.githubusercontent.com/nextcloud/all-in-one/v${aio}/Containers/${file}/Dockerfile`)
	const [redisFile, postgresFile] = [await source('redis'), await source('postgresql')]
	const components = {
		php: aioBaseVersion(nextcloudFile, 'php', 'fpm', 2),
		apcu: aioExtensionVersion(nextcloudFile, 'APCU_VERSION', 'https://github.com/krakjoe/apcu/archive/refs/tags/v'),
		phpredis: aioExtensionVersion(nextcloudFile, 'REDIS_VERSION', 'https://github.com/phpredis/phpredis/archive/refs/tags/'),
		redis: aioBaseVersion(redisFile, 'redis', 'alpine', 2),
		postgres: aioBaseVersion(postgresFile, 'postgres', 'alpine', 1),
	}
	for (const [name, version] of Object.entries(components)) requireValue(/^\d+(\.\d+){0,2}$/.test(version ?? ''), `AIO ${name} metadata`)
	return components
}

/** True when an exact version lies within a pin: `8.4` holds `8.4.28`, `18` holds `18.6`, `8.4.28` only itself. */
function withinPin(pinned, exact) {
	const parts = pinned.split('.')
	const exactParts = exact.split('.')
	return parts.length <= exactParts.length && exactParts.slice(0, parts.length).join('.') === pinned
}

/** Drift labels for AIO subcomponents whose pin no longer holds the frozen inventory's version. */
function aioComponentDrift(inventory, components) {
	const expected = {
		php: inventory.php.version, apcu: inventory.tools.apcu, phpredis: inventory.tools.phpredis,
		redis: inventory.cache.redis.version, postgres: inventory.databases.pgsql.version,
	}
	return Object.keys(expected).filter(name => !withinPin(components[name], expected[name])).map(name => `aio-${name}`)
}

async function checkStable(inventory, io = { fetchMetadata, execute }) {
	validateInventory(inventory)
	const upstream = highestStableRelease(JSON.parse(await io.fetchMetadata('https://api.github.com/repos/nextcloud/server/releases?per_page=100')), 'Nextcloud')
	const aio = highestStableRelease(JSON.parse(await io.fetchMetadata('https://api.github.com/repos/nextcloud/all-in-one/releases?per_page=100')), 'AIO')
	const aioFile = await io.fetchMetadata(`https://raw.githubusercontent.com/nextcloud/all-in-one/v${aio}/Containers/nextcloud/Dockerfile`)
	const aioNextcloud = aioFile.match(/^ENV NEXTCLOUD_VERSION=(\d+\.\d+\.\d+)\s*$/m)?.[1]
	requireValue(VERSION.test(aioNextcloud), 'AIO bundled Nextcloud metadata')
	const components = await aioComponents(io, aio, aioFile)
	const drift = []
	if (upstream !== inventory.nextcloud.version) drift.push('upstream-nextcloud')
	if (aio !== inventory.aio.version || aioNextcloud !== inventory.aio.nextcloudVersion) drift.push('aio-bundle')
	drift.push(...aioComponentDrift(inventory, components))
	// Both rows may name the same tag (D-091-168): each is probed once and
	// compared with every revision the inventory records for it.
	const tags = new Map()
	for (const [repository, release] of [
		['server', inventory.nextcloud], ['server', inventory.previous], ['notifications', inventory.notifications],
		['notifications', inventory.patches?.previousNotifications], ['viewer', inventory.viewer],
		['viewer', inventory.patches?.previousViewer],
		...Object.values(inventory.compatibility || {}).flatMap(row => [
			['server', row.nextcloud], ['server', row.previous], ['notifications', row.notifications],
			['notifications', row.patches?.previousNotifications], ['viewer', row.viewer],
			['viewer', row.patches?.previousViewer],
		]),
	]) {
		if (!release) continue
		const key = `${repository} ${release.ref}`
		tags.set(key, { repository, ref: release.ref, revisions: [...(tags.get(key)?.revisions ?? []), release.revision] })
	}
	for (const { repository, ref, revisions } of tags.values()) {
		const output = io.execute('git', ['ls-remote', `https://github.com/nextcloud/${repository}.git`, `refs/tags/${ref}`, `refs/tags/${ref}^{}`])
		const revision = tagRevision(output, ref)
		if (revisions.some(expected => expected !== revision)) drift.push(`moved-${repository}-${ref}`)
	}
	for (const [name, image] of Object.entries({ php: inventory.php, composer: inventory.composer, mysql: inventory.databases.mysql, pgsql: inventory.databases.pgsql, redis: inventory.cache.redis })) {
		const current = registryIdentity(JSON.parse(io.execute('docker', ['buildx', 'imagetools', 'inspect', image.image, '--format', '{{json .Manifest}}'])), inventory.platform)
		if (current !== image.platformDigest) drift.push(`moved-${name}-image`)
	}
	return { status: drift.length ? 'update-needed' : 'current', upstream, aio, aioNextcloud, aioComponents: components, drift, qualification: inventory.status }
}

/** Local image name of one row's selection; both rows may hold the same Nextcloud patch. */
function runtimeImageName(selection, row = 'primary') {
	return `cs082-runtime-${selection.nextcloud.version}${row === 'aio' ? '-aio' : ''}-local`
}

function inventoryHash(inventory) {
	return selectionHash(selectRuntime(inventory))
}

function buildArguments(selection, imageName) {
	validateRuntimeShape(selection)
	requireValue(/^cs082-runtime-[a-z0-9.-]+$/.test(imageName), 'owned candidate image name')
	const values = {
		PHP_IMAGE: `${selection.php.image}@${selection.php.digest}`,
		COMPOSER_IMAGE: `${selection.composer.image}@${selection.composer.digest}`,
		NEXTCLOUD_REF: selection.nextcloud.ref,
		NEXTCLOUD_REVISION: selection.nextcloud.revision,
		NOTIFICATIONS_REF: selection.notifications.ref,
		NOTIFICATIONS_REVISION: selection.notifications.revision,
		VIEWER_REF: selection.viewer.ref,
		VIEWER_REVISION: selection.viewer.revision,
		PCOV_VERSION: selection.tools.pcov,
		APCU_VERSION: selection.tools.apcu,
		PHPREDIS_VERSION: selection.tools.phpredis,
		RUNTIME_INVENTORY_SHA256: selectionHash(selection),
	}
	return ['build', '--platform', selection.platform, '--file', 'docker/Dockerfile.test', '--tag', imageName,
		...Object.entries(values).flatMap(([key, value]) => ['--build-arg', `${key}=${value}`]), '.']
}

function assertInstalled(selection, actual) {
	validateRuntimeShape(selection)
	const expected = {
		nextcloud: selection.nextcloud.version, internalVersion: selection.nextcloud.internalVersion,
		revision: selection.nextcloud.revision, notificationsRevision: selection.notifications.revision,
		viewerRevision: selection.viewer.revision,
		php: selection.php.version, sqlite: selection.databases.sqlite.version,
		pcov: selection.tools.pcov, apcu: selection.tools.apcu, phpredis: selection.tools.phpredis,
		inventoryHash: selectionHash(selection),
	}
	for (const [key, value] of Object.entries(expected)) {
		if (actual?.[key] !== value) throw new Error(`Installed runtime mismatch: ${key}`)
	}
	return expected
}

const NOTIFICATIONS_LOCK_COMPARE = "$l = json_decode(file_get_contents('/var/www/html/apps/notifications/composer.lock'), true);"
	+ "$i = json_decode(file_get_contents('/var/www/html/apps/notifications/vendor/composer/installed.json'), true);"
	+ "$f = function ($p) { return $p['name'] . ' ' . $p['version']; };"
	+ "$a = array_map($f, $l['packages']); $b = array_map($f, $i['packages']); sort($a); sort($b);"
	+ "echo json_encode(['matches' => $a === $b, 'locked' => count($a), 'installed' => count($b)]);"

function assertPlatformGate(row, imageId, probeFn = probe, patch = 'current') {
	const conditions = rowConditions(row, patch)
	for (const [name, directory] of [['core', '/var/www/html'], ['3rdparty', '/var/www/html/3rdparty']]) {
		const result = probeFn('docker', ['run', '--rm', '--network', 'none', imageId, 'sh', '-c',
			`cd ${directory} && composer check-platform-reqs --no-dev --format=json`])
		if (result.stderr.trim() !== PLATFORM_PROBE_NOTES[name]) throw new Error(`Candidate ${name} platform probe emitted unexpected diagnostics`)
		let rows
		try { rows = JSON.parse(result.stdout) } catch { throw new Error(`Candidate ${name} platform probe malformed`) }
		if (!Array.isArray(rows) || rows.length === 0) throw new Error(`Candidate ${name} platform probe malformed`)
		const failures = rows.filter(entry => entry?.status !== 'success').map(entry => ({
			name: entry?.name, source: entry?.failed_requirement?.source, constraint: entry?.failed_requirement?.constraint,
		}))
		const expected = name === '3rdparty' ? conditions['3rdpartyFailures'] : []
		if (result.status !== (expected.length ? 1 : 0) || JSON.stringify(failures) !== JSON.stringify(expected)) {
			throw new Error(`Candidate ${name} platform gate mismatch: ${JSON.stringify(failures)}`)
		}
	}
	return conditions['3rdpartyFailures']
}

function assertNotificationsBuild(row, imageId, probeFn = probe, patch = 'current') {
	const conditions = rowConditions(row, patch)
	const locked = probeFn('docker', ['run', '--rm', '--network', 'none', imageId, 'php', '-r', NOTIFICATIONS_LOCK_COMPARE])
	if (locked.status !== 0 || locked.stderr.trim()) throw new Error('Candidate notifications lock probe failed or emitted diagnostics')
	let sets
	try { sets = JSON.parse(locked.stdout) } catch { throw new Error('Candidate notifications lock probe malformed') }
	if (sets?.matches !== true || !Number.isInteger(sets.locked) || sets.locked === 0) {
		throw new Error('Candidate notifications installed vendor diverges from the upstream lock')
	}
	const warnings = probeFn('docker', ['run', '--rm', '--network', 'none', imageId, 'bash', '-o', 'pipefail', '-c',
		"cd /var/www/html/apps/notifications && composer install --no-dev --no-interaction --prefer-dist --dry-run 2>&1 | { grep '^Warning:' || true; }"])
	if (warnings.status !== 0 || warnings.stderr.trim()) throw new Error('Candidate notifications build probe failed or emitted diagnostics')
	const lines = warnings.stdout.split(/\r?\n/).filter(Boolean)
	if (JSON.stringify(lines) !== JSON.stringify(conditions.notificationsWarnings)) {
		throw new Error(`Candidate notifications build warnings mismatch: ${JSON.stringify(lines)}`)
	}
	for (const line of lines) process.stderr.write(`${line}\n`)
	return { lockedPackages: sets.locked, warnings: lines }
}

function verifyImage(selection, imageName, run = execute, row = 'primary', probeFn = probe, patch = 'current') {
	buildArguments(selection, imageName)
	const image = JSON.parse(run('docker', ['image', 'inspect', imageName]))[0]
	if (`${image?.Os}/${image?.Architecture}` !== selection.platform
		|| !DIGEST.test(image?.Id)
		|| image?.Config?.Labels?.['org.chorestrike.test-runtime.inventory'] !== selectionHash(selection)) {
		throw new Error('Candidate image inventory/platform mismatch')
	}
	const code = `require '/var/www/html/version.php'; echo json_encode([${RUNTIME_FIELDS}]);`
	const actual = JSON.parse(run('docker', ['run', '--rm', '--network', 'none', '--platform', selection.platform, image.Id, 'php', '-r', code]))
	actual.inventoryHash = image.Config.Labels['org.chorestrike.test-runtime.inventory']
	assertInstalled(selection, actual)
	const autoload = "require '/var/www/html/lib/composer/autoload.php'; require '/var/www/html/3rdparty/autoload.php';"
		+ "require '/var/www/html/apps/notifications/composer/autoload.php'; require '/var/www/html/apps/viewer/composer/autoload.php';"
		+ "if (!class_exists('OCA\\\\Notifications\\\\AppInfo\\\\Application') || !class_exists('OCA\\\\Viewer\\\\AppInfo\\\\Application')) { exit(1); } echo 'notifications-ready';"
	if (run('docker', ['run', '--rm', '--network', 'none', image.Id, 'php', '-r', autoload]) !== 'notifications-ready') {
		throw new Error('Candidate notifications runtime autoload mismatch')
	}
	// Composer's version command reports these two informational lines on stderr.
	const composer = run('docker', ['run', '--rm', '--network', 'none', image.Id, 'composer', '--version', '--no-ansi'],
		`PHP version ${selection.php.version} (/usr/local/bin/php)\nRun the "diagnose" command to get more detailed diagnostics output.`)
	if (composer.match(/Composer version (\d+\.\d+\.\d+)/)?.[1] !== selection.composer.version) throw new Error('Installed runtime mismatch: composer')
	const platformFailures = assertPlatformGate(row, image.Id, probeFn, patch)
	const notifications = assertNotificationsBuild(row, image.Id, probeFn, patch)
	const upstreamLimitations = [
		...platformFailures.map(failure => `${selection.nextcloud.ref}-3rdparty-${failure.source}-${failure.constraint}-php-${selection.php.version}`),
		...notifications.warnings.map(() => `${selection.notifications.ref}-notifications-stale-root-lock`),
	]
	return { status: 'frozen-image-identity-match', qualification: selection.status, ...actual, notificationsAutoload: true,
		notificationsLockedPackages: notifications.lockedPackages, composer: selection.composer.version, imageId: image.Id, upstreamLimitations }
}

/**
 * R7 canonical check: the documented default stack (docker/compose.test.yml,
 * chorestrike-test/chorestrike-db on the PostgreSQL reference provider) must be
 * running the frozen primary selection — image label, frozen runtime
 * environment, owned PostgreSQL layout and installed app/provider/database
 * identity all asserted read-only before any seed/reset/job mutation.
 */
function verifyCanonical(selection, run = execute, preflight) {
	validateRuntimeShape(selection)
	// Lazy require: test-target.js already depends on this module.
	const assertTestTarget = preflight ?? require('./test-target').assertTestTarget
	const url = 'http://localhost:8080'
	assertTestTarget(url, { NEXTCLOUD_URL: url, NEXTCLOUD_CONTAINER: CANONICAL_CONTAINER })
	const container = JSON.parse(run('docker', ['inspect', CANONICAL_CONTAINER]))[0]
	if (container?.Config?.Labels?.['org.chorestrike.test-runtime.inventory'] !== selectionHash(selection)
		|| container?.Config?.Env?.includes(`TEST_RUNTIME_INTERNAL_VERSION=${selection.nextcloud.internalVersion}`) !== true
		|| container?.Config?.Env?.includes(`TEST_RUNTIME_PHP_VERSION=${selection.php.version}`) !== true
		|| container?.State?.Running !== true) {
		throw new Error('Canonical container frozen-runtime mismatch')
	}
	// Every worktree shares the compose project and container names; a stack
	// created from another checkout would bind-mount and test that code instead.
	// path.relative compares case-insensitively on Windows.
	const composeFile = container.Config.Labels['com.docker.compose.project.config_files']
	if (!composeFile || path.relative(composeFile, path.join(ROOT, 'docker', 'compose.test.yml'))) {
		throw new Error('Canonical container was created from another checkout; recreate it from this worktree')
	}
	if (!['config', 'data'].every(directory => container.Mounts?.some(mount => mount.Type === 'volume'
		&& mount.Destination === `/var/www/html/${directory}`))) {
		throw new Error('Canonical config/data persistence mismatch')
	}
	const database = selection.databases.pgsql
	const db = JSON.parse(run('docker', ['inspect', CANONICAL_DB_CONTAINER]))[0]
	if (db?.Config?.Image !== `${database.image}@${database.digest}`
		|| db?.Config?.Env?.includes(`PGDATA=/var/lib/postgresql/${database.version.split('.')[0]}/docker`) !== true
		|| db?.State?.Running !== true
		|| !db.Mounts?.some(mount => mount.Type === 'volume' && mount.Destination === '/var/lib/postgresql')
		|| db.Mounts?.some(mount => mount.Destination === '/var/lib/postgresql/data')) {
		throw new Error('Canonical PostgreSQL image/PGDATA/volume mismatch')
	}
	const code = "require '/var/www/html/version.php'; require '/var/www/html/lib/base.php';"
		+ "$cfg = \\OC::$server->get(\\OC\\SystemConfig::class);"
		+ "$dbtype = $cfg->getValue('dbtype'); $db = \\OC::$server->get(\\OCP\\IDBConnection::class); $params = $db->getInner()->getParams();"
		+ "$matches = ($dbtype === 'pgsql' && ($params['host'] ?? null) === '" + CANONICAL_DB_CONTAINER + "'"
		+ " && (string) ($params['port'] ?? '') === '5432' && ($params['dbname'] ?? null) === 'nextcloud');"
		+ "if (!$matches) { fwrite(STDERR, 'Canonical database target mismatch.'); exit(1); }"
		+ "$qb = $db->getQueryBuilder(); $result = $qb->select($qb->createFunction(\"current_setting('server_version')\"))->executeQuery();"
		+ "$version = $result->fetchOne(); $result->closeCursor();"
		+ `echo json_encode([${RUNTIME_FIELDS}, 'configuredVersion' => $cfg->getValue('version'), 'provider' => $dbtype,`
		+ "'databaseVersion' => $version, 'databaseTargetMatches' => $matches,"
		+ "'enabled' => \\OC::$server->get(\\OCP\\App\\IAppManager::class)->isEnabledForUser('chorestrike')]);"
	const actual = JSON.parse(run('docker', ['exec', '--user', 'www-data', CANONICAL_CONTAINER, 'php', '-r', code]))
	actual.inventoryHash = container.Config.Labels['org.chorestrike.test-runtime.inventory']
	assertInstalled(selection, actual)
	if (actual.configuredVersion !== selection.nextcloud.internalVersion || actual.enabled !== true || actual.provider !== 'pgsql'
		|| actual.databaseVersion.match(/^\d+\.\d+(?:\.\d+)?/)?.[0] !== database.version) {
		throw new Error('Canonical installed app/provider/database version mismatch')
	}
	return { status: 'canonical-runtime-match', qualification: selection.status, url, ...actual }
}

async function main(args) {
	let selector = 'primary'
	let patch = 'current'
	args = args.filter(arg => {
		if (arg.startsWith('--runtime=')) { selector = arg.slice('--runtime='.length); return false }
		if (arg.startsWith('--patch=')) { patch = arg.slice('--patch='.length); return false }
		return true
	})
	if (!['current', 'previous'].includes(patch)) throw new Error('Patch selector must be current or previous')
	if (args[0] === 'check' && (selector !== 'primary' || patch !== 'current')) {
		throw new Error('Discovery always checks the primary and all compatibility rows')
	}
	if (args.length === 1 && args[0] === 'validate') {
		if (patch !== 'current') throw new Error('Inventory validation covers the recorded current candidate')
		const inventory = readInventory(selector)
		process.stdout.write(`${JSON.stringify({ status: 'valid', qualification: inventory.status, inventoryHash: inventoryHash(inventory) })}\n`)
	} else if (args.length === 1 && args[0] === 'check') {
		const result = await checkStable(readInventory())
		process.stdout.write(`${JSON.stringify(result, null, 2)}\n`)
		process.exitCode = result.status === 'current' ? 0 : 2
	} else if (args.length === 1 && args[0] === 'selection') {
		const selection = selectRuntimeSource(readInventory(), selector, patch)
		process.stdout.write(`${JSON.stringify({ status: 'selection', row: selector, patch, image: runtimeImageName(selection, selector), inventoryHash: selectionHash(selection),
			nextcloud: selection.nextcloud.version, internalVersion: selection.nextcloud.internalVersion,
			revision: selection.nextcloud.revision, notifications: selection.notifications, php: selection.php.version,
			qualification: selection.status }, null, 2)}\n`)
	} else if (args.length === 1 && args[0] === 'verify-canonical') {
		if (selector !== 'primary' || patch !== 'current') throw new Error('Canonical verification covers the primary current selection')
		process.stdout.write(`${JSON.stringify(verifyCanonical(selectRuntimeSource(readInventory(), 'primary', 'current')), null, 2)}\n`)
	} else if (args.length === 2 && ['build', 'verify-image'].includes(args[0])) {
		const selection = selectRuntimeSource(readInventory(), selector, patch)
		if (args[0] === 'build') {
			const result = spawnSync('docker', buildArguments(selection, args[1]), { cwd: ROOT, stdio: 'inherit' })
			if (result.error || result.status !== 0) throw new Error('Candidate runtime build failed')
		} else {
			process.stdout.write(`${JSON.stringify(verifyImage(selection, args[1], execute, selector, probe, patch), null, 2)}\n`)
		}
	} else {
		throw new Error('Usage: node scripts/test-runtime.js validate|check|selection|verify-canonical|build|verify-image [cs082-runtime-<name>] [--runtime=primary|aio] [--patch=current|previous]')
	}
}

// The CLI entry point runs AFTER module.exports below: verify-canonical
// lazily requires ./test-target, which requires this module back — invoking
// main() before the exports are replaced would re-enter a circular require.
module.exports = { validateInventory, validateRuntimeShape, readInventory, selectRuntime, selectRuntimeSource, selectionHash, stableRelease, highestStableRelease, tagRevision, registryIdentity, metadataHeaders, fetchMetadata, aioComponents, aioComponentDrift, withinPin, checkStable, inventoryHash, runtimeImageName, buildArguments, assertInstalled, assertPlatformGate, assertNotificationsBuild, verifyImage, verifyCanonical, execute, probe, UPSTREAM_BUILD_CONDITIONS, RUNTIME_FIELDS, CANONICAL_CONTAINER, CANONICAL_DB_CONTAINER }

if (require.main === module) main(process.argv.slice(2)).catch((error) => {
	process.stderr.write(`Runtime check/execution failed: ${error?.message ?? 'unknown'}; inventory and environments were not updated.\n`)
	process.exitCode = 3
})
