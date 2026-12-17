/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { t } from './l10n.js'

/**
 * How a closed cycle ended, in the order every bar and legend shows it
 * (FEAT-UX-058; definitions: docs/concepts/household-statistics.md).
 */
export const REGULARITY_OUTCOMES = Object.freeze([
	Object.freeze({ key: 'byDueDay', label: () => t('chorestrike', 'By the due day'), figure: (count) => t('chorestrike', '{count} by the due day', { count }) }),
	Object.freeze({ key: 'inBuffer', label: () => t('chorestrike', 'In the buffer'), figure: (count) => t('chorestrike', '{count} in the buffer', { count }) }),
	Object.freeze({ key: 'late', label: () => t('chorestrike', 'Late'), figure: (count) => t('chorestrike', '{count} late', { count }) }),
	Object.freeze({ key: 'missed', label: () => t('chorestrike', 'Missed'), figure: (count) => t('chorestrike', '{count} missed', { count }) }),
])

/**
 * Whole percent of the closed cycles that were done by the due day.
 * @param {{closed: number, byDueDay: number}} counts Counts of one row.
 * @return {number} 0 without a closed cycle.
 */
export function dueDayPercent(counts) {
	return counts.closed > 0 ? Math.round((counts.byDueDay / counts.closed) * 100) : 0
}

/**
 * The counts of a row in words, in the order of the bar; an outcome that
 * did not occur is left out.
 * @param {{byDueDay: number, inBuffer: number, late: number, missed: number}} counts Counts of one row.
 * @return {string}
 */
export function regularityFigures(counts) {
	return REGULARITY_OUTCOMES
		.filter((outcome) => counts[outcome.key] > 0)
		.map((outcome) => outcome.figure(counts[outcome.key]))
		.join(' · ')
}
