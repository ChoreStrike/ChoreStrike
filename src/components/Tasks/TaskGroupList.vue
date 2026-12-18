<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<div class="task-group-list" data-testid="task-group-list">
		<EmptyState
			v-if="sections.length === 0"
			icon="List"
			:message="t('chorestrike', 'No tasks yet')" />
		<section v-for="section in sections" :key="section.key" class="group-section">
			<header v-if="section.label" class="section-heading" :data-testid="`task-floor-${section.key}`">
				<span class="section-name">
					<PlaceTile v-if="section.tile"
						:tile="section.tile"
						size="small"
						data-testid="floor-tile" />
					<h2>{{ section.label }}</h2>
				</span>
				<span class="section-facts">
					<span v-if="hasCleanliness(section)"
						class="group-count"
						:title="t('chorestrike', 'Cleanliness')"
						data-testid="floor-cleanliness">{{ percentLabel(section.cleanliness) }}</span>
					<span class="group-count">{{ openLabel(section.open) }}</span>
				</span>
			</header>
			<div v-for="group in section.groups"
				:key="group.key"
				class="group"
				:class="{ open: group.key === openKey }"
				:data-testid="`task-group-${group.key}`">
				<div class="group-heading">
					<button type="button"
						class="group-toggle"
						:aria-expanded="group.key === openKey ? 'true' : 'false'"
						:aria-controls="`task-group-rows-${group.key}`"
						data-testid="task-group-toggle"
						@click="$emit('toggle', group.key)">
						<ExpandChevron :open="group.key === openKey" />
						<PlaceTile v-if="group.tile" :tile="group.tile" data-testid="room-tile" />
						<span class="group-name" data-testid="task-group-name">{{ group.label }}</span>
						<span class="group-status">
							<span v-if="group.overdue > 0" class="group-overdue" data-testid="task-group-overdue">
								{{ t('chorestrike', '{count} overdue', { count: group.overdue }) }}
							</span>
							<span class="group-count" data-testid="task-group-open">{{ openLabel(group.open) }}</span>
						</span>
						<span v-if="group.room" class="group-room-facts" :class="{ 'after-tile': group.tile }">
							<span v-if="hasCleanliness(group.room)" :title="t('chorestrike', 'Cleanliness')" data-testid="cleanliness-value">{{ percentLabel(group.room.cleanliness) }}</span>
							<span v-if="group.room.lastCleaned" data-testid="room-last-cleaned">
								{{ t('chorestrike', 'Last cleaned: {date}', { date: formatDayKey(group.room.lastCleaned) }) }}
							</span>
						</span>
					</button>
					<NcButton v-if="group.room && canAdd"
						:aria-label="t('chorestrike', 'New task in {room}', { room: group.label })"
						data-testid="room-add-task-button"
						@click="$emit('add', group.room)">
						<template #icon>
							<Icon name="Plus" :size="16" />
						</template>
						{{ t('chorestrike', 'New') }}
					</NcButton>
				</div>
				<!-- A group's rows render when it opens (one open group at a time). -->
				<div v-if="group.key === openKey" :id="`task-group-rows-${group.key}`" class="group-rows">
					<TaskList :roomTasks="group.items" @complete="(...args) => $emit('complete', ...args)" />
				</div>
			</div>
		</section>
	</div>
</template>

<script>
import { NcButton } from '@nextcloud/vue'
import EmptyState from '../Common/EmptyState.vue'
import ExpandChevron from '../Common/ExpandChevron.vue'
import Icon from '../Common/Icon.vue'
import PlaceTile from '../Common/PlaceTile.vue'
import TaskList from './TaskList.vue'
import { formatDayKey } from '../../utils/dateKeys.js'
import { t } from '../../utils/l10n.js'

/**
 * The grouped task list (CS-PLAN-090 WP-C): sections (floors, or one
 * unnamed section of people) of collapsible groups with their open and
 * overdue counts. A floor and a room show their icon on its colour
 * (FEAT-UX-055). A floor shows the cleanliness of its rooms; a room group
 * shows its own (derived on read, ADR-024; none without counted tasks)
 * and "Last cleaned", a house-local day, and offers *New*. Presentation only — the view groups the rows
 * (`utils/taskGrouping.js`) and owns which group is open.
 */
