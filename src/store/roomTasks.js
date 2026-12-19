/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { emit } from '@nextcloud/event-bus'
import { defineStore } from 'pinia'
import { api } from '../services/api.js'
import { generateCommandId, rememberCommand, settleCommand } from '../utils/commandId.js'
import { dateKeyInZone } from '../utils/dateKeys.js'
import { logger } from '../utils/logger.js'
import { useGameStore } from './game.js'
import { useHouseStore } from './house.js'
import { useRoomsStore } from './rooms.js'
import { useTasksStore } from './tasks.js'
import { useTitlesStore } from './titles.js'
import { useUserStore } from './user.js'

/**
 * The calendar days of one range row with the server's per-day `late` mark
 * (CR-084-01): the planned day of the current cycle and of the cycles the
 * rule yields after it (ADR-021), else the projected due instant without a
 * mark (`late: null`).
 * Each day carries the window of its cycle, where the read named one.
 * @param {object} item Range row from GET /room-tasks/range.
 * @param {string} timezone IANA timezone of the household.
 * @return {Array<{date: string, late: ?boolean, windowStartOn: ?string, windowEndOn: ?string}>}
 */
function rangeDays(item, timezone) {
	if (Array.isArray(item.cycles) && item.cycles.length) {
		return item.cycles.map((cycle) => ({
			date: cycle.date,
			late: cycle.late === true,
			windowStartOn: cycle.windowStartOn ?? null,
			windowEndOn: cycle.windowEndOn ?? null,
		}))
	}
	return [{ date: dateKeyInZone(item.roomTask?.nextDue, timezone), late: null, windowStartOn: null, windowEndOn: null }]
}

/**
 * One refresh that rereads what both asked for. Of two rooms the later
 * one counts: it is the room that is open.
 * @param {?object} earlier The options of {@link refreshDerivedProjections} that wait already.
 * @param {object} later The options of the call that joins them.
 * @return {object}
 */
function mergeRefreshes(earlier, later) {
	return {
		rows: Boolean(earlier?.rows || later.rows),
		roomId: later.roomId ?? earlier?.roomId ?? null,
		bonus: Boolean(earlier?.bonus || later.bonus),
		rooms: Boolean(earlier?.rooms || later.rooms),
	}
}

/**
 * The work split a completion submits, normalized for comparison
 * (CR-084-02): participants sorted by user, `allocationReviewed` only where
 * the payload carries it (with participants). '' = the default split.
 * @param {object} [options] Completion options (see completeRoomTask).
 * @param {Array<{userId: string, sharePct: number}>} [options.participants] Explicit actual participants.
 * @param {boolean} [options.allocationReviewed] Reviewed deviation from the default split.
 * @return {string}
 */
function completionSplitKey({ participants, allocationReviewed } = {}) {
	if (!participants || participants.length === 0) {
		return ''
	}
	const sorted = [...participants]
		.map(({ userId, sharePct }) => [userId, sharePct])
		.sort(([a], [b]) => (a < b ? -1 : a > b ? 1 : 0))
	return JSON.stringify([sorted, Boolean(allocationReviewed)])
}

/**
 * The body of a completion command: the receipt of the shown target and,
 * only when the user reviewed an allocation different from the default
 * split, the actual work split (WP3).
 * @param {string} commandId The command UUID.
 * @param {object} target The shown cycle block.
 * @param {Array<{userId: string, sharePct: number}>} [participants] The reviewed split.
 * @param {boolean} [allocationReviewed] Whether the deviation was reviewed.
 * @return {object}
 */
function completionPayload(commandId, target, participants, allocationReviewed) {
	const payload = { commandId, expectedVersion: target.expectedVersion }
	if (target.cycleKey) {
		payload.cycleKey = target.cycleKey
	}
	if (participants && participants.length > 0) {
		payload.participants = participants
		payload.allocationReviewed = Boolean(allocationReviewed)
	}
	return payload
}

// Pending completions by room task id (WP-E): `{ request, splitKey }`. A
// promise is not serializable store state, so only the id set lives in
// `completingIds`.
const inFlightCompletions = new Map()

// How long a row keeps its completion feedback (CS-PLAN-090 WP-F); longer
// than the highlight in `styles/feedback.css`.
const JUST_COMPLETED_MS = 1500
const justCompletedTimers = new Map()

