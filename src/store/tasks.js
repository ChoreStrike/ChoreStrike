/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { defineStore } from 'pinia'
import { api } from '../services/api.js'
import { logger } from '../utils/logger.js'

export const useTasksStore = defineStore('tasks', {
	state: () => ({
		tasks: [],
		loading: false,
		error: null,
		// CS-PLAN-066 §3.3: definition reads are generation-guarded; every
		// accepted definition mutation invalidates pre-mutation reads and
		// reset() discards in-flight results.
		requestSeq: 0,
		// Reads in flight: a write that supersedes one reads again (BUG-UX-016).
		readsInFlight: 0,
	}),

	getters: {
		// The definitions by id: every room task has one of its own (D-091-88), so a list never searches per row.
		tasksById: (state) => new Map(state.tasks.map((task) => [task.id, task])),

		getTaskById() {
			return (taskId) => this.tasksById.get(taskId)
		},
	},

	actions: {
		/**
		 * Fetch all tasks
		 */
		async fetchTasks() {
			const seq = ++this.requestSeq
			this.readsInFlight++
			this.loading = true
			this.error = null

			try {
				const data = await api.get('/api/v1/tasks')
				if (seq !== this.requestSeq) {
					logger.debug('Dropping superseded definition read', { store: 'tasks', action: 'fetchTasks' })
					return this.tasks
				}
				this.tasks = data
				return data
			} catch (error) {
				if (seq === this.requestSeq) {
					this.error = error.message
				}
				logger.error('Failed to fetch tasks', error, { store: 'tasks', action: 'fetchTasks' })
				throw error
			} finally {
				this.readsInFlight = Math.max(0, this.readsInFlight - 1)
				this.loading = this.readsInFlight > 0
			}
		},

		// CS-PLAN-063 pruned createTask and CS-PLAN-091 WP-B6 updateTask:
		// the one form creates and saves through the taskForm store, which
		// puts the saved definition back here (upsertTask).

		/**
		 * Put the definition a save or a creation answered into the cache;
		 * it invalidates every definition read that started before it. Such a
		 * read is dropped when it lands, so the list is read again: a dropped
		 * first read would leave it holding this definition alone (BUG-UX-016).
		 * @param {object} task The definition as the server holds it now.
		 */
		upsertTask(task) {
			if (!task?.id) {
				return
			}
			const superseded = this.readsInFlight > 0
			this.requestSeq++
			const index = this.tasks.findIndex((entry) => entry.id === task.id)
			if (index >= 0) {
				this.tasks[index] = task
			} else {
				this.tasks.push(task)
			}
			if (superseded) {
				// The read logs its own failure; the write stands.
				this.fetchTasks().catch(() => {})
			}
		},

		/**
		 * Clear error state
		 */
		clearError() {
			this.error = null
		},

		/**
		 * Reset store state
		 */
		reset() {
			// A read still on its way stays counted until it lands: its answer
			// is dropped, and a creation meanwhile still reads again.
			this.requestSeq++
			this.tasks = []
			this.loading = false
			this.error = null
		},
	},
})
