<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<!-- One line: the cleanliness of one subject per day (ADR-025). The
	     frame is a slider over the days: the pointer or the arrow keys pick
	     a day, the readout above the plot gives its value. A day without a
	     value is a gap in the line. The table of the section carries every
	     value without the chart. -->
	<div ref="frame"
		class="cleanliness-chart"
		:class="{ busy }"
		role="slider"
		tabindex="0"
		aria-orientation="horizontal"
		:aria-label="label"
		aria-valuemin="0"
		:aria-valuemax="values.length - 1"
		:aria-valuenow="shownIndex"
		:aria-valuetext="t('chorestrike', '{day}: {value}', { day: shownDay, value: shownValue })"
		data-testid="cleanliness-chart"
		@pointerdown="track"
		@pointermove="track"
		@pointerleave="release"
		@blur="active = null"
		@keydown="onKey">
		<p class="readout" data-testid="cleanliness-readout">
			<strong>{{ shownValue }}</strong>
			<span>{{ shownDay }}</span>
		</p>
		<svg ref="plot"
			:width="width"
			:height="CHART_HEIGHT"
			:viewBox="`0 0 ${width} ${CHART_HEIGHT}`"
			aria-hidden="true"
			focusable="false">
			<g v-for="tick in valueTicks" :key="tick.value">
				<line class="grid"
					:x1="area.left"
					:x2="area.right"
					:y1="tick.y"
					:y2="tick.y" />
				<text class="tick"
					:x="area.left - 8"
					:y="tick.y"
					text-anchor="end"
					dominant-baseline="middle">{{ tick.label }}</text>
			</g>
			<text v-for="tick in dayTickLabels"
				:key="`day-${tick.index}`"
				class="tick"
				:x="tick.x"
				:y="CHART_HEIGHT - 6"
				:text-anchor="tick.index === values.length - 1 ? 'end' : 'middle'">{{ tick.label }}</text>

			<line v-if="active !== null"
				class="crosshair"
				data-testid="cleanliness-crosshair"
				:x1="x(active)"
				:x2="x(active)"
				:y1="area.top"
				:y2="area.bottom" />
			<path v-for="(path, index) in marks.paths"
				:key="`path-${index}`"
				class="line"
				:d="path" />
			<circle v-for="dot in marks.dots"
				:key="`dot-${dot.index}`"
				class="dot"
				:cx="dot.x"
				:cy="dot.y"
				r="4" />
			<circle v-for="index in markedDays"
				:key="`mark-${index}`"
				class="dot"
				:cx="x(index)"
				:cy="percentY(values[index], area)"
				r="4" />
			<text v-if="lastValue !== null"
				class="end-label"
				data-testid="cleanliness-end-label"
				:x="area.right + 8"
				:y="percentY(lastValue, area)"
				dominant-baseline="middle">{{ percentLabel(lastValue) }}</text>
		</svg>
	</div>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { CHART_HEIGHT, CHART_TICKS, dayX, labelledDays, lineMarks, nearestDay, percentY, plotArea } from '../../utils/cleanlinessChart.js'
import { formatDayMonthKey, formatPastDayKey } from '../../utils/dateKeys.js'
import { t } from '../../utils/l10n.js'

const props = defineProps({
	/** House-local `YYYY-MM-DD` keys, ascending; the last one is today. */
	days: { type: Array, required: true },
	/** One whole percent per day, null where the day has no value. */
	values: { type: Array, required: true },
	/** What the chart shows, for assistive technology. */
	label: { type: String, required: true },
	/** A newer read is on its way: the old line stays, dimmed. */
	busy: { type: Boolean, default: false },
})

const FALLBACK_WIDTH = 320
const KEY_STEPS = { ArrowLeft: -1, ArrowDown: -1, ArrowRight: 1, ArrowUp: 1, PageDown: -7, PageUp: 7 }

const frame = ref(null)
const plot = ref(null)
const width = ref(FALLBACK_WIDTH)
/** The day the pointer or the keyboard picked, null for today. */
const active = ref(null)
let observer = null
/** The left edge of the plot while the pointer is over it, null to measure again. */
let plotLeft = null

const last = computed(() => props.values.length - 1)
const shownIndex = computed(() => Math.min(active.value ?? last.value, last.value))
const area = computed(() => plotArea(width.value))
const marks = computed(() => lineMarks(props.values, width.value))
const dayTicks = computed(() => labelledDays(props.values.length, width.value))
// The axes depend on the days and the width only: a picked day does not format them again.
const valueTicks = computed(() => CHART_TICKS.map((value) => ({ value, y: percentY(value, area.value), label: percentLabel(value) })))
const dayTickLabels = computed(() => dayTicks.value.map((index) => ({ index, x: x(index), label: tickLabel(index) })))
const shownDay = computed(() => dayLabel(shownIndex.value))
const shownValue = computed(() => valueLabel(shownIndex.value))
const lastValue = computed(() => props.values[last.value] ?? null)
/** Today and the picked day get a marker where they sit on the line. */
const markedDays = computed(() => [...new Set([last.value, shownIndex.value])]
	.filter((index) => props.values[index] !== null && props.values[index] !== undefined)
	.filter((index) => !marks.value.dots.some((dot) => dot.index === index)))

