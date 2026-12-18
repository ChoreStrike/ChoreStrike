<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<div class="task-row-group" :class="[variant, { open: expanded, overdue: overdueRow }]">
		<div class="task-row"
			:class="[variant, { completed: done, overdue: overdueRow, 'cs-just-completed': justCompleted }]"
			:data-testid="variant === 'list' ? 'task-item' : 'today-task-item'">
			<!-- The task list's selection mode (D-092-78): a box instead of Done. -->
			<input v-if="selecting"
				type="checkbox"
				class="select-box"
				:checked="selection.isSelected(id)"
				:aria-label="t('chorestrike', 'Select “{name}”', { name: task.name })"
				data-testid="task-select"
				@change="selection.toggle(id)">
			<HoldButton
				v-else-if="!done"
				:iconSize="22"
				:busy="roomTasksStore.isCompleting(id)"
				:data-testid="variant === 'list' ? 'complete-task-button' : `today-complete-button-${id}`"
				:aria-label="t('chorestrike', 'Mark “{name}” as done', { name: task.name })"
				:title="t('chorestrike', 'Mark as done')"
				tappable
				@tap="picking = true"
				@confirm="$emit('complete', item)" />
			<span v-else class="completed-check" :data-testid="`today-completed-check-${id}`">
				<Icon name="CheckCircle" :size="22" />
			</span>

			<div class="task-info">
				<span class="task-title">
					<span class="task-name">{{ task.name }}</span>
					<Icon v-if="task.visibilityType === VISIBILITY_PRIVATE"
						name="Lock"
						:size="14"
						class="visibility-icon"
						data-testid="visibility-lock-icon"
						:title="t('chorestrike', 'Private task')" />
					<Icon v-if="task.visibilityType === VISIBILITY_ADMIN_ONLY"
						name="Crown"
						:size="14"
						class="visibility-icon"
						data-testid="visibility-crown-icon"
						:title="t('chorestrike', 'Admin-only task')" />
					<span v-if="overdueDays > 0" class="overdue-badge" data-testid="today-overdue-days">
						{{ daysLabel(overdueDays) }}
					</span>
					<span v-if="windowLabel"
						class="window-badge"
						:class="dueState"
						:data-testid="`today-window-${id}`">
						{{ windowLabel }}
					</span>
				</span>
				<TaskMeta :energy="taskEnergy(item)"
					:recurrence="recurrenceLabel(task)"
					:location="location"
					:tile="tile"
					:assignees="assignmentLabel(assignees, userStore.houseUsers)" />
				<p v-if="plannedLabel" class="task-planned" data-testid="catchup-planned">
					{{ plannedLabel }}
				</p>
				<p v-if="variant === 'list'" class="task-due" :class="listDueClass">
					{{ listDueText }}
				</p>
			</div>

			<button type="button"
				class="expand-toggle"
				:aria-expanded="expanded ? 'true' : 'false'"
				:aria-controls="detailsId"
				:aria-label="t('chorestrike', 'Details of “{name}”', { name: task.name })"
				data-testid="task-expand"
				@click="expanded = !expanded">
				<ExpandChevron :open="expanded" />
			</button>
		</div>

		<TaskRowDetails v-if="expanded"
			:id="detailsId"
			:roomTask="roomTask"
			:task="task"
			:cycle="cycle"
			:assignees="assignees"
			:subTaskCount="item.checklistItemCount"
			@record="picking = true"
			@edit="editing = true" />

		<!-- A short tap on Done, or "For someone else": who did it, which sub-tasks are done. -->
		<CompletionPicker v-if="picking"
			:roomTaskId="id"
			:taskId="task.id"
			:assignees="assignees"
			:withoutSubTasks="item.checklistItemCount === 0"
			@close="picking = false"
			@confirm="completeAs" />
		<TaskForm v-if="editing" :item="formItem" @close="editing = false" />
	</div>
</template>

