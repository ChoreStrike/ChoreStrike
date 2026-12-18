/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { defineStore } from 'pinia'
import { api } from '../services/api.js'
import { logger } from '../utils/logger.js'

/**
 * Consent-filtered ranking store (CS-PLAN-070 WP4, C5i/C5l/D10b).
 *
 * The server is the sole ranking authority: visible entries are EFFECTIVE
 * consents only, each with the on-time ratio of the member's public work
 * (occurrences before the cutover, cycles from it on) over the current week
 * or the last 4 or 12 weeks (D-092-80) — exact ties shared, zero-denominator
 * members neutral and unranked, the period labeled provisional while the
 * week or any window is open, and pending consents listed without a rank.
 * This slice never computes a ranking from the raw member list, and no
 * Coins/contribution/private-task data flows through it. A read that a
 * newer one overtook is dropped.
 */
export const useRankingStore = defineStore('ranking', {
	state: () => ({
		rankingEnabled: false,
		/** The period of the latest answer, in weeks, and its first Monday. */
		weeks: 1,
		from: null,
		week: null,
		me: { state: 'none', generation: null, effectiveMonday: null },
		entries: [],
		pending: [],
		loading: false,
		error: null,
		requestSeq: 0,
	}),

	actions: {
		/**
		 * Fetch the consent-filtered ranking view for the caller's house. A
		 * failure is thrown unless a newer read overtook it.
		 * @param {number} weeks The period: 1, 4 or 12; by default the one shown.
		 */
		async fetchRanking(weeks = this.weeks) {
			const requestSeq = ++this.requestSeq
			this.loading = true
			this.error = null
			try {
				const data = await api.get('/api/v1/ranking', { params: { weeks } })
				if (requestSeq === this.requestSeq) {
					this.applyView(data)
				}
				return data
			} catch (error) {
				logger.error('Failed to fetch ranking', error, { store: 'ranking', action: 'fetchRanking' })
				if (requestSeq === this.requestSeq) {
					this.error = error.message
					throw error
				}
				return null
			} finally {
				if (requestSeq === this.requestSeq) {
					this.loading = false
				}
			}
		},

		/**
		 * Give the current person's ranking consent (children included).
		 * The new generation activates next Monday — the response only
		 * refreshes the authorized ranking state.
		 * @param {number} [weeks] The period to read again: the one the switch shows, which a read still on its way has not applied yet.
		 */
		async giveConsent(weeks = this.weeks) {
			this.loading = true
			this.error = null
			try {
				const data = await api.post('/api/v1/ranking/consent')
				this.me = { ...this.me, ...data }
				await this.fetchRanking(weeks)
			} catch (error) {
				this.error = error.message
				logger.error('Failed to give ranking consent', error, { store: 'ranking', action: 'giveConsent' })
				throw error
			} finally {
				this.loading = false
			}
		},

		/**
		 * Withdraw the current person's ranking consent. Removal is
		 * immediate; the generation is invalidated.
		 * @param {number} [weeks] The period to read again, as with {@link giveConsent}.
		 */
		async withdrawConsent(weeks = this.weeks) {
			this.loading = true
			this.error = null
			try {
				const data = await api.post('/api/v1/ranking/withdraw')
				this.me = { ...this.me, ...data }
				await this.fetchRanking(weeks)
			} catch (error) {
				this.error = error.message
				logger.error('Failed to withdraw ranking consent', error, { store: 'ranking', action: 'withdrawConsent' })
				throw error
			} finally {
				this.loading = false
			}
		},

		/**
		 * Apply a server ranking view (shared by fetch and the consent
		 * mutations' re-read).
		 * @param {object} data Server view payload.
		 */
		applyView(data) {
			this.rankingEnabled = data.rankingEnabled
			this.weeks = data.weeks ?? 1
			this.from = data.from ?? null
			this.week = data.week
			this.me = data.me
			this.entries = data.entries || []
			this.pending = data.pending || []
		},

		/**
		 * Clear error state.
		 */
		clearError() {
			this.error = null
		},

		/**
		 * Reset store state (identity/house switch).
		 */
		reset() {
			this.requestSeq++
			this.rankingEnabled = false
			this.weeks = 1
			this.from = null
			this.week = null
			this.me = { state: 'none', generation: null, effectiveMonday: null }
			this.entries = []
			this.pending = []
			this.loading = false
			this.error = null
		},
	},
})