onMounted(() => {
	measure()
	if (typeof ResizeObserver === 'function') {
		observer = new ResizeObserver(measure)
		observer.observe(frame.value)
	}
})
onBeforeUnmount(() => observer?.disconnect())

/** Takes the width the frame has; a frame without layout keeps the fallback. */
function measure() {
	width.value = frame.value?.clientWidth || FALLBACK_WIDTH
	plotLeft = null
}

/**
 * The x of a day in the plot.
 * @param {number} index Position of the day in the period.
 * @return {number}
 */
function x(index) {
	return dayX(index, props.values.length, area.value)
}

/**
 * Picks the day under the pointer.
 * @param {PointerEvent} event A move or a press inside the frame.
 */
function track(event) {
	// Measured on a press and on the first move over the plot, not on every move.
	if (event.type !== 'pointermove' || plotLeft === null) {
		plotLeft = plot.value?.getBoundingClientRect().left ?? 0
	}
	active.value = nearestDay(event.clientX - plotLeft, props.values.length, width.value)
}

/**
 * A mouse that leaves gives the readout back to today; a finger that lifts
 * keeps the day it picked until the focus moves on.
 * @param {PointerEvent} event The leave.
 */
function release(event) {
	plotLeft = null
	if (event.pointerType === 'mouse') {
		active.value = null
	}
}

/**
 * Moves the picked day by the keyboard.
 * @param {KeyboardEvent} event A key on the focused frame.
 */
function onKey(event) {
	const target = event.key === 'Home' ? 0 : event.key === 'End' ? last.value : null
	if (event.key === 'Escape') {
		active.value = null
	} else if (target !== null) {
		active.value = target
	} else if (KEY_STEPS[event.key] !== undefined) {
		active.value = Math.min(last.value, Math.max(0, shownIndex.value + KEY_STEPS[event.key]))
	} else {
		return
	}
	event.preventDefault()
}

/**
 * A percent value as text.
 * @param {number} percent Whole percent.
 * @return {string}
 */
function percentLabel(percent) {
	return t('chorestrike', '{percent}%', { percent })
}

/**
 * The value of a day in words.
 * @param {number} index Position of the day in the period.
 * @return {string}
 */
function valueLabel(index) {
	const value = props.values[index]
	return value === null || value === undefined ? t('chorestrike', 'No value') : percentLabel(value)
}

/**
 * The name of a day: today by its word.
 * @param {number} index Position of the day in the period.
 * @return {string}
 */
function dayLabel(index) {
	return index === last.value ? t('chorestrike', 'Today') : formatPastDayKey(props.days[index], props.days[last.value])
}

/**
 * The label of a day below the axis: day and month, short.
 * @param {number} index Position of the day in the period.
 * @return {string}
 */
function tickLabel(index) {
	return index === last.value ? t('chorestrike', 'Today') : formatDayMonthKey(props.days[index])
}
</script>

<style scoped>
.cleanliness-chart {
	/* A horizontal drag scrubs the days; a vertical one still scrolls the page. */
	touch-action: pan-y;
	border-radius: var(--border-radius-large, 12px);
	transition: opacity var(--cs-duration-fast, 150ms);
}

.cleanliness-chart:focus-visible {
	outline: 2px solid var(--color-main-text);
	outline-offset: 2px;
}

.cleanliness-chart.busy {
	opacity: 0.6;
}

.readout {
	display: flex;
	align-items: baseline;
	gap: 0.5rem;
	margin: 0;
	padding-inline: 0.5rem;
	color: var(--color-text-maxcontrast);
	font-size: 0.85rem;
}

.readout strong {
	color: var(--color-main-text);
	font-size: 1.25rem;
	font-weight: 600;
}

svg {
	display: block;
	max-width: 100%;
}

.grid {
	stroke: var(--color-border);
	stroke-width: 1;
}

.crosshair {
	stroke: var(--color-border-maxcontrast);
	stroke-width: 1;
}

.line {
	fill: none;
	stroke: var(--color-primary-element);
	stroke-width: 2;
	stroke-linecap: round;
	stroke-linejoin: round;
}

/* The ring in the surface colour keeps a marker legible on its line. */
.dot {
	fill: var(--color-primary-element);
	stroke: var(--color-main-background);
	stroke-width: 2;
}

.tick,
.end-label {
	fill: var(--color-text-maxcontrast);
	font-size: 12px;
	font-variant-numeric: tabular-nums;
}

.end-label {
	fill: var(--color-main-text);
	font-weight: 600;
}

@media (prefers-reduced-motion: reduce) {
	.cleanliness-chart {
		transition: none;
	}
}
</style>
