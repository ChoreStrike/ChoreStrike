/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { computed, ref } from 'vue'
import { t } from '../utils/l10n.js'

/** The periods of the statistics and the cleanliness history, in weeks (the server's `EvaluationPeriods`). */
export const EVALUATION_PERIODS = [4, 12]

/** The periods of the ranking: the current week and the evaluation periods (D-092-80). */
export const RANKING_PERIODS = [1, ...EVALUATION_PERIODS]

/**
 * The name of a period on its switch.
 * @param {number} weeks A period.
 * @return {string}
 */
export function periodLabel(weeks) {
	return weeks === 1 ? t('chorestrike', 'Current week') : t('chorestrike', 'Last {n} weeks', { n: weeks })
}

/**
 * The period switch of a section of Insights (CS-PLAN-092 RF-092-05): the
 * statistics, the cleanliness history and the ranking. It starts on the
 * period of the answer its store keeps, so coming back shows what was
 * there; choosing a period reads it, and the old answer stays until the new
 * one is there.
 *
 * @param {number[]} periods The periods the section offers; the first is the default.
 * @param {number|undefined} kept The period of the answer the store keeps.
 * @param {(weeks: number) => unknown} read Reads a period.
 * @return {{ weeks: import('vue').Ref<number>, periodOptions: import('vue').ComputedRef<Array<{ value: string, label: string }>>, choosePeriod: (value: string) => unknown }}
 */
export function usePeriodSwitch(periods, kept, read) {
	const weeks = ref(periods.includes(kept) ? kept : periods[0])
	const periodOptions = computed(() => periods.map((count) => ({ value: String(count), label: periodLabel(count) })))

	/**
	 * Takes a period of the switch and reads it.
	 * @param {string} value A period of the switch.
	 * @return {unknown} What the read returns.
	 */
	function choosePeriod(value) {
		weeks.value = Number(value)
		return read(weeks.value)
	}

	return { weeks, periodOptions, choosePeriod }
}
