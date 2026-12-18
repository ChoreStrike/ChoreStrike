<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<!-- How clean the house was (FEAT-UX-058, ADR-025): the value of each
	     day of the last weeks for the whole household, a floor or a room.
	     The server keeps a day when it ends; today is the current value. -->
	<div class="cleanliness-history" data-testid="cleanliness-history">
		<div class="controls">
			<SegmentedSwitch
				:modelValue="String(weeks)"
				:options="periodOptions"
				:label="t('chorestrike', 'Period')"
				testidPrefix="cleanliness-weeks"
				@update:modelValue="choosePeriod" />
			<label class="subject">
				<span>{{ t('chorestrike', 'Area') }}</span>
				<select v-model="subject" data-testid="cleanliness-subject">
					<option value="house">{{ t('chorestrike', 'Whole household') }}</option>
					<optgroup v-if="floorOptions.length > 0" :label="t('chorestrike', 'Floors')">
						<option v-for="floor in floorOptions" :key="floor.value" :value="floor.value">{{ floor.name }}</option>
					</optgroup>
					<optgroup v-for="floor in floorOptions" :key="`rooms-${floor.value}`" :label="floor.name">
						<option v-for="room in floor.rooms" :key="room.value" :value="room.value">{{ room.name }}</option>
					</optgroup>
				</select>
			</label>
		</div>

		<ErrorState
			v-if="store.failed"
			data-testid="cleanliness-history-error"
			:message="t('chorestrike', 'Could not load the cleanliness history')"
			@retry="store.fetch(weeks)" />
		<p v-else-if="!store.view" class="hint" data-testid="cleanliness-history-loading">
			{{ t('chorestrike', 'Loading…') }}
		</p>
		<template v-else>
			<p class="hint" data-testid="cleanliness-history-hint">
				{{ t('chorestrike', 'The cleanliness at the end of each day. Today is the current value.') }}
				<span v-if="store.view.firstDay === null" data-testid="cleanliness-history-start">
					{{ t('chorestrike', 'The history starts today: from now on, the value of each day is kept.') }}
				</span>
				<span v-else-if="store.view.firstDay > store.view.from" data-testid="cleanliness-history-start">
					{{ t('chorestrike', 'No value was kept before {date}.', { date: formatPastDayKey(store.view.firstDay, store.view.to) }) }}
				</span>
			</p>
			<p v-if="rows.length === 0" class="hint" data-testid="cleanliness-history-empty">
				{{ t('chorestrike', 'No value in this period.') }}
			</p>
			<template v-else>
				<CleanlinessChart
					:days="store.view.days"
					:values="values"
					:label="t('chorestrike', '{name}: cleanliness of the last {n} weeks', { name: subjectName, n: store.view.weeks })"
					:busy="store.loading" />
				<details class="table-view" data-testid="cleanliness-table">
					<summary>{{ t('chorestrike', 'Show the values as a table') }}</summary>
					<div class="table-scroll" tabindex="0">
						<table>
							<caption>{{ subjectName }}</caption>
							<thead>
								<tr>
									<th scope="col">
										{{ t('chorestrike', 'Day') }}
									</th>
									<th scope="col" class="number">
										{{ t('chorestrike', 'Cleanliness') }}
									</th>
								</tr>
							</thead>
							<tbody>
								<tr v-for="row in rows" :key="row.day">
									<th scope="row">
										{{ row.day === store.view.to ? t('chorestrike', 'Today') : formatPastDayKey(row.day, store.view.to) }}
									</th>
									<td class="number">
										{{ t('chorestrike', '{percent}%', { percent: row.value }) }}
									</td>
								</tr>
							</tbody>
						</table>
					</div>
				</details>
			</template>
		</template>
	</div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import ErrorState from '../Common/ErrorState.vue'
import SegmentedSwitch from '../Common/SegmentedSwitch.vue'
import CleanlinessChart from './CleanlinessChart.vue'
import { useCleanlinessHistoryStore } from '../../store/cleanlinessHistory.js'
import { useRoomsStore } from '../../store/rooms.js'
import { formatPastDayKey } from '../../utils/dateKeys.js'
import { t } from '../../utils/l10n.js'
import { logger } from '../../utils/logger.js'

const PERIODS = [4, 12]