<script setup>
import { computed, ref } from 'vue'
import ExpandChevron from '../Common/ExpandChevron.vue'
import HoldButton from '../Common/HoldButton.vue'
import Icon from '../Common/Icon.vue'
import CompletionPicker from './CompletionPicker.vue'
import TaskForm from './TaskForm.vue'
import TaskMeta from './TaskMeta.vue'
import TaskRowDetails from './TaskRowDetails.vue'
import { useTaskSelection } from '../../composables/useTaskSelection.js'
import { VISIBILITY_ADMIN_ONLY, VISIBILITY_PRIVATE } from '../../constants/taskVisibility.js'
import { useHouseStore } from '../../store/house.js'
import { useRoomsStore } from '../../store/rooms.js'
import { useRoomTasksStore } from '../../store/roomTasks.js'
import { useUserStore } from '../../store/user.js'
import { daysBetweenKeys, formatDayKey, todayKeyInZone } from '../../utils/dateKeys.js'
import { t } from '../../utils/l10n.js'
import { assignmentLabel, cycleOf, daysLabel, dueClass, dueText, locationLabel, recurrenceLabel, taskEnergy } from '../../utils/taskDisplay.js'
import { dueDayLabel, dueDayState } from '../../utils/windowLabels.js'

/**
 * The one task row (CS-PLAN-091 WP-B6, FEAT-UX-040): the same row on
 * Today and in the task list. Holding Done completes the task; a short tap
 * opens the picker for who did it and which sub-tasks are done. A tap on
 * the arrow opens the row in place with everything else
 * ({@link TaskRowDetails}); editing opens the one form.
 *
 * A row whose completion just succeeded shows the check mark for as long
 * as the store marks it, also when the task recurs and stays active
 * (D-090-30).
 */
const props = defineProps({
	/** `{ roomTask, task }`, on Today with `room`, `assignees`, `cycle` and `checklistItemCount`. */
	item: { type: Object, required: true },
	/** The section of Today (`due`, `overdue`, `possible`), or `list` in the task list. */
	variant: { type: String, default: 'due' },
})
const emit = defineEmits(['complete'])

const roomTasksStore = useRoomTasksStore()
const roomsStore = useRoomsStore()
const userStore = useUserStore()
const houseStore = useHouseStore()

const selection = useTaskSelection()
const expanded = ref(false)
const picking = ref(false)
const editing = ref(false)

const task = computed(() => props.item.task)
const roomTask = computed(() => props.item.roomTask)
// Its own computed: a reread of the structure renders the row again only when its tile changed.
const tile = computed(() => roomsStore.roomTile(roomTask.value.roomId))
const id = computed(() => roomTask.value.id)
const detailsId = computed(() => `task-row-details-${id.value}`)
const cycle = computed(() => cycleOf(props.item) ?? null)
const assignees = computed(() => props.item.assignees ?? roomTask.value.assignees ?? [])
const justCompleted = computed(() => roomTasksStore.wasJustCompleted(id.value))
const done = computed(() => !roomTask.value.isActive || justCompleted.value)
const selecting = computed(() => props.variant === 'list' && selection?.active.value === true)
// The list marks the row as its due text reads it: the cycle, else the stored status.
const dueRoomTask = computed(() => ({ ...roomTask.value, cycle: cycle.value }))
const listDueClass = computed(() => (props.variant === 'list' ? dueClass(dueRoomTask.value, houseStore.timezone) : ''))
const listDueText = computed(() => (props.variant === 'list' ? dueText(dueRoomTask.value, houseStore.timezone) : ''))
const overdueRow = computed(() => props.variant === 'overdue' || listDueClass.value === 'overdue')
const todayKey = computed(() => todayKeyInZone(houseStore.timezone))
/** The form edits the room task with what the row knows of it. */
const formItem = computed(() => ({ task: task.value, roomTask: { ...roomTask.value, assignees: assignees.value, cycle: cycle.value } }))

const location = computed(() => {
	const room = props.item.room ?? roomsStore.getRoomById(roomTask.value.roomId)
	return locationLabel(room, roomsStore.getFloorById(room?.floorId))
})

/**
 * The planned day of overdue work on Today, straight from the cycle
 * block: the missed day, with the end of its window where that is a later
 * day (C1c).
 */
const plannedLabel = computed(() => {
	const planned = cycle.value?.centreOn
	if (props.variant !== 'overdue' || !planned) {
		return ''
	}
	const date = formatDayKey(planned)
	const end = cycle.value.windowEndOn
	return end && end !== planned
		? t('chorestrike', 'planned {date}, until {end}', { date, end: formatDayKey(end) })
		: t('chorestrike', 'planned {date}', { date })
})

