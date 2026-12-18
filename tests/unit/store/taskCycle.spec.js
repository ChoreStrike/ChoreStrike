/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { beforeEach, describe, expect, it, jest } from '@jest/globals'
import { createPinia, setActivePinia } from 'pinia'

jest.mock('@/utils/logger', () => ({
	logger: { error: jest.fn(), warn: jest.fn(), info: jest.fn(), debug: jest.fn() },
}))

jest.mock('../../../src/services/api.js', () => ({
	api: { get: jest.fn(), post: jest.fn(), put: jest.fn() },
}))

let mockRoomTasksStore
jest.mock('../../../src/store/roomTasks.js', () => ({
	useRoomTasksStore: () => mockRoomTasksStore,
}))

import { api } from '../../../src/services/api.js'
import { logger } from '../../../src/utils/logger.js'
import { useTaskCycleStore } from '../../../src/store/taskCycle.js'

const UUID = /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/

/**
 * Cross-layer contract of the cycle commands besides the completion
 * (CS-PLAN-091 WP-B3, ADR-021 decisions 6 and 9): the receipts they send,
 * the fresh cycle they reconcile and the history they keep current.
 */
describe('taskCycle store', () => {
	let store

	const refusal = (status, code) => Object.assign(new Error(code), { status, code })

	beforeEach(() => {
		jest.clearAllMocks()
		setActivePinia(createPinia())
		mockRoomTasksStore = {
			completionTargetOf: jest.fn(() => ({ cycleKey: 'c88', expectedVersion: 4, state: 'open' })),
			reconcileCompletionPayload: jest.fn(),
			refreshDerivedProjections: jest.fn(),
			undoRoomTaskCompletion: jest.fn().mockResolvedValue({}),
			isBonusTask: jest.fn(() => false),
		}
		store = useTaskCycleStore()
	})

	describe('postpone', () => {
		it('sends the shown cycle as a fresh command and reconciles the answer', async () => {
			const answer = { roomTask: { id: 7 }, cycle: { cycleKey: 'c88', expectedVersion: 5, postponeCount: 1 }, replay: false }
			api.post.mockResolvedValue(answer)

			await expect(store.postpone(7)).resolves.toBe(answer)

			expect(api.post).toHaveBeenCalledWith('/api/v1/room-tasks/7/postpone', {
				commandId: expect.stringMatching(UUID),
				cycleKey: 'c88',
				expectedVersion: 4,
			})
			expect(mockRoomTasksStore.reconcileCompletionPayload).toHaveBeenCalledWith(7, answer)
			// The postponed task leaves today's suggestion: the rows read again (final review of CS-PLAN-091).
			expect(mockRoomTasksStore.refreshDerivedProjections).toHaveBeenCalledWith({ rows: true })
			expect(store.isPostponing(7)).toBe(false)
		})

		it('ignores a second press while one is in flight', async () => {
			let release
			api.post.mockReturnValue(new Promise((resolve) => {
				release = resolve
			}))

			const first = store.postpone(7)
			expect(store.isPostponing(7)).toBe(true)
			await expect(store.postpone(7)).resolves.toBeNull()
			release({ cycle: null })
			await first

			expect(api.post).toHaveBeenCalledTimes(1)
		})

		it.each([[null], [{ state: 'bonus', expectedVersion: 2 }]])('sends nothing without a cycle to postpone: %j', async (target) => {
			mockRoomTasksStore.completionTargetOf.mockReturnValue(target)

			await expect(store.postpone(7)).rejects.toMatchObject({ code: 'STALE_TARGET' })

			expect(api.post).not.toHaveBeenCalled()
		})

		it('repeats an uncertain command with its UUID and a refused one with a new UUID', async () => {
			api.post.mockRejectedValueOnce(new TypeError('Failed to fetch'))
			await expect(store.postpone(7)).rejects.toThrow('Failed to fetch')
			api.post.mockRejectedValueOnce(refusal(409, 'STALE_TARGET'))
			await expect(store.postpone(7)).rejects.toMatchObject({ code: 'STALE_TARGET' })
			api.post.mockResolvedValueOnce({ cycle: null })
			await store.postpone(7)

			const sent = api.post.mock.calls.map(([, body]) => body.commandId)
			expect(sent[1]).toBe(sent[0])
			expect(sent[2]).not.toBe(sent[1])
			expect(store.pendingCommands).toEqual({})
		})

		it('reads the rows again after a refusal and hands its code on', async () => {
			api.post.mockRejectedValue(refusal(409, 'NOT_POSTPONABLE'))

			await expect(store.postpone(7)).rejects.toMatchObject({ code: 'NOT_POSTPONABLE' })

			expect(mockRoomTasksStore.refreshDerivedProjections).toHaveBeenCalledWith({ rows: true })
			expect(mockRoomTasksStore.reconcileCompletionPayload).not.toHaveBeenCalled()
			expect(store.isPostponing(7)).toBe(false)
		})
	})

	describe('history', () => {
		const entries = [{ id: 42, version: 1, workDate: '2026-11-16', canCorrect: true }]

		it('keeps the entries of a task, newest first as the server sends them', async () => {
			api.get.mockResolvedValue({ completions: entries })
			expect(store.historyOf(7)).toBeNull()

			await expect(store.fetchHistory(7)).resolves.toEqual(entries)

			expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks/7/history')
			expect(store.historyOf(7)).toEqual(entries)
		})

		it('hands a failed read on', async () => {
			api.get.mockRejectedValue(refusal(404, 'RESOURCE_NOT_FOUND'))

			await expect(store.fetchHistory(7)).rejects.toMatchObject({ status: 404 })
			expect(store.historyOf(7)).toBeNull()
		})

		it('drops a read that lands after a reset', async () => {
			let release
			api.get.mockReturnValue(new Promise((resolve) => {
				release = resolve
			}))
			const read = store.fetchHistory(7)
			store.reset()
			release({ completions: entries })
			await read

			expect(store.historyOf(7)).toBeNull()
		})

		it('re-dates an entry with its shown version and takes the fresh cycle', async () => {
			const answer = { roomTask: { id: 7 }, cycle: { cycleKey: 'c42', expectedVersion: 6 } }
			api.put.mockResolvedValue(answer)
			api.get.mockResolvedValue({ completions: [{ ...entries[0], workDate: '2026-11-14', version: 2 }] })

			await store.changeDate(7, entries[0], '2026-11-14')

			expect(api.put).toHaveBeenCalledWith('/api/v1/completions/42/date', {
				commandId: expect.stringMatching(UUID),
				expectedVersion: 1,
				date: '2026-11-14',
			})
			expect(mockRoomTasksStore.reconcileCompletionPayload).toHaveBeenCalledWith(7, answer)
			expect(store.historyOf(7)[0]).toMatchObject({ workDate: '2026-11-14', version: 2 })
			expect(mockRoomTasksStore.refreshDerivedProjections).toHaveBeenCalledWith({ bonus: false })
		})

		it('rereads whom a bonus row paid today after an entry of it moved to another day', async () => {
			mockRoomTasksStore.isBonusTask.mockReturnValue(true)
			api.put.mockResolvedValue({ roomTask: { id: 40 }, cycle: { state: 'bonus', expectedVersion: 2 } })
			api.get.mockResolvedValue({ completions: [] })

			await store.changeDate(40, entries[0], '2026-11-14')

			expect(mockRoomTasksStore.isBonusTask).toHaveBeenCalledWith(40)
			expect(mockRoomTasksStore.refreshDerivedProjections).toHaveBeenCalledWith({ bonus: true })
		})

		it('reads the history again after a refused date, so the entry shows what the server holds', async () => {
			api.put.mockRejectedValue(refusal(400, 'VALIDATION_ERROR'))
			api.get.mockResolvedValue({ completions: entries })

			await expect(store.changeDate(7, entries[0], '2099-01-01')).rejects.toMatchObject({ code: 'VALIDATION_ERROR' })

			expect(mockRoomTasksStore.reconcileCompletionPayload).not.toHaveBeenCalled()
			expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks/7/history')
		})

		it('repeats a date change whose answer was lost with the same UUID', async () => {
			api.put.mockRejectedValueOnce(refusal(503, 'SERVICE_UNAVAILABLE'))
			api.put.mockResolvedValueOnce({ cycle: null })
			api.get.mockResolvedValue({ completions: entries })

			await expect(store.changeDate(7, entries[0], '2026-11-14')).rejects.toMatchObject({ status: 503 })
			await store.changeDate(7, entries[0], '2026-11-14')

			const [first, second] = api.put.mock.calls.map(([, body]) => body.commandId)
			expect(second).toBe(first)
			expect(store.pendingCommands).toEqual({})
		})

		it('deletes an entry through the targeted undo and reads the history again', async () => {
			api.get.mockResolvedValue({ completions: [] })

			await store.deleteEntry(7, entries[0])

			expect(mockRoomTasksStore.undoRoomTaskCompletion).toHaveBeenCalledWith(42, 1)
			expect(store.historyOf(7)).toEqual([])
		})
	})

	describe('setSleeping (CS-PLAN-091 WP-B4)', () => {
		it('puts the shown task to sleep with its version and rereads the lists it left', async () => {
			const answer = { roomTask: { id: 7 }, cycle: { state: 'asleep', expectedVersion: 5, wakeOn: '2026-12-01' }, replay: false }
			api.put.mockResolvedValue(answer)

			await expect(store.setSleeping(7, true, '2026-12-01')).resolves.toBe(answer)

			expect(api.put).toHaveBeenCalledWith('/api/v1/room-tasks/7/sleep', {
				commandId: expect.stringMatching(UUID),
				expectedVersion: 4,
				sleeping: true,
				wakeOn: '2026-12-01',
			})
			expect(mockRoomTasksStore.reconcileCompletionPayload).toHaveBeenCalledWith(7, answer)
			// A sleeping task stops counting in its room: the rooms read again too (ADR-024).
			expect(mockRoomTasksStore.refreshDerivedProjections).toHaveBeenCalledWith({ rows: true, rooms: true })
		})

		it('wakes a sleeping task with the version of its block and sends no wake date', async () => {
			mockRoomTasksStore.completionTargetOf.mockReturnValue({ state: 'asleep', expectedVersion: 9, wakeOn: '2026-12-01' })
			api.put.mockResolvedValue({ cycle: { cycleKey: 'd2026-11-18', expectedVersion: 10 } })

			await store.setSleeping(7, false, '2026-12-24')

			expect(api.put).toHaveBeenCalledWith('/api/v1/room-tasks/7/sleep', {
				commandId: expect.stringMatching(UUID),
				expectedVersion: 9,
				sleeping: false,
			})
		})

		it('refuses a task whose row is stale without a request', async () => {
			mockRoomTasksStore.completionTargetOf.mockReturnValue(null)

			await expect(store.setSleeping(7, true)).rejects.toMatchObject({ code: 'STALE_TARGET' })
			expect(api.put).not.toHaveBeenCalled()
		})

		it('repeats an uncertain command with its UUID, and rereads the rows after a conflict', async () => {
			api.put.mockRejectedValueOnce(refusal(undefined, null)).mockRejectedValueOnce(refusal(409, 'STALE_TARGET'))

			await expect(store.setSleeping(7, true)).rejects.toThrow()
			const first = api.put.mock.calls[0][1].commandId
			await expect(store.setSleeping(7, true)).rejects.toMatchObject({ code: 'STALE_TARGET' })

			expect(api.put.mock.calls[1][1].commandId).toBe(first)
			expect(mockRoomTasksStore.refreshDerivedProjections).toHaveBeenCalledTimes(1)
			expect(mockRoomTasksStore.refreshDerivedProjections).toHaveBeenCalledWith({ rows: true })
		})
	})

	describe('setSleepingMany (FEAT-UX-029, D-092-78)', () => {
		const versions = { 3: 11, 7: 4, 9: 2 }

		beforeEach(() => {
			mockRoomTasksStore.completionTargetOf.mockImplementation((id) => ({ cycleKey: `c${id}`, expectedVersion: versions[id], state: 'open' }))
		})

		it('sends one command per task, one after the other, each with its own id and version', async () => {
			const settle = []
			api.put.mockImplementation(() => new Promise((resolve) => settle.push(resolve)))

			const run = store.setSleepingMany([7, 3, 9], true, '2027-01-10')
			for (let sent = 1; sent <= 3; sent++) {
				await Promise.resolve()
				// The next command starts only after the previous one answered.
				expect(api.put).toHaveBeenCalledTimes(sent)
				settle[sent - 1]({ cycle: null })
				await new Promise((resolve) => setTimeout(resolve, 0))
			}
			await expect(run).resolves.toEqual({ done: [7, 3, 9], refused: [] })

			expect(api.put.mock.calls.map(([url]) => url)).toEqual([
				'/api/v1/room-tasks/7/sleep', '/api/v1/room-tasks/3/sleep', '/api/v1/room-tasks/9/sleep',
			])
			expect(api.put.mock.calls.map(([, body]) => body.expectedVersion)).toEqual([4, 11, 2])
			expect(api.put.mock.calls.every(([, body]) => body.sleeping === true && body.wakeOn === '2027-01-10')).toBe(true)
			expect(new Set(api.put.mock.calls.map(([, body]) => body.commandId)).size).toBe(3)
		})

		it('reads the rows and the rooms once, at the end', async () => {
			api.put.mockResolvedValue({ cycle: null })

			await store.setSleepingMany([7, 3, 9], false)

			expect(api.put.mock.calls.every(([, body]) => body.sleeping === false && !('wakeOn' in body))).toBe(true)
			expect(mockRoomTasksStore.reconcileCompletionPayload).toHaveBeenCalledTimes(3)
			expect(mockRoomTasksStore.refreshDerivedProjections).toHaveBeenCalledTimes(1)
			expect(mockRoomTasksStore.refreshDerivedProjections).toHaveBeenCalledWith({ rows: true, rooms: true })
		})

		it('counts a refused task and goes on with the others', async () => {
			api.put
				.mockResolvedValueOnce({ cycle: null })
				.mockRejectedValueOnce(refusal(409, 'STALE_TARGET'))
				.mockResolvedValueOnce({ cycle: null })

			await expect(store.setSleepingMany([7, 3, 9], true)).resolves.toEqual({ done: [7, 9], refused: [3] })

			// The conflict reads nothing of its own: one reread for the whole run.
			expect(mockRoomTasksStore.refreshDerivedProjections).toHaveBeenCalledTimes(1)
		})

		it('counts a task without a shown target as refused, without a request', async () => {
			mockRoomTasksStore.completionTargetOf.mockImplementation((id) => (id === 3 ? null : { cycleKey: 'c', expectedVersion: 1, state: 'open' }))
			api.put.mockResolvedValue({ cycle: null })

			await expect(store.setSleepingMany([7, 3], true)).resolves.toEqual({ done: [7], refused: [3] })
			expect(api.put).toHaveBeenCalledTimes(1)
			// No request logged it, so the run does.
			expect(logger.warn).toHaveBeenCalledWith('Task changed since it was displayed', { store: 'taskCycle', action: 'setSleepingMany', roomTaskId: 3 })
		})
	})

	it('forgets everything of the previous household on a reset', async () => {
		api.get.mockResolvedValue({ completions: [{ id: 1 }] })
		await store.fetchHistory(7)

		store.reset()

		expect(store.histories).toEqual({})
		expect(store.postponingIds).toEqual({})
		expect(store.pendingCommands).toEqual({})
	})
})