export default {
	name: 'TaskGroupList',

	components: { EmptyState, ExpandChevron, Icon, NcButton, PlaceTile, TaskList },

	props: {
		/** `[{ key, label, open, cleanliness?, tile?, groups: [{ key, label, items, open, overdue, room?, tile? }] }]`; a tile is `{ icon, color }`. */
		sections: {
			type: Array,
			required: true,
		},

		/** Key of the one open group, or null. */
		openKey: {
			type: [String, Number],
			default: null,
		},

		/** Whether the viewer may add a task to a room. */
		canAdd: {
			type: Boolean,
			default: false,
		},
	},

	emits: ['toggle', 'add', 'complete'],

	methods: {
		t,
		formatDayKey,

		openLabel(count) {
			return t('chorestrike', '{count} open', { count })
		},

		/**
		 * A room without counted tasks has no cleanliness, and neither has a
		 * floor without such a room (ADR-024 decision 3).
		 * @param {object} subject The room of a group, or a floor section.
		 * @return {boolean}
		 */
		hasCleanliness(subject) {
			return Number.isFinite(subject.cleanliness)
		},

		/**
		 * A whole percent as the language writes it.
		 * @param {number} percent The value.
		 * @return {string}
		 */
		percentLabel(percent) {
			return t('chorestrike', '{percent}%', { percent })
		},
	},
}
</script>

<style scoped>
.section-heading {
	display: flex;
	align-items: center;
	justify-content: space-between;
	gap: 1rem;
	padding: 1rem 0.75rem 0.25rem;
}

.section-name {
	display: flex;
	align-items: center;
	gap: 0.5rem;
	min-width: 0;
}

.section-heading h2 {
	margin: 0;
	font-size: 0.85rem;
	font-weight: bold;
	letter-spacing: 0.04em;
	text-transform: uppercase;
	color: var(--color-text-maxcontrast);
}

.section-facts {
	display: flex;
	gap: 0.75rem;
}

.group {
	border-block-end: 1px solid var(--color-border);
}

.group-heading {
	display: flex;
	align-items: center;
	gap: 0.5rem;
	padding-inline-end: 0.5rem;
}

.group.open > .group-heading {
	background: var(--color-primary-element-light);
}

.group-toggle {
	display: flex;
	flex: 1;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.25rem 0.5rem;
	min-width: 0;
	min-height: 52px;
	margin: 0;
	padding: 0.25rem 0.75rem;
	border: none;
	border-radius: 0;
	background: transparent;
	color: var(--color-main-text);
	font-weight: normal;
	text-align: start;
	cursor: pointer;
}

.group-toggle:focus-visible {
	outline: 2px solid var(--color-main-text);
	outline-offset: -2px;
}

/* The name keeps its width; on a narrow screen the counts go to a line of
 * their own instead of breaking the name. */
.group-name {
	flex: 1 1 auto;
	min-width: 0;
	font-weight: 600;
	overflow-wrap: anywhere;
}

.group-status {
	display: flex;
	align-items: center;
	gap: 0.5rem;
	margin-inline-start: auto;
}

.group-count,
.group-room-facts {
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
}

.group-room-facts {
	display: flex;
	flex-basis: 100%;
	gap: 0.75rem;
	padding-inline-start: 1.75rem;
}

/* Under the name, which starts after the tile. */
.group-room-facts.after-tile {
	padding-inline-start: 4rem;
}

.group-overdue {
	padding: 0.15rem 0.5rem;
	border-radius: var(--border-radius-pill);
	border: 1px solid var(--color-element-error);
	background: var(--color-error);
	color: var(--color-error-text);
	font-size: 0.8rem;
	font-weight: bold;
}

.group-rows {
	padding: 0.75rem 0;
}
</style>
