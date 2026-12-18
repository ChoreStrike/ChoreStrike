/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { describe, expect, it } from '@jest/globals'
import { CHART_HEIGHT, CHART_MARGIN, dayX, labelledDays, lineMarks, nearestDay, percentY, plotArea, valueRuns } from '../../../src/utils/cleanlinessChart.js'

/**
 * Geometry of the cleanliness line chart (ADR-025): days along x, percent
 * along y, and a gap where a day has no value.
 */
describe('cleanliness chart geometry', () => {
	// A plot 100 px wide and 144 px high: easy figures.
	const width = CHART_MARGIN.left + 100 + CHART_MARGIN.right
	const area = plotArea(width)

	it('leaves room for the tick labels, the end label and the day labels', () => {
		expect(area).toEqual({ left: 44, right: 144, top: 12, bottom: CHART_HEIGHT - 24 })
	})

	it('keeps a plot when the chart is narrower than its margins', () => {
		expect(plotArea(10).right).toBeGreaterThan(plotArea(10).left)
	})

	it('spreads the days from the left edge to the right one', () => {
		expect([0, 2, 4].map((index) => dayX(index, 5, area))).toEqual([44, 94, 144])
		// A single day is today: it sits where today always sits.
		expect(dayX(0, 1, area)).toBe(144)
	})

	it('puts 100 percent at the top and 0 at the bottom', () => {
		expect([0, 50, 100].map((percent) => percentY(percent, area))).toEqual([156, 84, 12])
	})

	it('splits the days into runs at every gap', () => {
		expect(valueRuns([null, 10, 20, undefined, 0, null])).toEqual([
			[{ index: 1, value: 10 }, { index: 2, value: 20 }],
			[{ index: 4, value: 0 }],
		])
		expect(valueRuns([null, null])).toEqual([])
	})

	it('draws a path per run and a dot for a day that stands alone', () => {
		const marks = lineMarks([0, 100, null, 50, null], width)

		expect(marks.paths).toEqual(['M44 156 L69 12'])
		expect(marks.dots).toEqual([{ index: 3, x: 119, y: 84 }])
	})

	it('never bridges a gap', () => {
		const { paths } = lineMarks([10, 20, null, 30, 40], width)

		expect(paths).toHaveLength(2)
		expect(paths.every((path) => path.split('L').length === 2)).toBe(true)
	})

	it('finds the day nearest to a position, also outside the plot', () => {
		expect([44, 60, 82, 143, 0, 999].map((x) => nearestDay(x, 5, width))).toEqual([0, 1, 2, 4, 0, 4])
		expect(nearestDay(80, 1, width)).toBe(0)
	})

	it('labels every week of four and every fourth week of twelve, today always', () => {
		expect(labelledDays(28, 600)).toEqual([6, 13, 20, 27])
		expect(labelledDays(84, 600)).toEqual([27, 55, 83])
		expect(labelledDays(1, 600)).toEqual([0])
	})

	it('labels every second of them where the labels would touch', () => {
		// A phone: the plot is 200 px wide, four labels need 256.
		expect(labelledDays(28, 292)).toEqual([13, 27])
		expect(labelledDays(84, 292)).toEqual([27, 55, 83])
	})
})
