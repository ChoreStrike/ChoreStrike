/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 *
 * E2E: color contrast in the light and dark Nextcloud themes (CS-PLAN-084
 * WP-B, UX-017). axe's WCAG 2 AA `color-contrast` rule runs over the app
 * container (`#content`) of every main view. The theme is switched for
 * one dedicated member through the Nextcloud theming API and restored to the
 * system default afterwards; Nextcloud's own chrome is out of scope. Because
 * axe measures text only, every view also runs the non-text probe (WCAG
 * 1.4.11, BUG-UX-006): icons, bar tracks and bar fills need 3:1. Every
 * colour scheme (CS-PLAN-090 WP-K, D-090-67) is measured on two views per
 * theme; the full view set runs on *Standard*. The measured member gets a
 * row in every due state first (CS-PLAN-092 WP-A, ADR-023), so the
 * emphasised due day and the warm buffer accent are measured too.
 *
 * Requires: Docker test environment with the `family` database profile.
 */

import type { Page } from '@playwright/test'

import { AxeBuilder } from '@axe-core/playwright'
import { setArcadeGate } from './fixtures/arcade-gate.ts'
import { createUserContext } from './fixtures/auth-contexts.ts'
import { COLOR_SCHEMES, setColorScheme } from './fixtures/color-scheme.ts'
import { expect, test } from './fixtures/database-fixtures.ts'
import { houseDateOffset } from './fixtures/house-clock.js'
import { nonTextContrastViolations } from './fixtures/non-text-contrast.ts'
import { useTheme } from './fixtures/theme.ts'

const USER = 'friend'
const THEMES = ['light', 'dark'] as const

async function firstRoomId(page: Page): Promise<number> {
	const response = await page.request.get('/apps/chorestrike/api/v1/floors/with-rooms')
	expect(response.status()).toBe(200)
	const rooms = ((await response.json()).data as Array<{ rooms: Array<{ id: number }> }>).flatMap((floor) => floor.rooms)
	expect(rooms.length, 'the family seed provides rooms').toBeGreaterThan(0)
	return rooms[0].id
}

/**
 * Give the measured member work that is due today, on the last day of its
 * buffer and inside its buffer: Today, the task list and the calendar then
 * show the due-day states.
 * @param page - Page of the measured member.
 * @param ids - Receives the room task id of every probe as it is created, for {@link removeDueStateProbes}.
 */
async function createDueStateProbes(page: Page, ids: number[]): Promise<void> {
	const roomId = await firstRoomId(page)
	for (const [name, firstOffset, flexDays] of [['Contrast due today', 0, 1], ['Contrast last day', -2, 2], ['Contrast buffer', -1, 3]] as const) {
		const created = await page.request.post('/apps/chorestrike/api/v1/room-tasks', {
			data: {
				roomId,
				assigneeUserIds: [USER],
				firstDate: houseDateOffset(firstOffset, 'UTC'),
				task: { name, description: '', priority: 2, energyCost: 1, frequencyType: 'weekly', frequencyValue: 1, flexDays },
			},
			headers: { Accept: 'application/json' },
		})
		expect(created.status(), await created.text()).toBe(200)
		ids.push((await created.json()).data.roomTask.id as number)
	}
}

/**
 * Remove the probes of a test, whatever its outcome. The pool shares one
 * database and the task list shows 20 rows a page, so rows left behind push
 * those of other specs off the first page. Never throws: it runs in a
 * `finally`, where a throw would hide the test's own failure.
 * @param page - Page of the member who created them.
 * @param ids - Room task ids of {@link createDueStateProbes}.
 * @return The ids that could not be removed.
 */
async function removeDueStateProbes(page: Page, ids: number[]): Promise<number[]> {
	const left: number[] = []
	for (const id of ids) {
		const status = await page.request.delete(`/apps/chorestrike/api/v1/room-tasks/${id}`).then((removed) => removed.status(), () => 0)
		if (status !== 200) {
			left.push(id)
		}
	}
	return left
}

/**
 * Open views and collect their text and non-text contrast violations.
 * @param page - Page of the measured member.
 */
function contrastProbe(page: Page) {
	const violations: string[] = []
	// A hash route stays in its document, where `networkidle` has already
	// fired: `collect` would measure while the view still loads, and a button
	// leaving its loading state would be sampled mid-transition.
	const openView = async (path: string): Promise<void> => {
		await page.goto('about:blank')
		await page.goto(`/apps/chorestrike/${path}`)
	}
	const collect = async (name: string): Promise<void> => {
		await page.waitForLoadState('networkidle')
		// Measure the settled UI: CSS transitions (e.g. the active navigation
		// background) would otherwise be sampled at an intermediate color.
		// Infinite decorative loops (e.g. the health bar shimmer) never settle.
		await page.waitForFunction(() => document.getAnimations()
			.filter((animation) => animation.effect?.getTiming().iterations !== Infinity)
			.every((animation) => animation.playState !== 'running'))
		const result = await new AxeBuilder({ page }).include('#content').withRules(['color-contrast']).analyze()
		for (const violation of result.violations) {
			for (const node of violation.nodes) {
				violations.push(`${name}: ${node.target.join(' ')} — ${node.failureSummary?.split('\n').slice(-1)[0]?.trim()}`)
			}
		}
		// BUG-UX-006: axe measures text only; icons and bar graphics need 3:1.
		for (const line of await nonTextContrastViolations(page)) {
			violations.push(`${name}: ${line}`)
		}
	}
	return { violations, openView, collect }
}

