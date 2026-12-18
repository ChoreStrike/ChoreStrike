/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 *
 * Release E2E regression — Transparency & Insights UI (CS-PLAN-040).
 *
 * Covers the FEAT-UX-016/017/022 acceptance rows end to end:
 * - /insights renders house stats cards, the capacity-normalized fairness
 *   table, and an activity feed listing a real completion.
 * - Today and the calendar show an overloaded day when the suggested
 *   energy exceeds the day's energy (the successor of the weekly plan's
 *   overcapacity warning, CS-PLAN-091 WP-C).
 * - /insights shows how regularly tasks get done (FEAT-UX-058, CS-PLAN-092
 *   WP-D): a completed task appears with its counts, for both periods.
 * - /insights shows the cleanliness of the last weeks (ADR-025, CS-PLAN-092
 *   WP-S): the kept days and today's live value, as a line and as a table.
 *
 * The completion and the overload tasks are created via the API (the
 * deterministic data path); the assertions are UI-driven because these are
 * user-facing render checks.
 *
 * Seed-mutating: registered in `SEED_DEPENDENT_SPECS` (chromium-serial-db).
 * Requires: Docker test environment with the `family` database profile.
 */

import type { Page } from '@playwright/test'

import { createUserContext } from './fixtures/auth-contexts.ts'
import { completeRoomTaskViaApi, newCommandId, postCompletionWithReceipt, resolveCycleReceipt } from './fixtures/completion-api.ts'
import { expect, test } from './fixtures/database-fixtures.ts'
import { houseDateOffset } from './fixtures/house-clock.js'
import { listRoomValues } from './fixtures/rooms.ts'

/**
 * Corrections sit behind a tap on the activity line (CS-PLAN-090 WP-E):
 * open the line of one completion unless it is open already.
 */
async function openActivityLine(page: Page, completionId: number): Promise<void> {
	const line = page.getByTestId(`activity-row-${completionId}`)
	await expect(line).toBeVisible({ timeout: 15000 })
	if ((await line.getAttribute('aria-expanded')) !== 'true') {
		await line.click()
	}
	await expect(line).toHaveAttribute('aria-expanded', 'true')
}

interface RoomTaskJson {
	id: number
	isActive: boolean
	cycle: { cycleKey?: string } | null
}

/**
 * Fetch an active room task with a current cycle via floors/with-rooms → index.
 * `closesACycle` leaves out bonus and sleeping tasks: their block has no cycle key
 * and their completion closes no cycle.
 */
async function pickActiveRoomTask(page: Page, closesACycle = false): Promise<RoomTaskJson | null> {
	const floorsResponse = await page.request.get('/apps/chorestrike/api/v1/floors/with-rooms', {
		headers: { Accept: 'application/json' },
	})
	if (floorsResponse.status() !== 200) {
		return null
	}
	const floors = ((await floorsResponse.json()).data ?? []) as Array<{ rooms?: Array<{ id: number }> }>
	const roomIds = floors.flatMap((f) => f.rooms ?? []).map((r) => r.id)

	for (const roomId of roomIds) {
		const response = await page.request.get(
			`/apps/chorestrike/api/v1/room-tasks?roomId=${roomId}`,
			{ headers: { Accept: 'application/json' } },
		)
		if (response.status() !== 200) {
			continue
		}
		const tasks = ((await response.json()).data || []) as RoomTaskJson[]
		const found = tasks.find((rt) => rt.isActive && rt.cycle && (!closesACycle || Boolean(rt.cycle.cycleKey)))
		if (found) {
			return found
		}
	}
	return null
}
const offsetDate = (days: number) => houseDateOffset(days, 'UTC')

