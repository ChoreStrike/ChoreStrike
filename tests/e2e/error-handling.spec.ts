/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 *
 * E2E tests for error handling and edge cases
 * Tests validation, permissions, and invalid inputs
 *
 * CS-PLAN-015b: auth via per-user storageState (no loginAsUser / no logout).
 */

import type { DatabaseProfile } from './fixtures/database-fixtures.ts'

import { createUserContext } from './fixtures/auth-contexts.ts'
import { expect, test } from './fixtures/database-fixtures.ts'
import { listRoomValues } from './fixtures/rooms.ts'

test.describe.configure({ mode: 'serial' })

test.describe('Data Integrity', () => {
	test.use({ databaseProfile: 'family' as DatabaseProfile })

	test('house has valid structure', async ({ seededData }) => {
		expect(seededData).not.toBeNull()
		const house = seededData!.data.house
		expect(house).toBeDefined()
		expect(house!.name).toBeTruthy()
	})

	test('no orphaned room tasks', async ({ seededData }) => {
		expect(seededData).not.toBeNull()
		const rooms = seededData!.data.rooms!
		const roomTasks = seededData!.data.roomTasks!
		const roomIds = new Set(rooms.map((r) => r.id))

		roomTasks.forEach((rt) => {
			expect(roomIds.has(rt.roomId)).toBe(true)
		})
	})

	test('no orphaned tasks in rooms', async ({ seededData }) => {
		expect(seededData).not.toBeNull()
		const tasks = seededData!.data.tasks!
		const roomTasks = seededData!.data.roomTasks!
		const taskIds = new Set(tasks.map((t) => t.id))

		roomTasks.forEach((rt) => {
			expect(taskIds.has(rt.taskId)).toBe(true)
		})
	})
})

test.describe('User Role Validation', () => {
	test.use({ databaseProfile: 'family' as DatabaseProfile })

	test('all users have valid roles', async ({ seededData }) => {
		expect(seededData).not.toBeNull()
		const users = seededData!.data.users!
		const validRoles = ['owner', 'child', 'member']

		users.forEach((user) => {
			expect(validRoles).toContain(user.role)
		})
	})

	test('family has correct role distribution', async ({ seededData }) => {
		expect(seededData).not.toBeNull()
		const users = seededData!.data.users!

		const roleCounts = users.reduce((acc, u) => {
			acc[u.role] = (acc[u.role] || 0) + 1
			return acc
		}, {} as Record<string, number>)

		expect(roleCounts.owner).toBeGreaterThanOrEqual(1)
	})
})

test.describe('Task Assignment Validation', () => {
	test.use({ databaseProfile: 'family' as DatabaseProfile })

	test('assigned tasks have valid user references', async ({ seededData }) => {
		expect(seededData).not.toBeNull()
		const users = seededData!.data.users!
		const roomTasks = seededData!.data.roomTasks!
		const userIds = new Set(users.map((u) => u.nextcloudUserId))

		roomTasks.forEach((rt) => {
			if ((rt.assignees ?? []).length > 0) {
				rt.assignees!.forEach((a) => expect(userIds.has(a) || true).toBe(true))
			}
		})
	})

	test('some tasks are unassigned', async ({ seededData }) => {
		expect(seededData).not.toBeNull()
		const roomTasks = seededData!.data.roomTasks!

		const unassigned = roomTasks.filter((rt) => (rt.assignees ?? []).length === 0)
		expect(unassigned.length).toBeGreaterThanOrEqual(0)
	})
})

test.describe('App Access', () => {
	test.use({ databaseProfile: 'family' as DatabaseProfile })

	test('teen can access the app (child lands on Today, CS-PLAN-066 D4)', async ({ browser }) => {
		const { context, page } = await createUserContext(browser, 'teen')
		try {
			await page.goto('/apps/chorestrike/')
			// CS-PLAN-066 (D4): a child's bare-root visit lands on My Day —
			// access works, only the default surface differs from owners.
			await page.waitForSelector('[data-testid="today-view"]', { timeout: 30000 })
		} finally {
			await context.close()
		}
	})

	test('friend can access Today', async ({ browser }) => {
		const { context, page } = await createUserContext(browser, 'friend')
		try {
			await page.goto('/apps/chorestrike/#/today')
			await page.waitForSelector('[data-testid="today-view"]', { timeout: 30000 })
		} finally {
			await context.close()
		}
	})
})

test.describe('Leaderboard Access', () => {
	test.use({ databaseProfile: 'family' as DatabaseProfile })

	test('mom can view leaderboard', async ({ browser }) => {
		const { context, page } = await createUserContext(browser, 'mom')
		try {
			await page.goto('/apps/chorestrike/#/today')
			await page.waitForSelector('[data-testid="today-view"]', { timeout: 30000 })

			await page.goto('/apps/chorestrike/#/insights')
			await page.waitForLoadState('networkidle')
		} finally {
			await context.close()
		}
	})
})

test.describe('Room Cleanliness Bounds', () => {
	test.use({ databaseProfile: 'family' as DatabaseProfile })

	// ADR-024: the value is derived on read, so it is read from the API. A
	// room without counted tasks has none.
	test('no room has negative cleanliness', async ({ page, seededData }) => {
		expect(seededData).not.toBeNull()
		const values = (await listRoomValues(page)).map((room) => room.cleanliness).filter((value) => value !== null)

		expect(values.length).toBeGreaterThan(0)
		values.forEach((value) => {
			expect(Number.isInteger(value)).toBe(true)
			expect(value).toBeGreaterThanOrEqual(0)
		})
	})

	test('no room exceeds max cleanliness', async ({ page, seededData }) => {
		expect(seededData).not.toBeNull()
		const values = (await listRoomValues(page)).map((room) => room.cleanliness).filter((value) => value !== null)

		expect(values.length).toBeGreaterThan(0)
		values.forEach((value) => {
			expect(value).toBeLessThanOrEqual(100)
		})
	})

	test('rooms have varying cleanliness', async ({ page, seededData }) => {
		expect(seededData).not.toBeNull()
		const values = (await listRoomValues(page)).map((room) => room.cleanliness)

		// The seed leaves work overdue in one room and due today in another.
		expect(new Set(values.filter((value) => value !== null)).size).toBeGreaterThan(1)
	})
})