// Two views with the most accent: buttons, the active navigation entry, the
// swatches and the status line.
const SCHEME_VIEWS = [
	{ name: 'Today', path: '#/today', ready: 'today-view', accent: '.window-badge.buffer' },
	{ name: 'Settings', path: '#/settings?category=appearance', ready: 'appearance-settings' },
]

test.describe('Color contrast (light/dark Nextcloud themes)', () => {
	test.use({ databaseProfile: 'family' })
	// One member's theme is switched per test: never in parallel.
	test.describe.configure({ mode: 'serial' })

	for (const theme of THEMES) {
		test(`main views have no color-contrast violations in the ${theme} theme`, async ({ browser }) => {
			test.setTimeout(240000)
			const { context, page } = await createUserContext(browser, USER)
			const probes: number[] = []
			try {
				await useTheme(page, theme)
				await createDueStateProbes(page, probes)
				// `accent`: what the view must show of the due-day states before it is measured.
				const views: Array<{ name: string, path: string, ready: string, accent?: string }> = [
					{ name: 'Today', path: '#/today', ready: 'today-view', accent: '.window-badge.buffer' },
					{ name: 'Tasks', path: '#/tasks', ready: 'task-manager-view', accent: '.task-due.buffer' },
					{ name: 'Tasks by room', path: `#/tasks?group=room&room=${await firstRoomId(page)}`, ready: 'room-task-list' },
					{ name: 'Insights', path: '#/insights', ready: 'ranking-panel' },
					// CS-PLAN-091 WP-C: the week with the suggestion (today's highlight, the load, the
					// badges) and the planning settings with the preferred-day stars; the weekly plan's page is gone.
					{ name: 'Calendar', path: '#/calendar', ready: 'calendar-agenda', accent: '.entry.buffer' },
					{ name: 'Planning', path: '#/settings?category=planning', ready: 'energy-budget-settings' },
					{ name: 'Settings', path: '#/settings?category=notifications', ready: 'notification-preferences' },
				]
				const { violations, openView, collect } = contrastProbe(page)
				for (const view of views) {
					await openView(view.path)
					await expect(page.locator('body')).toHaveAttribute(`data-theme-${theme}`, '')
					await expect(page.getByTestId(view.ready)).toBeVisible({ timeout: 20000 })
					if (view.accent) {
						await expect(page.locator(view.accent).first()).toBeVisible({ timeout: 20000 })
					}
					await collect(view.name)
				}
				// CS-PLAN-086: the arcade catalog and an open game on its start overlay
				// (the owner gate opens the game for the seeded member).
				await setArcadeGate(browser, false)
				await openView('#/arcade')
				await expect(page.getByTestId('arcade-card-snake')).toBeVisible({ timeout: 20000 })
				await collect('Arcade')
				await page.getByTestId('arcade-play-snake').click()
				await expect(page.getByTestId('game-shell')).toHaveAttribute('data-phase', 'ready', { timeout: 15000 })
				await collect('Arcade game')
				expect(violations, violations.join('\n')).toEqual([])
			} finally {
				expect.soft(await removeDueStateProbes(page, probes), 'the due-state probes are removed').toEqual([])
				await useTheme(page, 'default').catch(() => {})
				await context.close()
			}
		})

		test(`every colour scheme keeps contrast on Today and in Settings in the ${theme} theme`, async ({ browser }) => {
			test.setTimeout(300000)
			const { context, page } = await createUserContext(browser, USER)
			const probes: number[] = []
			try {
				await useTheme(page, theme)
				await createDueStateProbes(page, probes)
				const { violations, openView, collect } = contrastProbe(page)
				for (const scheme of COLOR_SCHEMES) {
					await setColorScheme(page, scheme)
					for (const view of SCHEME_VIEWS) {
						await openView(view.path)
						await expect(page.locator('body')).toHaveAttribute(`data-theme-${theme}`, '')
						await expect(page.locator('body')).toHaveAttribute('data-cs-scheme', scheme)
						await expect(page.getByTestId(view.ready)).toBeVisible({ timeout: 20000 })
						if ('accent' in view) {
							await expect(page.locator(view.accent).first()).toBeVisible({ timeout: 20000 })
						}
						await collect(`${scheme} ${view.name}`)
					}
				}
				expect(violations, violations.join('\n')).toEqual([])
			} finally {
				expect.soft(await removeDueStateProbes(page, probes), 'the due-state probes are removed').toEqual([])
				await setColorScheme(page, 'standard').catch(() => {})
				await useTheme(page, 'default').catch(() => {})
				await context.close()
			}
		})
	}
})
