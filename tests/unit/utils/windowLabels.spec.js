/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { describe, it, expect } from '@jest/globals'
import { dueDayLabel, dueDayState, windowDueKey, windowRangeLabel } from '../../../src/utils/windowLabels.js'

// CS-PLAN-092 WP-A (ADR-023): the due day is the target, the flex days
// after it are a buffer. Today is Wednesday 2026-11-25 in every case.
describe('windowLabels', () => {
	const TODAY = '2026-11-25'
	const weekday = (key) => {
		const [year, month, day] = key.split('-').map(Number)
		return new Date(year, month - 1, day).toLocaleDateString(undefined, { weekday: 'short' })
	}

	describe('dueDayState', () => {
		it('reads where today lies against the due day and the window', () => {
			expect(dueDayState('2026-11-27', '2026-11-29', TODAY)).toBe('ahead')
			expect(dueDayState(TODAY, '2026-11-27', TODAY)).toBe('today')
			expect(dueDayState('2026-11-23', '2026-11-26', TODAY)).toBe('buffer')
			expect(dueDayState('2026-11-23', TODAY, TODAY)).toBe('buffer')
		})

		it('is empty once the window has ended and without a due day', () => {
			expect(dueDayState('2026-11-22', '2026-11-24', TODAY)).toBe('')
			expect(dueDayState('2026-11-22', null, TODAY)).toBe('')
			expect(dueDayState(null, '2026-11-27', TODAY)).toBe('')
			expect(dueDayState(undefined, undefined, TODAY)).toBe('')
		})
	})

	describe('dueDayLabel', () => {
		it('names the due day ahead: tomorrow, the weekday within a week, the date beyond', () => {
			expect(dueDayLabel('2026-11-26', '2026-11-28', TODAY)).toBe('Due tomorrow')
			expect(dueDayLabel('2026-11-27', '2026-11-29', TODAY)).toBe(`Due ${weekday('2026-11-27')}`)
			expect(dueDayLabel('2026-12-01', '2026-12-03', TODAY)).toBe(`Due ${weekday('2026-12-01')}`)
			// A week ahead the weekday would be ambiguous.
			expect(dueDayLabel('2026-12-02', '2026-12-04', TODAY)).toMatch(/^Due .*2/)
			expect(dueDayLabel('2026-12-02', '2026-12-04', TODAY)).not.toBe(`Due ${weekday('2026-12-02')}`)
		})

		it('says "Due today" on the due day, with and without a buffer after it', () => {
			expect(dueDayLabel(TODAY, '2026-11-27', TODAY)).toBe('Due today')
			expect(dueDayLabel(TODAY, TODAY, TODAY)).toBe('Due today')
		})

		it('names the buffer by how long it lasts, however long the work has been due', () => {
			expect(dueDayLabel('2026-11-24', '2026-11-27', TODAY)).toBe(`Buffer until ${weekday('2026-11-27')}`)
			expect(dueDayLabel('2026-11-22', '2026-11-26', TODAY)).toBe(`Buffer until ${weekday('2026-11-26')}`)
			// A buffer that lasts a week or more names the date.
			expect(dueDayLabel('2026-11-23', '2026-12-03', TODAY)).toMatch(/^Buffer until .*3/)
		})

		it('says "Last day" on the last day of the buffer', () => {
			expect(dueDayLabel('2026-11-23', TODAY, TODAY)).toBe('Last day')
		})

		it('is empty without a due day and once the window has ended', () => {
			expect(dueDayLabel(undefined, undefined, TODAY)).toBe('')
			expect(dueDayLabel('2026-11-22', '2026-11-24', TODAY)).toBe('')
		})
	})

	describe('windowDueKey', () => {
		it('is the middle day of a window, a postponed one included', () => {
			expect(windowDueKey('2026-11-23', '2026-11-27')).toBe('2026-11-25')
			expect(windowDueKey('2026-11-30', '2026-12-02')).toBe('2026-12-01')
			expect(windowDueKey(TODAY, TODAY)).toBe(TODAY)
			expect(windowDueKey(null, TODAY)).toBe('')
		})
	})

	describe('windowRangeLabel', () => {
		it('names a single day, and the due day with the two ends of a longer window', () => {
			expect(windowRangeLabel(TODAY, TODAY, TODAY)).toBe(`only ${weekday(TODAY)}`)
			expect(windowRangeLabel(TODAY, '2026-11-27', '2026-11-26'))
				.toBe(`due ${weekday('2026-11-26')} · ${weekday(TODAY)}–${weekday('2026-11-27')}`)
			expect(windowRangeLabel('2026-11-07', '2026-11-21', '2026-11-14')).toMatch(/^due .*14.* · .*7.*–.*21/)
			expect(windowRangeLabel(null, '2026-11-21', '2026-11-21')).toBe('')
		})
	})
})
