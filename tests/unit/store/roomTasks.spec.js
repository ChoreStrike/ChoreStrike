/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { describe, it, expect, beforeEach, jest } from '@jest/globals'
import { flushPromises } from '@vue/test-utils'
import { setActivePinia, createPinia } from 'pinia'
import { useRoomTasksStore } from '../../../src/store/roomTasks.js'
import { useHouseStore } from '../../../src/store/house.js'
import { useSchedulingStore } from '../../../src/store/scheduling.js'
import { useRoomsStore } from '../../../src/store/rooms.js'
import { useUserStore } from '../../../src/store/user.js'
import { useMinigameStore } from '../../../src/store/minigame.js'
import { useTasksStore } from '../../../src/store/tasks.js'
import { useTitlesStore } from '../../../src/store/titles.js'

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

// WP3 §3.6 aggregate shapes: the completion carries the frozen work
// evidence, the participants and the caller's OWN wallet; the undo totals
// describe the completer (null wallet on an owner undo of a child's work).
const completionFixture = () => ({
	completionId: 91,
	roomTask: { id: 1, roomId: 10, isActive: true, lastCompleted: '2026-09-06T10:00:00+00:00' },
	room: { id: 10, cleanliness: 100 },
	task: { id: 5 },
	rewards: {
		completion: { id: 91, version: 0, allocationRevision: 1, totalEnergy: 3, completedAt: '2026-09-06T10:00:00+00:00', undoneAt: null },
		participants: [{ userId: 'mom', sharePct: 100 }],
		wallet: { bookedMinor: 6400, reservedMinor: 0, availableMinor: 6400, fundingHold: false },
		contributionMinor: 4300,
		energyCost: 3,
		priority: 2,
	},
	replay: false,
})

const undoFixture = (completerUserId, roomTaskId = 7) => ({
	completionId: 92,
	roomTask: { id: roomTaskId, roomId: 10, isActive: true, lastCompleted: null },
	room: { id: 10, cleanliness: 70 },
	task: { id: 5 },
	rewards: {
		completion: { id: 92, version: 1, allocationRevision: 1, totalEnergy: 3, completedAt: '2026-09-06T10:00:00+00:00', undoneAt: '2026-09-06T11:00:00+00:00' },
		participants: [{ userId: completerUserId, sharePct: 100 }],
		wallet: completerUserId === 'mom'
			? { bookedMinor: 4000, reservedMinor: 0, availableMinor: 4000, fundingHold: false }
			: null,
		contributionMinor: completerUserId === 'mom' ? 4000 : null,
		energyCost: 3,
		priority: 2,
	},
	undone: true,
})

// ADR-021 decision 4: the `cycle` block a cached row must carry for
// completeRoomTask to resolve a receipt target.
const cycleFixture = (overrides = {}) => ({
	cycleKey: 'd2026-11-21',
	expectedVersion: 0,
	windowStartOn: '2026-11-21',
	windowEndOn: '2026-11-21',
	centreOn: '2026-11-21',
	state: 'open',
	...overrides,
})

