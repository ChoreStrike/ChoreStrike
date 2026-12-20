const fs = require('node:fs')
const os = require('node:os')
const path = require('node:path')
const zlib = require('node:zlib')
const {
	validatePackageTarget, extractArchive, verifyExtractedHashes, assertReportFresh, REPORT_MTIME_TOLERANCE_MS,
	composeArguments, assertFreshProject, inspectOwnedResources, runQualification,
} = require('../../../scripts/run-package-smoke')
const { buildTar, sha256Hex } = require('../../../scripts/build-package')
const { OWNER_SMOKE_CASES, OWNER_SMOKE_LANGUAGES, OWNER_SMOKE_WIDTHS, validatePackageStatus, assertPackageCoherence, assertBackgroundJobs } = require('../../../scripts/package-target')

const imageId = 'sha256:' + 'a'.repeat(64)

function makeContainer(overrides = {}) {
	return JSON.parse(JSON.stringify({
		Config: {
			Labels: {
				'org.chorestrike.package-smoke': 'true',
				'com.docker.compose.project': 'cs082-pkg-demo',
				'com.docker.compose.service': 'nextcloud-pgsql',
			},
			Env: ['NEXTCLOUD_TEST_MODE=false', 'NEXTCLOUD_TEST_ENV=false'],
		},
		State: { Health: { Status: 'healthy' } },
		Image: imageId,
		NetworkSettings: { Ports: { '80/tcp': [{ HostIp: '127.0.0.1', HostPort: '49152' }] } },
		Mounts: [{ Destination: '/var/www/html/custom_apps/chorestrike', Source: path.resolve('/tmp/extracted'), RW: false }],
		...overrides,
	}))
}

const target = {
	project: 'cs082-pkg-demo',
	container: 'cs082-pkg-demo-nextcloud-pgsql-1',
	url: 'http://127.0.0.1:49152',
	image: imageId,
}

describe('run-package-smoke target validation', () => {
	it('accepts a compliant package target without launching a browser', () => {
		expect(validatePackageTarget(makeContainer(), target, '/tmp/extracted')).toEqual({
			url: 'http://127.0.0.1:49152', container: target.container, project: target.project,
		})
	})

	it.each([
		['missing package-smoke label', makeContainer({ Config: { Labels: {}, Env: ['NEXTCLOUD_TEST_MODE=false', 'NEXTCLOUD_TEST_ENV=false'] } }), /label/, null],
		['true test marker', makeContainer({ Config: { Labels: makeContainer().Config.Labels, Env: ['NEXTCLOUD_TEST_MODE=true', 'NEXTCLOUD_TEST_ENV=false'] } }), /false/, null],
		['non-loopback binding', makeContainer({ NetworkSettings: { Ports: { '80/tcp': [{ HostIp: '0.0.0.0', HostPort: '49152' }] } } }), /loopback/, null],
		['writable package mount', makeContainer({ Mounts: [{ Destination: '/var/www/html/custom_apps/chorestrike', Source: path.resolve('/tmp/extracted'), RW: true }] }), /read-only/, null],
		['image drift', makeContainer({ Image: 'sha256:' + 'b'.repeat(64) }), /image/, null],
		['HTTP port mismatch', makeContainer(), /port/, { ...target, url: 'http://127.0.0.1:49999' }],
		['foreign project', makeContainer({ Config: { Labels: { ...makeContainer().Config.Labels, 'com.docker.compose.project': 'cs082-pkg-other' }, Env: makeContainer().Config.Env } }), /ownership/, null],
		['wrong service', makeContainer({ Config: { Labels: { ...makeContainer().Config.Labels, 'com.docker.compose.service': 'foreign' }, Env: makeContainer().Config.Env } }), /service/, null],
		['conflicting marker', makeContainer({ Config: { Labels: makeContainer().Config.Labels, Env: [...makeContainer().Config.Env, 'NEXTCLOUD_TEST_MODE=true'] } }), /false/, null],
		['URL credentials', makeContainer(), /credential-free/, { ...target, url: 'http://user:password@127.0.0.1:49152' }],
	])('rejects %s', (label, container, pattern, customTarget) => {
		expect(() => validatePackageTarget(container, customTarget ?? target, '/tmp/extracted')).toThrow(pattern)
	})

	it('preserves case-sensitive Linux mount paths', () => {
		const container = makeContainer({ Mounts: [{ Destination: '/var/www/html/custom_apps/chorestrike', Source: '/tmp/Extracted', RW: false }] })
		expect(() => validatePackageTarget(container, target, '/tmp/extracted')).toThrow(/exact extracted/)
	})
})

