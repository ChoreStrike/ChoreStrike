<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<!-- Which tasks get done regularly (FEAT-UX-058): the closed cycles of
	     the last weeks by how they ended, per category and per task. Tasks
	     are compared, never people. Every row gives its counts in words; the
	     thin bar only shows the split. -->
	<div class="task-regularity" data-testid="task-regularity">
		<SegmentedSwitch
			:modelValue="String(weeks)"
			:options="periodOptions"
			:label="t('chorestrike', 'Period')"
			testidPrefix="regularity-weeks"
			@update:modelValue="choosePeriod" />

		<ErrorState
			v-if="store.failed"
			data-testid="regularity-error"
			:message="t('chorestrike', 'Could not load the statistics')"
			@retry="store.fetch(weeks)" />
		<p v-else-if="!store.view" class="hint" data-testid="regularity-loading">
			{{ t('chorestrike', 'Loading…') }}
		</p>
		<template v-else>
			<p class="hint" data-testid="regularity-hint">
				{{ t('chorestrike', 'How often a task was done by its due day, of all the times it was due and got done or missed since {date}. Open tasks are not counted.', { date: formatDayKey(store.view.from) }) }}
			</p>
			<p v-if="store.view.tasks.length === 0" class="hint" data-testid="regularity-empty">
				{{ t('chorestrike', 'No task was done or missed in this period yet.') }}
			</p>
			<div v-else :aria-busy="store.loading ? 'true' : 'false'" data-testid="regularity-lists">
				<ul class="legend" data-testid="regularity-legend">
					<li v-for="outcome in OUTCOMES" :key="outcome.key">
						<span class="swatch" :class="outcome.key" />{{ outcome.label() }}
					</li>
				</ul>

				<h3>{{ t('chorestrike', 'By category') }}</h3>
				<ul class="rows" data-testid="regularity-categories">
					<RegularityRow v-for="category in store.view.categories"
						:key="category.key"
						:name="categoryLabel(category.key)"
						:counts="category"
						:data-testid="`regularity-category-${category.key}`" />
				</ul>

				<h3>{{ t('chorestrike', 'By task') }}</h3>
				<ul class="rows" data-testid="regularity-tasks">
					<RegularityRow v-for="task in shownTasks"
						:key="task.roomTaskId"
						:name="task.name"
						:place="task.roomName"
						:counts="task"
						:data-testid="`regularity-task-${task.roomTaskId}`" />
				</ul>
				<button v-if="store.view.tasks.length > COLLAPSED"
					type="button"
					class="more"
					:aria-expanded="showAll ? 'true' : 'false'"
					data-testid="regularity-more"
					@click="showAll = !showAll">
					{{ showAll ? t('chorestrike', 'Show fewer') : t('chorestrike', 'Show all {count} tasks', { count: store.view.tasks.length }) }}
				</button>
			</div>
		</template>
	</div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import ErrorState from '../Common/ErrorState.vue'
import SegmentedSwitch from '../Common/SegmentedSwitch.vue'
import RegularityRow from './RegularityRow.vue'
import { useHouseStore } from '../../store/house.js'
import { useRegularityStore } from '../../store/regularity.js'
import { formatDayKey } from '../../utils/dateKeys.js'
import { t } from '../../utils/l10n.js'
import { REGULARITY_OUTCOMES as OUTCOMES } from '../../utils/regularity.js'
import { categoryName } from '../../utils/taskCategories.js'

/** How many tasks show before *Show all*: the least regular ones come first. */
const COLLAPSED = 5
const PERIODS = [4, 12]

const store = useRegularityStore()
const houseStore = useHouseStore()
// The store keeps the last answer: coming back starts on the period it shows.
const weeks = ref(PERIODS.includes(store.view?.weeks) ? store.view.weeks : PERIODS[0])
const showAll = ref(false)

const periodOptions = computed(() => PERIODS.map((count) => ({ value: String(count), label: t('chorestrike', 'Last {n} weeks', { n: count }) })))
const shownTasks = computed(() => (showAll.value ? store.view.tasks : store.view.tasks.slice(0, COLLAPSED)))

onMounted(() => store.fetch(weeks.value))

/**
 * Takes a period and reads it; the list of the old one stays until the answer is there.
 * @param {string} value A period of the switch.
 */
function choosePeriod(value) {
	weeks.value = Number(value)
	store.fetch(weeks.value)
}

/**
 * The household's name of a category.
 * @param {string} key Category key of the evaluation.
 * @return {string}
 */
function categoryLabel(key) {
	return categoryName(houseStore.taskCategories.items.find((item) => item.key === key) ?? { key, label: null })
}
</script>

<style scoped>
.hint {
	margin: 0 0 0.5rem;
	padding-inline: 0.5rem;
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
}

h3 {
	margin: 0.75rem 0 0.25rem;
	padding-inline-start: 0.5rem;
	font-size: 0.95rem;
	font-weight: 600;
}

.legend,
.rows {
	margin: 0;
	padding: 0;
	list-style: none;
}

.legend {
	display: flex;
	flex-wrap: wrap;
	gap: 0.25rem 1rem;
	padding-inline: 0.5rem;
	font-size: 0.85rem;
	color: var(--color-main-text);
}

.legend li {
	display: inline-flex;
	align-items: center;
	gap: 0.35rem;
}

/* The same four fills as the bars (RegularityRow, the second place: a
   third one gets shared classes); the name beside each swatch carries the
   meaning, never the colour alone. */
.swatch {
	width: 0.75rem;
	height: 0.75rem;
	border-radius: 3px;
}

.swatch.byDueDay {
	background: var(--color-element-info);
}

.swatch.inBuffer {
	background: var(--color-element-warning);
}

.swatch.late {
	background: var(--color-element-error);
}

.swatch.missed {
	background: var(--color-background-dark);
	box-shadow: var(--cs-graphic-track-outline);
}

.more {
	min-height: 44px;
	margin: 0.25rem 0 0;
	padding: 0 0.75rem;
	border: 1px solid var(--color-border-dark);
	border-radius: 22px;
	background: var(--color-main-background);
	color: var(--color-main-text);
	cursor: pointer;
}
</style>