describe('RoomTasks Store', () => {
	let store

	beforeEach(() => {
		setActivePinia(createPinia())
		store = useRoomTasksStore()
		jest.clearAllMocks()
	})

	describe('Initial State', () => {
		it('has correct initial state', () => {
			expect(store.roomTasks).toEqual([])
			expect(store.loading).toBe(false)
			expect(store.error).toBeNull()
		})
	})

	describe('Getters', () => {
		it('roomTasksByRoom groups by roomId', () => {
			store.roomTasks = [
				{ id: 1, roomId: 10 },
				{ id: 2, roomId: 20 },
				{ id: 3, roomId: 10 },
			]
			const byRoom = store.roomTasksByRoom
			expect(byRoom[10]).toHaveLength(2)
			expect(byRoom[20]).toHaveLength(1)
		})

		// CS-PLAN-066 (D2): the counters read the DEDICATED due-today/overdue
		// projections — complete viewer-visible endpoint results (enriched
		// rows). Day bucketing/eligibility is server-owned; the store only
		// filters defensively on isActive.
		describe('totalDueTodayTasks / totalOverdueTasks (D2 count projections)', () => {
			it('counts the dedicated projection slices, not the room list', () => {
				store.roomTasks = [
					{ id: 1, roomId: 10, isActive: true, nextDue: '2026-08-30T12:00:00Z' },
					{ id: 2, roomId: 20, isActive: true, nextDue: '2026-08-30T12:00:00Z' },
				]
				store.dueTodayTasks = [
					{ roomTask: { id: 1, isActive: true } },
					{ roomTask: { id: 3, isActive: true } },
				]
				store.overdueTasks = [
					{ roomTask: { id: 2, isActive: true } },
				]

				expect(store.totalDueTodayTasks).toBe(2)
				expect(store.totalOverdueTasks).toBe(1)
			})

			it('a scoped room load can never masquerade as a count source', async () => {
				store.dueTodayTasks = [{ roomTask: { id: 1, isActive: true } }]
				api.get.mockResolvedValue([{ id: 9, roomId: 10, isActive: true, nextDue: '2026-08-30T12:00:00Z' }])

				await store.fetchRoomTasks(10)

				expect(store.totalDueTodayTasks).toBe(1)
			})

			it('the child-limited daily list can never overwrite count sources', async () => {
				store.dueTodayTasks = [{ roomTask: { id: 1, isActive: true } }]
				store.overdueTasks = [{ roomTask: { id: 2, isActive: true } }]
				api.get.mockResolvedValue({ rows: [{ roomTask: { id: 1, isActive: true } }], load: null })

				await store.fetchFilteredDailyTasks()

				expect(store.totalDueTodayTasks).toBe(1)
				expect(store.totalOverdueTasks).toBe(1)
			})

			it('inactive rows are not counted between refreshes', () => {
				store.dueTodayTasks = [
					{ roomTask: { id: 1, isActive: false } },
					{ roomTask: { id: 3, isActive: true } },
				]
				store.overdueTasks = [{ roomTask: { id: 2, isActive: false } }]

				expect(store.totalDueTodayTasks).toBe(1)
				expect(store.totalOverdueTasks).toBe(0)
			})
		})

	})

	describe('Actions', () => {
		describe('row contract (ADR-021)', () => {
			it('keeps every row and its cycle block verbatim, also a bonus or sleeping one', async () => {
				const rows = [
					{ id: 1, roomId: 10, isActive: true, cycle: cycleFixture({ state: 'overdue' }) },
					{ id: 2, roomId: 10, isActive: true, cycle: { state: 'bonus', expectedVersion: 3 } },
					{ id: 3, roomId: 10, isActive: true, cycle: { state: 'asleep' } },
					{ id: 4, roomId: 10, isActive: false, cycle: null },
				]
				api.get.mockResolvedValue(rows)

				await store.fetchRoomTasks(10)

				// Rows are never dropped or rewritten client-side — the
				// rendered DTO travels verbatim.
				expect(store.roomTasks).toEqual(rows)
			})
		})

		describe('fetchHouseRoomTasks (CS-PLAN-067 D1)', () => {
			it('requests the house-wide list without a roomId and REPLACES the instance set', async () => {
				store.roomTasks = [{ id: 1, roomId: 10 }]
				const houseTasks = [{ id: 1, roomId: 10 }, { id: 2, roomId: 20 }]
				api.get.mockResolvedValue(houseTasks)

				const result = await store.fetchHouseRoomTasks()

				expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks', { params: { activeOnly: true } })
				expect(store.roomTasks).toEqual(houseTasks)
				expect(result).toEqual(houseTasks)
				expect(store.houseLoaded).toBe(true)
				expect(store.houseStale).toBe(false)
			})

			it('drops a superseded house read without touching the set', async () => {
				// First read hangs; second read resolves with newer data.
				let releaseFirst
				api.get.mockImplementationOnce(() => new Promise(resolve => { releaseFirst = resolve }))
				api.get.mockResolvedValueOnce([{ id: 2 }])
				const first = store.fetchHouseRoomTasks()
				const second = store.fetchHouseRoomTasks()
				await second

				releaseFirst([{ id: 1 }])
				await first

				// The stale first response must not overwrite the accepted result.
				expect(store.roomTasks).toEqual([{ id: 2 }])
			})

			it('marks the house projection stale on an instance mutation', async () => {
				store.houseLoaded = true
				store.houseStale = false

				store.onInstanceMutated()

				expect(store.houseStale).toBe(true)
			})
		})

		describe('fetchRoomTasks', () => {
			it('fetches room tasks', async () => {
				const mockTasks = [{ id: 1, roomId: 10 }]
				api.get.mockResolvedValue(mockTasks)

				await store.fetchRoomTasks(10)

				expect(store.roomTasks).toEqual(mockTasks)
			})
		})

		// D-091-87: bulk assignment and the separate assignee write are gone;
		// the one form saves the assignees with the task (CS-PLAN-091 WP-B6).
		it('no longer exposes bulk assignment or a separate assignee write', () => {
			expect(store.bulkAssignTasks).toBeUndefined()
			expect(store.setAssignees).toBeUndefined()
			expect(store.createTaskAggregate).toBeUndefined()
			expect(store.createFromTemplate).toBeUndefined()
		})

		// CS-PLAN-067 §3.4: the unused fetchAssignees action was removed —
		// rows already carry their canonical assignee arrays (CS-PLAN-066
		// D1); no production consumer needed the per-task endpoint read.

		describe('pruned split-undo seam (CS-PLAN-064 D5)', () => {
			it('no longer exposes uncompleteRoomTask or reactivateRoomTask', () => {
				expect(store.uncompleteRoomTask).toBeUndefined()
				expect(store.reactivateRoomTask).toBeUndefined()
			})
		})

		describe('completeRoomTask', () => {
			it('completes task', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				api.post.mockResolvedValue({ roomTask: { id: 1, isActive: false } })

				const result = await store.completeRoomTask(1, 'user1')

				expect(result.roomTask.isActive).toBe(false)
			})

			// CS-PLAN-090 WP-F: the row feedback reads this mark.
			it('marks the room task as just completed and clears the mark on its own', async () => {
				jest.useFakeTimers()
				try {
					store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
					api.post.mockResolvedValue({ roomTask: { id: 1, isActive: false } })
					expect(store.wasJustCompleted(1)).toBe(false)

					await store.completeRoomTask(1)

					expect(store.wasJustCompleted(1)).toBe(true)
					expect(store.wasJustCompleted(2)).toBe(false)
					jest.advanceTimersByTime(1500)
					expect(store.wasJustCompleted(1)).toBe(false)
				} finally {
					jest.useRealTimers()
				}
			})

			it('sets no mark when the completion fails', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				api.post.mockRejectedValue(Object.assign(new Error('Conflict'), { status: 409 }))

				await expect(store.completeRoomTask(1)).rejects.toThrow('Conflict')

				expect(store.wasJustCompleted(1)).toBe(false)
			})

			it('joins a concurrent completion of the same room task instead of sending twice (CS-PLAN-084 WP-E)', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				let respond
				api.post.mockImplementation(() => new Promise(resolve => { respond = resolve }))

				const first = store.completeRoomTask(1)
				const second = store.completeRoomTask(1)
				expect(store.isCompleting(1)).toBe(true)
				expect(store.isCompleting(2)).toBe(false)

				await Promise.resolve()
				respond({ roomTask: { id: 1, isActive: false } })
				const [firstResult, secondResult] = await Promise.all([first, second])

				expect(api.post).toHaveBeenCalledTimes(1)
				expect(secondResult).toBe(firstResult)
				expect(store.isCompleting(1)).toBe(false)
			})

			// CR-084-02: joining is only safe for the same split — a reviewed
			// split must never vanish behind the plain completion's success.
			it('refuses to join an in-flight completion with a different work split', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				let respond
				api.post.mockImplementation(() => new Promise(resolve => { respond = resolve }))

				const plain = store.completeRoomTask(1)
				const reviewed = store.completeRoomTask(1, {
					participants: [{ userId: 'mom', sharePct: 50 }, { userId: 'kid', sharePct: 50 }],
					allocationReviewed: true,
				})

				await expect(reviewed).rejects.toMatchObject({ code: 'COMPLETION_IN_FLIGHT' })
				await Promise.resolve()
				respond({ roomTask: { id: 1, isActive: false } })
				await plain
				expect(api.post).toHaveBeenCalledTimes(1)
				expect(api.post.mock.calls[0][1].participants).toBeUndefined()
				expect(store.isCompleting(1)).toBe(false)
			})

			it('joins an in-flight completion with the same split in another order', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				let respond
				api.post.mockImplementation(() => new Promise(resolve => { respond = resolve }))
				const split = [{ userId: 'mom', sharePct: 60 }, { userId: 'kid', sharePct: 40 }]

				const first = store.completeRoomTask(1, { participants: split, allocationReviewed: true })
				const second = store.completeRoomTask(1, { participants: [...split].reverse(), allocationReviewed: true })

				await Promise.resolve()
				respond({ roomTask: { id: 1, isActive: false } })
				const [firstResult, secondResult] = await Promise.all([first, second])
				expect(api.post).toHaveBeenCalledTimes(1)
				expect(secondResult).toBe(firstResult)
			})

			it('clears the in-flight mark after a failed completion so a retry can run', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				const rejected = new Error('conflict')
				rejected.status = 409
				api.post.mockRejectedValueOnce(rejected)

				await expect(store.completeRoomTask(1)).rejects.toThrow('conflict')

				expect(store.isCompleting(1)).toBe(false)
				expect(store.completingIds).toEqual({})
			})

			it('reset() releases an in-flight completion so a new session can complete', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				let failStale
				api.post.mockImplementationOnce(() => new Promise((resolve, reject) => { failStale = reject }))
				const stale = store.completeRoomTask(1).catch(() => null)
				expect(store.isCompleting(1)).toBe(true)

				store.reset()
				expect(store.isCompleting(1)).toBe(false)

				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				let respond
				api.post.mockImplementationOnce(() => new Promise(resolve => { respond = resolve }))
				const fresh = store.completeRoomTask(1)
				await Promise.resolve()
				// The stale request settling must not clear the fresh one's mark.
				failStale(new Error('aborted'))
				await stale
				expect(store.isCompleting(1)).toBe(true)

				respond({ roomTask: { id: 1, isActive: false } })
				await fresh
				expect(api.post).toHaveBeenCalledTimes(2)
				expect(store.isCompleting(1)).toBe(false)
			})

			it('sends the cycle receipt with a fresh commandId (ADR-021 decision 4)', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture({ cycleKey: 'c93', expectedVersion: 2 }) }]
				api.post.mockResolvedValue({ roomTask: { id: 1, isActive: false } })

				await store.completeRoomTask(1)

				const [url, body] = api.post.mock.calls[0]
				expect(url).toBe('/api/v1/room-tasks/1/complete')
				expect(body).toEqual({
					commandId: expect.stringMatching(/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i),
					cycleKey: 'c93',
					expectedVersion: 2,
				})
			})

			it('completes a cycle that has not opened yet: any time is allowed', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture({ cycleKey: 'c93', state: 'upcoming' }) }]
				api.post.mockResolvedValue({ roomTask: { id: 1, isActive: true } })

				await store.completeRoomTask(1)

				expect(api.post.mock.calls[0][1].cycleKey).toBe('c93')
			})

			it('sends a bonus task without a cycle key', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: { state: 'bonus', expectedVersion: 4 } }]
				api.post.mockResolvedValue({ roomTask: { id: 1, isActive: true } })

				await store.completeRoomTask(1)

				expect(api.post.mock.calls[0][1]).toEqual({ commandId: expect.any(String), expectedVersion: 4 })
			})

			it('generates a NEW commandId per logical completion command', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				// The real aggregate always returns a fresh cycle block,
				// so the cached row keeps a resolvable target between calls.
				api.post.mockResolvedValue({ roomTask: { id: 1, isActive: true }, cycle: cycleFixture() })

				await store.completeRoomTask(1)
				await store.completeRoomTask(1)

				const first = api.post.mock.calls[0][1].commandId
				const second = api.post.mock.calls[1][1].commandId
				expect(first).not.toBe(second)
			})

			it('reuses the SAME commandId when an uncertain-response retry hits the same target (RF-072-WP1-07)', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				// First attempt: network failure with NO status — the server may
				// still have committed, the response is uncertain.
				api.post.mockRejectedValueOnce(new Error('network unreachable'))
				api.post.mockResolvedValueOnce({ roomTask: { id: 1, isActive: false } })

				await store.completeRoomTask(1).then(() => null, () => null)
				await store.completeRoomTask(1)

				expect(api.post).toHaveBeenCalledTimes(2)
				expect(api.post.mock.calls[1][1].commandId).toBe(api.post.mock.calls[0][1].commandId)
			})

			it('keeps the pending commandId on a 5xx response and replays it on retry', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				const serverError = new Error('internal error')
				serverError.status = 503
				api.post.mockRejectedValueOnce(serverError)
				api.post.mockResolvedValueOnce({ roomTask: { id: 1, isActive: false } })

				await store.completeRoomTask(1).then(() => null, () => null)
				await store.completeRoomTask(1)

				expect(api.post.mock.calls[1][1].commandId).toBe(api.post.mock.calls[0][1].commandId)
			})

			it('clears the pending commandId after a definitive success', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				api.post.mockResolvedValue({ roomTask: { id: 1, isActive: true }, cycle: cycleFixture() })

				await store.completeRoomTask(1)
				expect(store.pendingCommands).toEqual({})

				// The retry of a DIFFERENT logical command gets a fresh UUID.
				const first = api.post.mock.calls[0][1].commandId
				await store.completeRoomTask(1)
				expect(api.post.mock.calls[1][1].commandId).not.toBe(first)
			})

			it('clears the pending commandId on a definitive 409 so the next attempt carries a new command', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				const conflict = new Error('conflict')
				conflict.status = 409
				api.post.mockRejectedValue(conflict)
				jest.spyOn(store, 'refreshDerivedProjections').mockResolvedValue(undefined)

				await store.completeRoomTask(1).then(() => null, () => null)
				expect(store.pendingCommands).toEqual({})
			})

			it('reset() discards pending commands', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				api.post.mockRejectedValue(new Error('offline'))

				await store.completeRoomTask(1).then(() => null, () => null)
				expect(Object.keys(store.pendingCommands)).toHaveLength(1)

				store.reset()
				expect(store.pendingCommands).toEqual({})
			})

			it.each([
				['no cycle block is cached', {}],
				['the task has no cycle (done)', { cycle: null }],
				['the task is asleep', { cycle: { state: 'asleep' } }],
			])('throws STALE_TARGET without a request when %s', async (_label, row) => {
				store.roomTasks = [{ id: 1, isActive: true, ...row }]
				api.post.mockClear()

				await expect(store.completeRoomTask(1)).rejects.toMatchObject({ code: 'STALE_TARGET' })
				expect(api.post).not.toHaveBeenCalled()
			})

			it('refreshes derived projections on a 409 stale-target conflict', async () => {
				store.roomTasks = [{ id: 1, roomId: 12, isActive: true, cycle: cycleFixture() }]
				const conflict = new Error('The task changed since it was displayed. Reload and try again.')
				conflict.status = 409
				api.post.mockRejectedValue(conflict)
				const refreshSpy = jest.spyOn(store, 'refreshDerivedProjections').mockResolvedValue(undefined)

				await expect(store.completeRoomTask(1)).rejects.toBe(conflict)
				expect(refreshSpy).toHaveBeenCalledWith({ rows: true, roomId: 12 })
			})

			it('the attempt after a 409 carries the target of the reread row (BUG-UX-014)', async () => {
				store.houseLoaded = true
				store.dailyTasks = [{ roomTask: { id: 1 }, task: { id: 5 }, cycle: cycleFixture({ expectedVersion: 0 }) }]
				store.roomTasks = [{ id: 1, roomId: 12, isActive: true, cycle: cycleFixture({ expectedVersion: 0 }) }]
				const conflict = new Error('The task changed since it was displayed. Reload and try again.')
				conflict.status = 409
				api.post.mockRejectedValueOnce(conflict)
				api.get.mockImplementation((path) => Promise.resolve(path.endsWith('filtered-daily')
					? { rows: [{ roomTask: { id: 1 }, task: { id: 5 }, cycle: cycleFixture({ expectedVersion: 1 }) }], load: null }
					: [{ id: 1, roomId: 12, isActive: true, cycle: cycleFixture({ expectedVersion: 1 }) }]))

				await expect(store.completeRoomTask(1)).rejects.toBe(conflict)
				await flushPromises()

				expect(store.completionTargetOf(1).expectedVersion).toBe(1)
			})

			it('stores the fresh cycle block from the completion response', async () => {
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				store.dailyTasks = [{ roomTask: { id: 1, isActive: true }, task: { id: 5 }, room: null, cycle: cycleFixture() }]
				const next = cycleFixture({ cycleKey: 'c52', expectedVersion: 1, state: 'upcoming' })
				api.post.mockResolvedValue({ roomTask: { id: 1, isActive: true }, cycle: next })

				await store.completeRoomTask(1)

				expect(store.roomTasks[0].cycle).toEqual(next)
				expect(store.dailyTasks[0].cycle).toEqual(next)
			})

		it('reconciles every owning store BEFORE emitting task-completed (D10)', async () => {
			const { emit } = await import('@nextcloud/event-bus')
			const roomsStore = useRoomsStore()
			const userStore = useUserStore()

			store.roomTasks = [{ id: 1, roomId: 10, isActive: true, assignees: ['mom'], cycle: cycleFixture() }]
			roomsStore.rooms = [{ id: 10, cleanliness: 70 }]
			userStore.currentUser = { nextcloudUserId: 'mom', contributionMinor: 4000, wallet: null }

			const stateAtEmit = {}
			emit.mockImplementation((event) => {
				if (event === 'chorestrike:task-completed') {
					stateAtEmit.roomTask = store.roomTasks[0]
					stateAtEmit.cleanliness = roomsStore.rooms[0].cleanliness
					stateAtEmit.contribution = userStore.currentUser.contributionMinor
					stateAtEmit.wallet = userStore.currentUser.wallet
				}
			})
			api.post.mockResolvedValue(completionFixture())

			await store.completeRoomTask(1)

			// At the moment the celebration event fires, every owning
			// store already carries the authoritative response values —
			// celebrations can no longer run on stale caches.
			expect(Object.keys(stateAtEmit)).toHaveLength(4)
			expect(stateAtEmit.roomTask.isActive).toBe(true)
			expect(stateAtEmit.cleanliness).toBe(100)
			// WP3 §3.6: the own-wallet block and the derived contribution
			// minor total describe the current user.
			expect(stateAtEmit.contribution).toBe(4300)
			expect(stateAtEmit.wallet.bookedMinor).toBe(6400)
			// The aggregate payload omits the assignee relation; the
			// cached membership must survive the reconcile.
			expect(stateAtEmit.roomTask.assignees).toEqual(['mom'])
			emit.mockReset()
		})

		it('reconciles the dailyTasks slice and gates user side effects on completer identity', async () => {
			const userStore = useUserStore()
			userStore.currentUser = { nextcloudUserId: 'mom', contributionMinor: 4000, wallet: null }
			store.roomTasks = [{ id: 1, assignees: ['mom'], cycle: cycleFixture() }]
			store.dailyTasks = [{ roomTask: { id: 1, isActive: true }, task: { id: 5 }, room: null }]
			api.post.mockResolvedValue(completionFixture())

			await store.completeRoomTask(1)

			// A completion's wallet/contribution totals always describe the
			// current user (WP3: exact minor units, no coin integers).
			expect(store.dailyTasks[0].roomTask.lastCompleted).toBe('2026-09-06T10:00:00+00:00')
			expect(userStore.currentUser.contributionMinor).toBe(4300)
			expect(userStore.currentUser.wallet.bookedMinor).toBe(6400)

			// An owner undoing a CHILD's completion restores the child's
			// state — the actor's own wallet and user row stay untouched
			// (the completer-describing payload carries a null own wallet).
			api.post.mockResolvedValue(undoFixture('teen', 1))

			await store.undoRoomTaskCompletion(92, 1)

			expect(userStore.currentUser.contributionMinor).toBe(4300)
			expect(userStore.currentUser.wallet.bookedMinor).toBe(6400)
		})

		it('does not touch the removed scheduling energy counter (D7)', async () => {
			const schedulingStore = useSchedulingStore()
			store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
			api.post.mockResolvedValue({
				roomTask: { id: 1, isActive: false },
				rewards: { energyCost: 3 },
			})

			await store.completeRoomTask(1)

			// CS-PLAN-065 (decision D7): the writer-only todayConsumedEnergy
			// cluster is gone — completion capacity is derived server-side.
			expect(schedulingStore).not.toHaveProperty('todayConsumedEnergy')
			expect(schedulingStore).not.toHaveProperty('registerTodayEnergyConsumption')
		})

			it('propagates server weekly goal snapshot to the game store', async () => {
				const { useGameStore } = await import('../../../src/store/game.js')
				const gameStore = useGameStore()

				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				api.post.mockResolvedValue({
					roomTask: { id: 1, isActive: false },
					rewards: {
						energyCost: 3,
						weeklyGoal: {
							dueCount: 5,
							completedCount: 4,
							percent: 80,
							targetPercent: 80,
							achieved: true,
							weekStart: '2026-07-13T00:00:00+00:00',
							weekEnd: '2026-07-19T23:59:59+00:00',
						},
					},
				})

				await store.completeRoomTask(1)

				expect(gameStore.householdProgress.weeklyGoal.dueCount).toBe(5)
				expect(gameStore.householdProgress.weeklyGoal.completedCount).toBe(4)
				expect(gameStore.householdProgress.weeklyGoal.percent).toBe(80)
				expect(gameStore.householdProgress.weeklyGoal.achieved).toBe(true)
			})
		})

	describe('undoRoomTaskCompletion (WP3 §3.4: targeted correction)', () => {
		it('posts ONE undo request, applies the authoritative payload, and emits task-uncompleted', async () => {
			const { emit } = await import('@nextcloud/event-bus')
			const roomsStore = useRoomsStore()
			const userStore = useUserStore()

			store.roomTasks = [{ id: 7, roomId: 10, isActive: false, lastCompleted: '2026-09-06T10:00:00+00:00', assignees: ['mom'] }]
			store.dailyTasks = [{ roomTask: { id: 7, isActive: false }, task: { id: 5 }, room: null }]
			roomsStore.rooms = [{ id: 10, cleanliness: 100 }]
			userStore.currentUser = { nextcloudUserId: 'mom', contributionMinor: 4300, wallet: { bookedMinor: 6400, availableMinor: 6400 } }
			api.post.mockResolvedValue(undoFixture('mom'))

			const result = await store.undoRoomTaskCompletion(92, 1)

			// One request — the targeted correction with its receipt.
			expect(api.post).toHaveBeenCalledTimes(1)
			expect(api.post).toHaveBeenCalledWith('/api/v1/completions/92/undo', {
				commandId: expect.any(String),
				expectedVersion: 1,
				reasonCode: null,
			})
			expect(api.put).not.toHaveBeenCalled()

			// The restored server state reconciles every owning store…
			expect(store.roomTasks[0].isActive).toBe(true)
			expect(store.roomTasks[0].lastCompleted).toBeNull()
			expect(store.roomTasks[0].assignees).toEqual(['mom'])
			expect(store.dailyTasks[0].roomTask.isActive).toBe(true)
			expect(roomsStore.rooms[0].cleanliness).toBe(70)
			expect(userStore.currentUser.contributionMinor).toBe(4000)
			expect(userStore.currentUser.wallet.bookedMinor).toBe(4000)

			// …and the TodayView restore contract carries the final row.
			const uncompleted = emit.mock.calls.find(([event]) => event === 'chorestrike:task-uncompleted')
			expect(uncompleted).toBeDefined()
			expect(uncompleted[1].roomTaskId).toBe(7)
			expect(uncompleted[1].roomTask.isActive).toBe(true)
			expect(result.roomTask.isActive).toBe(true)
		})

		it('treats the no-op undo (undone: false, null own wallet) as a zero side-effect success', async () => {
			const roomsStore = useRoomsStore()
			const userStore = useUserStore()
			userStore.currentUser = { nextcloudUserId: 'mom', contributionMinor: 4300, wallet: { bookedMinor: 6400 } }
			store.roomTasks = [{ id: 8, roomId: 10, isActive: true }]
			roomsStore.rooms = [{ id: 10, cleanliness: 70 }]
			api.post.mockResolvedValue({
				completionId: 93,
				roomTask: { id: 8, isActive: true, lastCompleted: null },
				room: { id: 10, cleanliness: 70 },
				task: { id: 5 },
				rewards: {
					completion: { id: 93, version: 0, totalEnergy: 3, undoneAt: '2026-09-06T11:00:00+00:00' },
					wallet: null,
					contributionMinor: null,
				},
				undone: false,
			})

			const result = await store.undoRoomTaskCompletion(93, 0)

			expect(result.roomTask.id).toBe(8)
			expect(roomsStore.rooms[0].cleanliness).toBe(70)
			expect(userStore.currentUser.contributionMinor).toBe(4300)
		})

			it('propagates failures', async () => {
				api.post.mockRejectedValue(new Error('Offline'))

				await expect(store.undoRoomTaskCompletion(1)).rejects.toThrow('Offline')
				expect(store.error).toBe('Offline')
			})
		})

			describe('WP3 §3.6 completion correction reads/writes', () => {
			it('fetchCompletion reads the viewer-safe completion model', async () => {
				const model = {
					id: 92,
					version: 1,
					allocationRevision: 2,
					canCorrect: true,
					allocation: [{ userId: 'mom', displayName: 'Mom', sharePct: 100, energyMinor: 300, coinMinor: 3000 }],
					history: [],
				}
				api.get.mockResolvedValue(model)

				const result = await store.fetchCompletion(92)

				expect(api.get).toHaveBeenCalledWith('/api/v1/completions/92')
				expect(result).toEqual(model)
			})

			it('attributeCompletion sends the receipt-corrected split and reconciles the payload', async () => {
				const userStore = useUserStore()
				userStore.currentUser = { nextcloudUserId: 'mom', contributionMinor: 3000, wallet: { bookedMinor: 3000 } }
				store.roomTasks = [{ id: 7, roomId: 10, isActive: true, assignees: ['mom'] }]
				api.put.mockResolvedValue({
					completionId: 92,
					roomTask: { id: 7, isActive: true, lastCompleted: '2026-09-06T10:00:00+00:00' },
					rewards: {
						completion: { id: 92, version: 2, allocationRevision: 3, totalEnergy: 3 },
						wallet: { bookedMinor: 1500, reservedMinor: 0, availableMinor: 1500, fundingHold: false },
						contributionMinor: 1500,
					},
				})

				const result = await store.attributeCompletion(92, {
					participants: [{ userId: 'mom', sharePct: 50 }, { userId: 'dad', sharePct: 50 }],
					expectedVersion: 1,
					reasonCode: 'wrong_split',
				})

				expect(api.put).toHaveBeenCalledTimes(1)
				expect(api.put).toHaveBeenCalledWith('/api/v1/completions/92/attribution', {
					commandId: expect.any(String),
					expectedVersion: 1,
					participants: [{ userId: 'mom', sharePct: 50 }, { userId: 'dad', sharePct: 50 }],
					allocationReviewed: true,
					reasonCode: 'wrong_split',
				})

				// The completed state never flips; the own wallet re-derives
				// from the corrected payload.
				expect(result.completionId).toBe(92)
				expect(store.roomTasks[0].isActive).toBe(true)
				expect(userStore.currentUser.contributionMinor).toBe(1500)
			})

			it('attributeCompletion propagates a 409 without mutating state (draft stays with the caller)', async () => {
				const conflict = new Error('The completion changed since it was displayed')
				conflict.status = 409
				api.put.mockRejectedValue(conflict)
				store.roomTasks = [{ id: 7, isActive: true }]

				await expect(store.attributeCompletion(92, {
					participants: [{ userId: 'mom', sharePct: 100 }],
					expectedVersion: 1,
				})).rejects.toThrow('changed since it was displayed')

				expect(store.error).toBe('The completion changed since it was displayed')
				expect(store.roomTasks[0].isActive).toBe(true)
				expect(store.pendingAttributions).toEqual({})
			})

			it('replays the same attribution UUID and frozen payload after a lost response and a refetch', async () => {
				const participants = [{ userId: 'mom', sharePct: 60 }, { userId: 'dad', sharePct: 40 }]
				const offline = new Error('response lost after commit')
				api.put.mockRejectedValueOnce(offline)
				api.get.mockResolvedValueOnce({ id: 92, version: 2, allocationRevision: 3 })
				api.put.mockResolvedValueOnce({ completionId: 92, replay: true })

				await expect(store.attributeCompletion(92, { participants, expectedVersion: 1 })).rejects.toBe(offline)
				participants[0].sharePct = 99
				await store.fetchCompletion(92)
				await store.attributeCompletion(92, {
					participants: [{ userId: 'mom', sharePct: 60 }, { userId: 'dad', sharePct: 40 }],
					expectedVersion: 1,
				})

				const first = api.put.mock.calls[0][1]
				const replay = api.put.mock.calls[1][1]
				expect(first.commandId).toMatch(/^[0-9a-f-]{36}$/i)
				expect(replay).toEqual(first)
				expect(store.pendingAttributions).toEqual({})
			})

			it('blocks a changed draft while an uncertain attribution command is pending', async () => {
				api.put.mockRejectedValueOnce(Object.assign(new Error('server unavailable'), { status: 503 }))
				await expect(store.attributeCompletion(92, {
					participants: [{ userId: 'mom', sharePct: 100 }], expectedVersion: 1,
				})).rejects.toThrow('server unavailable')
				await expect(store.attributeCompletion(92, {
					participants: [{ userId: 'dad', sharePct: 100 }], expectedVersion: 2,
				})).rejects.toMatchObject({ code: 'PENDING_ATTRIBUTION' })
				expect(api.put).toHaveBeenCalledTimes(1)
				store.reset()
				expect(store.pendingAttributions).toEqual({})
			})
		})

		describe('deleteRoomTask', () => {
			it('deletes task', async () => {
				store.roomTasks = [{ id: 1 }, { id: 2 }]
				api.delete.mockResolvedValue(undefined)

				await store.deleteRoomTask(1)

				expect(store.roomTasks).toHaveLength(1)
			})

			it('also removes a deleted finished task from the inactive read', async () => {
				store.inactiveRoomTasks = [{ id: 3, isActive: false }, { id: 4, isActive: false }]
				api.delete.mockResolvedValue(undefined)

				await store.deleteRoomTask(3)

				expect(store.finishedRoomTasks.map(row => row.id)).toEqual([4])
			})
		})

		describe('fetchInactiveHouseRoomTasks (CS-PLAN-084 D-084-07)', () => {
			it('reads with activeOnly=false and keeps only finished rows apart from the active set', async () => {
				const active = [{ id: 1, isActive: true }]
				store.roomTasks = active
				api.get.mockResolvedValue([{ id: 1, isActive: true }, { id: 5, isActive: false }])

				const result = await store.fetchInactiveHouseRoomTasks()

				expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks', { params: { activeOnly: false } })
				expect(result).toEqual([{ id: 5, isActive: false }])
				expect(store.roomTasks).toEqual(active)
				expect(store.inactiveRoomTasks).toEqual([{ id: 5, isActive: false }])
				expect(store.houseLoaded).toBe(false)
			})

			it('drops a superseded read and rethrows failures', async () => {
				let releaseFirst
				api.get.mockImplementationOnce(() => new Promise(resolve => { releaseFirst = resolve }))
				api.get.mockResolvedValueOnce([{ id: 6, isActive: false }])
				const first = store.fetchInactiveHouseRoomTasks()
				await store.fetchInactiveHouseRoomTasks()
				releaseFirst([{ id: 5, isActive: false }])
				await first
				expect(store.inactiveRoomTasks).toEqual([{ id: 6, isActive: false }])

				api.get.mockRejectedValueOnce(new Error('down'))
				await expect(store.fetchInactiveHouseRoomTasks()).rejects.toThrow('down')
				expect(store.inactiveRoomTasks).toEqual([{ id: 6, isActive: false }])
			})

			it('lists rows finished since the read first, once, and clears on reset', () => {
				store.roomTasks = [{ id: 1, isActive: true }, { id: 2, isActive: false, nextDue: 'new' }]
				store.inactiveRoomTasks = [{ id: 2, isActive: false, nextDue: 'old' }, { id: 3, isActive: false }]

				expect(store.finishedRoomTasks).toEqual([
					{ id: 2, isActive: false, nextDue: 'new' },
					{ id: 3, isActive: false },
				])

				store.reset()
				expect(store.inactiveRoomTasks).toEqual([])
			})
		})

		describe('clearError', () => {
			it('clears error', () => {
				store.error = 'Some error'
				store.clearError()
				expect(store.error).toBeNull()
			})
		})

		describe('reset', () => {
			it('resets state', () => {
				store.roomTasks = [{ id: 1 }]
				store.loading = true
				store.error = 'Error'

				store.reset()

				expect(store.roomTasks).toEqual([])
				expect(store.loading).toBe(false)
				expect(store.error).toBeNull()
			})

			it('drops the just-completed marks', () => {
				store.markJustCompleted(1)

				store.reset()

				expect(store.wasJustCompleted(1)).toBe(false)
			})
		})

	describe('bonus and sleeping tasks (CS-PLAN-091 WP-B4)', () => {
		const bonusRow = (over = {}) => ({
			roomTask: { id: 40, roomId: 10, isActive: true },
			task: { id: 9, name: 'Empty the dishwasher' },
			room: { id: 10, name: 'Kitchen' },
			assignees: [],
			creditedToday: ['kid'],
			cycle: { state: 'bonus', expectedVersion: 2 },
			...over,
		})

		it('reads the bonus rows into their own slice and drops a superseded read', async () => {
			let releaseFirst
			api.get.mockReturnValueOnce(new Promise((resolve) => {
				releaseFirst = resolve
			})).mockResolvedValueOnce([bonusRow()])

			const first = store.fetchBonusTasks()
			await store.fetchBonusTasks()
			releaseFirst([])
			await first

			expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks/bonus')
			expect(store.bonusTasks).toEqual([bonusRow()])
			expect(store.bonusLoaded).toBe(true)
			expect(store.dailyTasks).toEqual([])
		})

		it('completes a bonus task with its version alone and marks whom it counted for', async () => {
			store.bonusTasks = [bonusRow()]
			api.get.mockResolvedValue({})
			api.post.mockResolvedValue({
				completionId: 91,
				roomTask: { id: 40, roomId: 10, isActive: true },
				cycle: { state: 'bonus', expectedVersion: 3 },
				rewards: { completion: { id: 91, version: 0 }, participants: [{ userId: 'mom', sharePct: 100 }, { userId: null, sharePct: 0 }] },
				replay: false,
			})

			await store.completeRoomTask(40)

			expect(api.post).toHaveBeenCalledWith('/api/v1/room-tasks/40/complete', { commandId: expect.any(String), expectedVersion: 2 })
			expect(store.bonusTasks[0].creditedToday).toEqual(['kid', 'mom'])
			expect(store.bonusTasks[0].cycle).toEqual({ state: 'bonus', expectedVersion: 3 })
		})

		it('targets a sleeping task by its version: completing it wakes it', async () => {
			store.roomTasks = [{ id: 7, roomId: 10, isActive: true, cycle: { state: 'asleep', expectedVersion: 6, wakeOn: null } }]
			api.get.mockResolvedValue({})
			api.post.mockResolvedValue({
				completionId: 92,
				roomTask: { id: 7, roomId: 10, isActive: true },
				cycle: { cycleKey: 'c92', expectedVersion: 8, state: 'upcoming' },
				rewards: { completion: { id: 92, version: 0 }, participants: [] },
			})

			expect(store.completionTargetOf(7)).toEqual({ state: 'asleep', expectedVersion: 6, wakeOn: null })
			await store.completeRoomTask(7)

			expect(api.post).toHaveBeenCalledWith('/api/v1/room-tasks/7/complete', { commandId: expect.any(String), expectedVersion: 6 })
			expect(store.roomTasks[0].cycle.cycleKey).toBe('c92')
		})

		it('rereads the bonus rows with the other rows, and after a deleted bonus entry', async () => {
			store.bonusTasks = [bonusRow()]
			store.bonusLoaded = true
			api.get.mockResolvedValue([bonusRow({ creditedToday: [] })])

			await store.refreshDerivedProjections()
			expect(api.get).not.toHaveBeenCalled()

			api.post.mockResolvedValue({ roomTask: { id: 40, roomId: 10, isActive: true }, cycle: { state: 'bonus', expectedVersion: 4 }, undone: true })
			await store.undoRoomTaskCompletion(91, 0)
			await flushPromises()

			expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks/bonus')
			expect(api.get).toHaveBeenCalledTimes(1)
			expect(store.bonusTasks[0].creditedToday).toEqual([])
		})

		it('rereads whom a bonus row paid after the owner changes the people of its entry', async () => {
			store.bonusTasks = [bonusRow()]
			store.bonusLoaded = true
			expect([store.isBonusTask(40), store.isBonusTask(41)]).toEqual([true, false])
			api.put.mockResolvedValue({ roomTask: { id: 40, roomId: 10, isActive: true }, rewards: { completion: { id: 91, version: 1 }, participants: [] } })
			api.get.mockResolvedValue([bonusRow({ creditedToday: ['dad'] })])

			await store.attributeCompletion(91, { participants: [{ userId: 'dad', sharePct: 100 }], expectedVersion: 0 })
			await flushPromises()

			expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks/bonus')
			expect(store.bonusTasks[0].creditedToday).toEqual(['dad'])
		})

		it('forgets the bonus rows on a reset', () => {
			store.bonusTasks = [bonusRow()]
			store.bonusLoaded = true

			store.reset()

			expect(store.bonusTasks).toEqual([])
			expect(store.bonusLoaded).toBe(false)
		})
	})

	describe('fetchFilteredDailyTasks', () => {
		it('fetches filtered daily tasks into the dedicated dailyTasks slice', async () => {
			const mockTasks = [
				{ roomTask: { id: 1, roomId: 10 }, task: { id: 1, name: 'Task 1' }, room: { id: 10, name: 'Kitchen' } },
				{ roomTask: { id: 2, roomId: 10 }, task: { id: 2, name: 'Task 2' }, room: { id: 10, name: 'Kitchen' } },
			]
			api.get.mockResolvedValue({ rows: mockTasks, load: null })

			const result = await store.fetchFilteredDailyTasks()

			expect(result).toEqual(mockTasks)
			expect(store.dailyTasks).toHaveLength(2)
			expect(store.dailyTasks[0].roomTask.id).toBe(1)
		})

		it('keeps the viewer\'s load of the day that the read answers with its rows (RF-091-14)', async () => {
			const load = { userId: 'mom', day: '2026-11-25', budget: 6, placed: 4, doneMinor: 150, preferred: false, absent: false }
			expect(store.dailyLoad).toBeNull()
			api.get.mockResolvedValueOnce({ rows: [], load })

			await store.fetchFilteredDailyTasks()
			expect(store.dailyLoad).toEqual(load)

			// A viewer the plan does not know has none; a reset forgets it.
			api.get.mockResolvedValueOnce({ rows: [], load: null })
			await store.fetchFilteredDailyTasks()
			expect(store.dailyLoad).toBeNull()

			store.dailyLoad = load
			store.reset()
			expect(store.dailyLoad).toBeNull()
		})

		it('keeps the shared roomTasks list untouched (no Today bleed)', async () => {
			store.roomTasks = [{ id: 5, name: 'Room task' }]
			const mockTasks = [
				{ roomTask: { id: 1, name: 'Today task' }, task: { id: 1 }, room: { id: 10 } },
			]
			api.get.mockResolvedValue({ rows: mockTasks, load: null })

			await store.fetchFilteredDailyTasks()

			expect(store.roomTasks).toHaveLength(1)
			expect(store.roomTasks[0].id).toBe(5)
		})

		it('throws error on failed request', async () => {
			api.get.mockRejectedValue(new Error('API error'))

			await expect(store.fetchFilteredDailyTasks()).rejects.toThrow('API error')
		})

		it('a superseded older daily response never overwrites the newer result (§3.4)', async () => {
			let resolveFirst
			api.get.mockImplementationOnce(() => new Promise((resolve) => { resolveFirst = resolve }))
			api.get.mockResolvedValueOnce({ rows: [{ roomTask: { id: 2 } }], load: { placed: 2, budget: 6 } })

			const first = store.fetchFilteredDailyTasks()
			await store.fetchFilteredDailyTasks()
			resolveFirst({ rows: [{ roomTask: { id: 1 } }], load: { placed: 9, budget: 6 } })
			await first

			expect(store.dailyTasks).toEqual([{ roomTask: { id: 2 } }])
			expect(store.dailyLoad.placed).toBe(2)
		})

		it('embedded assignees ride the payload (D4: My Day keeps canonical sets)', async () => {
			const mockTasks = [
				{ roomTask: { id: 1 }, task: { id: 1 }, room: { id: 10 }, assignees: ['dad'] },
			]
			api.get.mockResolvedValue({ rows: mockTasks, load: null })

			await store.fetchFilteredDailyTasks()

			expect(store.dailyTasks[0].assignees).toEqual(['dad'])
		})
	})

	// CS-PLAN-091 WP-B6: the one form's store posts; these place its answers.
	describe('addCreatedRoomTask', () => {
		it('adds the created room task with its canonical assignees and caches the definition once', () => {
			const tasksStore = useTasksStore()
			tasksStore.tasks.push({ id: 7, name: 'Old name' })
			store.roomTasks = []
			store.houseLoaded = true
			const refresh = jest.spyOn(store, 'refreshDerivedProjections').mockResolvedValue(undefined)

			store.addCreatedRoomTask({
				task: { id: 7, name: 'Dishes' },
				roomTask: { id: 42, roomId: 3, taskId: 7 },
				assignees: ['mom', 'dad'],
				cycle: { state: 'upcoming', cycleKey: 'c:2026-11-24', expectedVersion: 1 },
			})

			expect(store.roomTasks).toEqual([{ id: 42, roomId: 3, taskId: 7, assignees: ['mom', 'dad'], cycle: { state: 'upcoming', cycleKey: 'c:2026-11-24', expectedVersion: 1 } }])
			expect(tasksStore.tasks.filter(t => t.id === 7)).toEqual([{ id: 7, name: 'Dishes' }])
			expect(store.houseStale).toBe(true)
			// A new task counts in its room: the rooms read again (ADR-024).
			expect(refresh).toHaveBeenCalledWith({ rooms: true })
		})

		it('stores an empty assignee set when the answer names none', () => {
			store.roomTasks = []

			store.addCreatedRoomTask({ task: { id: 8, name: 'Mop' }, roomTask: { id: 43, roomId: 3, taskId: 8 } })

			expect(store.roomTasks[0].assignees).toEqual([])
			expect(store.roomTasks[0].cycle).toBeNull()
		})

		it('makes the new row a command target at once: its first edit sends the version the create answered (final review of CS-PLAN-091)', () => {
			store.roomTasks = []

			store.addCreatedRoomTask({
				task: { id: 9, name: 'Windows' },
				roomTask: { id: 44, roomId: 3, taskId: 9 },
				assignees: [],
				cycle: { state: 'upcoming', cycleKey: 'c:2026-11-25', expectedVersion: 1 },
			})

			expect(store.completionTargetOf(44)).toEqual(expect.objectContaining({ cycleKey: 'c:2026-11-25', expectedVersion: 1 }))
		})

		// BUG-UX-016: a read that started before the creation lands after it.
		describe('a read in flight when the task is created', () => {
			const created = { task: { id: 9, name: 'Windows' }, roomTask: { id: 44, roomId: 3, taskId: 9 }, assignees: [] }
			const older = [{ id: 40, roomId: 3, taskId: 5, assignees: [] }]
			const fresh = [...older, { id: 44, roomId: 3, taskId: 9, assignees: [] }]

			beforeEach(() => {
				jest.spyOn(store, 'refreshDerivedProjections').mockResolvedValue(true)
			})

			it('drops the older house read and keeps the new row once the list is read again', async () => {
				let releaseOlder
				api.get.mockImplementationOnce(() => new Promise((resolve) => { releaseOlder = resolve }))
					.mockResolvedValueOnce(fresh)
				const olderRead = store.fetchHouseRoomTasks()

				store.addCreatedRoomTask(created)
				releaseOlder(older)
				await olderRead
				await flushPromises()

				expect(api.get).toHaveBeenCalledTimes(2)
				expect(store.roomTasks.map((roomTask) => roomTask.id)).toEqual([40, 44])
			})

			it('keeps the new row while the repeated read is still out', async () => {
				let releaseOlder
				api.get.mockImplementationOnce(() => new Promise((resolve) => { releaseOlder = resolve }))
					.mockImplementationOnce(() => new Promise(() => {}))
				const olderRead = store.fetchHouseRoomTasks()

				store.addCreatedRoomTask(created)
				releaseOlder(older)
				await olderRead

				expect(store.roomTasks.map((roomTask) => roomTask.id)).toEqual([44])
			})

			it('drops the older room read of the same room and reads it again', async () => {
				store.roomTasks = [...older]
				let releaseOlder
				api.get.mockImplementationOnce(() => new Promise((resolve) => { releaseOlder = resolve }))
					.mockResolvedValueOnce(fresh)
				const olderRead = store.fetchRoomTasks(3)

				store.addCreatedRoomTask(created)
				releaseOlder(older)
				await olderRead
				await flushPromises()

				expect(api.get).toHaveBeenLastCalledWith('/api/v1/room-tasks', { params: { roomId: 3, activeOnly: true } })
				expect(store.roomTasks.map((roomTask) => roomTask.id)).toEqual([40, 44])
			})

			it('reads nothing again when no read was out', () => {
				store.addCreatedRoomTask(created)

				expect(api.get).not.toHaveBeenCalled()
			})

			it('drops the older definition read and reads the definitions again', async () => {
				const tasksStore = useTasksStore()
				let releaseOlder
				api.get.mockImplementationOnce(() => new Promise((resolve) => { releaseOlder = resolve }))
					.mockResolvedValueOnce([{ id: 5, name: 'Dishes' }, { id: 9, name: 'Windows' }])
				const olderRead = tasksStore.fetchTasks()

				store.addCreatedRoomTask(created)
				releaseOlder([{ id: 5, name: 'Dishes' }])
				await olderRead
				await flushPromises()

				expect(tasksStore.tasks.map((task) => task.id)).toEqual([5, 9])
				expect(tasksStore.loading).toBe(false)
			})
		})
	})

	describe('applySavedRoomTask', () => {
		it('replaces the row in every slice, takes the fresh cycle and definition, and rereads the rows', () => {
			const refresh = jest.spyOn(store, 'refreshDerivedProjections').mockResolvedValue(undefined)
			const tasksStore = useTasksStore()
			tasksStore.tasks.push({ id: 5, name: 'Dishes' })
			store.roomTasks = [{ id: 1, roomId: 12, taskId: 5, assignees: ['mom'], cycle: cycleFixture() }]
			store.dailyTasks = [{ roomTask: { id: 1, roomId: 12 }, task: { id: 5 }, cycle: cycleFixture() }]
			const cycle = cycleFixture({ cycleKey: 'c60', expectedVersion: 4 })

			store.applySavedRoomTask({
				task: { id: 5, name: 'Wash up' },
				roomTask: { id: 1, roomId: 13, taskId: 5 },
				assignees: ['dad'],
				cycle,
			})

			expect(store.roomTasks[0]).toMatchObject({ id: 1, roomId: 13, assignees: ['dad'] })
			expect(store.dailyTasks[0].roomTask.roomId).toBe(13)
			expect(store.completionTargetOf(1)).toEqual(cycle)
			expect(tasksStore.getTaskById(5).name).toBe('Wash up')
			expect(refresh).toHaveBeenCalledTimes(1)
			// A changed rule, priority, visibility or room moves the derived cleanliness.
			expect(refresh).toHaveBeenCalledWith({ rows: true, rooms: true })
		})

		it('rereads every loaded list exactly once after a save: one refresh, which the in-flight guard cannot swallow', async () => {
			store.houseLoaded = true
			store.dueTodayLoaded = true
			store.overdueLoaded = true
			store.roomTasks = [
				{ id: 1, roomId: 12, taskId: 5, assignees: [], cycle: cycleFixture({ expectedVersion: 1 }) },
				{ id: 2, roomId: 13, taskId: 5, assignees: [], cycle: cycleFixture({ expectedVersion: 1 }) },
			]
			store.dailyTasks = [{ roomTask: { id: 2, roomId: 13 }, task: { id: 5, name: 'Dishes' }, cycle: cycleFixture({ expectedVersion: 1 }) }]
			// An all-rooms rule edit moved the cycle of the other room too.
			api.get.mockImplementation((path) => Promise.resolve(path.endsWith('filtered-daily')
				? { rows: [{ roomTask: { id: 2, roomId: 13 }, task: { id: 5, name: 'Wash up' }, cycle: cycleFixture({ expectedVersion: 2 }) }], load: null }
				: (path.endsWith('/room-tasks')
					? [1, 2].map((id) => ({ id, roomId: 11 + id, taskId: 5, assignees: [], cycle: cycleFixture({ expectedVersion: 2 }) }))
					: [])))

			store.applySavedRoomTask({ task: { id: 5, name: 'Wash up' }, roomTask: { id: 1, roomId: 12, taskId: 5 }, assignees: [], cycle: cycleFixture({ expectedVersion: 2 }) })
			await flushPromises()

			const reads = api.get.mock.calls.map(([path]) => path.replace('/api/v1/room-tasks', '') || '/')
			expect(reads.sort()).toEqual(['/', '/due-today', '/filtered-daily', '/overdue'])
			expect(store.completionTargetOf(2).expectedVersion).toBe(2)
			expect(store.dailyTasks[0].task.name).toBe('Wash up')
			expect(store.refreshFailed).toBe(false)
		})

		it('keeps the assignees the row itself carries when the answer has no separate set', () => {
			jest.spyOn(store, 'refreshDerivedProjections').mockResolvedValue(undefined)
			store.roomTasks = [{ id: 1, roomId: 12, taskId: 5, assignees: ['mom'] }]

			store.applySavedRoomTask({ task: { id: 5 }, roomTask: { id: 1, roomId: 12, taskId: 5, assignees: ['teen'] } })

			expect(store.roomTasks[0].assignees).toEqual(['teen'])
		})
	})

	describe('fetchRangeTasks', () => {
			it('calls the range endpoint and stores result', async () => {
				const mockData = {
					scheduled: [{ roomTask: { id: 1, nextDue: '2026-07-28' }, task: { name: 'T' }, room: { name: 'R' } }],
					completed: [{ roomTaskId: 2, taskName: 'Done', roomName: 'R', completedAt: '2026-07-29' }],
				}
				api.get.mockResolvedValue(mockData)

				const result = await store.fetchRangeTasks('2026-07-28', '2026-08-03')

				expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks/range', { params: { from: '2026-07-28', to: '2026-08-03' } })
				expect(result).toEqual(mockData)
				expect(store.rangeTasks.scheduled).toHaveLength(1)
				expect(store.rangeTasks.completed).toHaveLength(1)
				expect(store.rangeTasks.from).toBe('2026-07-28')
				expect(store.rangeTasks.to).toBe('2026-08-03')
			})

			it('sets error and rethrows on failure', async () => {
				api.get.mockRejectedValue(new Error('Network'))

				await expect(store.fetchRangeTasks('2026-07-28', '2026-08-03')).rejects.toThrow('Network')
				expect(store.error).toBe('Network')
			})

			it('a superseded older range response never overwrites the newer result (§3.4)', async () => {
				let resolveFirst
				api.get.mockImplementationOnce(() => new Promise((resolve) => { resolveFirst = resolve }))
				api.get.mockResolvedValueOnce({ scheduled: [{ roomTask: { id: 9 } }], completed: [] })

				const first = store.fetchRangeTasks('2026-07-28', '2026-08-03')
				await store.fetchRangeTasks('2026-07-28', '2026-08-03')
				resolveFirst({ scheduled: [{ roomTask: { id: 1 } }], completed: [] })
				await first

				expect(store.rangeTasks.scheduled).toEqual([{ roomTask: { id: 9 } }])
			})
		})

		describe('rangeTasksByDay', () => {
			it('groups scheduled by nextDue and completed by completedAt', () => {
				store.rangeTasks = {
					scheduled: [
						{ roomTask: { id: 1, nextDue: '2026-07-28T10:00:00' }, task: { name: 'A' }, room: { name: 'R' } },
						{ roomTask: { id: 2, nextDue: '2026-07-29T08:00:00' }, task: { name: 'B' }, room: { name: 'R' } },
					],
					completed: [
						{ roomTaskId: 3, taskName: 'C', roomName: 'R', completedAt: '2026-07-28T14:00:00' },
					],
					from: '2026-07-28',
					to: '2026-08-03',
				}

				const byDay = store.rangeTasksByDay
				expect(byDay['2026-07-28'].scheduled).toHaveLength(1)
				expect(byDay['2026-07-28'].completed).toHaveLength(1)
				expect(byDay['2026-07-29'].scheduled).toHaveLength(1)
			})

		it('returns empty object for empty range', () => {
			store.rangeTasks = { scheduled: [], completed: [], from: null, to: null }
			expect(store.rangeTasksByDay).toEqual({})
		})

		it('expands recurring tasks across their cycles', () => {
			store.rangeTasks = {
				scheduled: [
					{
						roomTask: { id: 1, nextDue: '2026-07-29T10:00:00' },
						task: { name: 'Dishes', recurrenceMode: 'recurring' },
						room: { name: 'Kitchen' },
						assignees: ['mom'],
						cycles: [
							{ date: '2026-07-29', cycleKey: 'd2026-07-29', windowStartOn: '2026-07-29', windowEndOn: '2026-07-29', current: true, late: false },
							{ date: '2026-07-30', cycleKey: null, windowStartOn: '2026-07-29', windowEndOn: '2026-07-31', current: false, late: false },
							{ date: '2026-07-31', cycleKey: null, windowStartOn: '2026-07-31', windowEndOn: '2026-07-31', current: false, late: false },
						],
					},
				],
				completed: [],
				from: '2026-07-29',
				to: '2026-08-04',
			}

			const byDay = store.rangeTasksByDay
			expect(byDay['2026-07-29'].scheduled).toHaveLength(1)
			expect(byDay['2026-07-30'].scheduled).toHaveLength(1)
			expect(byDay['2026-07-31'].scheduled).toHaveLength(1)
			// Each bucketed item carries its planned day and the server's mark.
			expect(byDay['2026-07-30'].scheduled[0].dueDate).toBe('2026-07-30')
			expect(byDay['2026-07-30'].scheduled[0].task.name).toBe('Dishes')
			expect(byDay['2026-07-30'].scheduled[0].late).toBe(false)
			// The calendar's list names whose work it is and the window of the day's cycle.
			expect(byDay['2026-07-30'].scheduled[0]).toMatchObject({ assignees: ['mom'], windowStartOn: '2026-07-29', windowEndOn: '2026-07-31' })
		})

		// CR-084-01: the overdue mark is per day entry, straight from the
		// server's cycles — not "planned day < today".
		it('carries the late mark of the current cycle', () => {
			store.rangeTasks = {
				scheduled: [
					{
						roomTask: { id: 1, nextDue: '2026-07-29T00:00:00' },
						task: { name: 'Dishes' },
						room: { name: 'Kitchen' },
						cycles: [
							{ date: '2026-07-28', cycleKey: 'd2026-07-28', current: true, late: true },
							{ date: '2026-07-29', cycleKey: null, current: false, late: false },
							{ date: '2026-07-30', cycleKey: null, current: false, late: false },
						],
					},
				],
				completed: [],
				from: '2026-07-27',
				to: '2026-08-02',
			}

			const byDay = store.rangeTasksByDay
			expect(byDay['2026-07-28'].scheduled[0]).toMatchObject({ dueDate: '2026-07-28', late: true })
			expect(byDay['2026-07-29'].scheduled[0]).toMatchObject({ dueDate: '2026-07-29', late: false })
			expect(byDay['2026-07-30'].scheduled[0]).toMatchObject({ dueDate: '2026-07-30', late: false })
		})

		it('falls back to nextDue when the row carries no cycles', () => {
			store.rangeTasks = {
				scheduled: [
					{ roomTask: { id: 1, nextDue: '2026-07-29T10:00:00' }, task: { name: 'A' }, room: { name: 'R' } },
				],
				completed: [],
				from: null,
				to: null,
			}

			const byDay = store.rangeTasksByDay
			expect(byDay['2026-07-29'].scheduled).toHaveLength(1)
			expect(byDay['2026-07-29'].scheduled[0]).toMatchObject({ assignees: [], windowStartOn: null, windowEndOn: null })
		})
		})

		describe('reset clears rangeTasks', () => {
			it('resets rangeTasks to initial state', () => {
				store.rangeTasks = { scheduled: [{ id: 1 }], completed: [{ id: 2 }], from: '2026-01-01', to: '2026-01-07' }
				store.reset()
				expect(store.rangeTasks).toEqual({ scheduled: [], completed: [], from: null, to: null })
			})
		})
	})

	// CS-PLAN-066: canonical payloads, D2 count projections, D3 coordinated
	// reconciliation, D5 title event, and §3.3 request generations.
	describe('WP7 — canonical state (CS-PLAN-066)', () => {
		describe('count projections (D2)', () => {
			it('fetchDueTodayTasks stores the complete viewer-visible enriched result', async () => {
				const rows = [
					{ roomTask: { id: 1, isActive: true }, task: { id: 1 }, room: { id: 10 }, assignees: ['mom'] },
				]
				api.get.mockResolvedValue(rows)

				const result = await store.fetchDueTodayTasks()

				expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks/due-today', {})
				expect(result).toEqual(rows)
				expect(store.dueTodayTasks).toEqual(rows)
				expect(store.dueTodayLoaded).toBe(true)
				expect(store.dueTodayStale).toBe(false)
			})

			it('fetchOverdueTasks stores the complete viewer-visible enriched result', async () => {
				const rows = [
					{ roomTask: { id: 2, isActive: true }, task: { id: 2 }, room: { id: 10 }, assignees: [] },
				]
				api.get.mockResolvedValue(rows)

				await store.fetchOverdueTasks()

				expect(store.overdueTasks).toEqual(rows)
				expect(store.overdueLoaded).toBe(true)
			})

			it('a superseded older count response never overwrites the newer one', async () => {
				let resolveFirst
				api.get.mockImplementationOnce(() => new Promise((resolve) => { resolveFirst = resolve }))
				api.get.mockResolvedValueOnce([{ roomTask: { id: 2, isActive: true } }])

				const first = store.fetchDueTodayTasks()
				await store.fetchDueTodayTasks()
				resolveFirst([{ roomTask: { id: 1, isActive: true } }])
				await first

				expect(store.dueTodayTasks).toEqual([{ roomTask: { id: 2, isActive: true } }])
			})
		})

		describe('per-room request generations (§3.3)', () => {
			it('valid parallel sibling room loads both land', async () => {
				api.get.mockImplementation((_url, config) => {
					const roomId = config.params.roomId
					return Promise.resolve([{ id: roomId * 100, roomId, isActive: true }])
				})

				await Promise.all([store.fetchRoomTasks(1), store.fetchRoomTasks(2)])

				expect(store.roomTasks.map(rt => rt.id).sort()).toEqual([100, 200])
			})

			it('a superseded same-room response never overwrites the newer one', async () => {
				let resolveFirst
				api.get.mockImplementationOnce(() => new Promise((resolve) => { resolveFirst = resolve }))
				api.get.mockResolvedValueOnce([{ id: 2, roomId: 10 }])

				const first = store.fetchRoomTasks(10)
				await store.fetchRoomTasks(10)
				resolveFirst([{ id: 1, roomId: 10 }])
				await first

				expect(store.roomTasks.map(rt => rt.id)).toEqual([2])
			})

			it('reset during an in-flight read discards the late result', async () => {
				let resolveFetch
				api.get.mockImplementation(() => new Promise((resolve) => { resolveFetch = resolve }))

				const pending = store.fetchRoomTasks(10)
				store.reset()
				resolveFetch([{ id: 1, roomId: 10 }])
				await pending

				expect(store.roomTasks).toEqual([])
			})

			it('a finishing read only clears loading when it is the last in-flight one', async () => {
				let resolveSecond
				api.get.mockResolvedValueOnce([{ id: 1, roomId: 1 }])
				api.get.mockImplementationOnce(() => new Promise((resolve) => { resolveSecond = resolve }))

				const first = store.fetchRoomTasks(1)
				const second = store.fetchRoomTasks(2)

				await first
				// The second read is still in flight — loading must stay on.
				expect(store.loading).toBe(true)

				resolveSecond([{ id: 2, roomId: 2 }])
				await second
				expect(store.loading).toBe(false)
			})
		})

		describe('completion title handoff (§3.4)', () => {
			it('passes the computed newTitle to the existing event exactly once after the titles store re-sync', async () => {
				const { emit } = await import('@nextcloud/event-bus')
				const titlesStore = useTitlesStore()
				titlesStore.lastHouseUserId = 5
				const invalidateSpy = jest.spyOn(titlesStore, 'invalidate').mockResolvedValue(undefined)

				const eventOrder = []
				emit.mockImplementation((event) => {
					if (event === 'chorestrike:title-unlocked') {
						eventOrder.push('title-unlocked')
					}
				})
				invalidateSpy.mockImplementation(async () => {
					eventOrder.push('invalidate')
				})

				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				api.post.mockResolvedValue({
					roomTask: { id: 1, isActive: false },
					rewards: { coins: 5, newTitle: { pack: 'sparkling', labelKey: 'titles.sparkling.bronze', tierIndex: 0 } },
				})

				await store.completeRoomTask(1)

				expect(invalidateSpy).toHaveBeenCalledTimes(1)
				const titleEvents = emit.mock.calls.filter(([event]) => event === 'chorestrike:title-unlocked')
				expect(titleEvents).toHaveLength(1)
				expect(titleEvents[0][1]).toEqual({
					pack: 'sparkling',
					labelKey: 'titles.sparkling.bronze',
					tierIndex: 0,
				})
				// Titles store re-sync lands BEFORE consumers read it.
				expect(eventOrder).toEqual(['invalidate', 'title-unlocked'])
				emit.mockReset()
			})

			it('a titles re-sync failure never fails the committed completion (D3)', async () => {
				const titlesStore = useTitlesStore()
				titlesStore.lastHouseUserId = 5
				jest.spyOn(titlesStore, 'invalidate').mockRejectedValue(new Error('offline'))

				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				api.post.mockResolvedValue({
					roomTask: { id: 1, isActive: false },
					rewards: { coins: 5, newTitle: { pack: 'p', labelKey: 'k', tierIndex: 1 } },
				})

				const data = await store.completeRoomTask(1)
				expect(data.roomTask.isActive).toBe(false)
			})

			it('a null newTitle emits no unlock event', async () => {
				const { emit } = await import('@nextcloud/event-bus')
				store.roomTasks = [{ id: 1, isActive: true, cycle: cycleFixture() }]
				api.post.mockResolvedValue({
					roomTask: { id: 1, isActive: false },
					rewards: { coins: 5, newTitle: null },
				})

				await store.completeRoomTask(1)

				expect(emit.mock.calls.filter(([event]) => event === 'chorestrike:title-unlocked')).toHaveLength(0)
				emit.mockReset()
			})
		})

		describe('definition reconciliation (§3.2)', () => {
			it('the returned definition merges into the definitions store by its separate ID', async () => {
				const tasksStore = useTasksStore()
				tasksStore.tasks = [{ id: 5, name: 'Old name' }]
				store.roomTasks = [{ id: 1, taskId: 5, isActive: true, cycle: cycleFixture() }]
				api.post.mockResolvedValue(completionFixture())

				await store.completeRoomTask(1)

				expect(tasksStore.tasks).toHaveLength(1)
				expect(tasksStore.getTaskById(5)).toEqual({ id: 5 })
			})
		})

		describe('coordinated derived refresh (D3)', () => {
			it('rereads the loaded rooms when a write changed what counts in a room (ADR-024)', async () => {
				const roomsStore = useRoomsStore()
				roomsStore.rooms = [{ id: 3, floorId: 1, name: 'Kitchen', cleanliness: 29 }]
				api.get.mockResolvedValue([{ floor: { id: 1, name: 'Ground' }, rooms: [{ id: 3, floorId: 1, name: 'Kitchen', cleanliness: 64 }], stats: {} }])

				await store.refreshDerivedProjections()
				expect(api.get).not.toHaveBeenCalled()

				const ok = await store.refreshDerivedProjections({ rooms: true })

				expect(ok).toBe(true)
				expect(api.get.mock.calls).toEqual([['/api/v1/floors/with-rooms']])
				expect(roomsStore.rooms[0].cleanliness).toBe(64)
			})

			it('reads no rooms for a view that never loaded them, and reports a failed rooms read', async () => {
				const roomsStore = useRoomsStore()

				expect(await store.refreshDerivedProjections({ rooms: true })).toBe(true)
				expect(api.get).not.toHaveBeenCalled()

				roomsStore.rooms = [{ id: 3, floorId: 1, name: 'Kitchen', cleanliness: 29 }]
				api.get.mockRejectedValue(new Error('offline'))

				expect(await store.refreshDerivedProjections({ rooms: true })).toBe(false)
				expect(store.refreshFailed).toBe(true)
				expect(roomsStore.rooms[0].cleanliness).toBe(29)
			})

			it('rereads once more after a running refresh what writes asked for meanwhile', async () => {
				const roomsStore = useRoomsStore()
				roomsStore.rooms = [{ id: 3, floorId: 1, name: 'Kitchen', cleanliness: 29 }]
				store.dueTodayLoaded = true
				const reads = []
				api.get.mockImplementation((path) => new Promise((resolve) => { reads.push({ path, resolve }) }))

				const first = store.refreshDerivedProjections()
				expect(await store.refreshDerivedProjections({ rooms: true })).toBe(true)
				expect(await store.refreshDerivedProjections()).toBe(true)
				expect(reads.map(({ path }) => path)).toEqual(['/api/v1/room-tasks/due-today'])

				reads[0].resolve([])
				await first

				expect(store.countsRefreshing).toBe(true)
				expect(reads.slice(1).map(({ path }) => path).sort()).toEqual(['/api/v1/floors/with-rooms', '/api/v1/room-tasks/due-today'])
				reads[1].resolve([])
				reads[2].resolve([])
				await flushPromises()

				expect(store.countsRefreshing).toBe(false)
				expect(reads).toHaveLength(3)
			})

			it('repeats in the waiting refresh what failed in the running one', async () => {
				const roomsStore = useRoomsStore()
				roomsStore.rooms = [{ id: 3, floorId: 1, name: 'Kitchen', cleanliness: 29 }]
				let fail
				api.get.mockImplementationOnce(() => new Promise((resolve, reject) => { fail = reject }))
				api.get.mockResolvedValue([])

				const first = store.refreshDerivedProjections({ rooms: true })
				store.refreshDerivedProjections({ roomId: 3 })
				fail(new Error('offline'))

				expect(await first).toBe(false)
				await flushPromises()
				expect(api.get.mock.calls).toEqual([['/api/v1/floors/with-rooms'], ['/api/v1/floors/with-rooms']])
				expect(store.refreshFailed).toBe(false)
			})

			it('drops a waiting refresh when the house changes', async () => {
				store.dueTodayLoaded = true
				let finish
				api.get.mockImplementationOnce(() => new Promise((resolve) => { finish = resolve }))
				const first = store.refreshDerivedProjections()
				store.refreshDerivedProjections({ rooms: true })

				store.reset()
				finish([])
				await first

				expect(api.get).toHaveBeenCalledTimes(1)
			})

			it('rereads the rooms after a task was deleted', async () => {
				const refresh = jest.spyOn(store, 'refreshDerivedProjections').mockResolvedValue(true)
				store.roomTasks = [{ id: 1, roomId: 3 }]
				api.delete.mockResolvedValue({})

				await store.deleteRoomTask(1)

				expect(store.roomTasks).toEqual([])
				expect(refresh).toHaveBeenCalledWith({ rooms: true })
			})

			it('refreshes only the LOADED projections and reports the result', async () => {
				store.dueTodayLoaded = true
				store.overdueLoaded = false
				api.get.mockResolvedValue([])

				const ok = await store.refreshDerivedProjections()

				expect(ok).toBe(true)
				expect(api.get).toHaveBeenCalledTimes(1)
				expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks/due-today', {})
			})

			it('reads the load of Today again after a write and leaves its rows in place (RF-091-14)', async () => {
				const rows = [{ roomTask: { id: 1, isActive: false } }]
				store.dailyTasks = rows
				store.dailyLoad = { budget: 6, placed: 5, doneMinor: 0 }
				// The server no longer lists the finished row; the list keeps it for its undo.
				api.get.mockResolvedValue({ rows: [], load: { budget: 6, placed: 2, doneMinor: 300 } })

				const ok = await store.refreshDerivedProjections()

				expect(ok).toBe(true)
				expect(api.get.mock.calls).toEqual([['/api/v1/room-tasks/filtered-daily']])
				expect(store.dailyLoad).toEqual({ budget: 6, placed: 2, doneMinor: 300 })
				expect(store.dailyTasks).toEqual(rows)
			})

			it('reads no load while Today has none, and one daily read serves rows and load', async () => {
				store.dailyTasks = [{ roomTask: { id: 1 } }]
				api.get.mockResolvedValue({ rows: [], load: { budget: 6, placed: 0, doneMinor: 0 } })

				await store.refreshDerivedProjections()
				expect(api.get).not.toHaveBeenCalled()

				store.dailyLoad = { budget: 6, placed: 5, doneMinor: 0 }
				await store.refreshDerivedProjections({ rows: true })
				expect(api.get.mock.calls).toEqual([['/api/v1/room-tasks/filtered-daily']])
				expect(store.dailyTasks).toEqual([])
			})

			it('drops a load that a full daily read overtook, and reports a failed load read', async () => {
				store.dailyLoad = { budget: 6, placed: 5, doneMinor: 0 }
				let resolveLoad
				api.get.mockImplementationOnce(() => new Promise((resolve) => { resolveLoad = resolve }))
				api.get.mockResolvedValueOnce({ rows: [], load: { budget: 6, placed: 1, doneMinor: 0 } })

				const refresh = store.refreshDerivedProjections()
				await store.fetchFilteredDailyTasks()
				resolveLoad({ rows: [], load: { budget: 6, placed: 9, doneMinor: 0 } })
				await refresh
				expect(store.dailyLoad.placed).toBe(1)

				api.get.mockRejectedValueOnce(new Error('offline'))
				expect(await store.refreshDerivedProjections()).toBe(false)
				expect(store.refreshFailed).toBe(true)
				expect(store.dailyLoad.placed).toBe(1)
			})

			it('keeps a refreshed load that an older full daily read answers after (RF-091-14 review)', async () => {
				let resolveFull
				api.get.mockImplementationOnce(() => new Promise((resolve) => { resolveFull = resolve }))
				api.get.mockResolvedValueOnce({ rows: [], load: { budget: 6, placed: 1, doneMinor: 300 } })

				const full = store.fetchFilteredDailyTasks()
				store.dailyLoad = { budget: 6, placed: 4, doneMinor: 0 }
				await store.refreshDerivedProjections()
				resolveFull({ rows: [{ roomTask: { id: 1 } }], load: { budget: 6, placed: 4, doneMinor: 0 } })
				await full

				expect(store.dailyTasks).toEqual([{ roomTask: { id: 1 } }])
				expect(store.dailyLoad.placed).toBe(1)
			})

			it('takes the requested rows of a shown Today that has none (RF-091-14 review)', async () => {
				store.dailyTasks = []
				store.dailyLoad = { budget: 6, placed: 0, doneMinor: 0 }
				api.get.mockResolvedValue({ rows: [{ roomTask: { id: 7 } }], load: { budget: 6, placed: 2, doneMinor: 0 } })

				await store.refreshDerivedProjections({ rows: true })

				expect(api.get.mock.calls).toEqual([['/api/v1/room-tasks/filtered-daily']])
				expect(store.dailyTasks).toEqual([{ roomTask: { id: 7 } }])
				expect(store.dailyLoad.placed).toBe(2)
			})

			it('reads no load once Today is left, and a read in flight does not set it (RF-091-14 review)', async () => {
				let resolveLoad
				store.dailyLoad = { budget: 6, placed: 4, doneMinor: 0 }
				api.get.mockImplementationOnce(() => new Promise((resolve) => { resolveLoad = resolve }))

				const refresh = store.refreshDerivedProjections()
				store.forgetDailyLoad()
				resolveLoad({ rows: [], load: { budget: 6, placed: 1, doneMinor: 0 } })
				await refresh
				expect(store.dailyLoad).toBeNull()

				await store.refreshDerivedProjections()
				expect(api.get).toHaveBeenCalledTimes(1)
			})

			it('rereads the loaded row lists on request, and leaves them alone otherwise', async () => {
				store.houseLoaded = true
				store.dailyTasks = [{ roomTask: { id: 1 } }]
				api.get.mockImplementation((path) => Promise.resolve(path.endsWith('filtered-daily') ? { rows: [], load: null } : []))

				await store.refreshDerivedProjections()
				expect(api.get).not.toHaveBeenCalled()

				await store.refreshDerivedProjections({ rows: true })
				expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks', { params: { activeOnly: true } })
				expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks/filtered-daily')
				expect(store.houseStale).toBe(false)
			})

			it('rereads only the room when the house list is not loaded, and never an unloaded My Day', async () => {
				const fetchRoom = jest.spyOn(store, 'fetchRoomTasks').mockResolvedValue([])
				const fetchDaily = jest.spyOn(store, 'fetchFilteredDailyTasks')

				await store.refreshDerivedProjections({ rows: true, roomId: 12 })

				expect(fetchRoom).toHaveBeenCalledWith(12)
				expect(fetchDaily).not.toHaveBeenCalled()
			})

			it('a failed row reread stays stale and offers the retry', async () => {
				store.houseLoaded = true
				api.get.mockRejectedValueOnce(new Error('offline'))

				const ok = await store.refreshDerivedProjections({ rows: true })

				expect(ok).toBe(false)
				expect(store.houseStale).toBe(true)
				expect(store.refreshFailed).toBe(true)
			})

			it('a refresh failure keeps the committed action, marks projections stale, and offers a refresh-only retry', async () => {
				store.roomTasks = [{ id: 1, isActive: true, assignees: ['mom'], cycle: cycleFixture() }]
				store.dueTodayLoaded = true
				store.overdueLoaded = true
				api.post.mockResolvedValue({ roomTask: { id: 1, isActive: false }, rewards: { coins: 5 } })
				api.get.mockRejectedValueOnce(new Error('offline'))
				api.get.mockResolvedValueOnce([])

				const ok = await store.completeRoomTask(1).then(() => true, () => false)

				// The committed completion stays successful…
				expect(ok).toBe(true)
				expect(store.roomTasks[0].isActive).toBe(false)
				// …the failed projection is marked stale…
				expect(store.dueTodayStale).toBe(true)
				// …and the retry is a read-only re-run (no write replay).
				api.get.mockResolvedValue([])
				const retried = await store.refreshDerivedProjections()
				expect(retried).toBe(true)
				expect(store.refreshFailed).toBe(false)
				expect(api.post).toHaveBeenCalledTimes(1)
			})

			it('an instance mutation invalidates loaded counts and refreshes them', async () => {
				store.dueTodayLoaded = true
				store.dueTodayTasks = [{ roomTask: { id: 1, isActive: true } }]
				store.overdueLoaded = false
				api.delete.mockResolvedValue(undefined)
				api.get.mockResolvedValue([])

				await store.deleteRoomTask(1)

				expect(api.get).toHaveBeenCalledWith('/api/v1/room-tasks/due-today', {})
				expect(store.refreshFailed).toBe(false)
			})
		})
	})
})
