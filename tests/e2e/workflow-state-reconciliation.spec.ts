/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 *
 * WP7 E2E — workflow state reconciliation (CS-PLAN-066 §4.3 row 2).
 *
 * Pins the race/reconciliation guarantees at the real HTTP boundary:
 *  - Rapid parallel navigation (Tasks ↔ Today) never leaves stale
 *    projections — the final rendered state matches the seeded server truth.
 *  - A committed completion stays successful when a derived-projection
 *    refetch fails: the stale-slice banner offers a read-only RETRY, and the
 *    retry clears it without replaying any write (D3).
 *  - Request-order protection: a slow superseded read cannot overwrite the
 *    newer rendered state (achieved with route-level delay on the
 *    superseded request).
 *
 * Mutates seed state (completes the daily counters task) — serial pool.
 * Requires: Docker test environment with the `family` database profile.
 */

import { formatCoinMinor } from '../../src/utils/minorUnits.js'
import { createUserContext } from './fixtures/auth-contexts.ts'
import { expect, PROFILE_USERS, test } from './fixtures/database-fixtures.ts'
import { holdToConfirm } from './fixtures/hold-to-confirm.ts'
import { openSettingsCategory } from './fixtures/settings.ts'
test.describe('Workflow state reconciliation (CS-PLAN-066)', () => {
	test.use({ databaseProfile: 'family' })

	test('same-device logout and child login discard the prior wallet, undo queue and optional preferences', async ({ browser, baseURL, seededData }) => {
		expect(seededData).not.toBeNull()
		// Own fresh login sessions: logout must not invalidate shared setup storage states.
		const context = await browser.newContext({ baseURL, storageState: { cookies: [], origins: [] } })
		const page = await context.newPage()
		const login = async (userId: string) => {
			const credentials = PROFILE_USERS.family.find((user) => user.userId === userId)!
			await page.goto('/login')
			await page.locator('input[name="user"]').fill(credentials.userId)
			await page.locator('input[name="password"]').fill(credentials.password)
			await page.locator('button[type="submit"]').click()
			await page.waitForURL('**/apps/**')
		}
		try {
			await login('mom')
			await page.goto('/apps/chorestrike/#/settings?category=notifications')
			await expect(page.getByTestId('arcade-visible-switch')).toBeChecked()
			await page.getByText('Show the arcade', { exact: true }).click()
			await page.getByTestId('save-preferences').click()
			await expect(page.getByTestId('nav-arcade')).toHaveCount(0)
			await page.getByTestId('nav-today').click()
			const row = page.getByTestId('today-task-item').filter({ hasText: 'Do the dishes' })
			const completion = page.waitForResponse((response) => response.request().method() === 'POST'
				&& /\/api\/v1\/room-tasks\/\d+\/complete$/.test(new URL(response.url()).pathname))
			await holdToConfirm(row.locator('button[data-testid^="today-complete-button-"]'))
			const receipt = await completion
			expect(receipt.status()).toBe(200)
			const priorMinor = (await receipt.json()).data.rewards.wallet.availableMinor
			expect(priorMinor).toBeGreaterThan(0)
			await expect(page.locator('[data-testid^="undo-snackbar-entry-"]')).toHaveCount(1)
			// Today's status line follows the completion without a reload.
			await expect(page.getByTestId('own-wallet-available')).toBeVisible()
			// A visible cached wallet is not proof that the new balance rendered.
			await expect(page.getByTestId('own-wallet-available')).toHaveText(formatCoinMinor(priorMinor))
			const priorWallet = await page.getByTestId('own-wallet-available').innerText()
			const logout = await page.evaluate(() => '/logout?requesttoken=' + encodeURIComponent((window as unknown as { OC: { requestToken: string } }).OC.requestToken))
			await expect(page.locator('[data-testid^="undo-snackbar-entry-"]')).toBeVisible()
			await page.goto(logout)
			await expect(page.locator('input[name="user"]')).toBeVisible()
			await login('teen')
			const childState = page.waitForResponse('**/api/v1/game/state')
			await page.goto('/apps/chorestrike/#/today')
			await expect(page.getByTestId('today-task-item').filter({ hasText: 'Wipe kitchen counters' })).toBeVisible()
			await expect(page.getByTestId('today-task-item').filter({ hasText: 'Do the dishes' })).toHaveCount(0)
			await expect(page.locator('[data-testid^="undo-snackbar-entry-"]')).toHaveCount(0)
			await expect(page.getByTestId('nav-arcade')).toBeVisible()
			const childResponse = await childState
			expect(childResponse.status()).toBe(200)
			const childMinor = (await childResponse.json()).data.wallet.availableMinor
			expect(childMinor).toBe(0)
			await expect(page.getByTestId('own-wallet-available')).toBeVisible()
			await expect(page.getByTestId('own-wallet-available')).toHaveText(formatCoinMinor(childMinor))
			await expect(page.getByTestId('own-wallet-available')).not.toHaveText(priorWallet)
			await page.getByTestId('nav-settings').click()
			await openSettingsCategory(page, 'notifications')
			await expect(page.getByTestId('arcade-visible-switch')).toBeChecked()
		} finally {
			await context.close()
		}
	})

	test('rapid parallel navigation ends in the reconciled state — no stale overwrite', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()

		const { context, page } = await createUserContext(browser, 'mom')
		try {
			await page.goto('/apps/chorestrike/#/tasks')
			await page.getByTestId('task-manager-view').waitFor({ state: 'visible' })

			// Race Tasks ↔ Today navigations back to back; every load
			// carries its own request generation (§3.3), so the LAST landed
			// surface must render the complete, current data.
			await page.getByTestId('nav-today').click()
			await page.getByTestId('nav-tasks').click()
			await page.getByTestId('nav-today').click()
			await page.getByTestId('today-view').waitFor({ state: 'visible' })

			// Today renders the seeded mom task under the default mine
			// filter — nothing from an aborted earlier navigation got lost.
			const row = page.getByTestId('today-task-item').filter({ hasText: 'Do the dishes' }).first()
			await expect(row).toBeVisible()
		} finally {
			await context.close()
		}
	})

	test('a superseded slow read never overwrites the newer rendered state', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()

		const { context, page } = await createUserContext(browser, 'mom')
		try {
			// Hold back only the FIRST daily read so a later one wins the
			// race. It answers without a task: rendered, it would empty the
			// list, so the store's generation guard must DROP it.
			let dailyCalls = 0
			let answerFirst = () => {}
			const held = new Promise<void>((resolve) => {
				answerFirst = resolve
			})
			await page.route('**/api/v1/room-tasks/filtered-daily*', async (route) => {
				dailyCalls++
				if (dailyCalls > 1) {
					await route.continue()
					return
				}
				await held
				await route.fulfill({ json: { success: true, data: { rows: [], load: null } } })
			})

			await page.goto('/apps/chorestrike/#/tasks')
			await page.getByTestId('task-manager-view').waitFor({ state: 'visible' })

			// Navigate to Today (slow first daily read starts), navigate
			// away, then back (fast read lands first).
			await page.getByTestId('nav-today').click()
			await page.getByTestId('today-view').waitFor({ state: 'visible' })
			await page.getByTestId('nav-tasks').click()
			await page.getByTestId('task-manager-view').waitFor({ state: 'visible' })
			await page.getByTestId('nav-today').click()
			await page.getByTestId('today-view').waitFor({ state: 'visible' })

			const row = page.getByTestId('today-task-item').filter({ hasText: 'Do the dishes' }).first()
			await expect(row).toBeVisible()

			// The slow response lands last, and the view still shows the
			// CURRENT daily payload.
			const landed = page.waitForResponse((response) => response.url().includes('/room-tasks/filtered-daily'))
			answerFirst()
			await (await landed).finished()
			await page.waitForTimeout(500)
			await expect(row).toBeVisible()
		} finally {
			await context.close()
		}
	})

	test('a committed completion survives a failing derived refresh; the retry is read-only (D3)', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()
		const task = seededData.data.tasks.find((entry) => entry.name === 'Do the dishes')!
		const trashRoomTask = seededData.data.roomTasks.find((roomTask) => roomTask.taskId === task.id && roomTask.isActive)!

		const { context, page } = await createUserContext(browser, 'mom')
		try {
			await page.goto('/apps/chorestrike/#/today')
			await page.getByTestId('today-view').waitFor({ state: 'visible' })

			// Break ONLY the derived count refreshes (both projections).
			await page.route('**/api/v1/room-tasks/overdue*', (route) => route.abort('connectionreset'))
			await page.route('**/api/v1/room-tasks/due-today*', (route) => route.abort('connectionreset'))

			const complete = page.waitForResponse((response) => {
				const pathname = new URL(response.url()).pathname
				return response.request().method() === 'POST'
					&& pathname === `/apps/chorestrike/api/v1/room-tasks/${trashRoomTask.id}/complete`
			})
			await holdToConfirm(page.getByTestId(`today-complete-button-${trashRoomTask.id}`))
			const completeResponse = await complete

			// The committed write is a 2xx success and its response-owned
			// reconcile applied (row left Today, undo queued) — the failing
			// OPTIONAL refresh never misreports the completion.
			expect(completeResponse.ok()).toBeTruthy()
			await expect(page.getByTestId(`undo-snackbar-entry-${trashRoomTask.id}`)).toBeVisible()

			// The stale-slice banner offers the read-only retry.
			await page.getByTestId('today-refresh-failed').waitFor({ state: 'visible' })

			// Heal the network and retry — no POST/PUT/DELETE may replay.
			let writesReplayed = 0
			page.on('request', (request) => {
				const method = request.method()
				if (['POST', 'PUT', 'DELETE'].includes(method)) {
					writesReplayed++
				}
			})
			await page.unroute('**/api/v1/room-tasks/overdue*')
			await page.unroute('**/api/v1/room-tasks/due-today*')

			await page.getByTestId('today-refresh-failed').getByRole('button').click()
			await page.getByTestId('today-refresh-failed').waitFor({ state: 'hidden' })

			// Only the two projection GETs happened — zero write replays.
			expect(writesReplayed).toBe(0)
		} finally {
			await context.close()
		}
	})
})
