/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import type { Locator, Page, Response } from '@playwright/test'

import { expect } from '@playwright/test'

const API = '/apps/chorestrike/api/v1'

type Press = (locator: Locator) => Promise<void>

/** The cycle states of the named tasks, read from the list API. */
async function statesOf(page: Page, ids: number[]): Promise<string[]> {
	const response = await page.request.get(`${API}/room-tasks`)
	expect(response.status()).toBe(200)
	const rows = (await response.json()).data as Array<{ id: number, cycle?: { state: string } | null }>
	return ids.map((id) => rows.find((row) => row.id === id)?.cycle?.state ?? 'missing')
}

/** Tick the boxes of the named rows; the selection mode is on. */
async function selectRows(page: Page, names: string[], press: Press): Promise<void> {
	for (const name of names) {
		const box = page.getByTestId('task-item').filter({ hasText: name }).getByTestId('task-select')
		await expect(box).toHaveAccessibleName(`Select “${name}”`)
		await press(box)
		await expect(box).toBeChecked()
	}
	await expect(page.getByTestId('task-selection-count')).toHaveText(`Selected: ${names.length}`)
}

/** Run one action of the bar and wait for one sleep command per selected task. */
async function runForEach(page: Page, count: number, action: () => Promise<void>): Promise<void> {
	const statuses: number[] = []
	let listener: (response: Response) => void = () => {}
	const allAnswered = new Promise<void>((resolve) => {
		listener = (response) => {
			if (response.request().method() === 'PUT' && /\/room-tasks\/\d+\/sleep$/.test(response.url())) {
				statuses.push(response.status())
				if (statuses.length === count) {
					resolve()
				}
			}
		}
		page.on('response', listener)
	})
	try {
		await action()
		await allAnswered
	} finally {
		page.off('response', listener)
	}
	expect(statuses).toEqual(Array(count).fill(200))
}

/**
 * FEAT-UX-029 (CS-PLAN-092 D-092-78): on the task list, select the named
 * tasks, put them to sleep until `wakeOn`, then select them again and wake
 * them. Each run sends one command per task and announces what it changed.
 *
 * @param page - The task list of an adult or owner.
 * @param tasks - The tasks by name and room task id.
 * @param wakeOn - The wake day, `YYYY-MM-DD`.
 * @param press - A click on the desktop, a tap on a phone.
 */
export async function sleepAndWakeSelected(page: Page, tasks: Array<{ name: string, id: number }>, wakeOn: string, press: Press): Promise<void> {
	const names = tasks.map((task) => task.name)
	const ids = tasks.map((task) => task.id)
	const toggle = page.getByTestId('task-selection-toggle')
	await press(toggle)
	await expect(toggle).toHaveAttribute('aria-pressed', 'true')

	await selectRows(page, names, press)
	await press(page.getByTestId('task-selection-sleep'))
	await page.getByTestId('task-selection-wake-on').fill(wakeOn)
	await runForEach(page, tasks.length, () => press(page.getByTestId('task-selection-sleep-confirm')))
	await expect(page.getByTestId('task-selection-result')).toHaveText(`Put to sleep: ${tasks.length}.`)
	await expect(page.getByTestId('task-selection-count')).toHaveText('Selected: 0')
	expect(await statesOf(page, ids)).toEqual(ids.map(() => 'asleep'))

	await selectRows(page, names, press)
	await runForEach(page, tasks.length, () => press(page.getByTestId('task-selection-wake')))
	await expect(page.getByTestId('task-selection-result')).toHaveText(`Woken up: ${tasks.length}.`)
	expect((await statesOf(page, ids)).filter((state) => state === 'asleep')).toEqual([])
}
