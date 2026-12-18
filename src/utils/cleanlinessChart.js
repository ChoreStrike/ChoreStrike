/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

/**
 * Geometry of the cleanliness line chart (CS-PLAN-092 WP-S, ADR-025): days
 * along x, 0 to 100 percent along y. A day without a value is a gap: the
 * line stops and starts again, it never bridges a day nothing is known of.
 */

/** Space around the plot: tick labels left, the end label right, day labels below. */
export const CHART_MARGIN = Object.freeze({ top: 12, right: 48, bottom: 24, left: 44 })
export const CHART_HEIGHT = 180
/** The percent values that get a gridline and a tick label. */
export const CHART_TICKS = Object.freeze([0, 50, 100])

/**
 * The plot area of a chart of a given width.
 * @param {number} width Width of the whole chart in px.
 * @return {{left: number, right: number, top: number, bottom: number}}
 */
export function plotArea(width) {
	return {
		left: CHART_MARGIN.left,
		right: Math.max(CHART_MARGIN.left + 1, width - CHART_MARGIN.right),
		top: CHART_MARGIN.top,
		bottom: CHART_HEIGHT - CHART_MARGIN.bottom,
	}
}

/**
 * The x of a day.
 * @param {number} index Position of the day in the period.
 * @param {number} count Days of the period.
 * @param {{left: number, right: number}} area The plot area.
 * @return {number}
 */
export function dayX(index, count, area) {
	return count < 2 ? area.right : area.left + (area.right - area.left) * index / (count - 1)
}

/**
 * The y of a value.
 * @param {number} percent 0 to 100.
 * @param {{top: number, bottom: number}} area The plot area.
 * @return {number}
 */
export function percentY(percent, area) {
	return area.bottom - (area.bottom - area.top) * percent / 100
}

/**
 * The runs of consecutive days that have a value.
 * @param {Array<?number>} values One value per day, null for a gap.
 * @return {Array<Array<{index: number, value: number}>>}
 */
export function valueRuns(values) {
	const runs = []
	let run = null
	values.forEach((value, index) => {
		if (value === null || value === undefined) {
			run = null
			return
		}
		if (run === null) {
			run = []
			runs.push(run)
		}
		run.push({ index, value })
	})
	return runs
}

/**
 * What the chart draws: a path per run of two days or more, a dot per day
 * that stands alone.
 * @param {Array<?number>} values One value per day, null for a gap.
 * @param {number} width Width of the whole chart in px.
 * @return {{paths: Array<string>, dots: Array<{index: number, x: number, y: number}>}}
 */
export function lineMarks(values, width) {
	const area = plotArea(width)
	const round = (number) => Math.round(number * 10) / 10
	const point = ({ index, value }) => ({ index, x: round(dayX(index, values.length, area)), y: round(percentY(value, area)) })
	const paths = []
	const dots = []
	for (const run of valueRuns(values)) {
		const points = run.map(point)
		if (points.length === 1) {
			dots.push(points[0])
		} else {
			paths.push(points.map(({ x, y }, position) => `${position === 0 ? 'M' : 'L'}${x} ${y}`).join(' '))
		}
	}
	return { paths, dots }
}

/**
 * The day nearest to an x inside the chart.
 * @param {number} x Horizontal position in px, from the chart's left edge.
 * @param {number} count Days of the period.
 * @param {number} width Width of the whole chart in px.
 * @return {number} Position of the day in the period.
 */
export function nearestDay(x, count, width) {
	const area = plotArea(width)
	if (count < 2) {
		return 0
	}
	const position = Math.round((x - area.left) / (area.right - area.left) * (count - 1))
	return Math.min(count - 1, Math.max(0, position))
}

/** The room a day label needs below the axis, in px. */
const DAY_LABEL_WIDTH = 64

/**
 * The days that get a label below the axis: every week of four, every
 * fourth week of twelve, counted back from today so today is always one.
 * A narrow chart labels every second of them, so no two labels touch.
 * @param {number} count Days of the period.
 * @param {number} width Width of the whole chart in px.
 * @return {Array<number>} Positions in the period, ascending.
 */
export function labelledDays(count, width) {
	const area = plotArea(width)
	let step = count > 28 ? 28 : 7
	if (Math.ceil(count / step) * DAY_LABEL_WIDTH > area.right - area.left) {
		step *= 2
	}
	const days = []
	for (let index = count - 1; index >= 0; index -= step) {
		days.unshift(index)
	}
	return days
}
