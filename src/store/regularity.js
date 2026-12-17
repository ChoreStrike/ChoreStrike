/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { defineStore } from 'pinia'
import { api } from '../services/api.js'
import { logger } from '../utils/logger.js'

/**
 * Household statistics store (FEAT-UX-058, CS-PLAN-092 WP-D): how the closed
 * cycles of the last weeks ended, per task and per category. The server
 * decides what the member may see and counts; this slice only keeps the
 * latest answer. A read that a newer one or a reset overtook is dropped.
 */
export const useRegularityStore = defineStore('regularity', {
	state: () => ({
		/** `{ weeks, from, to, tasks, categories }` of the latest read. */
		view: null,
		loading: false,
		failed: false,
		requestSeq: 0,
	}),

	actions: {
		/**
		 * Read the evaluation of a period.
		 * @param {number} weeks 4 or 12.
		 */
		async fetch(weeks) {
			const requestSeq = ++this.requestSeq
			this.loading = true
			this.failed = false
			try {
				const data = await api.get('/api/v1/house/regularity', { params: { weeks } })
				if (requestSeq === this.requestSeq) {
					this.view = data
				}
			} catch (error) {
				if (requestSeq === this.requestSeq) {
					this.failed = true
				}
				logger.error('Failed to fetch the task regularity', error, { store: 'regularity', action: 'fetch' })
			} finally {
				if (requestSeq === this.requestSeq) {
					this.loading = false
				}
			}
		},

		/**
		 * Reset store state (identity/house switch).
		 */
		reset() {
			this.requestSeq++
			this.view = null
			this.loading = false
			this.failed = false
		},
	},
})
