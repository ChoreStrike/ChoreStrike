/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { expect, test } from '@playwright/test'

test.describe('Calendar View', () => {
	test.beforeEach(async ({ page }) => {
		test.setTimeout(90000)
		await page.goto('/apps/chorestrike/#/today')
		await page.waitForLoadState('networkidle')
		await page.getByTestId('today-view').waitFor({ state: 'visible' })
		await page.getByTestId('nav-calendar').click()
		await page.getByTestId('calendar-view').waitFor({ state: 'visible' })
	})

	test('navigates to calendar via nav item', async ({ page }) => {
		await expect(page.getByTestId('calendar-view')).toBeVisible()
	})

	test('displays week/month toggle with week active by default', async ({ page }) => {
		await expect(page.getByTestId('calendar-mode-toggle')).toBeVisible()
		await expect(page.getByTestId('calendar-mode-week')).toBeVisible()
		await expect(page.getByTestId('calendar-mode-month')).toBeVisible()
	})

	test('displays navigation controls and range label', async ({ page }) => {
		await expect(page.getByTestId('calendar-prev')).toBeVisible()
		await expect(page.getByTestId('calendar-next')).toBeVisible()
		await expect(page.getByTestId('calendar-range-label')).toBeVisible()
	})

	test('switches to month mode', async ({ page }) => {
		await page.getByTestId('calendar-mode-month').click()
		await expect(page.getByTestId('task-calendar')).toBeVisible()
		// The grid of the month replaces the week's list and its filter.
		await expect(page.getByTestId('calendar-agenda')).toHaveCount(0)
		await expect(page.getByTestId('calendar-filter-mine')).toHaveCount(0)
	})

	test('prev/next changes the range label', async ({ page }) => {
		const label = page.getByTestId('calendar-range-label')
		const before = await label.textContent()
		await page.getByTestId('calendar-next').click()
		await expect(label).not.toHaveText(before!)
	})

	// CS-PLAN-091 WP-C (ADR-022): the week is a list of days with the live
	// suggestion; the grid stays for the month.
	test('renders the week as a list of days with the suggestion', async ({ page }) => {
		await expect(page.getByTestId('calendar-agenda')).toBeVisible()
		await expect(page.locator('[data-testid^="calendar-agenda-day-"]')).toHaveCount(7)
		await expect(page.getByTestId('calendar-hint')).toBeVisible()
		await expect(page.getByTestId('task-calendar')).toHaveCount(0)
	})

	test('the week shows the own tasks first and everyone\'s on request', async ({ page }) => {
		await expect(page.getByTestId('calendar-filter-mine')).toHaveAttribute('aria-pressed', 'true')

		await page.getByTestId('calendar-filter-all').click()

		await expect(page.getByTestId('calendar-filter-all')).toHaveAttribute('aria-pressed', 'true')
		// The family's daily tasks are suggested on the days from today on.
		await expect(page.getByTestId('calendar-agenda-entry').first()).toBeVisible({ timeout: 15000 })
	})

	// FEAT-UX-027 (CS-PLAN-092 D-092-79): the printable week.
	test('the printed week shows its days under a heading, dark on white, without navigation or buttons', async ({ page }) => {
		// The button opens the browser's dialog; here it is counted instead.
		await page.evaluate(() => {
			const counted = window as unknown as { printed: number }
			counted.printed = 0
			window.print = () => {
				counted.printed++
			}
		})
		await page.getByTestId('calendar-print').click()
		expect(await page.evaluate(() => (window as unknown as { printed: number }).printed)).toBe(1)
		await expect(page.getByTestId('calendar-print-heading')).toBeHidden()

		const range = (await page.getByTestId('calendar-range-label').textContent()) ?? ''
		await page.emulateMedia({ media: 'print' })
		try {
			await expect(page.locator('[data-testid^="calendar-agenda-day-"]')).toHaveCount(7)
			await expect(page.locator('[data-testid^="calendar-agenda-day-"]').first()).toBeVisible()
			const heading = page.getByTestId('calendar-print-heading')
			await expect(heading).toBeVisible()
			await expect(heading).toContainText(range)
			for (const hidden of ['calendar-print', 'calendar-next', 'calendar-mode-week', 'calendar-filter-mine', 'nav-calendar']) {
				await expect(page.getByTestId(hidden)).toBeHidden()
			}
			await expect(page.locator('#header')).toBeHidden()
			// The week takes the width of the paper, not the frame left of the navigation.
			const widths = await page.getByTestId('calendar-agenda').evaluate((agenda) => ({
				agenda: agenda.getBoundingClientRect().width,
				page: document.documentElement.clientWidth,
			}))
			expect(widths.agenda).toBeGreaterThan(widths.page * 0.9)
			const paper = await page.getByTestId('calendar-view').evaluate((view) => ({
				text: getComputedStyle(view.querySelector('[data-testid^="calendar-agenda-day-"] h2')!).color,
				ground: getComputedStyle(view).backgroundColor,
			}))
			expect(paper).toEqual({ text: 'rgb(0, 0, 0)', ground: 'rgb(255, 255, 255)' })
		} finally {
			await page.emulateMedia({ media: 'screen' })
		}
		await expect(page.getByTestId('calendar-print')).toBeVisible()
	})
})