const store = useCleanlinessHistoryStore()
const roomsStore = useRoomsStore()
// The store keeps the last answer: coming back starts on the period it shows.
const weeks = ref(PERIODS.includes(store.view?.weeks) ? store.view.weeks : PERIODS[0])
/** `house`, `floor:<id>` or `room:<id>`. */
const subject = ref('house')

const periodOptions = computed(() => PERIODS.map((count) => ({ value: String(count), label: t('chorestrike', 'Last {n} weeks', { n: count }) })))

/**
 * The floors of the answer in the household's order, each with its rooms.
 * The names come from the structure the app already holds; a floor or a
 * room it does not know has no entry.
 */
const floorOptions = computed(() => {
	const floorIds = new Set((store.view?.floors ?? []).map((floor) => floor.id))
	const roomIds = new Set((store.view?.rooms ?? []).map((room) => room.id))
	return roomsStore.orderedFloors
		.filter((floor) => floorIds.has(floor.id))
		.map((floor) => ({
			value: `floor:${floor.id}`,
			name: floor.name,
			rooms: roomsStore.rooms
				.filter((room) => room.floorId === floor.id && roomIds.has(room.id))
				.map((room) => ({ value: `room:${room.id}`, name: room.name })),
		}))
})

/** The chosen line; a subject the answer no longer has falls back to the house. */
const chosen = computed(() => {
	const [kind, id] = subject.value.split(':')
	const list = kind === 'floor' ? store.view?.floors : kind === 'room' ? store.view?.rooms : null
	const series = list?.find((item) => item.id === Number(id))
	const option = floorOptions.value.flatMap((floor) => [floor, ...floor.rooms]).find((item) => item.value === subject.value)
	return series && option
		? { values: series.values, name: option.name }
		: { values: store.view?.house ?? [], name: t('chorestrike', 'Whole household') }
})
const values = computed(() => chosen.value.values)
const subjectName = computed(() => chosen.value.name)

/** The days that have a value, newest first: what the table lists. */
const rows = computed(() => (store.view?.days ?? [])
	.map((day, index) => ({ day, value: values.value[index] ?? null }))
	.filter((row) => row.value !== null)
	.reverse())

onMounted(async () => {
	store.fetch(weeks.value)
	// Another page may not have read the structure yet; without it the whole household stays the only choice.
	if (roomsStore.floors.length === 0 || roomsStore.rooms.length === 0) {
		try {
			await roomsStore.fetchFloorsWithRooms()
		} catch {
			// The store logged the failure; the section goes on with the whole household.
			logger.warn('Cleanliness history without floors and rooms', { component: 'CleanlinessHistory', action: 'mounted' })
		}
	}
})

/**
 * Takes a period and reads it; the line of the old one stays until the answer is there.
 * @param {string} value A period of the switch.
 */
function choosePeriod(value) {
	weeks.value = Number(value)
	store.fetch(weeks.value)
}
</script>

<style scoped>
.controls {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.5rem 1rem;
	margin-bottom: 0.5rem;
}

.subject {
	display: inline-flex;
	align-items: center;
	gap: 0.5rem;
	padding-inline: 0.5rem;
	font-size: 0.9rem;
	color: var(--color-main-text);
}

.subject select {
	min-height: 44px;
	max-width: 100%;
	margin: 0;
}

.hint {
	margin: 0 0 0.5rem;
	padding-inline: 0.5rem;
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
}

.table-view {
	margin-top: 0.25rem;
	padding-inline: 0.5rem;
	font-size: 0.9rem;
}

/* A list item keeps the disclosure marker; the padding makes the 44px target. */
.table-view summary {
	padding: 0.75rem 0;
	cursor: pointer;
	color: var(--color-main-text);
}

.table-scroll {
	max-height: 16rem;
	overflow-y: auto;
}

table {
	width: 100%;
	max-width: 24rem;
	border-collapse: collapse;
}

caption {
	padding: 0.25rem 0;
	text-align: start;
	font-weight: 600;
}

th,
td {
	padding: 0.35rem 0.5rem 0.35rem 0;
	border-bottom: 1px solid var(--color-border);
	text-align: start;
	font-weight: normal;
}

thead th {
	color: var(--color-text-maxcontrast);
}

.number {
	text-align: end;
	font-variant-numeric: tabular-nums;
}
</style>
