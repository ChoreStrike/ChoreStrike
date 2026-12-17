<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<li class="regularity-row">
		<!-- One task or category of the statistics: its name, the share done by
		     the due day, a thin bar of the split and the counts in words.
		     The comment stays inside the root: the build keeps comments, and one
		     before the root would make this a fragment that drops the caller's
		     `data-testid`. -->
		<div class="head">
			<span class="name">{{ name }}</span>
			<span v-if="place" class="place">{{ place }}</span>
			<span class="share" data-testid="regularity-share">{{ t('chorestrike', '{percent}%', { percent }) }}</span>
		</div>
		<!-- The line below names the counts; the bar only draws them. -->
		<div class="bar" aria-hidden="true">
			<span v-for="segment in segments"
				:key="segment.key"
				class="segment"
				:class="segment.key"
				:style="{ flexGrow: segment.count }"
				:title="segment.title" />
		</div>
		<p class="figures" data-testid="regularity-figures">
			{{ figures }}
		</p>
	</li>
</template>

<script setup>
import { computed } from 'vue'
import { t } from '../../utils/l10n.js'
import { dueDayPercent, REGULARITY_OUTCOMES, regularityFigures } from '../../utils/regularity.js'

const props = defineProps({
	name: { type: String, required: true },
	/** The room of a task; a category has none. */
	place: { type: String, default: '' },
	/** `{ closed, byDueDay, inBuffer, late, missed }`. */
	counts: { type: Object, required: true },
})

const percent = computed(() => dueDayPercent(props.counts))
const figures = computed(() => regularityFigures(props.counts))
// A part at zero draws nothing.
const segments = computed(() => REGULARITY_OUTCOMES
	.filter((outcome) => props.counts[outcome.key] > 0)
	.map((outcome) => ({
		key: outcome.key,
		count: props.counts[outcome.key],
		title: t('chorestrike', '{label}: {count}', { label: outcome.label(), count: props.counts[outcome.key] }),
	})))
</script>

<style scoped>
.regularity-row {
	padding: 0.5rem;
	border-bottom: 1px solid var(--color-border);
}

.head {
	display: flex;
	align-items: baseline;
	gap: 0.5rem;
}

.name {
	font-weight: 600;
	overflow-wrap: anywhere;
}

.place,
.figures {
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
}

.share {
	margin-inline-start: auto;
	font-weight: 600;
	font-variant-numeric: tabular-nums;
}

/* A thin segmented bar: 2px of the surface between the parts. */
.bar {
	display: flex;
	gap: 2px;
	height: 8px;
	margin-block: 0.35rem;
	border-radius: 4px;
	overflow: hidden;
}

.segment {
	flex-basis: 0;
	min-width: 4px;
}

.segment.byDueDay {
	background: var(--color-element-info);
}

.segment.inBuffer {
	background: var(--color-element-warning);
}

.segment.late {
	background: var(--color-element-error);
}

/* Missed is work that did not happen: the empty track, outlined. */
.segment.missed {
	background: var(--color-background-dark);
	box-shadow: var(--cs-graphic-track-outline);
}

.figures {
	margin: 0;
}
</style>