export const useRoomTasksStore = defineStore('roomTasks', {
	state: () => ({
		roomTasks: [],
		loading: false,
		error: null,
		rangeTasks: { scheduled: [], completed: [], from: null, to: null },
		// Today-view slice: keeps the child-aware filtered daily payload
		// separate so Today items never bleed into the shared flat list
		// consumed by TaskManager.
		dailyTasks: [],
		// The viewer's load of today as the daily read answers it
		// (`budget`, `placed`, `doneMinor`); null until it is read and
		// again once Today is left, so only a shown Today reads it again.
		dailyLoad: null,
		// The load's own read generation: a full daily read and a load
		// refresh each take one, and only the newest may set the load.
		dailyLoadSeq: 0,
		// CS-PLAN-091 WP-B4: the bonus tasks of Today — never due, so apart
		// from the daily list. Each row says whom it paid today.
		bonusTasks: [],
		bonusLoaded: false,
		bonusRequestSeq: 0,
		// CS-PLAN-066 (D2): dedicated due-today/overdue count projections.
		// They hold complete viewer-visible ENDPOINT results (enriched rows
		// `{roomTask, task, room, assignees}`) so counters stay truthful on
		// a cold start — a scoped room load or the child-limited daily
		// list can never masquerade as a count source.
		dueTodayTasks: [],
		overdueTasks: [],
		dueTodayLoaded: false,
		overdueLoaded: false,
		dueTodayStale: false,
		overdueStale: false,
		// D3 coordinated derived refresh: a committed action stays
		// successful even when an optional projection refetch fails — the
		// affected projections are marked stale and `refreshFailed` offers a
		// refresh-only retry (no write replay, no undo loss).
		refreshFailed: false,
		countsRefreshing: false,
		/** What writes asked to reread while a refresh ran; one more refresh reads it. */
		queuedRefresh: null,
		// CS-PLAN-065 §3.4 / CS-PLAN-066 §3.3: request-order protection.
		// Generations are scoped per resource/query so a stale sibling load
		// can never discard or overwrite a newer result.
		dailyRequestSeq: 0,
		rangeRequestSeq: 0,
		dueTodayRequestSeq: 0,
		overdueRequestSeq: 0,
		houseRequestSeq: 0,
		roomRequestSeqs: {},
		// The house and room reads in flight: a creation reads each again
		// instead of letting it land without the new row (BUG-UX-016).
		houseReadsInFlight: 0,
		roomReadsInFlight: {},
		// CS-PLAN-067 (D1/D3): house-wide instance projection state —
		// `fetchHouseRoomTasks` loads the whole house in ONE request and
		// replaces the instance set; loaded/stale metadata lets mutations
		// invalidate it without an extra fetch.
		houseLoaded: false,
		houseStale: false,
		// CS-PLAN-084 D-084-07: finished (inactive) room tasks, read on demand
		// for the TaskManager "Completed" filter. Kept apart so the active
		// instance set (`roomTasks`) is never replaced by the wider read.
		inactiveRoomTasks: [],
		inactiveRequestSeq: 0,
		// Shared in-flight read counter backing `loading` (CS-PLAN-066
		// §3.3): a finishing request may only clear the shared loading state
		// when it is the LAST in-flight one.
		pendingReads: 0,
		// RF-072-WP1-07: pending completion commands keyed by
		// `<roomTaskId>:<cycleKey>:<expectedVersion>` → commandId.
		// An uncertain-response retry (network failure, 5xx) reuses the SAME
		// command UUID so the server replays the original receipt instead of
		// conflicting on a new command against the fulfilled target. The
		// entry clears on a definitive response (success or 4xx).
		pendingCommands: {},
		// Attribution retries with an uncertain response must replay the
		// original command and its exact payload, even after a completion GET.
		pendingAttributions: {},
		// CS-PLAN-084 WP-E: room tasks whose completion request is in flight.
		// Every completion surface reads it (`isCompleting`) to block a
		// second submit; a concurrent call joins the pending request.
		completingIds: {},
		// CS-PLAN-090 WP-F: room tasks completed a moment ago. Their rows
		// show the completion feedback (`feedback.css`) while the mark is set.
		justCompletedIds: {},
	}),

	getters: {
		isCompleting: (state) => (roomTaskId) => state.completingIds[roomTaskId] === true,

		wasJustCompleted: (state) => (roomTaskId) => state.justCompletedIds[roomTaskId] === true,

		/**
		 * Whether a room task is one of the bonus rows of Today, whose
		 * `creditedToday` a correction can change.
		 *
		 * @param {object} state Pinia state
		 * @return {function(?number): boolean}
		 */
		isBonusTask: (state) => (roomTaskId) => state.bonusTasks.some((item) => item.roomTask?.id === roomTaskId),

		/**
		 * The shown target of a room task from any cached slice: the row's
		 * `cycle` block with the cycle key and the cycle version — the
		 * receipt of every command on the task (RF-091-09). A bonus task and
		 * a sleeping one have no cycle to name; their version alone is the
		 * receipt (completing a sleeping task wakes it, ADR-021 decision 7).
		 * Null when no such block is cached — a task that is done or shown
		 * from stale state (the caller surfaces a reload hint).
		 *
		 * @param {object} state Pinia state
		 * @return {function(number): ?object} `{ cycleKey?, expectedVersion, state }`
		 */
		completionTargetOf: (state) => (roomTaskId) => {
			for (const slice of [state.dailyTasks, state.bonusTasks, state.dueTodayTasks, state.overdueTasks, state.roomTasks]) {
				const row = slice.find((item) => (item.roomTask?.id ?? item.id) === roomTaskId)
				const cycle = row?.cycle ?? row?.roomTask?.cycle
				if (Number.isInteger(cycle?.expectedVersion) && (cycle.cycleKey || ['bonus', 'asleep'].includes(cycle.state))) {
					return cycle
				}
			}
			return null
		},

		/**
		 * Finished room tasks: the on-demand inactive read plus rows of the
		 * active set that became inactive since (newer local truth first).
		 * @param {object} state Pinia state
		 * @return {Array<object>}
		 */
		finishedRoomTasks: (state) => {
			const seen = new Set()
			return [...state.roomTasks.filter((roomTask) => !roomTask.isActive), ...state.inactiveRoomTasks]
				.filter((roomTask) => !seen.has(roomTask.id) && seen.add(roomTask.id))
		},

		roomTasksByRoom: (state) => {
			const tasksByRoom = {}
			state.roomTasks.forEach((roomTask) => {
				if (!tasksByRoom[roomTask.roomId]) {
					tasksByRoom[roomTask.roomId] = []
				}
				tasksByRoom[roomTask.roomId].push(roomTask)
			})
			return tasksByRoom
		},

		// CS-PLAN-066 (D2): the counters read the dedicated endpoint-backed
		// projections. Inactive rows are filtered defensively so a projection
		// never counts completed work between refreshes.
		totalOverdueTasks: (state) => {
			return state.overdueTasks.filter((item) => item.roomTask?.isActive).length
		},

		totalDueTodayTasks: (state) => {
			return state.dueTodayTasks.filter((item) => item.roomTask?.isActive).length
		},

		/**
		 * Group rangeTasks.scheduled by the house-local YYYY-MM-DD day key
		 * (CS-PLAN-057), expanding each task across its current and
		 * projected cycles. Backend `cycles` entries are already house-local
		 * day keys (service-side bucketing); fallback nextDue instants are
		 * converted via dateKeyInZone.
		 * @param {object} state Pinia state
		 * @return {{[date: string]: {scheduled: Array, completed: Array}}}
		 */
		rangeTasksByDay: (state) => {
			const houseStore = useHouseStore()
			const byDay = {}
			for (const item of state.rangeTasks.scheduled) {
				// Recurrence projection (D2): the task appears on the planned
				// day of each cycle the backend supplies (house-local keys).
				// Fall back to the single nextDue instant, bucketed in the
				// house TZ.
				const days = rangeDays(item, houseStore.timezone)

				for (const { date, late, windowStartOn, windowEndOn } of days) {
					if (!date) {
						continue
					}
					if (!byDay[date]) {
						byDay[date] = { scheduled: [], completed: [] }
					}
					byDay[date].scheduled.push({
						roomTask: item.roomTask,
						task: item.task,
						room: item.room,
						assignees: item.assignees ?? [],
						dueDate: date,
						late,
						windowStartOn,
						windowEndOn,
					})
				}
			}
			for (const item of state.rangeTasks.completed) {
				const day = dateKeyInZone(item.completedAt, houseStore.timezone)
				if (!day) {
					continue
				}
				if (!byDay[day]) {
					byDay[day] = { scheduled: [], completed: [] }
				}
				byDay[day].completed.push(item)
			}
			return byDay
		},
	},

	actions: {
		/** Begin a shared in-flight read (loading = at least one request). */
		_beginRead() {
			this.pendingReads++
			this.loading = true
		},

		/** End a shared in-flight read; only the last one clears loading. */
		_endRead() {
			this.pendingReads = Math.max(0, this.pendingReads - 1)
			if (this.pendingReads === 0) {
				this.loading = false
			}
		},

		/**
		 * Fetch room tasks for a room
		 * @param {number} roomId Room identifier to load tasks for.
		 * @param {boolean} activeOnly Whether to limit results to active tasks.
		 */
		async fetchRoomTasks(roomId, activeOnly = true) {
			// CS-PLAN-066 §3.3: the generation is scoped PER ROOM so two
			// valid parallel room loads can never discard each other.
			const seq = (this.roomRequestSeqs[roomId] ?? 0) + 1
			this.roomRequestSeqs = { ...this.roomRequestSeqs, [roomId]: seq }
			this._countRoomRead(roomId, 1)
			this._beginRead()
			this.error = null

			try {
				const data = await api.get('/api/v1/room-tasks', { params: { roomId, activeOnly } })

				if (seq !== this.roomRequestSeqs[roomId]) {
					logger.debug('Dropping superseded room-task read', { store: 'roomTasks', action: 'fetchRoomTasks', roomId })
					return this.roomTasks.filter((roomTask) => roomTask.roomId === roomId)
				}

				this.roomTasks = this.roomTasks.filter((roomTask) => roomTask.roomId !== roomId)
				this.roomTasks.push(...data)
				return data
			} catch (error) {
				if (seq === this.roomRequestSeqs[roomId]) {
					this.error = error.message
				}
				logger.error('Failed to fetch room tasks', error, { store: 'roomTasks', action: 'fetchRoomTasks', roomId })
				throw error
			} finally {
				this._countRoomRead(roomId, -1)
				this._endRead()
			}
		},

		/**
		 * Count a room read in or out of flight.
		 * @param {number} roomId The room the read is for.
		 * @param {number} delta 1 when it starts, -1 when it ends.
		 */
		_countRoomRead(roomId, delta) {
			this.roomReadsInFlight = { ...this.roomReadsInFlight, [roomId]: Math.max(0, (this.roomReadsInFlight[roomId] ?? 0) + delta) }
		},

		/**
		 * Fetch the whole house's room tasks in ONE request (CS-PLAN-067
		 * D1) — the batched read that replaces the task list's per-room
		 * loops. A full-house result REPLACES the
		 * instance set; a room-scoped result still updates only its room.
		 * The read is generation-guarded: a stale house response never
		 * lands, and it is also dropped when a room-scoped read started
		 * after it (the room response is the newer scoped truth and must
		 * not be undone by the overlapping house read).
		 * @param {boolean} activeOnly Whether to limit results to active tasks.
		 * @return {Promise<Array>} The complete viewer-visible house instance list.
		 */
		async fetchHouseRoomTasks(activeOnly = true) {
			const seq = ++this.houseRequestSeq
			const roomSeqsAtStart = { ...this.roomRequestSeqs }
			this.houseReadsInFlight++
			this._beginRead()
			this.error = null

			try {
				const data = await api.get('/api/v1/room-tasks', { params: { activeOnly } })

				if (seq !== this.houseRequestSeq) {
					logger.debug('Dropping superseded house-task read', { store: 'roomTasks', action: 'fetchHouseRoomTasks' })
					return this.roomTasks
				}

				const roomReadsRaced = Object.keys(roomSeqsAtStart)
					.some((roomId) => (this.roomRequestSeqs[roomId] ?? 0) !== roomSeqsAtStart[roomId])
				if (roomReadsRaced) {
					logger.debug('Dropping house-task read superseded by a newer room read', { store: 'roomTasks', action: 'fetchHouseRoomTasks' })
					return this.roomTasks
				}

				this.roomTasks = data
				this.houseLoaded = true
				this.houseStale = false
				return data
			} catch (error) {
				if (seq === this.houseRequestSeq) {
					this.error = error.message
				}
				logger.error('Failed to fetch house room tasks', error, { store: 'roomTasks', action: 'fetchHouseRoomTasks' })
				throw error
			} finally {
				this.houseReadsInFlight = Math.max(0, this.houseReadsInFlight - 1)
				this._endRead()
			}
		},

		/**
		 * Read the house's finished room tasks (CS-PLAN-084 D-084-07): one
		 * `activeOnly=false` house read whose inactive rows land in
		 * `inactiveRoomTasks`; the active set stays untouched.
		 * Generation-guarded so an older response never overwrites a newer one.
		 * @return {Promise<Array>} The inactive viewer-visible room tasks.
		 */
		async fetchInactiveHouseRoomTasks() {
			const seq = ++this.inactiveRequestSeq
			try {
				const data = await api.get('/api/v1/room-tasks', { params: { activeOnly: false } })
				if (seq !== this.inactiveRequestSeq) {
					logger.debug('Dropping superseded inactive house-task read', { store: 'roomTasks', action: 'fetchInactiveHouseRoomTasks' })
					return this.inactiveRoomTasks
				}
				this.inactiveRoomTasks = data.filter((roomTask) => !roomTask.isActive)
				return this.inactiveRoomTasks
			} catch (error) {
				logger.error('Failed to fetch inactive house room tasks', error, { store: 'roomTasks', action: 'fetchInactiveHouseRoomTasks' })
				throw error
			}
		},

		/**
		 * Complete the current cycle of a room task (ADR-021 decision 4):
		 * one transactional aggregate carrying the receipt — `commandId`
		 * (fresh client UUID per logical command) plus the `cycleKey` and
		 * `expectedVersion` of the cached row's `cycle` block; a bonus
		 * task has no cycle key. The server owns work time and effort; a
		 * 409 means the shown cycle moved on (or the task was already done
		 * today) — derived projections are refreshed so the next attempt
		 * uses the current one. The response reconciles every owning store
		 * BEFORE any celebration event is emitted (decision D10), and
		 * replays (`replay: true`) reconcile without repeating effects.
		 * @param {number} roomTaskId Room task identifier to complete.
		 * @param {object} [options] Actual work split (WP3 §3.6).
		 * @param {Array<{userId: string, sharePct: number}>} [options.participants]
		 *   Explicit actual participants; omitted = credit the default
		 *   split (server-side: equal shares of the assignees).
		 * @param {boolean} [options.allocationReviewed] Confirmation that a
		 *   deviation from the default split was reviewed.
		 * @return {Promise<object>} The completion aggregate
		 */
		completeRoomTask(roomTaskId, options = {}) {
			// WP-E in-flight guard: one request per room task at a time; a
			// concurrent call with the same split (double tap, a second
			// surface) joins it. A different split is refused instead of
			// being dropped silently behind a success (CR-084-02).
			const splitKey = completionSplitKey(options)
			const pending = inFlightCompletions.get(roomTaskId)
			if (pending) {
				if (pending.splitKey === splitKey) {
					return pending.request
				}
				// The calling view logs and shows the failure (showCompletionError).
				const error = new Error('Completion with a different split already in flight')
				error.code = 'COMPLETION_IN_FLIGHT'
				logger.debug('Refused a completion with a different split while one is in flight', { store: 'roomTasks', action: 'completeRoomTask', roomTaskId })
				return Promise.reject(error)
			}
			this.completingIds = { ...this.completingIds, [roomTaskId]: true }
			const request = this._submitCompletion(roomTaskId, options).finally(() => {
				// After a reset() this request no longer owns the marks (a newer
				// completion of the same task may already be in flight).
				if (inFlightCompletions.get(roomTaskId)?.request !== request) {
					return
				}
				inFlightCompletions.delete(roomTaskId)
				const rest = { ...this.completingIds }
				delete rest[roomTaskId]
				this.completingIds = rest
			})
			inFlightCompletions.set(roomTaskId, { request, splitKey })
			return request
		},

		/**
		 * The single completion request behind `completeRoomTask`.
		 * @param {number} roomTaskId Room task identifier to complete.
		 * @param {object} [options] Actual work split (see completeRoomTask).
		 * @param {Array<{userId: string, sharePct: number}>} [options.participants] Explicit actual participants.
		 * @param {boolean} [options.allocationReviewed] Reviewed deviation from the default split.
		 * @return {Promise<object>} The completion aggregate
		 */
		async _submitCompletion(roomTaskId, { participants, allocationReviewed } = {}) {
			this._beginRead()
			this.error = null

			try {
				const target = this.completionTargetOf(roomTaskId)
				if (!target) {
					const error = new Error('The task changed since it was displayed. Reload and try again.')
					error.code = 'STALE_TARGET'
					throw error
				}

				const data = await this._postCompletion(roomTaskId, target, participants, allocationReviewed)
				await this._completionSucceeded(roomTaskId, target, data)
				return data
			} catch (error) {
				this.error = error.message
				logger.error('Failed to complete room task', error, { store: 'roomTasks', action: 'completeRoomTask', roomTaskId })
				// A 409 (stale version or cycle, already done) means the
				// shown cycle is gone: refresh the projections and the rows
				// so the next attempt carries the current one.
				if (error?.status === 409) {
					this.refreshDerivedProjections({ rows: true, roomId: this.roomTasks.find((row) => row.id === roomTaskId)?.roomId })
				}
				throw error
			} finally {
				this._endRead()
			}
		},

		/**
		 * Post one completion command and settle its receipt key.
		 * @param {number} roomTaskId Room task identifier to complete.
		 * @param {object} target The shown cycle block.
		 * @param {Array<{userId: string, sharePct: number}>} [participants] Explicit actual participants.
		 * @param {boolean} [allocationReviewed] Reviewed deviation from the default split.
		 * @return {Promise<object>} The completion aggregate
		 */
		async _postCompletion(roomTaskId, target, participants, allocationReviewed) {
			// RF-072-WP1-07: one logical command per shown target — a
			// retry of the same (roomTaskId, cycleKey, expectedVersion)
			// reuses the pending command UUID so an uncertain first
			// response replays the original receipt instead of 409ing on
			// a new command against the now-fulfilled target.
			const commandKey = `${roomTaskId}:${target.cycleKey ?? target.state}:${target.expectedVersion}`
			const { commandId, pending } = rememberCommand(this.pendingCommands, commandKey)
			this.pendingCommands = pending

			let data
			try {
				data = await api.post(`/api/v1/room-tasks/${roomTaskId}/complete`, completionPayload(commandId, target, participants, allocationReviewed))
			} catch (error) {
				// Definitive responses (any real HTTP status < 500) close the
				// command: the target moved on (409) or the request was
				// rejected, so the next attempt carries fresh inputs and a
				// NEW command UUID. An UNCERTAIN failure — no response at all
				// or a 5xx, where the server may still have committed —
				// KEEPS the pending UUID so the retry replays the original
				// receipt (RF-072-WP1-07).
				this.pendingCommands = settleCommand(this.pendingCommands, commandKey, error)
				if (this.pendingCommands[commandKey]) {
					logger.warn('Completion command stays pending for retry', { store: 'roomTasks', action: 'completeRoomTask', roomTaskId, commandKey, error })
				}
				throw error
			}
			this.pendingCommands = settleCommand(this.pendingCommands, commandKey)
			return data
		},

		/**
		 * A completion the server took: every owning store reconciles BEFORE
		 * any celebration event is emitted (decision D10), then the derived
		 * projections read again.
		 * @param {number} roomTaskId The completed room task.
		 * @param {object} target The cycle block the completion named.
		 * @param {object} data The completion aggregate.
		 */
		async _completionSucceeded(roomTaskId, target, data) {
			this.reconcileCompletionPayload(roomTaskId, data)
			this.markJustCompleted(roomTaskId)
			if (target.state === 'bonus') {
				this._markBonusCredited(roomTaskId, data.rewards?.participants ?? [])
			}
			await this._emitCompletionEvents(roomTaskId, data)
			this.refreshDerivedProjections()
		},

		/**
		 * The events of a completion: the task-completed event, and the title
		 * unlock once per successful response (CS-PLAN-066 §3.4) — after the
		 * titles store was invalidated so consumers never read a stale unlock
		 * set, and independent of any post-commit notification failure
		 * server-side (`rewards.newTitle` is explicit and nullable). A failed
		 * titles re-sync is a stale optional read, never a completion failure
		 * (D3): the event still fires, the titles store reconciles on its next
		 * fetch.
		 * @param {number} roomTaskId The completed room task.
		 * @param {object} data The completion aggregate.
		 */
		async _emitCompletionEvents(roomTaskId, data) {
			const rewards = data.rewards
			emit('chorestrike:task-completed', {
				roomTaskId,
				completionId: data.completionId,
				expectedVersion: rewards?.completion?.version ?? 0,
				wallet: rewards?.wallet ?? null,
				contributionMinor: rewards?.contributionMinor ?? null,
				participants: rewards?.participants ?? [],
			})
			if (!rewards?.newTitle) {
				return
			}
			try {
				await useTitlesStore().invalidate()
			} catch (titlesError) {
				logger.warn('Titles re-sync after unlock failed; store stays stale until next fetch', { store: 'roomTasks', action: 'completeRoomTask', roomTaskId, error: titlesError })
			}
			emit('chorestrike:title-unlocked', {
				pack: rewards.newTitle.pack,
				labelKey: rewards.newTitle.labelKey,
				tierIndex: rewards.newTitle.tierIndex,
			})
		},

		/**
		 * A bonus task paid the given people today: its row says so at
		 * once, so the page offers it to the others only (ADR-021
		 * decision 8). The next read of the bonus rows confirms it.
		 * @param {number} roomTaskId The bonus room task.
		 * @param {Array<{userId: ?string}>} participants The people the completion credited.
		 */
		_markBonusCredited(roomTaskId, participants) {
			const index = this.bonusTasks.findIndex((item) => item.roomTask?.id === roomTaskId)
			if (index < 0) {
				return
			}
			const row = this.bonusTasks[index]
			const credited = new Set([...(row.creditedToday ?? []), ...participants.map((participant) => participant.userId).filter(Boolean)])
			this.bonusTasks[index] = { ...row, creditedToday: [...credited].sort() }
		},

		/**
		 * Undo ONE specific completion (WP3 §3.4 targeted correction): the
		 * exact completion id — including older completions of a recurring
		 * task — by its completer or a current house owner, as a
		 * receipt-protected CommandService transaction
		 * (`POST /completions/{id}/undo`). Reverses the latest selected
		 * allocation once; recurrence/room journal/checklist effects are
		 * re-derived server-side from valid history (no snapshot restore).
		 * The response reconciles the owning stores before
		 * `chorestrike:task-uncompleted` restores open views. An
		 * already-undone target is a server-side no-op; a stale live
		 * target 409s.
		 * @param {number} completionId Completion identifier (undo unit).
		 * @param {number} expectedVersion The displayed completion version.
		 * @param {string} [reasonCode] Optional bounded caller reason.
		 * @return {Promise<object>} Final completion/roomTask state.
		 */
		async undoRoomTaskCompletion(completionId, expectedVersion, reasonCode = null) {
			this._beginRead()
			this.error = null

			try {
				const data = await api.post(`/api/v1/completions/${completionId}/undo`, {
					commandId: generateCommandId(),
					expectedVersion,
					reasonCode,
				})

				const roomTask = this.reconcileCompletionPayload(data.roomTask?.id ?? null, data)
				emit('chorestrike:task-uncompleted', { roomTaskId: data.roomTask?.id ?? null, roomTask })

				// A deleted entry of a bonus task frees its people for the day:
				// the bonus rows read again who was paid.
				this.refreshDerivedProjections({ bonus: data.cycle?.state === 'bonus' })

				return data
			} catch (error) {
				this.error = error.message
				logger.error('Failed to undo room task completion', error, { store: 'roomTasks', action: 'undoRoomTaskCompletion', completionId })
				throw error
			} finally {
				this._endRead()
			}
		},

		/**
		 * Fetch ONE completion's viewer-safe read model (WP3 §3.6
		 * `GET /completions/{id}`): versioned original work, the selected
		 * allocation, the authorized correction history and `canCorrect`.
		 * Write-free — the history correction dialog pre-fills from it.
		 * @param {number} completionId Completion identifier.
		 * @return {Promise<object>} The completion read model.
		 */
		async fetchCompletion(completionId) {
			this._beginRead()
			this.error = null
			try {
				return await api.get(`/api/v1/completions/${completionId}`)
			} catch (error) {
				this.error = error.message
				logger.error('Failed to fetch completion', error, { store: 'roomTasks', action: 'fetchCompletion', completionId })
				throw error
			} finally {
				this._endRead()
			}
		},

		/**
		 * Correct the actual participants/shares of ONE completion
		 * (WP3 §3.4 attribution; `PUT /completions/{id}/attribution`):
		 * receipt-protected (one UUID per logical correction + the displayed
		 * expectedVersion), exact wallet union deltas server-side. The
		 * response reconciles the owning stores like a completion payload;
		 * the completed state itself never flips. A 409 keeps the draft
		 * for review — the caller re-reads the version before retrying.
		 * @param {number} completionId Completion identifier.
		 * @param {object} options Correction payload.
		 * @param {Array<{userId: string, sharePct: number}>} options.participants Exact new split.
		 * @param {number} options.expectedVersion The displayed completion version.
		 * @param {string} [options.reasonCode] Optional bounded caller reason.
		 * @return {Promise<object>} Final completion state.
		 */
		async attributeCompletion(completionId, { participants, expectedVersion, reasonCode = null }) {
			this._beginRead()
			this.error = null
			try {
				const pending = this.pendingAttributions[completionId]
				const requested = {
					expectedVersion,
					participants: participants.map(({ userId, sharePct }) => ({ userId, sharePct })),
					allocationReviewed: true,
					reasonCode,
				}
				if (pending && JSON.stringify(requested) !== JSON.stringify(pending.requested)) {
					const error = new Error('Retry the pending correction before changing its split')
					error.code = 'PENDING_ATTRIBUTION'
					throw error
				}
				const command = pending ?? { commandId: generateCommandId(), requested }
				this.pendingAttributions[completionId] = command
				let data
				try {
					data = await api.put(`/api/v1/completions/${completionId}/attribution`, {
						commandId: command.commandId,
						...command.requested,
					})
				} catch (error) {
					// 409/other 4xx are definitive. A missing response or 5xx
					// may have committed, so only those retain the receipt.
					if ((error?.status ?? null) !== null && error.status < 500) {
						delete this.pendingAttributions[completionId]
					}
					throw error
				}
				delete this.pendingAttributions[completionId]

				this.reconcileCompletionPayload(data.roomTask?.id ?? null, data)
				// A change of people on a bonus entry changes whom it paid today.
				this.refreshDerivedProjections({ bonus: this.isBonusTask(data.roomTask?.id ?? null) })

				return data
			} catch (error) {
				this.error = error.message
				logger.error('Failed to attribute completion', error, { store: 'roomTasks', action: 'attributeCompletion', completionId })
				throw error
			} finally {
				this._endRead()
			}
		},

		/**
		 * Mark a room task as completed a moment ago, so its row can show
		 * the completion feedback; the mark clears itself.
		 * @param {number} roomTaskId The completed room task.
		 */
		markJustCompleted(roomTaskId) {
			clearTimeout(justCompletedTimers.get(roomTaskId))
			this.justCompletedIds = { ...this.justCompletedIds, [roomTaskId]: true }
			justCompletedTimers.set(roomTaskId, setTimeout(() => {
				justCompletedTimers.delete(roomTaskId)
				const rest = { ...this.justCompletedIds }
				delete rest[roomTaskId]
				this.justCompletedIds = rest
			}, JUST_COMPLETED_MS))
		},

		/**
		 * Reconcile every owning store from ONE authoritative
		 * completion/undo payload (decision D10) before any event fires:
		 * roomTasks + dailyTasks/due/overdue slices, the rooms store
		 * (cleanliness), the returned definition, the game store (weekly
		 * goal), and — when the payload's totals describe the current user —
		 * the user progression state and the shared coin wallet.
		 * @param {number} roomTaskId Room task the payload belongs to.
		 * @param {object} data `{ roomTask, room, task, rewards, undone? }`
		 * @return {?object} Reconciled room task (assignees preserved).
		 */
		reconcileCompletionPayload(roomTaskId, data) {
			let reconciled = null
			if (data.roomTask) {
				const cached = this.roomTasks.find((rt) => rt.id === roomTaskId)
					?? this.dailyTasks.find((item) => item.roomTask?.id === roomTaskId)?.roomTask
					?? this.dueTodayTasks.find((item) => item.roomTask?.id === roomTaskId)?.roomTask
					?? this.overdueTasks.find((item) => item.roomTask?.id === roomTaskId)?.roomTask
				// The aggregate's serialized room task carries no assignee
				// relation — preserve the cached membership so assignee
				// chips and the Today "mine" filter survive the reconcile.
				reconciled = {
					...data.roomTask,
					assignees: cached?.assignees ?? data.roomTask.assignees ?? [],
				}
				this.replaceRoomTaskInState(roomTaskId, reconciled)
			}

			// CS-PLAN-066 §3.2: the returned definition belongs to the
			// definitions store — merged by its separate ID, never left
			// stale in useTasksStore.
			useTasksStore().upsertTask(data.task)

			if (data.room) {
				useRoomsStore().reconcileRoom(data.room)
			}

			// The fresh cycle rides along the completion/undo response —
			// update every cached row's `cycle` block so an immediate
			// follow-up attempt carries the CURRENT cycle instead of the
			// closed one.
			if ('cycle' in data) {
				this._replaceCycleInState(roomTaskId, data.cycle)
			}

			const rewards = data.rewards
			if (rewards) {
				if (rewards.weeklyGoal) {
					// CS-PLAN-066 (D5): a completion response is a confirmed
					// transition — it may celebrate, but only a same-week
					// false→true flip after hydration (the game store tracks
					// week identity).
					useGameStore().setWeeklyGoal(rewards.weeklyGoal, { celebrateOnTransition: true })
				}

				// WP3: the caller's OWN wallet/contribution live on the
				// rewards block in minor units — reconcile the user store
				// without an extra request.
				if (rewards.wallet || (rewards.contributionMinor ?? null) !== null) {
					useUserStore().applyOwnWallet(rewards.wallet, rewards.contributionMinor)
				}
				if (rewards.completion?.id) {
					useGameStore().fetchGameState().catch(() => {})
				}
			}

			return reconciled
		},

		/**
		 * Replace a room task in every store slice that caches it.
		 * @param {number} roomTaskId Room task identifier to replace.
		 * @param {object} roomTask Fresh room task payload.
		 */
		replaceRoomTaskInState(roomTaskId, roomTask) {
			if (!roomTask) {
				return
			}

			const index = this.roomTasks.findIndex((rt) => rt.id === roomTaskId)
			if (index >= 0) {
				this.roomTasks[index] = roomTask
			}

			const dailyIndex = this.dailyTasks.findIndex((item) => item.roomTask?.id === roomTaskId)
			if (dailyIndex >= 0) {
				this.dailyTasks[dailyIndex] = {
					...this.dailyTasks[dailyIndex],
					roomTask,
				}
			}

			for (const slice of ['dueTodayTasks', 'overdueTasks', 'bonusTasks']) {
				const sliceIndex = this[slice].findIndex((item) => item.roomTask?.id === roomTaskId)
				if (sliceIndex >= 0) {
					this[slice][sliceIndex] = {
						...this[slice][sliceIndex],
						roomTask,
					}
				}
			}
		},

		/**
		 * Replace the `cycle` block of a room task in every cached slice:
		 * completion/undo responses carry the fresh one; flat roomTask
		 * rows carry their block inside the roomTask entity.
		 * @param {number} roomTaskId Room task identifier.
		 * @param {?object} cycle Fresh cycle block (nullable).
		 */
		_replaceCycleInState(roomTaskId, cycle) {
			const index = this.roomTasks.findIndex((rt) => rt.id === roomTaskId)
			if (index >= 0) {
				this.roomTasks[index] = {
					...this.roomTasks[index],
					cycle: cycle ?? null,
				}
			}
			for (const slice of ['dailyTasks', 'dueTodayTasks', 'overdueTasks', 'bonusTasks']) {
				const sliceIndex = this[slice].findIndex((item) => item.roomTask?.id === roomTaskId)
				if (sliceIndex >= 0) {
					this[slice][sliceIndex] = {
						...this[slice][sliceIndex],
						cycle: cycle ?? null,
					}
				}
			}
		},

		/**
		 * A room task the one form created (CS-PLAN-091 WP-B6): the
		 * aggregate `{task, roomTask, assignees}` joins the instance set and
		 * the definition cache, and every loaded projection reads again.
		 * @param {object} aggregate The creation answer.
		 */
		addCreatedRoomTask(aggregate) {
			// Canonical assignee shape (CS-PLAN-066 D1): a user-ID array. The
			// answer's cycle block is the row's command target, so the new
			// row can be edited, postponed or completed before any reread.
			this.roomTasks.push({ ...aggregate.roomTask, assignees: aggregate.assignees || [], cycle: aggregate.cycle ?? null })
			useTasksStore().upsertTask(aggregate.task)
			this._readAgainWhatStartedBefore(aggregate.roomTask.roomId)
			this.onInstanceMutated({ rooms: true })
		},

		/**
		 * BUG-UX-016: a room-task read that started before a creation would
		 * land without the new row and replace the list. The creation
		 * supersedes it — each read again takes a newer generation, so the
		 * older answer is dropped — and the list is read again.
		 * @param {number} roomId The room of the created task.
		 */
		_readAgainWhatStartedBefore(roomId) {
			// The room read first: a house read drops itself when a room read starts after it.
			if ((this.roomReadsInFlight[roomId] ?? 0) > 0) {
				this.fetchRoomTasks(roomId).catch(() => {})
			}
			if (this.houseReadsInFlight > 0) {
				this.fetchHouseRoomTasks().catch(() => {})
			}
		},

		/**
		 * A room task the one form saved: the fresh row (room, assignees,
		 * cycle) replaces it in every slice, its definition lands in the
		 * definition cache, and the loaded lists read again — a split or a
		 * rule change moved what other rows show, a move changed the room.
		 * @param {object} data The save answer `{task, roomTask, assignees, cycle}`.
		 */
		applySavedRoomTask(data) {
			const roomTask = { ...data.roomTask, assignees: data.assignees ?? data.roomTask.assignees ?? [] }
			this.replaceRoomTaskInState(roomTask.id, roomTask)
			this._replaceCycleInState(roomTask.id, data.cycle)
			useTasksStore().upsertTask(data.task)
			// One refresh per save: a second call would stop at the in-flight guard.
			this.onInstanceMutated({ rows: true, rooms: true })
		},

		/**
		 * Delete room task
		 * @param {number} roomTaskId Room task identifier to delete.
		 */
		async deleteRoomTask(roomTaskId) {
			this._beginRead()
			this.error = null

			try {
				await api.delete(`/api/v1/room-tasks/${roomTaskId}`)

				this.roomTasks = this.roomTasks.filter((rt) => rt.id !== roomTaskId)
				this.inactiveRoomTasks = this.inactiveRoomTasks.filter((rt) => rt.id !== roomTaskId)
				this.dailyTasks = this.dailyTasks.filter((item) => item.roomTask?.id !== roomTaskId)
				this.dueTodayTasks = this.dueTodayTasks.filter((item) => item.roomTask?.id !== roomTaskId)
				this.overdueTasks = this.overdueTasks.filter((item) => item.roomTask?.id !== roomTaskId)
				this.onInstanceMutated({ rooms: true })
			} catch (error) {
				this.error = error.message
				logger.error('Failed to delete room task', error, { store: 'roomTasks', action: 'deleteRoomTask', roomTaskId })
				throw error
			} finally {
				this._endRead()
			}
		},

		/**
		 * Get overdue tasks (complete viewer-visible projection, CS-PLAN-066
		 * D2). Rows are enriched `{roomTask, task, room, assignees}` and the
		 * result is STORED — counters and Today rows read this slice.
		 * @param {?number} roomId Optional room identifier for filtering.
		 */
		async fetchOverdueTasks(roomId = null) {
			const seq = ++this.overdueRequestSeq
			this._beginRead()
			this.error = null

			try {
				const config = roomId ? { params: { roomId } } : {}
				const data = await api.get('/api/v1/room-tasks/overdue', config)

				if (seq !== this.overdueRequestSeq) {
					logger.debug('Dropping superseded overdue read', { store: 'roomTasks', action: 'fetchOverdueTasks', roomId })
					return this.overdueTasks
				}

				this.overdueTasks = data
				this.overdueLoaded = true
				this.overdueStale = false
				return data
			} catch (error) {
				if (seq === this.overdueRequestSeq) {
					this.error = error.message
				}
				logger.error('Failed to fetch overdue tasks', error, { store: 'roomTasks', action: 'fetchOverdueTasks', roomId })
				throw error
			} finally {
				this._endRead()
			}
		},

		/**
		 * Get tasks due today (complete viewer-visible projection, D2).
		 * @param {?number} roomId Optional room identifier for filtering.
		 */
		async fetchDueTodayTasks(roomId = null) {
			const seq = ++this.dueTodayRequestSeq
			this._beginRead()
			this.error = null

			try {
				const config = roomId ? { params: { roomId } } : {}
				const data = await api.get('/api/v1/room-tasks/due-today', config)

				if (seq !== this.dueTodayRequestSeq) {
					logger.debug('Dropping superseded due-today read', { store: 'roomTasks', action: 'fetchDueTodayTasks', roomId })
					return this.dueTodayTasks
				}

				this.dueTodayTasks = data
				this.dueTodayLoaded = true
				this.dueTodayStale = false
				return data
			} catch (error) {
				if (seq === this.dueTodayRequestSeq) {
					this.error = error.message
				}
				logger.error('Failed to fetch due today tasks', error, { store: 'roomTasks', action: 'fetchDueTodayTasks', roomId })
				throw error
			} finally {
				this._endRead()
			}
		},

		/**
		 * CS-PLAN-066 §3.2: an accepted instance mutation invalidates every
		 * loaded derived projection that depends on instance state (counts,
		 * daily list, range window). Loaded consumers are refreshed by the
		 * coordinated owner; unloaded ones stay unloaded.
		 * @param {object} [options] What else the one refresh rereads ({@link refreshDerivedProjections}).
		 */
		onInstanceMutated(options = {}) {
			if (this.houseLoaded) {
				this.houseStale = true
			}
			if (this.dueTodayLoaded) {
				this.dueTodayStale = true
			}
			if (this.overdueLoaded) {
				this.overdueStale = true
			}
			this.refreshDerivedProjections(options)
		},

		/**
		 * The D3 coordinated derived-refresh owner. Refetches ONLY the
		 * projections that are currently loaded, exactly once per transition
		 * (no duplicated event-listener refetches). A call during a running
		 * refresh joins the one that follows it: the running reads may have
		 * started before that write. A failed refresh never
		 * rejects the already committed mutation: the affected projections
		 * stay marked stale, `refreshFailed` turns true, and the retry is a
		 * read-only re-run of this method.
		 * @param {object} [options] What else to refresh.
		 * @param {boolean} [options.rows] Also reread the loaded row lists, which
		 * carry the completion targets: the server changed the cycles behind
		 * them (a saved definition edit, a conflict after someone else's edit).
		 * @param {?number} [options.roomId] The room to reread when the house
		 * list is not loaded.
		 * @param {boolean} [options.bonus] Reread only the bonus rows: a
		 * correction of a bonus entry changed whom they paid today.
		 * @param {boolean} [options.rooms] Also reread the loaded rooms: the
		 * write changed which tasks count in a room or where their curve
		 * hangs (a task created, saved, deleted, put to sleep or woken), and
		 * its answer carries no room with the derived cleanliness (ADR-024).
		 * @return {Promise<boolean>} True when every attempted refresh succeeded, or when the call waits for the next one.
		 */
		async refreshDerivedProjections({ rows = false, roomId = null, bonus = false, rooms = false } = {}) {
			const asked = { rows, roomId, bonus, rooms }
			if (this.countsRefreshing) {
				this.queuedRefresh = mergeRefreshes(this.queuedRefresh, asked)
				return true
			}

			const attempts = []
			if (this.dueTodayLoaded) {
				attempts.push(() => this.fetchDueTodayTasks())
			}
			if (this.overdueLoaded) {
				attempts.push(() => this.fetchOverdueTasks())
			}
			// A shown Today holds its load, also while it has no rows.
			if (rows && (this.dailyTasks.length > 0 || this.dailyLoad !== null)) {
				attempts.push(() => this.fetchFilteredDailyTasks())
			} else if (this.dailyLoad !== null) {
				// A write changes what the plan booked on the viewer's day.
				attempts.push(() => this.refreshDailyLoad())
			}
			// `bonus`: only whom the bonus rows paid today changed (a correction of a bonus entry).
			if ((rows || bonus) && this.bonusLoaded) {
				attempts.push(() => this.fetchBonusTasks())
			}
			if (rows && this.houseLoaded) {
				attempts.push(() => this.fetchHouseRoomTasks())
			} else if (rows && roomId !== null) {
				attempts.push(() => this.fetchRoomTasks(roomId))
			}
			const roomsStore = useRoomsStore()
			if (rooms && roomsStore.rooms.length > 0) {
				attempts.push(() => roomsStore.fetchFloorsWithRooms())
			}
			if (attempts.length === 0) {
				return true
			}

			this.countsRefreshing = true
			try {
				// Mark the loaded projections stale up front — the fetches
				// clear their own flag on success, so a FAILED slice stays
				// stale while succeeded ones turn fresh again.
				if (this.dueTodayLoaded) {
					this.dueTodayStale = true
				}
				if (this.overdueLoaded) {
					this.overdueStale = true
				}
				if (rows && this.houseLoaded) {
					this.houseStale = true
				}

				const results = await Promise.all(attempts.map((attempt) => attempt().then(
					() => true,
					() => false,
				)))

				const failed = results.some((success) => !success)
				this.refreshFailed = failed
				if (failed && this.queuedRefresh) {
					// The refresh that follows also repeats what failed here.
					this.queuedRefresh = mergeRefreshes(asked, this.queuedRefresh)
				}
				return !failed
			} finally {
				this.countsRefreshing = false
				const queued = this.queuedRefresh
				this.queuedRefresh = null
				if (queued) {
					this.refreshDerivedProjections(queued)
				}
			}
		},

		/**
		 * Read the viewer's load of today again after a write. The daily
		 * read answers it with the rows, and only the load is taken: the
		 * rows keep their place — today's list is stable (ADR-022 decision
		 * 3), and a completed row stays for its undo. Only the newest read
		 * of the load lands, whether a full read or a refresh.
		 */
		async refreshDailyLoad() {
			const seq = ++this.dailyLoadSeq
			try {
				const data = await api.get('/api/v1/room-tasks/filtered-daily')
				if (seq === this.dailyLoadSeq) {
					this.dailyLoad = data.load ?? null
				}
			} catch (error) {
				logger.error('Failed to refresh the load of today', error, { store: 'roomTasks', action: 'refreshDailyLoad' })
				throw error
			}
		},

		/**
		 * Forget the load when Today is left: a write in another view then
		 * reads no daily load, and a read still in flight never sets it.
		 */
		forgetDailyLoad() {
			this.dailyLoadSeq++
			this.dailyLoad = null
		},

		/**
		 * Fetch the daily read of Today for the current user: the rows and
		 * the viewer's load of the day, which the server placed together
		 * (ADR-022). Child users receive a filtered view based on
		 * assignment eligibility (D4), weekdayAvailability and
		 * maxDailyTasks.
		 * @return {Promise<Array>} Filtered daily tasks with task and room details.
		 */
		async fetchFilteredDailyTasks() {
			this._beginRead()
			this.error = null

			// CS-PLAN-065 §3.4: only the latest request may land — a
			// superseded in-flight read must not overwrite a newer one.
			const seq = ++this.dailyRequestSeq
			const loadSeq = ++this.dailyLoadSeq

			try {
				const data = await api.get('/api/v1/room-tasks/filtered-daily')

				if (seq !== this.dailyRequestSeq) {
					logger.debug('Dropping superseded daily read', { store: 'roomTasks', action: 'fetchFilteredDailyTasks' })
					return this.dailyTasks
				}

				// Dedicated slice: the shared `roomTasks` list must stay
				// scoped to room fetches, or Today items bleed into the
				// TaskManager flat list.
				this.dailyTasks = data.rows
				if (loadSeq === this.dailyLoadSeq) {
					this.dailyLoad = data.load ?? null
				}
				return this.dailyTasks
			} catch (error) {
				if (seq === this.dailyRequestSeq) {
					this.error = error.message
				}
				logger.error('Failed to fetch filtered daily tasks', error, { store: 'roomTasks', action: 'fetchFilteredDailyTasks' })
				throw error
			} finally {
				this._endRead()
			}
		},

		/**
		 * Fetch the bonus tasks of Today (ADR-021 decision 8): every
		 * visible bonus task that is not asleep, each with the members it
		 * already paid today (`creditedToday`). An optional read: a failure
		 * leaves the section empty and never the day's work in an error.
		 * @return {Promise<Array>} The bonus rows.
		 */
		async fetchBonusTasks() {
			const seq = ++this.bonusRequestSeq
			try {
				const data = await api.get('/api/v1/room-tasks/bonus')
				if (seq === this.bonusRequestSeq) {
					this.bonusTasks = data
					this.bonusLoaded = true
				}
				return this.bonusTasks
			} catch (error) {
				logger.error('Failed to fetch bonus tasks', error, { store: 'roomTasks', action: 'fetchBonusTasks' })
				throw error
			}
		},

		/**
		 * Clear error state
		 */
		clearError() {
			this.error = null
		},

		/**
		 * Fetch scheduled and completed tasks for a date range (calendar view).
		 * @param {string} from Start date (Y-m-d).
		 * @param {string} to End date (Y-m-d).
		 */
		async fetchRangeTasks(from, to) {
			this.error = null

			// CS-PLAN-065 §3.4: a superseded in-flight range read must not
			// overwrite a newer one.
			const seq = ++this.rangeRequestSeq

			try {
				const data = await api.get('/api/v1/room-tasks/range', { params: { from, to } })

				if (seq !== this.rangeRequestSeq) {
					logger.debug('Dropping superseded range read', { store: 'roomTasks', action: 'fetchRangeTasks' })
					return this.rangeTasks
				}

				this.rangeTasks = { scheduled: data.scheduled, completed: data.completed, from, to }
				return data
			} catch (error) {
				if (seq === this.rangeRequestSeq) {
					this.error = error.message
				}
				logger.error('Failed to fetch range tasks', error, { store: 'roomTasks', action: 'fetchRangeTasks' })
				throw error
			}
		},

		/**
		 * Reset store state
		 */
		reset() {
			this.roomTasks = []
			this.loading = false
			this.pendingReads = 0
			this.error = null
			this.rangeTasks = { scheduled: [], completed: [], from: null, to: null }
			this.dailyTasks = []
			this.dailyLoad = null
			this.bonusTasks = []
			this.bonusLoaded = false
			this.dueTodayTasks = []
			this.overdueTasks = []
			this.dueTodayLoaded = false
			this.overdueLoaded = false
			this.dueTodayStale = false
			this.overdueStale = false
			this.houseLoaded = false
			this.houseStale = false
			this.inactiveRoomTasks = []
			this.refreshFailed = false
			this.countsRefreshing = false
			this.queuedRefresh = null
			this.pendingCommands = {}
			this.pendingAttributions = {}
			this.completingIds = {}
			inFlightCompletions.clear()
			justCompletedTimers.forEach((timer) => clearTimeout(timer))
			justCompletedTimers.clear()
			this.justCompletedIds = {}
			this.roomRequestSeqs = {}
			// Invalidate in-flight reads so a stale response cannot land
			// after the reset (house/user change).
			this.dailyRequestSeq++
			this.dailyLoadSeq++
			this.bonusRequestSeq++
			this.rangeRequestSeq++
			this.dueTodayRequestSeq++
			this.overdueRequestSeq++
			this.houseRequestSeq++
			this.inactiveRequestSeq++
		},
	},
})
