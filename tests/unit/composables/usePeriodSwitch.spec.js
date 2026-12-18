/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { EVALUATION_PERIODS, RANKING_PERIODS, usePeriodSwitch } from '../../../src/composables/usePeriodSwitch.js'

jest.mock('@nextcloud/l10n', () => ({
	translate: (app, text, vars) => (vars ? Object.keys(vars).reduce((out, key) => out.replace(`{${key}}`, String(vars[key])), text) : text),
}))

/** The one period switch of Insights (CS-PLAN-092 RF-092-05). */
describe('usePeriodSwitch', () => {
	it('offers the periods of the statistics and the ranking from one source', () => {
		expect(EVALUATION_PERIODS).toEqual([4, 12])
		expect(RANKING_PERIODS).toEqual([1, 4, 12])
		expect(usePeriodSwitch(RANKING_PERIODS, undefined, jest.fn()).periodOptions.value).toEqual([
			{ value: '1', label: 'Current week' },
			{ value: '4', label: 'Last 4 weeks' },
			{ value: '12', label: 'Last 12 weeks' },
		])
	})

	it('starts on the period of the kept answer, else on the first', () => {
		expect(usePeriodSwitch(EVALUATION_PERIODS, 12, jest.fn()).weeks.value).toBe(12)
		expect(usePeriodSwitch(EVALUATION_PERIODS, 1, jest.fn()).weeks.value).toBe(4)
		expect(usePeriodSwitch(RANKING_PERIODS, undefined, jest.fn()).weeks.value).toBe(1)
	})

	it('reads the period chosen and hands back what the read returns', () => {
		const read = jest.fn().mockReturnValue('reading')
		const { weeks, choosePeriod } = usePeriodSwitch(EVALUATION_PERIODS, undefined, read)

		expect(choosePeriod('12')).toBe('reading')
		expect(read).toHaveBeenCalledWith(12)
		expect(weeks.value).toBe(12)
	})
})
