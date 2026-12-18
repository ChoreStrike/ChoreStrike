import type { DatabaseProfile } from './fixtures/database-fixtures.ts'

import { createUserContext } from './fixtures/auth-contexts.ts'
import { expect, test } from './fixtures/database-fixtures.ts'
import { openRanking } from './fixtures/insights.ts'

/**
 * E2E test: the consent lifecycle against an ENABLED ranking flag
 * (CS-PLAN-070 WP4, C5i/C5l/D10b) — serial family pool, owner-driven.
 *
 * Flow: the owner enables the house flag through the settings API, the
 * member sees the opt-in hint instead of a ranking, joins explicitly
 * (always starting NEXT Monday — pending, never ranked before the
 * effective Monday), and withdraws (immediate removal). The on-time
 * entries themselves are pinned server-side (RankingConsentTest) and in
 * the unit suite; this spec covers the UI contract.
 */

test.describe('Ranking Consent Lifecycle (WP4)', () => {
	test.use({ databaseProfile: 'family' as DatabaseProfile })
	test.setTimeout(120000)

	test('owner enables ranking; member joins pending and withdraws', async ({ browser, seededData: _seededData }) => {
		// The owner flips the flag through the same settings endpoint the
		// Settings view uses.
		const owner = await createUserContext(browser, 'mom')
		try {
			const enable = await owner.page.request.put('/apps/chorestrike/api/v1/house', {
				data: { name: 'Test Family Home', rankingEnabled: true },
			})
			expect(enable.status()).toBe(200)
			expect((await enable.json()).data.rankingEnabled).toBe(true)

			// The member opts in through the UI.
			const member = await createUserContext(browser, 'dad')
			try {
				await member.page.goto('/apps/chorestrike/#/leaderboard')
				await expect(member.page.getByTestId('ranking-panel')).toBeVisible({ timeout: 30000 })

				// Unconsented: opt-in hint, no ranked entries.
				await expect(member.page.getByTestId('ranking-optin-hint')).toBeVisible({ timeout: 15000 })
				await expect(member.page.getByTestId('empty-leaderboard')).toBeVisible()

				// Join: explicit consent, effective next Monday (pending).
				await member.page.getByTestId('ranking-consent-button').click()
				await expect(member.page.getByTestId('ranking-pending-state')).toBeVisible({ timeout: 15000 })
				await expect(member.page.locator('[data-testid="leaderboard-entry"]')).toHaveCount(0)

				// Withdraw: immediate removal.
				await member.page.getByTestId('ranking-withdraw-button').click()
				await expect(member.page.getByTestId('ranking-optin-hint')).toBeVisible({ timeout: 15000 })
			} finally {
				await member.context.close()
			}
		} finally {
			// Leave the flag off for the other pools (the gate reuses the DB).
			const disable = await owner.page.request.put('/apps/chorestrike/api/v1/house', {
				data: { name: 'Test Family Home', rankingEnabled: false },
			})
			expect(disable.status()).toBe(200)
			await owner.context.close()
		}
	})

	// FEAT-UX-060 (CS-PLAN-092 D-092-80): Mom joined long ago, Dad two weeks
	// ago (the seed's ranking evidence), so his weeks begin inside the last
	// 4 and 12 weeks and the panel says since when.
	test('the ranking over 4 and 12 weeks says since when a member who joined inside the period counts', async ({ browser, databaseManager }) => {
		await databaseManager.seed('family', { rankingEvidence: '1' })
		const dad = await createUserContext(browser, 'dad')
		try {
			await dad.page.goto('/apps/chorestrike/#/today')
			await openRanking(dad.page)
			const panel = dad.page.getByTestId('ranking-panel')
			const row = (name: string) => panel.getByTestId('leaderboard-entry').filter({ hasText: name })

			await expect(panel.getByTestId('ranking-weeks-1')).toHaveAttribute('aria-pressed', 'true')
			await expect(panel.getByTestId('ranking-period')).toHaveText('Current week')
			await expect(panel.getByTestId('leaderboard-entry')).toHaveCount(2)
			await expect(panel.getByTestId('ranking-counts-from')).toHaveCount(0)

			for (const weeks of [4, 12]) {
				const read = dad.page.waitForResponse((response) => response.url().includes(`/api/v1/ranking?weeks=${weeks}`))
				await panel.getByTestId(`ranking-weeks-${weeks}`).click()
				expect((await read).status()).toBe(200)
				await expect(panel.getByTestId('ranking-period')).toContainText(`Last ${weeks} weeks, since`)
				await expect(row('Dad').getByTestId('ranking-counts-from')).toContainText('counted since')
				await expect(row('Mom').getByTestId('ranking-counts-from')).toHaveCount(0)
			}
		} finally {
			await dad.context.close()
			// The other specs of the pool expect the default family seed.
			await databaseManager.seed('family')
		}
	})
})
