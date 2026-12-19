import type { Page, TestInfo } from '@playwright/test'

import { expect, test } from '@playwright/test'
import { BrowserAwareNavigation } from './fixtures/browser-aware-navigation.ts'
import { openSettingsCategory } from './fixtures/settings.ts'

/**
 * Fast, stable E2E tests using browser-aware navigation.
 * Focus on core functionality with minimal flakiness.
 *
 * CS-PLAN-015: the BrowserAwareNavigation render-bodges are gone (networkidle +
 * testid wait). Nav uses `getByRole('link', { name })`; fixed sleeps replaced by
 * auto-waiting assertions.
 */
test.describe('Fast Core Tests', () => {
	test.beforeEach(async ({ page }: { page: Page }, testInfo: TestInfo) => {
		test.setTimeout(45000)
		await BrowserAwareNavigation.navigateToApp(page, testInfo)
	})

	test('App loads successfully', async ({ page }: { page: Page }) => {
		await expect(page.locator('body')).toBeVisible()

		// Should have some content structure.
		const hasContent = await page.locator('h1, main, [data-testid]').count() > 0
		expect(hasContent).toBe(true)
	})

	test('Basic navigation works', async ({ page }: { page: Page }) => {
		const navigationTests = [
			{ testid: 'nav-tasks', viewTestid: 'task-manager-view' },
			{ testid: 'nav-insights', viewTestid: 'ranking-panel' },
			{ testid: 'nav-settings', viewTestid: 'settings-view' },
			{ testid: 'nav-today', viewTestid: 'today-view' },
		]

		for (const navTest of navigationTests) {
			await page.getByTestId(navTest.testid).click()
			await expect(page.getByTestId(navTest.viewTestid)).toBeVisible({ timeout: 15000 })
		}
	})

	test('Task Manager basic functionality', async ({ page }: { page: Page }) => {
		await page.getByTestId('nav-tasks').click()
		await expect(page.getByTestId('task-manager-view')).toBeVisible({ timeout: 20000 })

		await expect(page.getByTestId('add-task-button')).toBeVisible({ timeout: 15000 })
	})

	test('Settings page loads', async ({ page }: { page: Page }) => {
		await page.getByTestId('nav-settings').click()
		await expect(page.getByTestId('settings-view')).toBeVisible({ timeout: 20000 })
		await openSettingsCategory(page, 'title')

		// The chromium project runs as the plain member `admin`: the owner
		// house section is hidden, but the profile-title section always
		// renders. WP4 (Q-075-02 A): the pack picker is retired — the title
		// surface shows the derived badge or the empty hint, never a
		// change-title control.
		await expect(page.getByTestId('settings-title')).toBeVisible({ timeout: 15000 })
		await expect(page.getByTestId('change-title-button')).toHaveCount(0)
	})

	test('Today shows content', async ({ page }: { page: Page }) => {
		await expect(page.getByTestId('today-view')).toBeVisible({ timeout: 20000 })

		const contentElements = await page.locator('h1, h2, .title, .header').count()
		expect(contentElements).toBeGreaterThan(0)
	})

	test('No JavaScript errors while moving through the app', async ({ page }: { page: Page }) => {
		const errors: string[] = []
		page.on('pageerror', (error) => errors.push(String(error)))
		page.on('console', (message) => {
			if (message.type() === 'error') {
				errors.push(`${message.text()} (${message.location().url})`)
			}
		})

		await page.getByTestId('nav-tasks').click()
		await expect(page.getByTestId('task-manager-view')).toBeVisible({ timeout: 15000 })

		await page.getByTestId('nav-settings').click()
		await expect(page.getByTestId('settings-view')).toBeVisible({ timeout: 15000 })

		await page.getByTestId('nav-today').click()
		await expect(page.getByTestId('today-view')).toBeVisible({ timeout: 15000 })

		expect(errors).toEqual([])
	})
})