describe('run-package-smoke extraction and drift checks', () => {
	it('extracts the archive only when every manifest hash matches', () => {
		const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'cs-pkg-extract-'))
		try {
			const data = Buffer.from('js')
			const archive = zlib.gzipSync(buildTar([
				{ name: 'js', type: 'dir', mode: 0o755, mtime: 1700000000, data: Buffer.alloc(0) },
				{ name: 'js/main.js', type: 'file', mode: 0o644, mtime: 1700000000, data },
			]))
			const extracted = path.join(dir, 'extracted')
			expect(extractArchive(archive, [{ path: 'js/main.js', sha256: sha256Hex(data) }], extracted)).toBe(true)
			expect(fs.readFileSync(path.join(extracted, 'js', 'main.js'), 'utf8')).toBe('js')
			expect(() => extractArchive(archive, [{ path: 'js/main.js', sha256: sha256Hex(data) }], extracted)).toThrow(/EEXIST/)
			expect(() => extractArchive(archive, [{ path: 'js/main.js', sha256: sha256Hex(Buffer.from('other')) }], path.join(dir, 'bad'))).toThrow(/drift/)
			expect(() => extractArchive(archive, [{ path: 'js/missing.js', sha256: sha256Hex(data) }], path.join(dir, 'missing'))).toThrow(/missing/)
		} finally {
			fs.rmSync(dir, { recursive: true, force: true })
		}
	})

	it('detects post-run extraction drift', () => {
		const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'cs-pkg-drift-'))
		try {
			fs.mkdirSync(path.join(dir, 'js'), { recursive: true })
			fs.writeFileSync(path.join(dir, 'js', 'main.js'), 'clean')
			const files = [{ path: 'js/main.js', sha256: sha256Hex(Buffer.from('clean')) }]
			expect(verifyExtractedHashes(dir, files)).toBe(true)
			fs.writeFileSync(path.join(dir, 'js', 'main.js'), 'tampered')
			expect(() => verifyExtractedHashes(dir, files)).toThrow(/drift/)
		} finally {
			fs.rmSync(dir, { recursive: true, force: true })
		}
	})

	it('rejects extra files, extra directories and directory links before accepting identity', () => {
		const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'cs-pkg-extra-'))
		try {
			fs.writeFileSync(path.join(dir, 'app.js'), 'app')
			const files = [{ path: 'app.js', sha256: sha256Hex(Buffer.from('app')) }]
			fs.writeFileSync(path.join(dir, 'extra.php'), 'extra')
			expect(() => verifyExtractedHashes(dir, files)).toThrow(/inventory drift/)
			fs.unlinkSync(path.join(dir, 'extra.php'))
			fs.mkdirSync(path.join(dir, 'empty'))
			expect(() => verifyExtractedHashes(dir, files)).toThrow(/inventory drift/)
			fs.rmdirSync(path.join(dir, 'empty'))
			fs.symlinkSync(dir, path.join(dir, 'link'), 'junction')
			expect(() => verifyExtractedHashes(dir, files)).toThrow(/link/)
		} finally { fs.rmSync(dir, { recursive: true, force: true }) }
	})
})

describe('package HTTP/OCC comparator', () => {
	const ready = { installed: true, version: '35.0.1.1', maintenance: false, needsDbUpgrade: false }
	it.each([{ version: '34.0.4.1' }, { maintenance: true }, { needsDbUpgrade: true }, { installed: false }])('rejects unready or mismatched HTTP status %j', override => {
		expect(() => validatePackageStatus(ready, { ...ready, ...override }, ready.version)).toThrow(/coherence/)
	})
	it('probes the real comparator without proxy or redirect following', () => {
		const calls = []
		assertPackageCoherence(target, ready.version, (command, args) => {
			calls.push({ command, args })
			return { status: 0, stdout: JSON.stringify(ready) }
		})
		expect(calls[1].command).toBe('curl')
		expect(calls[1].args).toContain('--noproxy')
		expect(calls[1].args).not.toContain('--location')
	})
})