test.describe('Release: Insights Flow', () => {
	test.use({ databaseProfile: 'family' })

	test('insights renders stats cards, fairness table, and activity feed', async ({ browser, page, seededData }) => {
		expect(seededData).not.toBeNull()

		// Complete one seeded task as mom so the feed has real data.
		const mom = await createUserContext(browser, 'mom')
		try {
			const roomTask = await pickActiveRoomTask(mom.page)
			expect(roomTask).not.toBeNull()
			const complete = await completeRoomTaskViaApi(mom.page, roomTask!.id)
			expect(complete.status()).toBe(200)
		} finally {
			await mom.context.close()
		}

		await page.goto('/apps/chorestrike/#/insights')
		await expect(page.getByTestId('insights-view')).toBeVisible({ timeout: 20000 })

		// CS-PLAN-051: under load a fetch can transiently fail; the retryable
		// error state is the recovery path — retry bounded times before
		// asserting the healthy render.
		const errorRetry = page.getByTestId('error-retry')
		for (let attempt = 0; attempt < 3; attempt++) {
			if (await errorRetry.isVisible().catch(() => false)) {
				await errorRetry.click()
			} else {
				break
			}
		}

		await expect(page.getByTestId('house-stats-cards')).toBeVisible({ timeout: 20000 })
		await expect(page.getByTestId('member-fairness-table')).toBeVisible()
		await expect(page.getByTestId('fairness-row').first()).toBeVisible()

		// CS-PLAN-051: a successful load must not surface the shared
		// retryable error state anywhere on the view.
		await expect(page.getByTestId('error-state')).toHaveCount(0)

		// WP3 cutover: contribution is the fairness currency — the retired
		// aggregate coins column stays gone.
		await expect(page.locator('[data-testid^="contribution-"]').first()).toBeVisible()
		await expect(page.getByTestId('header-coins')).toHaveCount(0)

		// CS-PLAN-090 WP-E: four key figures, the ranking as a section, and
		// one line per completion under its day, with the coins it paid.
		await expect(page.getByTestId('house-stats-cards').locator('.stats-card')).toHaveCount(4)
		await expect(page.getByTestId('insights-ranking').getByTestId('ranking-panel')).toBeVisible()
		const feedItem = page.getByTestId('activity-item').first()
		await expect(feedItem).toBeVisible({ timeout: 15000 })
		await expect(page.getByTestId('activity-day').first()).toHaveText('Today')
		await expect(feedItem.locator('[data-testid^="activity-coins-"]')).toHaveText(/^\s*\+\d/)
		// The room and the effort wait behind a tap on the line.
		await expect(feedItem.locator('[data-testid^="activity-details-"]')).toHaveCount(0)
		await feedItem.locator('[data-testid^="activity-row-"]').click()
		await expect(feedItem.locator('[data-testid^="activity-energy-"]')).toBeVisible()
	})

	// FEAT-UX-058 (CS-PLAN-092 WP-D): the closed cycles of the last weeks per
	// task and category. The completion closes a cycle today, so the task is
	// in both periods whatever the seed held before.
	test('insights shows how regularly a completed task was done', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()

		const { context, page } = await createUserContext(browser, 'mom')
		try {
			const roomTask = await pickActiveRoomTask(page, true)
			expect(roomTask).not.toBeNull()
			expect((await completeRoomTaskViaApi(page, roomTask!.id)).status()).toBe(200)

			const read = await page.request.get('/apps/chorestrike/api/v1/house/regularity?weeks=4', { headers: { Accept: 'application/json' } })
			expect(read.status()).toBe(200)
			const counted = ((await read.json()).data.tasks as Array<{ roomTaskId: number, closed: number, byDueDay: number, inBuffer: number, late: number, missed: number }>)
				.find((task) => task.roomTaskId === roomTask!.id)
			expect(counted, 'the completed task has a closed cycle in the last four weeks').toBeTruthy()
			expect(counted!.byDueDay + counted!.inBuffer + counted!.late + counted!.missed).toBe(counted!.closed)
			const refused = await page.request.get('/apps/chorestrike/api/v1/house/regularity?weeks=5', { headers: { Accept: 'application/json' } })
			expect(refused.status()).toBe(400)

			await page.goto('/apps/chorestrike/#/insights')
			const section = page.getByTestId('insights-regularity')
			await expect(section.getByTestId('task-regularity')).toBeVisible({ timeout: 20000 })
			await expect(section.getByTestId('regularity-weeks-4')).toHaveAttribute('aria-pressed', 'true')
			await expect(section.getByTestId('regularity-legend').locator('li')).toHaveText(['By the due day', 'In the buffer', 'Late', 'Missed'])
			await expect(section.getByTestId('regularity-hint')).toContainText('Open tasks are not counted.')
			await expect(section.getByTestId('regularity-categories').locator('li').first()).toBeVisible()

			const more = section.getByTestId('regularity-more')
			if (await more.isVisible()) {
				await more.click()
			}
			const row = section.getByTestId(`regularity-task-${roomTask!.id}`)
			await expect(row).toBeVisible()
			await expect(row.getByTestId('regularity-share')).toHaveText(`${Math.round((counted!.byDueDay / counted!.closed) * 100)}%`)
			// Only what occurred is named, in the order of the bar.
			const figures = [[counted!.byDueDay, 'by the due day'], [counted!.inBuffer, 'in the buffer'], [counted!.late, 'late'], [counted!.missed, 'missed']]
				.filter(([count]) => Number(count) > 0).map(([count, words]) => `${count} ${words}`).join(' · ')
			await expect(row.getByTestId('regularity-figures')).toHaveText(figures)

			const twelve = page.waitForResponse((response) => new URL(response.url()).pathname.endsWith('/api/v1/house/regularity')
				&& new URL(response.url()).searchParams.get('weeks') === '12')
			await section.getByTestId('regularity-weeks-12').click()
			expect((await twelve).status()).toBe(200)
			await expect(section.getByTestId('regularity-weeks-12')).toHaveAttribute('aria-pressed', 'true')
			await expect(section.getByTestId(`regularity-task-${roomTask!.id}`)).toBeVisible()
			await expect(section.getByTestId('regularity-error')).toHaveCount(0)
		} finally {
			await context.close()
		}
	})

	// ADR-025 (CS-PLAN-092 WP-S): the seed keeps five weeks of days, one of
	// them without a pass; today is read live and agrees with the room
	// payloads of the rest of the app.
	test('insights shows the cleanliness of the last weeks', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()

		const { context, page } = await createUserContext(browser, 'mom')
		try {
			const read = await page.request.get('/apps/chorestrike/api/v1/house/cleanliness-history?weeks=4', { headers: { Accept: 'application/json' } })
			expect(read.status()).toBe(200)
			const history = (await read.json()).data as {
				from: string
				to: string
				firstDay: string | null
				days: string[]
				house: Array<number | null>
				rooms: Array<{ id: number, floorId: number, values: Array<number | null> }>
			}
			expect(history.days).toHaveLength(28)
			expect([history.days[0], history.days[27]]).toEqual([history.from, history.to])
			// The seed keeps five weeks: the history began before the four of the period.
			expect(history.firstDay !== null && history.firstDay < history.from, 'the first stored day lies before the period').toBe(true)
			expect(history.house[27], 'the house has a value today').not.toBeNull()
			expect(history.house[27 - 9], 'the day the seed left out is a gap').toBeNull()
			const refused = await page.request.get('/apps/chorestrike/api/v1/house/cleanliness-history?weeks=5', { headers: { Accept: 'application/json' } })
			expect(refused.status()).toBe(400)

			// Today's value of every room is the one the room payloads carry.
			const live = await listRoomValues(page)
			expect(Object.fromEntries(history.rooms.map((room) => [room.id, room.values[27]]))).toEqual(Object.fromEntries(live.map((room) => [room.id, room.cleanliness])))
			const room = live.find((candidate) => candidate.cleanliness !== null)!

			await page.goto('/apps/chorestrike/#/insights')
			const section = page.getByTestId('insights-cleanliness-history')
			const chart = section.getByTestId('cleanliness-chart')
			await expect(chart).toBeVisible({ timeout: 20000 })
			await expect(section.getByTestId('cleanliness-weeks-4')).toHaveAttribute('aria-pressed', 'true')
			await expect(chart).toHaveAttribute('aria-label', 'Whole household: cleanliness of the last 4 weeks')
			await expect(section.getByTestId('cleanliness-end-label')).toHaveText(`${history.house[27]}%`)
			await expect(section.getByTestId('cleanliness-readout')).toHaveText(new RegExp(`^\\s*${history.house[27]}%\\s*Today\\s*$`))
			// The whole period is kept: nothing to say about its start.
			await expect(section.getByTestId('cleanliness-history-start')).toHaveCount(0)
			// The gap splits the line in two.
			await expect(chart.locator('path.line')).toHaveCount(2)

			// The keyboard reads the days: yesterday, then the day without a value.
			await chart.focus()
			await chart.press('ArrowLeft')
			await expect(chart).toHaveAttribute('aria-valuenow', '26')
			await expect(chart).toHaveAttribute('aria-valuetext', new RegExp(`: ${history.house[26]}%$`))
			// A vertical hairline has no area: it is there, which is all a count can say.
			await expect(section.getByTestId('cleanliness-crosshair')).toHaveCount(1)
			for (let step = 0; step < 8; step++) {
				await chart.press('ArrowLeft')
			}
			await expect(chart).toHaveAttribute('aria-valuetext', /: No value$/)
			await chart.press('Escape')
			await expect(chart).toHaveAttribute('aria-valuenow', '27')
			await expect(section.getByTestId('cleanliness-crosshair')).toHaveCount(0)

			await section.getByTestId('cleanliness-subject').selectOption(`room:${room.id}`)
			await expect(chart).toHaveAttribute('aria-label', `${room.name}: cleanliness of the last 4 weeks`)
			await expect(section.getByTestId('cleanliness-end-label')).toHaveText(`${room.cleanliness}%`)
			const table = section.getByTestId('cleanliness-table')
			await table.locator('summary').click()
			await expect(table.locator('caption')).toHaveText(room.name)
			await expect(table.locator('tbody tr')).toHaveCount(27)
			await expect(table.locator('tbody tr').first()).toHaveText(new RegExp(`^\\s*Today\\s*${room.cleanliness}%\\s*$`))

			const twelve = page.waitForResponse((response) => new URL(response.url()).pathname.endsWith('/api/v1/house/cleanliness-history')
				&& new URL(response.url()).searchParams.get('weeks') === '12')
			await section.getByTestId('cleanliness-weeks-12').click()
			expect((await twelve).status()).toBe(200)
			await expect(section.getByTestId('cleanliness-weeks-12')).toHaveAttribute('aria-pressed', 'true')
			// The seed holds five weeks: the longer period says where the values begin.
			await expect(section.getByTestId('cleanliness-history-start')).toContainText('No value was kept before')
			await expect(chart).toHaveAttribute('aria-valuemax', '83')
			await expect(chart).toHaveAttribute('aria-label', `${room.name}: cleanliness of the last 12 weeks`)
			await expect(section.getByTestId('cleanliness-history-error')).toHaveCount(0)
		} finally {
			await context.close()
		}
	})

	// Successor of the weekly plan's overcapacity warning (CS-PLAN-091 WP-C,
	// ADR-022 decision 4): capacity shows overload and never refuses. The
	// day and the energy are CONTROLLED, never the weekday-dependent family
	// profile (BUG-E2E-005): mom's day holds 4 energy on every weekday, and
	// two probes of energy 5 can only be done today.
	test('an overloaded day shows on Today and in the calendar instead of refusing work', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()
		const { context, page } = await createUserContext(browser, 'mom')
		try {
			const api = page.request
			const days = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday']
			const preferences = await api.put('/apps/chorestrike/api/v1/scheduling/preferences', {
				data: {
					weekdayAvailability: Object.fromEntries(days.map((day) => [day, true])),
					energyBudget: Object.fromEntries(days.map((day) => [day, 4])),
				},
				headers: { Accept: 'application/json' },
			})
			expect(preferences.status(), await preferences.text()).toBe(200)

			const floorsResponse = await api.get('/apps/chorestrike/api/v1/floors/with-rooms', {
				headers: { Accept: 'application/json' },
			})
			expect(floorsResponse.status()).toBe(200)
			const floors = ((await floorsResponse.json()).data ?? []) as Array<{ rooms?: Array<{ id: number }> }>
			const roomId = floors.flatMap((f) => f.rooms ?? []).map((r) => r.id)[0]
			expect(roomId).toBeDefined()

			const today = offsetDate(0)
			const probes = ['Overload Probe A', 'Overload Probe B']
			for (const name of probes) {
				// Above the day's energy from the first probe on: the creation is accepted.
				const created = await api.post('/apps/chorestrike/api/v1/room-tasks', {
					data: {
						roomId,
						firstDate: today,
						assigneeUserIds: ['mom'],
						task: { name, description: '', energyCost: 5, priority: 2, frequencyType: 'daily', frequencyValue: 1 },
					},
					headers: { Accept: 'application/json' },
				})
				const createdBody = await created.json()
				expect(created.status(), JSON.stringify(createdBody)).toBe(200)
			}

			// Today: the probes are suggested although they do not fit, and
			// the neutral clarification names the amounts.
			await page.goto('/apps/chorestrike/#/today')
			await expect(page.getByTestId('today-view')).toBeVisible({ timeout: 20000 })
			for (const name of probes) {
				await expect(page.getByTestId('today-task-item').filter({ hasText: name })).toBeVisible({ timeout: 15000 })
			}
			await expect(page.getByTestId('today-overload')).toBeVisible({ timeout: 15000 })
			await expect(page.getByTestId('today-energy')).toHaveClass(/over/)

			// The calendar: today's energy is exceeded, and the probes say they do not fit.
			await page.goto('/apps/chorestrike/#/calendar')
			await expect(page.getByTestId('calendar-agenda')).toBeVisible({ timeout: 20000 })
			const todaySection = page.getByTestId(`calendar-agenda-day-${today}`)
			await expect(page.getByTestId(`calendar-agenda-load-${today}`)).toHaveClass(/over/, { timeout: 15000 })
			for (const name of probes) {
				await expect(todaySection.getByTestId('calendar-agenda-entry').filter({ hasText: name })).toHaveClass(/overload/)
			}
			// Tomorrow's cycle of a probe is one 5 against 4: it does not fit either, and is still shown.
			const tomorrowSection = page.getByTestId(`calendar-agenda-day-${offsetDate(1)}`)
			if (await tomorrowSection.count()) {
				await expect(tomorrowSection.getByTestId('calendar-agenda-entry').filter({ hasText: probes[0] })).toHaveClass(/overload/)
			}
		} finally {
			await context.close()
		}
	})

	test('navigation exposes the insights entry', async ({ page }) => {
		await page.goto('/apps/chorestrike/')
		await page.waitForLoadState('domcontentloaded')

		await expect(page.getByTestId('nav-insights')).toBeVisible()
		await page.getByTestId('nav-insights').click()
		await expect(page.getByTestId('insights-view')).toBeVisible({ timeout: 20000 })
	})

	test('owner corrects a recorded work split from the activity history (WP3 §3.6)', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()

		const owner = await createUserContext(browser, 'mom')
		try {
			// Record a two-person completion through the real API (the
			// explicit actual-work split the participation dialog sends).
			const roomTask = await pickActiveRoomTask(owner.page)
			expect(roomTask).not.toBeNull()
			const receipt = await resolveCycleReceipt(owner.page, roomTask!.id)
			expect(receipt).not.toBeNull()
			const complete = await postCompletionWithReceipt(owner.page, roomTask!.id, receipt!, [
				{ userId: 'mom', sharePct: 50 },
				{ userId: 'dad', sharePct: 50 },
			])
			expect(complete.status(), await complete.text()).toBe(200)
			const completionId = (await complete.json()).data.completionId as number

			// The history exposes the authorized correction; the reused
			// participation form pre-fills the recorded split.
			await owner.page.goto('/apps/chorestrike/#/insights')
			await expect(owner.page.getByTestId('insights-view')).toBeVisible({ timeout: 20000 })
			await openActivityLine(owner.page, completionId)
			const correctButton = owner.page.getByTestId(`activity-correct-${completionId}`)
			await expect(correctButton).toBeVisible({ timeout: 15000 })
			await correctButton.click()

			const dialog = owner.page.getByTestId('participation-dialog')
			await expect(dialog).toBeVisible()
			await expect(dialog.getByTestId('participant-share-mom')).toHaveValue('50')
			await expect(dialog.getByTestId('participant-share-dad')).toHaveValue('50')

			// Correct to the truthful sole split: dad did not take part.
			await dialog.getByTestId('participant-active-dad').uncheck()
			await dialog.getByTestId('participant-share-mom').fill('100')
			await dialog.getByTestId('participation-confirm').click()
			await expect(dialog).toBeHidden({ timeout: 15000 })

			// The read model shows the corrected selected revision — the
			// exact union deltas committed once, the audit chain extended.
			const read = await owner.page.request.get(`/apps/chorestrike/api/v1/completions/${completionId}`, {
				headers: { Accept: 'application/json' },
			})
			expect(read.status()).toBe(200)
			const body = await read.json()
			expect(body.data.version).toBe(1)
			expect(body.data.allocationRevision).toBe(2)
			expect(body.data.allocation).toHaveLength(1)
			expect(body.data.allocation[0].userId).toBe('mom')
			expect(body.data.allocation[0].sharePct).toBe(100)
		} finally {
			await owner.context.close()
		}
	})

	test('a concurrent correction requires explicit review before resubmission and history can undo it', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()
		const owner = await createUserContext(browser, 'mom')
		try {
			const page = owner.page
			const roomTask = await pickActiveRoomTask(page)
			expect(roomTask).not.toBeNull()
			const receipt = await resolveCycleReceipt(page, roomTask!.id)
			expect(receipt).not.toBeNull()
			const complete = await postCompletionWithReceipt(page, roomTask!.id, receipt!, [
				{ userId: 'mom', sharePct: 50 },
				{ userId: 'dad', sharePct: 50 },
			])
			expect(complete.status(), await complete.text()).toBe(200)
			const completionId = (await complete.json()).data.completionId as number

			await page.goto('/apps/chorestrike/#/insights')
			await openActivityLine(page, completionId)
			await page.getByTestId(`activity-correct-${completionId}`).click()
			const dialog = page.getByTestId('participation-dialog')
			await expect(dialog).toBeVisible()
			await dialog.getByTestId('participant-share-mom').fill('60')
			await dialog.getByTestId('participant-share-dad').fill('40')

			// A second authorized write advances the version while the first
			// dialog is mounted; the draft must not silently retarget it.
			const concurrent = await page.request.put(`/apps/chorestrike/api/v1/completions/${completionId}/attribution`, {
				data: {
					commandId: newCommandId(),
					expectedVersion: 0,
					participants: [{ userId: 'dad', sharePct: 100 }],
					allocationReviewed: true,
				},
			})
			expect(concurrent.status(), await concurrent.text()).toBe(200)
			await dialog.getByTestId('participation-confirm').click()
			const review = page.getByTestId('correction-review')
			await expect(review).toBeVisible()
			await expect(review.getByTestId('correction-draft')).toContainText('Mom: 60%')
			await expect(review.getByTestId('correction-current')).toContainText('Dad: 100%')
			const beforeReview = await page.request.get(`/apps/chorestrike/api/v1/completions/${completionId}`)
			expect((await beforeReview.json()).data.version).toBe(1)

			await review.getByTestId('correction-review-button').click()
			await expect(dialog.getByTestId('participant-share-mom')).toHaveValue('60')
			await expect(dialog.getByTestId('participant-share-dad')).toHaveValue('40')
			const activityRefreshed = page.waitForResponse((response) => response.url().includes('/api/v1/house/activity') && response.status() === 200)
			await dialog.getByTestId('participation-confirm').click()
			await activityRefreshed
			await expect(dialog).toBeHidden()
			const corrected = await page.request.get(`/apps/chorestrike/api/v1/completions/${completionId}`)
			expect((await corrected.json()).data.version).toBe(2)

			// Unlike the short snackbar, history remains actionable after a
			// correction and sends the completion's current version, not a task ID.
			await openActivityLine(page, completionId)
			const undo = page.getByTestId(`activity-undo-${completionId}`)
			await expect(undo).toBeVisible()
			await expect(undo).toHaveAttribute('data-version', '2')
			await undo.click()
			await expect(undo).toHaveCount(0)
			const undone = await page.request.get(`/apps/chorestrike/api/v1/completions/${completionId}`)
			expect((await undone.json()).data.undoneAt).not.toBeNull()
		} finally {
			await owner.context.close()
		}
	})

	test('the caller wallet reads its exact minor-unit balance on Today after a reload', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()
		const owner = await createUserContext(browser, 'mom')
		try {
			const roomTask = await pickActiveRoomTask(owner.page)
			expect(roomTask).not.toBeNull()
			const complete = await completeRoomTaskViaApi(owner.page, roomTask!.id)
			expect(complete.status(), await complete.text()).toBe(200)
			const state = await owner.page.request.get('/apps/chorestrike/api/v1/game/state')
			expect(state.status()).toBe(200)
			const minor = (await state.json()).data.wallet.availableMinor as number
			const whole = Math.trunc(Math.abs(minor) / 100)
			const fraction = String(Math.abs(minor) % 100).padStart(2, '0').replace(/0+$/, '')
			const expected = `${minor < 0 ? '-' : ''}${whole}${fraction ? `.${fraction}` : ''}`

			await owner.page.goto('/apps/chorestrike/#/today')
			await expect(owner.page.getByTestId('own-wallet-available')).toHaveText(expected)
			await owner.page.reload()
			await expect(owner.page.getByTestId('own-wallet-available')).toHaveText(expected)
		} finally {
			await owner.context.close()
		}
	})

	test('a lost attribution response replays the same correction after a completion refetch', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()
		const owner = await createUserContext(browser, 'mom')
		try {
			const page = owner.page
			const roomTask = await pickActiveRoomTask(page)
			expect(roomTask).not.toBeNull()
			const receipt = await resolveCycleReceipt(page, roomTask!.id)
			expect(receipt).not.toBeNull()
			const complete = await postCompletionWithReceipt(page, roomTask!.id, receipt!, [
				{ userId: 'mom', sharePct: 50 },
				{ userId: 'dad', sharePct: 50 },
			])
			expect(complete.status(), await complete.text()).toBe(200)
			const completionId = (await complete.json()).data.completionId as number

			await page.goto('/apps/chorestrike/#/insights')
			await openActivityLine(page, completionId)
			await page.getByTestId(`activity-correct-${completionId}`).click()
			const dialog = page.getByTestId('participation-dialog')
			await expect(dialog).toBeVisible()
			await dialog.getByTestId('participant-active-dad').uncheck()
			await dialog.getByTestId('participant-share-mom').fill('100')

			// Commit the request but deliver a synthetic 503 to the browser.
			// Its next save MUST replay this command, not create another audit.
			await page.route(`**/completions/${completionId}/attribution`, async (route) => {
				const response = await route.fetch()
				expect(response.status()).toBe(200)
				await route.fulfill({ status: 503, contentType: 'application/json', body: JSON.stringify({ success: false, error: { code: 'TEMPORARY', message: 'Request failed' } }) })
			}, { times: 1 })
			await dialog.getByTestId('participation-confirm').click()
			await expect(page.getByTestId('correction-retry')).toBeVisible()
			const read = await page.request.get(`/apps/chorestrike/api/v1/completions/${completionId}`)
			expect((await read.json()).data.version).toBe(1)

			await page.getByTestId('correction-retry').click()
			await expect(page.getByTestId('correction-review')).toBeHidden()
			const replayed = await page.request.get(`/apps/chorestrike/api/v1/completions/${completionId}`)
			const body = await replayed.json()
			expect(body.data.version).toBe(1)
			expect(body.data.history).toHaveLength(2)
		} finally {
			await owner.context.close()
		}
	})
})
