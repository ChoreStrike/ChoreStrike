/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { defineStore } from 'pinia'
import { api } from '../services/api.js'
import { logger } from '../utils/logger.js'

/**
 * A store that keeps the latest answer of a read over a period of weeks
 * (CS-PLAN-092 RF-092-05): the statistics and the cleanliness history of
 * Insights. The server decides and counts; the store only keeps what it
 * answered last. A read that a newer one or a reset overtook is dropped,
 * and a failed read keeps the last answer and says so.
 *
 * @param {string} id The store's id.
 * @param {string} path The read's address; it takes `weeks`.
 * @param {string} failure The log message of a failed read.
 * @return {import('pinia').StoreDefinition} The store's `use…` function.
 */
export function definePeriodReadStore(id, path, failure) {
	return defineStore(id, {
		state: () => ({
			/** The latest answer; it names its `weeks`. */
			view: null,
			/** The period asked for last. */
			weeks: null,
			loading: false,
			failed: false,
			requestSeq: 0,
		}),

		actions: {
			/**
			 * Read a period.
			 * @param {number} weeks One of the periods of Insights.
			 */
			async fetch(weeks) {
				const requestSeq = ++this.requestSeq
				this.weeks = weeks
				this.loading = true
				this.failed = false
				try {
					const data = await api.get(path, { params: { weeks } })
					if (requestSeq === this.requestSeq) {
						this.view = data
					}
				} catch (error) {
					if (requestSeq === this.requestSeq) {
						this.failed = true
					}
					logger.error(failure, error, { store: id, action: 'fetch' })
				} finally {
					if (requestSeq === this.requestSeq) {
						this.loading = false
					}
				}
			},

			/** Read the period asked for last again: a correction moved its figures. */
			async reread() {
				if (this.weeks !== null) {
					await this.fetch(this.weeks)
				}
			},

			/**
			 * Reset store state (identity/house switch).
			 */
			reset() {
				this.requestSeq++
				this.view = null
				this.weeks = null
				this.loading = false
				this.failed = false
			},
		},
	})
}
