import { expect, test } from '@playwright/test'
import { openRanking } from './fixtures/insights.ts'

/**
 * E2E test: the consent-filtered Leaderboard in its DEFAULT (opt-in
 * closed) state (CS-PLAN-070 WP4, C5i/C5l/D10b).
 *
 * The family E2E seed leaves the house ranking flag OFF, so this
 * read-only pool pins: the opt-in/closed surface, the absence of the
 * unconditional member ranking, contribution scores and freeze
 * indicators, and the retained weekly-medal catalog. The consent
 * lifecycle against an ENABLED flag lives in ranking-consent.spec.ts
 * (serial family pool, owner-driven).
 */

test.describe('Leaderboard and Gamification (consent-filtered)', () => {
	test.beforeEach(async ({ page }) => {
		test.setTimeout(60000)

		await page.goto('/apps/chorestrike/#/today')
		await page.waitForLoadState('domcontentloaded')
		await page.waitForSelector('[data-testid="today-view"]', { timeout: 30000 })
	})

	test('User can view leaderboard with rankings', async ({ page }) => {
		await openRanking(page)
	})

	test('Disabled ranking shows the opt-in/closed state (default seed)', async ({ page }) => {
		await page.goto('/apps/chorestrike/#/leaderboard')
		await expect(page.getByTestId('ranking-panel')).toBeVisible({ timeout: 20000 })

		await expect(page.getByTestId('ranking-disabled')).toBeVisible({ timeout: 15000 })
		// No ranked list exists while the flag is off.
		await expect(page.getByTestId('leaderboard-list')).toHaveCount(0)
	})

	test('No freeze indicators or contribution score column remain', async ({ page }) => {
		await page.goto('/apps/chorestrike/#/leaderboard')
		await expect(page.getByTestId('ranking-panel')).toBeVisible({ timeout: 20000 })

		await expect(page.getByTestId('ranking-disabled')).toBeVisible({ timeout: 15000 })
		const html = await page.getByTestId('ranking-panel').innerHTML()
		expect(html).not.toContain('freeze')
		expect(html).not.toContain('score-col')
		expect(html).not.toContain('streak-badge')
	})

	test('Weekly medals render with their recipient', async ({ page }) => {
		// Medals are weekly awards and the seeded house has none yet, so the
		// answer is given here.
		await page.route('**/api/v1/game/medals', (route) => route.fulfill({
			json: {
				success: true,
				data: [
					{ id: 1, userId: 1, userName: 'Mom', medalType: 'rhythm_6', value: 6, weekStart: '2026-12-07' },
					{ id: 2, userId: 2, userName: 'Dad', medalType: 'weekly_milestone', value: 10, weekStart: '2026-12-07' },
				],
			},
		}))
		await page.goto('/apps/chorestrike/#/leaderboard')

		const badges = page.getByTestId('medal-summary').getByTestId('medal-badge')
		await expect(badges).toHaveCount(2, { timeout: 20000 })
		await expect(badges.nth(0)).toHaveAttribute('data-medal-type', 'rhythm_6')
		await expect(badges.nth(0)).toContainText('Mom')
		await expect(badges.nth(1)).toHaveAttribute('data-medal-type', 'weekly_milestone')
		await expect(badges.nth(1)).toContainText('Dad')
	})
})