describe('package background jobs (RF-092-08)', () => {
	const DIGEST = 'OCA\\ChoreStrike\\BackgroundJob\\DailyNotificationJob'
	const TIMELINE = 'OCA\\ChoreStrike\\BackgroundJob\\TimelineJob'
	const idle = { lastRuns: { [DIGEST]: 0, [TIMELINE]: 0 }, roomDays: 0 }
	const ran = { lastRuns: { [DIGEST]: 1700000000, [TIMELINE]: 1700000000 }, roomDays: 1 }
	let dir

	beforeEach(() => {
		dir = fs.mkdtempSync(path.join(os.tmpdir(), 'cs-pkg-jobs-'))
		fs.mkdirSync(path.join(dir, 'lib', 'BackgroundJob'), { recursive: true })
		for (const name of ['DailyNotificationJob', 'TimelineJob']) fs.writeFileSync(path.join(dir, 'lib', 'BackgroundJob', `${name}.php`), '<?php')
	})

	afterEach(() => {
		fs.rmSync(dir, { recursive: true, force: true })
	})

	const check = (states, cron = { status: 0, stdout: '' }) => {
		const calls = []
		const queue = [...states]
		const run = () => assertBackgroundJobs(target, dir, (command, args) => {
			calls.push([command, ...args].join(' '))
			return args.includes('/var/www/html/cron.php') ? cron : { status: 0, stdout: JSON.stringify(queue.shift()) }
		})
		return { run, calls }
	}

	it('passes when every job class of the package is registered, started and effective', () => {
		const { run, calls } = check([idle, ran])
		expect(run()).toEqual({ jobs: [DIGEST, TIMELINE], roomDays: 1 })
		expect(calls).toHaveLength(3)
		expect(calls[1]).toBe(`docker exec --user www-data ${target.container} php -f /var/www/html/cron.php`)
	})

	it('fails before the cron run when Nextcloud does not know a job', () => {
		const { run, calls } = check([{ ...idle, lastRuns: { [DIGEST]: 0, [TIMELINE]: null } }])
		expect(run).toThrow(/not registered with Nextcloud: OCA\\ChoreStrike\\BackgroundJob\\TimelineJob$/)
		expect(calls).toHaveLength(1)
	})

	it.each([
		['did not start a job', [idle, { ...ran, lastRuns: { [DIGEST]: 0, [TIMELINE]: 1700000000 } }], undefined, /did not start: .*DailyNotificationJob$/],
		['recorded no cleanliness', [idle, { ...ran, roomDays: 0 }], undefined, /no cleanliness/],
		['failed', [idle, ran], { status: 1, stdout: '' }, /probe failed/],
	])('fails when the cron run %s', (label, states, cron, pattern) => {
		expect(check(states, cron).run).toThrow(pattern)
	})

	it('fails on a package without a job class', () => {
		fs.rmSync(path.join(dir, 'lib', 'BackgroundJob'), { recursive: true })
		fs.mkdirSync(path.join(dir, 'lib', 'BackgroundJob'))
		expect(check([idle, ran]).run).toThrow(/no background job class/)
	})
})

// Deterministic logical clock (TECH-TEST-004): reports get explicit mtimes from
// this clock and the orchestrator samples `now()` from it, so no assertion
// depends on real filesystem timestamps or wall-clock timing.
const LOGICAL_EPOCH_MS = 1700000000000
let logicalNowMs = LOGICAL_EPOCH_MS

function stampReport(file, mtimeMs = logicalNowMs) {
	fs.utimesSync(file, mtimeMs / 1000, mtimeMs / 1000)
}

describe('run-package-smoke evidence freshness', () => {
	const identity = { project: 'cs082-pkg-demo', action: 'setup', cases: 1 }
	let dir
	let report

	beforeEach(() => {
		dir = fs.mkdtempSync(path.join(os.tmpdir(), 'cs-pkg-report-'))
		report = path.join(dir, 'setup.json')
		fs.writeFileSync(report, JSON.stringify({ project: 'cs082-pkg-demo', action: 'setup', results: [{}] }))
		stampReport(report, LOGICAL_EPOCH_MS)
	})

	afterEach(() => {
		fs.rmSync(dir, { recursive: true, force: true })
	})

	it('binds reports to the run, action and case count', () => {
		expect(assertReportFresh(report, identity, LOGICAL_EPOCH_MS)).toBeTruthy()
		expect(() => assertReportFresh(report, { ...identity, project: 'cs082-pkg-other' }, LOGICAL_EPOCH_MS)).toThrow(/different run/)
		expect(() => assertReportFresh(report, { project: 'cs082-pkg-demo', action: 'verify', cases: 6 }, LOGICAL_EPOCH_MS)).toThrow(/different run/)
		expect(() => assertReportFresh(report, { ...identity, cases: 6 }, LOGICAL_EPOCH_MS)).toThrow(/exactly 6/)
		expect(() => assertReportFresh(path.join(dir, 'none.json'), identity, 0)).toThrow(/Missing/)
	})

	// A report written after the run started (newer), in the same instant
	// (equal) or marginally before it within the filesystem-granularity
	// tolerance (CS-PLAN-085: Linux mtime can lag Date.now()) is fresh.
	it.each([
		['newer', 1000],
		['equal', 0],
		['older within the tolerance', -REPORT_MTIME_TOLERANCE_MS],
	])('accepts a %s report', (label, offsetMs) => {
		expect(assertReportFresh(report, identity, LOGICAL_EPOCH_MS - offsetMs)).toBeTruthy()
	})

	it('rejects a report older than the tolerance (a previous run)', () => {
		expect(() => assertReportFresh(report, identity, LOGICAL_EPOCH_MS + REPORT_MTIME_TOLERANCE_MS + 1)).toThrow(/Stale/)
		expect(() => assertReportFresh(report, identity, LOGICAL_EPOCH_MS + 60000)).toThrow(/Stale/)
	})
})

