/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

/**
 * How Today, the task list and the calendar name a due window (ADR-023):
 * the due day is the target, the flex days after it are a buffer. Pure;
 * the house-local keys come from the caller.
 */

import { translate as t } from '@nextcloud/l10n'
import { addDaysToKey, daysBetweenKeys, formatDayKey, formatWeekdayKey } from './dateKeys.js'

/** Today lies before the due day. */
export const DUE_AHEAD = 'ahead'
/** Today is the due day. Also the due class and the CSS class of that state. */
export const DUE_TODAY = 'today'
/** Today lies after the due day, inside the window. Also the due class and the CSS class of that state. */
export const DUE_BUFFER = 'buffer'

/**
 * A day as a label names it from today: the weekday within a week, the
 * date beyond.
 * @param {string} dayKey House-local day.
 * @param {string} todayKey Today's house-local key.
 * @return {string}
 */
function nearDayLabel(dayKey, todayKey) {
	return daysBetweenKeys(todayKey, dayKey) < 7 ? formatWeekdayKey(dayKey) : formatDayKey(dayKey)
}

/**
 * Where today lies against the due day of a cycle (ADR-023 decision 2).
 * @param {?string} dueKey The cycle's due day (`centreOn` of its block).
 * @param {?string} endKey The window's last house-local day.
 * @param {string} todayKey Today's house-local key.
 * @return {string} DUE_AHEAD, DUE_TODAY or DUE_BUFFER; '' without a due day or once the window has ended.
 */
export function dueDayState(dueKey, endKey, todayKey) {
	const toDue = daysBetweenKeys(todayKey, dueKey)
	if (toDue === null) {
		return ''
	}
	if (toDue >= 0) {
		return toDue === 0 ? DUE_TODAY : DUE_AHEAD
	}
	const toEnd = daysBetweenKeys(todayKey, endKey)
	return toEnd !== null && toEnd >= 0 ? DUE_BUFFER : ''
}

/**
 * The one label of a cycle against today, for a row of Today and of the
 * task list: when it is due, and in the buffer how long the buffer lasts.
 * Empty without a due day or once the window has ended.
 * @param {?string} dueKey The cycle's due day (`centreOn` of its block).
 * @param {?string} endKey The window's last house-local day.
 * @param {string} todayKey Today's house-local key.
 * @return {string}
 */
export function dueDayLabel(dueKey, endKey, todayKey) {
	const state = dueDayState(dueKey, endKey, todayKey)
	if (state === DUE_TODAY) {
		return t('chorestrike', 'Due today')
	}
	if (state === DUE_AHEAD) {
		return daysBetweenKeys(todayKey, dueKey) === 1
			? t('chorestrike', 'Due tomorrow')
			: t('chorestrike', 'Due {day}', { day: nearDayLabel(dueKey, todayKey) })
	}
	if (state !== DUE_BUFFER) {
		return ''
	}
	if (endKey === todayKey) {
		return t('chorestrike', 'Last day')
	}
	return t('chorestrike', 'Buffer until {day}', { day: nearDayLabel(endKey, todayKey) })
}

/**
 * The due day of a window: its middle day, a postponement included
 * (ADR-021 decision 1: the centre plus and minus the flex days).
 * @param {?string} startKey The window's first house-local day.
 * @param {?string} endKey The window's last house-local day.
 * @return {string} `Y-m-d`, or '' without a window.
 */
export function windowDueKey(startKey, endKey) {
	const days = daysBetweenKeys(startKey, endKey)
	return days === null ? '' : addDaysToKey(startKey, Math.floor(Math.max(0, days) / 2))
}

/**
 * A window for an entry of the calendar, its due day first: "only Tue" for
 * a single day, else the due day and the window's first and last day —
 * weekdays while the window is shorter than a week, dates beyond.
 * @param {string} startKey The window's first house-local day.
 * @param {string} endKey The window's last house-local day.
 * @param {string} dueKey The entry's due day.
 * @return {string}
 */
export function windowRangeLabel(startKey, endKey, dueKey) {
	const days = daysBetweenKeys(startKey, endKey)
	if (days === null) {
		return ''
	}
	if (days <= 0) {
		return t('chorestrike', 'only {day}', { day: formatWeekdayKey(endKey) })
	}
	const label = days < 7 ? formatWeekdayKey : formatDayKey
	return t('chorestrike', 'due {day} · {from}–{to}', {
		day: label(dueKey),
		from: label(startKey),
		to: label(endKey),
	})
}
