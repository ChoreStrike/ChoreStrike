import { describe, it, expect, jest, beforeEach } from '@jest/globals'
import { setActivePinia, createPinia } from 'pinia'
import { useTasksStore } from '../../../src/store/tasks.js'

jest.mock('../../../src/services/api.js', () => ({
	api: {
		get: jest.fn(),
		post: jest.fn(),
		put: jest.fn(),
		delete: jest.fn(),
	},
}))

jest.mock('@/utils/logger', () => ({
	logger: {
		error: jest.fn(),
		warn: jest.fn(),
		info: jest.fn(),
		debug: jest.fn(),
	},
}))

import { api } from '../../../src/services/api.js'

describe('Tasks Store', () => {
	let store

	beforeEach(() => {
		setActivePinia(createPinia())
		store = useTasksStore()
		jest.clearAllMocks()
	})

	describe('State', () => {
		it('has correct initial state', () => {
			expect(store.tasks).toEqual([])
			expect(store.loading).toBe(false)
			expect(store.error).toBeNull()
		})
	})

	describe('Getters', () => {
		beforeEach(() => {
			store.tasks = [
				{ id: 1, name: 'Clean Kitchen', priority: 3, category: 'cleaning', isTemplate: false },
				{ id: 2, name: 'Dust Living Room', priority: 2, category: 'cleaning', isTemplate: false },
				{ id: 3, name: 'Weekly Template', priority: 1, category: 'maintenance', isTemplate: true },
			]
		})

		it('getTaskById finds task', () => {
			const task = store.getTaskById(2)
			expect(task.name).toBe('Dust Living Room')
		})

		it('getTaskById follows the list without searching it per call, and knows no stranger', () => {
			expect(store.tasksById).toBe(store.tasksById)
			expect(store.getTaskById(99)).toBeUndefined()

			store.upsertTask({ id: 99, name: 'New' })
			store.upsertTask({ id: 2, name: 'Renamed' })

			expect(store.getTaskById(99).name).toBe('New')
			expect(store.getTaskById(2).name).toBe('Renamed')
		})

	})

	describe('Actions', () => {
		describe('fetchTasks', () => {
			it('fetches tasks successfully', async () => {
				const mockTasks = [{ id: 1, name: 'Task 1' }]
				api.get.mockResolvedValue(mockTasks)

				await store.fetchTasks()

				expect(store.tasks).toEqual(mockTasks)
			})

			it('throws on failure', async () => {
				api.get.mockRejectedValue(new Error('Failed to fetch tasks'))

				await expect(store.fetchTasks()).rejects.toThrow('Failed to fetch tasks')
			})
		})

		describe('clearError', () => {
			it('clears error', () => {
				store.error = 'Some error'
				store.clearError()
				expect(store.error).toBeNull()
			})
		})

		describe('upsertTask during a read (BUG-UX-016)', () => {
			/** A definition read that lands when the test says so. */
			function pendingRead() {
				let land
				api.get.mockImplementationOnce(() => new Promise((resolve) => { land = resolve }))
				return (data) => land(data)
			}

			it('reads the list again when a creation overtook a read on its way', async () => {
				const land = pendingRead()
				const first = store.fetchTasks()
				api.get.mockResolvedValueOnce([{ id: 1, name: 'Old' }, { id: 2, name: 'New' }])

				store.upsertTask({ id: 2, name: 'New' })
				land([{ id: 1, name: 'Old' }])
				await first
				await new Promise((resolve) => setTimeout(resolve, 0))

				expect(api.get).toHaveBeenCalledTimes(2)
				expect(store.tasks.map((task) => task.id)).toEqual([1, 2])
			})

			it('reads again after a reset while an older read is still on its way', async () => {
				const landOld = pendingRead()
				const old = store.fetchTasks()
				store.reset()
				const landCurrent = pendingRead()
				const current = store.fetchTasks()
				landOld([{ id: 9, name: 'Of the old identity' }])
				await old
				api.get.mockResolvedValueOnce([{ id: 1, name: 'Old' }, { id: 2, name: 'New' }])

				store.upsertTask({ id: 2, name: 'New' })
				landCurrent([{ id: 1, name: 'Old' }])
				await current
				await new Promise((resolve) => setTimeout(resolve, 0))

				expect(api.get).toHaveBeenCalledTimes(3)
				expect(store.tasks.map((task) => task.id)).toEqual([1, 2])
				expect(store.loading).toBe(false)
			})

			it('reads nothing again when no read is on its way', () => {
				store.upsertTask({ id: 2, name: 'New' })

				expect(api.get).not.toHaveBeenCalled()
			})
		})

		describe('reset', () => {
			it('resets all state', () => {
				store.tasks = [{ id: 1 }]
				store.loading = true
				store.error = 'Error'

				store.reset()

				expect(store.tasks).toEqual([])
				expect(store.loading).toBe(false)
				expect(store.error).toBeNull()
			})
		})
	})

	describe('Room-task dedup regression', () => {
		it('useTasksStore no longer exposes roomTasks state', () => {
			expect(store).not.toHaveProperty('roomTasks')
		})

		it('useTasksStore no longer exposes room-task getters', () => {
			expect(store).not.toHaveProperty('getRoomTaskById')
			expect(store).not.toHaveProperty('activeRoomTasks')
			expect(store).not.toHaveProperty('overdueRoomTasks')
			expect(store).not.toHaveProperty('dueTodayRoomTasks')
			expect(store).not.toHaveProperty('dueSoonRoomTasks')
			expect(store).not.toHaveProperty('roomTasksByRoom')
			expect(store).not.toHaveProperty('roomTasksByUser')
		})

		it('useTasksStore no longer exposes fetchRoomTasks action', () => {
			expect(typeof store.fetchRoomTasks).not.toBe('function')
		})
	})
})