/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { defineStore } from 'pinia'
import { api } from '../services/api.js'
import { logger } from '../utils/logger.js'

/**
 * Cleanliness history store (FEAT-UX-058, CS-PLAN-092 WP-S, ADR-025): the
 * value of the house, of every floor and of every room on each day of the
 * last weeks. The server keeps the days and computes today; this slice only
 * keeps the latest answer. A read that a newer one or a reset overtook is
 * dropped.
 */
export const useCleanlinessHistoryStore = defineStore('cleanlinessHistory', {
	state: () => ({
		/** `{ weeks, from, to, firstDay, days, house, floors, rooms }` of the latest read. */
		view: null,
		loading: false,
		failed: false,
		requestSeq: 0,
	}),

	actions: {
		/**
		 * Read the history of a period.
		 * @param {number} weeks 4 or 12.
		 */
		async fetch(weeks) {
			const requestSeq = ++this.requestSeq
			this.loading = true
			this.failed = false
			try {
				const data = await api.get('/api/v1/house/cleanliness-history', { params: { weeks } })
				if (requestSeq === this.requestSeq) {
					this.view = data
				}
			} catch (error) {
				if (requestSeq === this.requestSeq) {
					this.failed = true
				}
				logger.error('Failed to fetch the cleanliness history', error, { store: 'cleanlinessHistory', action: 'fetch' })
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