/** Where today lies against the due day of open work on Today (ADR-023 decision 2); '' for any other row. */
const dueState = computed(() => (['due', 'possible'].includes(props.variant) && !done.value
	? dueDayState(cycle.value?.centreOn, cycle.value?.windowEndOn, todayKey.value)
	: ''))

/** When open work on Today is due, and in the buffer how long that lasts. */
const windowLabel = computed(() => (dueState.value
	? dueDayLabel(cycle.value.centreOn, cycle.value.windowEndOn, todayKey.value)
	: ''))

/** Whole house-local days since the window ended; 0 on the same day. */
const overdueDays = computed(() => {
	if (props.variant !== 'overdue' || !cycle.value?.windowEndOn) {
		return 0
	}
	return daysBetweenKeys(cycle.value.windowEndOn, todayKey.value) ?? 0
})

function completeAs(split) {
	picking.value = false
	emit('complete', props.item, split)
}
</script>

<style scoped>
/* Every task is a card of its own, so a section reads as a list (GUI review of WP-B6). */
.task-row-group {
	margin-block: 0.4rem;
	border: 1px solid var(--color-border);
	border-radius: 12px;
	background: var(--color-main-background);
}

.select-box {
	flex: none;
	width: 22px;
	height: 22px;
	margin: 0 0.25rem;
	accent-color: var(--color-primary-element);
}

.task-row {
	display: flex;
	align-items: center;
	gap: 0.75rem;
	padding: 0.5rem 0.75rem;
}

/* When the work is due: quiet ahead of the due day, next to the name. */
.window-badge {
	flex: none;
	margin-inline-start: auto;
	padding: 0.1rem 0.5rem;
	border-radius: 10px;
	background: var(--color-primary-element-light);
	color: var(--color-primary-element-light-text);
	font-size: 0.75rem;
	font-weight: 600;
	white-space: nowrap;
}

/* The due day is the target (ADR-023): emphasised on it. */
.window-badge.today {
	background: var(--color-primary-element);
	color: var(--color-primary-element-text);
}

/* The buffer after it: a warm accent, never the red of a window that ended. */
.window-badge.buffer {
	border: 1px solid var(--color-warning-text);
	background: var(--color-main-background);
	color: var(--color-warning-text);
}

.task-row-group.open {
	border-color: var(--color-primary-element-light-hover);
	background: var(--color-primary-element-light);
}

.task-row-group.overdue {
	border-color: var(--color-element-error);
}

/* Inside the red block of Today the cards keep a gap to its edge. */
.task-row-group.overdue:not(.list) {
	margin-inline: 0.5rem;
}

.task-row.completed {
	opacity: 0.6;
}

.completed-check {
	display: flex;
	flex-shrink: 0;
	align-items: center;
	justify-content: center;
	width: 44px;
	height: 44px;
	color: var(--color-success-text);
}

.task-info {
	flex: 1;
	display: flex;
	flex-direction: column;
	gap: 0.1rem;
	min-width: 0;
}

.task-title {
	display: flex;
	/* A long badge moves below the name instead of squeezing it. */
	flex-wrap: wrap;
	align-items: baseline;
	gap: 0.1rem 0.5rem;
}

.task-name {
	font-weight: 600;
	color: var(--color-main-text);
	overflow-wrap: anywhere;
}

.visibility-icon {
	color: var(--color-text-maxcontrast);
}

.overdue-badge {
	flex-shrink: 0;
	margin-inline-start: auto;
	padding: 0.15rem 0.5rem;
	border: 1px solid var(--color-element-error);
	border-radius: 10px;
	background: var(--color-main-background);
	color: var(--color-error-text);
	font-size: 0.8rem;
	font-weight: 700;
}

.task-planned,
.task-due {
	margin: 0.15rem 0 0;
	font-size: 0.85rem;
	color: var(--color-main-text);
}

.task-due.overdue {
	color: var(--color-error-text);
}

.task-due.buffer {
	color: var(--color-warning-text);
}

.task-due.today {
	font-weight: 600;
}

.expand-toggle {
	display: flex;
	flex-shrink: 0;
	align-items: center;
	justify-content: center;
	min-width: 44px;
	min-height: 44px;
	border: none;
	border-radius: 22px;
	background: transparent;
	color: var(--color-main-text);
	cursor: pointer;
}

.expand-toggle:focus-visible {
	outline: 2px solid var(--color-main-text);
	outline-offset: 2px;
}
</style>