describe('owner-smoke case matrix (TECH-PKG-001)', () => {
	it('derives the verify count from the language × width matrix', () => {
		expect(OWNER_SMOKE_LANGUAGES).toEqual(['de-DE', 'de', 'en'])
		expect(OWNER_SMOKE_WIDTHS).toEqual([390, 1440])
		expect(OWNER_SMOKE_CASES).toEqual({ setup: 1, verify: 6 })
	})

	it('is consumed by the smoke and both validators instead of literal counts', () => {
		const read = file => fs.readFileSync(path.join(__dirname, '../../..', file), 'utf8')
		expect(read('tests/package/owner-smoke.cjs')).toMatch(/for \(const language of OWNER_SMOKE_LANGUAGES\) for \(const width of OWNER_SMOKE_WIDTHS\)/)
		expect(read('scripts/run-package-smoke.js')).toMatch(/cases: OWNER_SMOKE_CASES\.verify/)
		expect(read('scripts/export-package.js')).toMatch(/OWNER_SMOKE_CASES\[action\]/)
	})
})

describe('run-package-smoke orchestration negatives', () => {
	const archive = zlib.gzipSync(buildTar([
		{ name: 'app.js', type: 'file', mode: 0o644, mtime: 1700000000, data: Buffer.from('app') },
	]))
	const archiveHash = sha256Hex(archive)

	const baseIo = (overrides = {}, extractDir = path.resolve('/tmp/extracted')) => ({
		run: (command, args) => {
			if (command === 'git') {
				const sub = args[0]
				if (sub === 'rev-parse') return { stdout: 'd'.repeat(40), status: 0 }
				if (sub === 'symbolic-ref') return { stdout: 'refs/heads/master', status: 0 }
				if (sub === 'status') return { stdout: '', status: 0 }
				if (sub === 'show') return { stdout: '1700000000', status: 0 }
			}
			if (command === 'docker' && args[0] === 'inspect') {
				const project = String(args[1]).replace(/-nextcloud-pgsql-1$/, '')
				return {
					stdout: JSON.stringify([makeContainer({
						Config: { Labels: { ...makeContainer().Config.Labels, 'com.docker.compose.project': project }, Env: makeContainer().Config.Env },
						Mounts: [{ Destination: '/var/www/html/custom_apps/chorestrike', Source: extractDir, RW: false }],
					})]),
					status: 0,
				}
			}
			return { stdout: '{"installed":true,"version":"35.0.1.1"}', status: 0 }
		},
		imageName: () => 'cs082-runtime-test',
		verifyImage: () => ({ imageId }),
		assertFreshProject: () => {},
		inspectOwnedResources: () => [],
		compose: () => {},
		assertAliasAbsence: () => {},
		assertOccCoherence: () => {},
		assertBackgroundJobs: () => ({ jobs: ['TimelineJob'], roomDays: 1 }),
		writeFile: (file, content) => {
			fs.mkdirSync(path.dirname(file), { recursive: true })
			fs.writeFileSync(file, content)
		},
		now: () => {
			logicalNowMs += 1000
			return logicalNowMs
		},
		buildPackageFn: ({ outDir }) => {
			fs.mkdirSync(outDir, { recursive: true })
			fs.writeFileSync(path.join(outDir, 'chorestrike.tar.gz'), archive)
			fs.writeFileSync(path.join(outDir, 'package-manifest.json'), JSON.stringify({
				archive: { name: 'chorestrike.tar.gz', sha256: archiveHash, bytes: archive.length },
				files: [{ path: 'app.js', sha256: sha256Hex(Buffer.from('app')), size: 3 }],
			}))
			return { archive, manifests: { candidate: { commit: 'd'.repeat(40), sourceDateEpoch: 1700000000 }, archive: { sha256: archiveHash }, files: [{ path: 'app.js', sha256: sha256Hex(Buffer.from('app')) }] } }
		},
		ownerSmoke: (targetFile, extractDir, reportFile, action) => {
			const parsed = JSON.parse(fs.readFileSync(targetFile, 'utf8'))
			fs.writeFileSync(reportFile, JSON.stringify({ project: parsed.project, action, results: Array.from({ length: OWNER_SMOKE_CASES[action] }) }))
			stampReport(reportFile)
		},
		...overrides,
	})

	beforeEach(() => {
		logicalNowMs = LOGICAL_EPOCH_MS
	})

	const orchestrate = overrides => {
		const outDir = fs.mkdtempSync(path.join(os.tmpdir(), 'cs-pkg-orchestrate-'))
		try {
			runQualification({ runId: 'specrun', outDir, io: baseIo(overrides, path.join(outDir, 'extracted')) })
			return null
		} catch (error) {
			return error.message
		} finally {
			fs.rmSync(outDir, { recursive: true, force: true })
		}
	}

	it('passes the fully injected happy path and binds evidence identities', () => {
		const outDir = fs.mkdtempSync(path.join(os.tmpdir(), 'cs-pkg-happy-'))
		try {
			const record = runQualification({ runId: 'specrun', outDir, io: baseIo({}, path.join(outDir, 'extracted')) })
			expect(record.status).toBe('package-qualified')
			expect(record.candidate.commit).toBe('d'.repeat(40))
			expect(record.archive.sha256).toBe(archiveHash)
			expect(record.rows.map(row => row.row)).toEqual(['primary', 'aio'])
			for (const row of record.rows) {
				expect(row.setup).toBeTruthy()
				expect(row.verify.results).toHaveLength(OWNER_SMOKE_CASES.verify)
				expect(row.imageId).toBe(imageId)
				expect(row.backgroundJobs).toEqual({ jobs: ['TimelineJob'], roomDays: 1 })
			}
			const written = JSON.parse(fs.readFileSync(path.join(outDir, 'qualification.json'), 'utf8'))
			expect(written.status).toBe('package-qualified')
		} finally {
			fs.rmSync(outDir, { recursive: true, force: true })
		}
	})

	it('fails before mutation on a resource collision', () => {
		const message = orchestrate({
			assertFreshProject: settings => { throw new Error(`Package smoke project '${settings.project}' already has resources (foreign); refusing to mutate foreign fixtures`) },
		})
		expect(message).toMatch(/already has resources/)
	})

	it('fails on an existing /apps alias (alias-refusal)', () => {
		const message = orchestrate({ assertAliasAbsence: () => { throw new Error('Package smoke environment carries an /apps/chorestrike alias') } })
		expect(message).toMatch(/alias/)
	})

	it('fails on HTTP/OCC runtime coherence mismatch', () => {
		const message = orchestrate({ assertOccCoherence: () => { throw new Error('Package smoke HTTP/OCC runtime coherence mismatch') } })
		expect(message).toMatch(/coherence/)
	})

	it('fails when the background jobs of the package do not run', () => {
		const message = orchestrate({ assertBackgroundJobs: () => { throw new Error('Package background jobs are not registered with Nextcloud: TimelineJob') } })
		expect(message).toMatch(/not registered/)
	})

	it('fails on archive-vs-extraction drift', () => {
		const message = orchestrate({
			buildPackageFn: ({ outDir }) => {
				fs.mkdirSync(outDir, { recursive: true })
				fs.writeFileSync(path.join(outDir, 'chorestrike.tar.gz'), archive)
				return { archive, manifests: { candidate: { commit: 'd'.repeat(40), sourceDateEpoch: 1700000000 }, archive: { sha256: archiveHash }, files: [{ path: 'app.js', sha256: sha256Hex(Buffer.from('DIFFERENT')) }] } }
			},
		})
		expect(message).toMatch(/drift|mismatch/)
	})

	it('fails on a failed or interrupted setup', () => {
		const failed = orchestrate({ ownerSmoke: () => { throw new Error("owner-smoke 'setup' failed or was interrupted (exit 1); the fixture is retained for diagnosis") } })
		expect(failed).toMatch(/setup.*failed|interrupted/)
	})

	it('fails on a failed verify and never emits a success report', () => {
		const outDir = fs.mkdtempSync(path.join(os.tmpdir(), 'cs-pkg-verifyfail-'))
		try {
			let calls = 0
			expect(() => runQualification({
				runId: 'specrun', outDir,
				io: baseIo({
					ownerSmoke: (targetFile, extractDir, reportFile, action) => {
						calls++
						if (action === 'verify') throw new Error("owner-smoke 'verify' failed or was interrupted (SIGTERM); the fixture is retained for diagnosis")
						baseIo({}, extractDir).ownerSmoke(targetFile, extractDir, reportFile, action)
					},
				}, path.join(outDir, 'extracted')),
			})).toThrow(/verify.*interrupted/)
			expect(calls).toBe(2)
			// No success record may exist after a failed verify.
			expect(fs.existsSync(path.join(outDir, 'qualification.json'))).toBe(false)
			expect(fs.existsSync(path.join(outDir, 'failure-aio.json')) || fs.existsSync(path.join(outDir, 'failure-primary.json'))).toBe(true)
		} finally {
			fs.rmSync(outDir, { recursive: true, force: true })
		}
	})

	it('fails on a missing owner-smoke report', () => {
		const message = orchestrate({ ownerSmoke: () => {} })
		expect(message).toMatch(/Missing|report/)
	})

	it('fails on a report that predates the run beyond the tolerance', () => {
		const message = orchestrate({
			ownerSmoke: (targetFile, extractDir, reportFile, action) => {
				baseIo({}, extractDir).ownerSmoke(targetFile, extractDir, reportFile, action)
				stampReport(reportFile, logicalNowMs - REPORT_MTIME_TOLERANCE_MS - 1)
			},
		})
		expect(message).toMatch(/Stale owner-smoke report \(predates this run\)/)
	})

	it('fails on post-run extraction drift', () => {
		const message = orchestrate({
			ownerSmoke: (targetFile, extractDir, reportFile, action) => {
				if (action === 'verify') fs.writeFileSync(path.join(extractDir, 'app.js'), 'tampered')
				baseIo({}, extractDir).ownerSmoke(targetFile, extractDir, reportFile, action)
			},
		})
		expect(message).toMatch(/Extracted archive drifted from the package manifest: app\.js/)
	})

	it('scopes all cleanup arguments to the owned project', () => {
		const args = composeArguments({ project: 'cs082-pkg-demo' }, ['down', '--volumes'])
		expect(args).toEqual(['compose', '--project-name', 'cs082-pkg-demo', '--file', path.join('docker', 'compose.package-smoke.yml'), 'down', '--volumes'])
	})

	it('refuses an occupied project in the real probe', () => {
		const probe = () => ({ stdout: 'cs082-pkg-demo-nextcloud-pgsql-1\n', status: 0 })
		expect(() => assertFreshProject({ project: 'cs082-pkg-demo' }, probe)).toThrow(/already has resources/)
	})

	it.each(['volume', 'network'])('refuses orphaned %s resources before provisioning', kind => {
		const probe = (command, args) => ({ stdout: args[0] === kind ? 'retained-resource' : '', status: 0 })
		expect(() => assertFreshProject({ project: 'cs082-pkg-demo' }, probe)).toThrow(/already has resources/)
	})

	it('refuses foreign resource labels before cleanup', () => {
		expect(() => inspectOwnedResources({ project: 'cs082-pkg-demo', token: 'owned' }, () => ({ status: 0, stdout: '[{"Config":{"Labels":{}}}]' }))).toThrow(/ownership/)
	})

	it('rejects a package candidate different from qualification capture', () => {
		const message = orchestrate({ buildPackageFn: () => ({ manifests: { candidate: { commit: 'a'.repeat(40) } } }) })
		expect(message).toMatch(/candidate identity mismatch/)
	})

	it('never tears down resources whose identity changed during the browser run', () => {
		let checks = 0
		const compose = jest.fn()
		const message = orchestrate({ compose, inspectOwnedResources: () => [{ id: String(++checks) }] })
		expect(message).toMatch(/identity drift before cleanup/)
		expect(compose.mock.calls.some(call => call[2][0] === 'down')).toBe(false)
	})
})
