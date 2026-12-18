import type { APIResponse, Locator } from '@playwright/test'

import { createUserContext, userStatePath } from './fixtures/auth-contexts.ts'
import { newCommandId } from './fixtures/completion-api.ts'
import { expect, test } from './fixtures/database-fixtures.ts'
import { openSettings, openSettingsCategory } from './fixtures/settings.ts'
import { openFormMore, putRoomTask } from './fixtures/task-form.ts'

const API = '/apps/chorestrike/api/v1'

async function dataOf(response: APIResponse) {
	expect(response.status(), await response.text()).toBe(200)
	return (await response.json()).data
}

/**
 * E2E test: Settings - house and floor management
 * Tests house name editing and floor management
 *
 * CS-PLAN-015b: auth via project-level storageState (no loginAsUser).
 * CS-PLAN-042: the house and floor sections are OWNER-only, so this spec
 * runs as `mom` (seeded family-house owner) — the default `admin` identity
 * is a plain member under the family profile.
 */
test.describe('Settings', () => {
	test.use({ storageState: userStatePath('mom'), databaseProfile: 'family' })

	test.beforeEach(async ({ page, seededData }) => {
		expect(seededData).not.toBeNull()
		test.setTimeout(60000)

		await page.goto('/apps/chorestrike/#/today')
		await page.waitForLoadState('networkidle', { timeout: 30000 })

		await page.waitForSelector('[data-testid="today-view"]', { timeout: 20000 })

		await page.getByTestId('nav-settings').click()
		await page.waitForLoadState('networkidle', { timeout: 30000 })

		await page.waitForSelector('[data-testid="settings-view"]', { timeout: 20000 })
		// Categories start closed (FEAT-UX-054). The address names the one
		// opened last, so the house category survives a reload.
		await openSettingsCategory(page, 'structure')
		await openSettingsCategory(page, 'house')
	})

	test('Settings start with the personal area and every category closed', async ({ page }) => {
		await page.goto('/apps/chorestrike/#/today')
		await expect(page.getByTestId('today-view')).toBeVisible({ timeout: 20000 })
		await page.goto('/apps/chorestrike/#/settings')
		await expect(page.getByTestId('settings-view')).toBeVisible({ timeout: 20000 })

		await expect(page.getByTestId('settings-tab-personal')).toHaveAttribute('aria-pressed', 'true')
		for (const category of ['title', 'notifications', 'appearance', 'planning']) {
			await expect(page.getByTestId(`settings-category-${category}`)).toHaveAttribute('aria-expanded', 'false')
		}
		await expect(page.getByTestId('settings-open-requests')).toBeVisible()
		await expect(page.getByTestId('notification-preferences')).toHaveCount(0)

		// The owner's household area sits behind the switch, closed as well.
		await page.getByTestId('settings-tab-household').click()
		for (const category of ['house', 'members', 'member-planning', 'structure', 'categories', 'rewards', 'arcade']) {
			await expect(page.getByTestId(`settings-category-${category}`)).toHaveAttribute('aria-expanded', 'false')
		}
		await expect(page.getByTestId('house-name-input')).toHaveCount(0)

		// Opening a category puts it into the address; a reload comes back to it.
		await page.getByTestId('settings-category-members').click()
		await expect(page).toHaveURL(/category=members/)
		await page.reload()
		await expect(page.getByTestId('settings-category-members')).toHaveAttribute('aria-expanded', 'true', { timeout: 20000 })
		await expect(page.getByTestId('settings-tab-household')).toHaveAttribute('aria-pressed', 'true')
	})

	test('An owner adds a task category, gives it to a task, and the task list filters by it', async ({ page }) => {
		// CS-PLAN-090 WP-I (FEAT-UX-053, D-090-65).
		const name = `Garden ${Date.now() % 100000}`
		await openSettingsCategory(page, 'categories')
		await page.getByTestId('task-category-new').fill(name)
		await page.getByTestId('task-category-add').click()
		const saved = page.waitForResponse((response) => response.url().endsWith('/house/task-categories') && response.request().method() === 'PUT')
		await page.getByTestId('task-category-save').click()
		expect((await saved).status()).toBe(200)
		await expect(page.getByTestId('task-category-save')).toBeDisabled()
		await expect(page.getByTestId('task-category-error')).toHaveCount(0)

		const token = await page.evaluate(() => (window as unknown as { OC: { requestToken: string } }).OC.requestToken)
		await page.context().setExtraHTTPHeaders({ requesttoken: token })
		const listed = (await dataOf(await page.request.get(`${API}/house`))).taskCategories
		const created = listed.items.find((item: { label: string | null }) => item.label === name)
		expect(created?.key).toMatch(/^c[0-9a-f]{8}$/)
		// The one form's save (CS-PLAN-091 WP-B6) carries the category; a
		// definition the seed shares between rooms changes in all of them.
		const roomTask = (await dataOf(await page.request.get(`${API}/room-tasks`)))[0]
		const task = (await dataOf(await page.request.get(`${API}/tasks`))).find((entry: { id: number }) => entry.id === roomTask.taskId)
		const saveCategory = async (category: string) => {
			await dataOf(await putRoomTask(page, roomTask.id, { task: { category }, scope: 'allRooms' }))
		}
		try {
			await saveCategory(created.key)
			await page.goto(`/apps/chorestrike/#/tasks?scope=all&category=${created.key}`)
			await expect(page.getByTestId('category-filter')).toHaveValue(created.key, { timeout: 20000 })
			const rows = page.getByTestId('task-item')
			await expect(rows.filter({ hasText: task.name }).first()).toBeVisible({ timeout: 20000 })
			await expect(rows.filter({ hasNotText: task.name })).toHaveCount(0)
		} finally {
			await saveCategory(task.category)
			const current = (await dataOf(await page.request.get(`${API}/house`))).taskCategories
			await dataOf(await page.request.put(`${API}/house/task-categories`, {
				data: { revision: current.revision, items: current.items.filter((item: { key: string }) => item.key !== created.key) },
			}))
		}
	})

	test('The own reward requests open from the personal settings', async ({ page }) => {
		await page.getByTestId('settings-tab-personal').click()
		await page.getByTestId('settings-open-requests').click()

		await expect(page).toHaveURL(/#\/reward-requests/)
		await expect(page.getByTestId('request-list-view')).toBeVisible({ timeout: 20000 })
	})

	test('Settings page loads correctly', async ({ page }) => {
		await expect(page.locator('[data-testid="settings-view"]')).toBeVisible()

		await expect(page.locator('[data-testid="settings-title"]')).toContainText('Settings')
	})

	test('House drafts wait for the winning read on a direct Settings load', async ({ page }) => {
		await expect(page.getByTestId('house-name-input')).toBeEnabled()
		const savedName = await page.getByTestId('house-name-input').inputValue()
		expect(savedName).not.toBe('')
		let requests = 0
		let settingsDelivered = false
		let releaseSettings!: () => void
		let releaseLatest!: () => void
		const settingsBarrier = new Promise<void>((resolve) => {
			releaseSettings = resolve
		})
		const latestBarrier = new Promise<void>((resolve) => {
			releaseLatest = resolve
		})
		await page.route(`**${API}/house`, async (route) => {
			const index = ++requests
			const response = await route.fetch()
			if (index === 2) {
				await settingsBarrier
			}
			if (index === 3) {
				await latestBarrier
			}
			await route.fulfill({ response })
			if (index === 2) {
				settingsDelivered = true
			}
		})
		try {
			await page.reload()
			await expect.poll(() => requests).toBe(2)
			await page.evaluate(() => {
				const app = (window as unknown as { chorestrike: { pinia: { _s: Map<string, { fetchHouse: () => Promise<unknown> }> } } }).chorestrike
				app.pinia._s.get('house')!.fetchHouse()
			})
			await expect.poll(() => requests).toBe(3)
			releaseSettings()
			await expect.poll(() => settingsDelivered).toBe(true)
			await expect(page.getByTestId('house-name-input')).toBeDisabled()
			await expect(page.getByTestId('house-name-input')).toHaveValue('')
			releaseLatest()
			await expect(page.getByTestId('house-name-input')).toBeEnabled()
			await expect(page.getByTestId('house-name-input')).toHaveValue(savedName)
			await expect(page.getByTestId('save-house-name')).toBeDisabled()
		} finally {
			releaseSettings()
			releaseLatest()
			// The first read is overtaken, so nothing above waits for it; on a
			// slow row its handler is still fetching here. Closing the page
			// under it fails the test after every check passed.
			await page.unrouteAll({ behavior: 'wait' })
		}
	})

	test('Cold structure hydration survives room reconciliation', async ({ page }) => {
		// Only the structure category is open after the reload below.
		await openSettings(page, 'structure')
		let release!: () => void
		const barrier = new Promise<void>((resolve) => {
			release = resolve
		})
		let snapshot: { floor: { id: number }, rooms: { id: number }[] }[] | null = null
		let requests = 0
		await page.route(`**${API}/floors/with-rooms`, async (route) => {
			const index = ++requests
			const response = await route.fetch()
			if (index === 1) {
				snapshot = (await response.json()).data
				await barrier
			}
			await route.fulfill({ response })
		})
		try {
			await page.reload()
			await expect.poll(() => snapshot?.length || 0).toBeGreaterThan(0)
			const room = snapshot!.flatMap((item) => item.rooms)[0]
			expect(room).toBeDefined()
			await page.evaluate((room) => {
				const app = (window as unknown as { chorestrike: { pinia: { _s: Map<string, { floors: unknown[], rooms: unknown[], reconcileRoom: (room: unknown) => void }> } } }).chorestrike
				const store = app.pinia._s.get('rooms')!
				if (store.floors.length || store.rooms.length) {
					throw new Error('Expected a cold structure cache')
				}
				store.reconcileRoom(room)
			}, room)
			await expect(page.getByTestId('structure-loading')).toBeVisible()
			release()
			await expect.poll(() => requests).toBe(2)
			await expect(page.getByTestId('floors-list').locator('.floor-item')).toHaveCount(snapshot!.length)
			await expect(page.getByTestId('structure-loading')).toHaveCount(0)
			await expect(page.getByTestId('no-floors-message')).toHaveCount(0)
		} finally {
			release()
			// The checks above can pass on the first answer while the second
			// is still fetching; let it finish before the page closes.
			await page.unrouteAll({ behavior: 'wait' })
		}
	})

	for (const width of [390, 1440]) {
		test(`Owner timezone and populated floor controls remain reachable at ${width}px`, async ({ page }) => {
			await page.setViewportSize({ width, height: width === 390 ? 844 : 900 })
			await page.goto('/apps/chorestrike/')
			await expect(page.getByTestId('today-view')).toBeVisible()
			if (width < 768) {
				await page.getByRole('button', { name: /Open navigation/i }).click()
			}
			await page.getByTestId('nav-settings').click()
			await expect(page.getByTestId('settings-view')).toBeVisible()
			if (width < 768) {
				await page.getByRole('button', { name: /Close navigation/i }).click()
			}
			await openSettingsCategory(page, 'structure')
			await openSettingsCategory(page, 'house')
			await expect(page.getByTestId('house-section')).toBeVisible()

			const floor = page.getByTestId('floors-list').locator('.floor-item').first()
			await expect(floor).toBeVisible()
			await expect(floor.locator('.room-count')).toContainText(/[1-9]\d* rooms/)
			const actions = floor.locator('.floor-actions button')
			await expect(actions).toHaveCount(5)
			const timezone = page.getByTestId('house-timezone-select')
			const originalZone = await timezone.inputValue()
			const changedZone = originalZone === 'Europe/Berlin' ? 'UTC' : 'Europe/Berlin'
			await timezone.selectOption(changedZone)
			await expect(page.getByTestId('save-house-timezone')).toBeEnabled()

			for (const control of [timezone, page.getByTestId('save-house-timezone'), ...await actions.all()]) {
				await expect(control).toBeVisible()
				await control.scrollIntoViewIfNeeded()
				await expect.poll(() => control.evaluate((element) => {
					const bounds = element.getBoundingClientRect()
					const content = element.closest('.setting-card')!.getBoundingClientRect()
					return bounds.width > 0 && bounds.left >= Math.max(0, content.left)
						&& bounds.right <= Math.min(window.innerWidth, content.right)
				})).toBe(true)
			}
			for (const container of [page.locator('#app-content-vue'), page.getByTestId('settings-view'), floor]) {
				await expect.poll(() => container.evaluate((element) => element.scrollWidth <= element.clientWidth)).toBe(true)
			}

			const saved = page.waitForResponse((response) => response.url().endsWith(`${API}/house`) && response.request().method() === 'PUT')
			await page.getByTestId('save-house-timezone').click()
			expect((await saved).ok()).toBe(true)
			await expect(page.getByTestId('save-house-timezone')).toBeDisabled()
			await page.reload()
			await expect(timezone).toHaveValue(changedZone)
			await timezone.selectOption(originalZone)
			const restored = page.waitForResponse((response) => response.url().endsWith(`${API}/house`) && response.request().method() === 'PUT')
			await page.getByTestId('save-house-timezone').click()
			expect((await restored).ok()).toBe(true)
			await expect(page.getByTestId('save-house-timezone')).toBeDisabled()
			// The reload came back to the house category alone.
			await openSettingsCategory(page, 'structure')
			// Reach the far-right destructive action without deleting seeded facts.
			await floor.getByTitle('Delete floor', { exact: true }).click()
			await expect(page.getByTestId('confirm-dialog')).toBeVisible()
			await page.getByTestId('confirm-dialog').getByRole('button', { name: 'Cancel', exact: true }).click()
			await expect(floor).toBeVisible()
		})
	}

	// BUG-UX-010: Nextcloud fixes the height of a select, so padding that leaves
	// less than one text line clips the chosen value.
	test('every select shows its whole value', async ({ page }) => {
		const clippedSelects = async (root: Locator): Promise<string[]> => await root.locator('select').evaluateAll((selects) => selects.flatMap((select) => {
			const style = getComputedStyle(select)
			const line = parseFloat(style.lineHeight) || parseFloat(style.fontSize) * 1.2
			const inner = select.clientHeight - parseFloat(style.paddingTop) - parseFloat(style.paddingBottom)
			return inner < line ? [`${select.id || select.className}: ${inner}px for a ${line}px line`] : []
		}))

		await expect(page.getByTestId('house-timezone-select')).toBeVisible()
		expect(await clippedSelects(page.getByTestId('settings-view'))).toEqual([])

		// Dialogs are teleported out of the app content.
		await page.goto('/apps/chorestrike/#/tasks')
		await page.getByTestId('add-task-button').click()
		await expect(page.getByTestId('task-energy-select')).toBeVisible()
		// Every select of the one form, the folded ones under "More" included.
		await openFormMore(page)
		expect(await clippedSelects(page.locator('body'))).toEqual([])
	})

	test('House name input is displayed and interactive', async ({ page }) => {
		await expect(page.locator('[data-testid="house-name-input"]')).toBeVisible()

		await expect(page.locator('[data-testid="save-house-name"]')).toBeVisible()

		await expect(page.locator('[data-testid="house-name-input"]')).toHaveAttribute('placeholder', /house name/i)
	})

	test('User can type in house name field', async ({ page }) => {
		await page.fill('[data-testid="house-name-input"]', 'Test House')

		await expect(page.locator('[data-testid="house-name-input"]')).toHaveValue('Test House')
	})

	test('Floors section is displayed with add button', async ({ page }) => {
		await expect(page.locator('[data-testid="add-floor-button"]')).toBeVisible()
	})

	test('Floors list or empty state is displayed', async ({ page }) => {
		// The floors fetch resolves asynchronously after the view mounts; wait
		// for whichever end state applies instead of probing instantly.
		await expect(page.getByTestId('floors-list').or(page.getByTestId('no-floors-message'))).toBeVisible({ timeout: 15000 })
	})

	test('User can open add floor modal', async ({ page }) => {
		await page.click('[data-testid="add-floor-button"]')

		await expect(page.locator('.modal-content')).toBeVisible()
	})

	test('A room in the list shows its tasks and can be renamed (FEAT-UX-049)', async ({ page, seededData }) => {
		const kitchen = seededData!.data.rooms!.find((room) => room.name === 'Kitchen')!
		await page.getByTestId(`expand-floor-${kitchen.floorId}`).click()
		await expect(page.getByTestId(`room-task-count-${kitchen.id}`)).toHaveText(/\d+ tasks?/)

		await page.getByTestId(`rename-room-${kitchen.id}`).click()
		await page.getByTestId('room-rename-input').fill('Scullery')
		await page.getByTestId('room-rename-save').click()

		await expect(page.getByTestId('room-rename-input')).toHaveCount(0)
		await expect(page.getByTestId(`floor-rooms-${kitchen.floorId}`)).toContainText('Scullery')
	})

	/**
	 * FEAT-UX-055 (CS-PLAN-092 WP-S): the owner chooses an icon and a colour
	 * from the catalog, and the tile then stands wherever the room is named,
	 * for every member. The floor keeps its automatic colour, a value outside
	 * the catalog is refused, and a member may look but not choose.
	 */
	test('An owner gives a room an icon and a colour, and every member sees them (FEAT-UX-055)', async ({ page, seededData, browser }) => {
		const kitchen = seededData!.data.rooms!.find((room) => room.name === 'Kitchen')!
		await page.getByTestId(`expand-floor-${kitchen.floorId}`).click()
		const floorColor = await page.getByTestId(`floor-tile-${kitchen.floorId}`).getAttribute('data-color')
		expect(floorColor).toBeTruthy()
		expect(floorColor).not.toBe('lime')

		await page.getByTestId(`rename-room-${kitchen.id}`).click()
		const preview = page.getByTestId('place-edit-preview')
		await expect(preview).toHaveAttribute('data-color', floorColor!)
		for (const choice of ['appearance-icon-Coffee', 'appearance-color-lime']) {
			await page.locator('label', { has: page.getByTestId(choice) }).click()
			await expect(page.getByTestId(choice)).toBeChecked()
		}
		await expect(preview).toHaveAttribute('data-icon', 'Coffee')
		await expect(preview).toHaveAttribute('data-color', 'lime')
		const saved = page.waitForResponse((response) => response.url().endsWith(`/rooms/${kitchen.id}`) && response.request().method() === 'PUT')
		await page.getByTestId('room-rename-save').click()
		expect((await saved).status()).toBe(200)
		await expect(page.getByTestId('room-rename-input')).toHaveCount(0)

		const chosen = '[data-icon="Coffee"][data-color="lime"]'
		await expect(page.locator(`[data-testid="room-tile-${kitchen.id}"]${chosen}`)).toBeVisible()
		await expect(page.getByTestId(`floor-tile-${kitchen.floorId}`)).toHaveAttribute('data-color', floorColor!)

		// A value outside the catalog is refused and changes nothing.
		const token = await page.evaluate(() => (window as unknown as { OC: { requestToken: string } }).OC.requestToken)
		const refused = await page.request.put(`${API}/rooms/${kitchen.id}`, {
			headers: { requesttoken: token },
			data: { name: 'Kitchen', color: '#ff0000' },
		})
		expect(refused.status()).toBe(400)
		expect((await refused.json()).error.code).toBe('VALIDATION_ERROR')

		// The task list by room, the row of a task and the choice of a place.
		await page.goto('/apps/chorestrike/#/tasks?group=room')
		const group = page.getByTestId(`task-group-${kitchen.id}`)
		await expect(group.locator(`[data-testid="room-tile"]${chosen}`)).toBeVisible({ timeout: 20000 })
		await page.getByTestId('room-picker-toggle').click()
		await page.getByTestId(`room-picker-floor-${kitchen.floorId}`).click()
		await expect(page.getByTestId(`room-picker-room-${kitchen.id}`).locator(chosen)).toBeVisible()
		await page.goto('/apps/chorestrike/#/today')
		await expect(page.locator(`[data-testid="task-location-tile"]${chosen}`).first()).toBeVisible({ timeout: 20000 })

		const child = await createUserContext(browser, 'kid')
		try {
			await child.page.goto('/apps/chorestrike/#/tasks?group=room')
			await expect(child.page.getByTestId(`task-group-${kitchen.id}`).locator(`[data-testid="room-tile"]${chosen}`)).toBeVisible({ timeout: 30000 })
			const forbidden = await child.page.request.put(`${API}/rooms/${kitchen.id}`, { data: { name: 'Kitchen', color: 'red' } })
			expect(forbidden.status()).toBe(403)
		} finally {
			await child.context.close()
		}
		const structure = await dataOf(await page.request.get(`${API}/floors/with-rooms`, { headers: { requesttoken: token } }))
		const room = structure.flatMap((entry: { rooms: { id: number }[] }) => entry.rooms).find((entry: { id: number }) => entry.id === kitchen.id)
		expect(room).toMatchObject({ name: 'Kitchen', icon: 'Coffee', color: 'lime' })
	})

	/**
	 * FEAT-UX-015 (CS-PLAN-092 D-092-81): an adult leaves from the personal
	 * settings behind a confirmation and then sees the state of an account
	 * without a membership, also after a reload; a child finds no such
	 * action (Q-092-13).
	 */
	test('An adult leaves the household behind a confirmation, and a child finds no way to (FEAT-UX-015)', async ({ browser }) => {
		const child = await createUserContext(browser, 'teen')
		try {
			await openSettings(child.page, 'title')
			await expect(child.page.getByTestId('settings-category-leave')).toHaveCount(0)
		} finally {
			await child.context.close()
		}

		const { context, page } = await createUserContext(browser, 'grandma')
		try {
			await openSettings(page, 'leave')
			await page.getByTestId('leave-household').click()
			await expect(page.getByTestId('confirm-dialog')).toContainText('open reward requests are cancelled')

			const left = page.waitForResponse((response) => response.request().method() === 'POST'
				&& response.url().includes('/api/v1/users/leave'))
			await page.getByTestId('confirm-dialog-confirm').click()
			expect((await left).status()).toBe(200)
			await expect(page.getByTestId('not-authorized-state')).toBeVisible({ timeout: 20000 })
			await expect(page.getByTestId('settings-view')).toHaveCount(0)

			await page.reload()
			await expect(page.getByTestId('not-authorized-state')).toBeVisible({ timeout: 20000 })
		} finally {
			await context.close()
		}
	})

	/**
	 * ADR-024 (CS-PLAN-092 WP-B): cleanliness is derived from the work, so
	 * nothing is left to reset. The danger zone held only the reset and went
	 * with it, and so did the route.
	 */
	test('The house reset and its danger zone are gone (ADR-024)', async ({ page }) => {
		await expect(page.getByTestId('settings-category-house')).toBeVisible()
		await expect(page.getByTestId('settings-category-danger')).toHaveCount(0)
		await expect(page.getByTestId('danger-zone')).toHaveCount(0)

		const token = await page.evaluate(() => (window as unknown as { OC: { requestToken: string } }).OC.requestToken)
		const response = await page.request.post(`${API}/house/reset`, {
			headers: { requesttoken: token },
			data: { expectedVersion: 1, commandId: newCommandId() },
		})
		expect(response.status()).toBe(404)
	})
})
