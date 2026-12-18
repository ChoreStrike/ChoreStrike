<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<div class="task-manager" data-testid="task-manager-view">
		<header class="manager-header">
			<h1 data-testid="task-manager-title">
				{{ t('chorestrike', 'Task Manager') }}
			</h1>
			<button
				v-if="canManageTasks"
				class="primary-button"
				data-testid="add-task-button"
				:disabled="loading || initError"
				@click="addTask = { room: null }">
				<Icon name="Plus" :size="16" class="icon" />
				{{ t('chorestrike', 'New Task') }}
			</button>
		</header>

		<!-- Initialization failed (CS-PLAN-066 §3.5): an explicit localized
		     retry state instead of a silent empty list. -->
		<ErrorState
			v-if="initError"
			data-testid="task-manager-error"
			:message="t('chorestrike', 'Could not load your tasks')"
			@retry="initializeTasks" />

		<template v-else>
			<ErrorState
				v-if="membersError"
				data-testid="member-names-error"
				:message="t('chorestrike', 'Failed to load members')"
				@retry="loadMembers" />
			<TaskFilterBar
				:modelValue="filters"
				:members="userStore.houseUsers"
				:membersDisabled="membersLoading || membersError"
				:actorId="userStore.currentUser?.nextcloudUserId ?? null"
				:categories="categoryChoices"
				@update:modelValue="setFilters" />

			<div class="stats-bar">
				<div class="stat" data-testid="total-tasks-stat">
					<span class="stat-number" data-testid="total-tasks-count">{{ totalTasks }}</span>
					<span class="stat-label">{{ t('chorestrike', 'Total') }}</span>
				</div>
				<div class="stat" data-testid="overdue-tasks-stat">
					<span class="stat-number warning" data-testid="overdue-count">{{ overdueTasks }}</span>
					<span class="stat-label">{{ t('chorestrike', 'Overdue') }}</span>
				</div>
				<div class="stat" data-testid="due-today-stat">
					<span class="stat-number success" data-testid="due-today-count">{{ dueTodayTasks }}</span>
					<span class="stat-label">{{ t('chorestrike', 'Due Today') }}</span>
				</div>
				<div class="stat">
					<span class="stat-number">{{ filteredTasks.length }}</span>
					<span class="stat-label">{{ t('chorestrike', 'Shown') }}</span>
				</div>
			</div>

			<SegmentedSwitch
				:modelValue="group"
				:options="groupingOptions()"
				:label="t('chorestrike', 'Grouping')"
				testidPrefix="tasks-group"
				@update:modelValue="setGroup" />
			<!-- Adults and owners may put tasks to sleep, several at once (D-092-78). -->
			<TaskSelectionBar v-if="canManageTasks" />

			<div ref="listTop" />
			<TaskList
				v-if="group === 'due' || loading || finishedLoading"
				:roomTasks="pagedTasks"
				:loading="loading || finishedLoading"
				:compare="dueOrder"
				:sectionLabel="dueSectionLabel"
				@complete="handleCompleteTask" />
			<TaskGroupList
				v-else
				:sections="sections"
				:openKey="openGroup"
				:canAdd="canManageTasks"
				@toggle="toggleGroup"
				@add="addTask = { room: $event }"
				@complete="handleCompleteTask" />

			<TaskPager v-if="group === 'due' && pageCount > 1"
				:page="currentPage"
				:pageCount="pageCount"
				@go="goToPage" />
		</template>

		<!-- The one form (CS-PLAN-091 WP-B6): a new task, in a room's heading with that room. -->
		<TaskForm v-if="addTask"
			:prefill="addTask.room ? { roomId: addTask.room.id, floorId: addTask.room.floorId, assigneeIds: [] } : newTaskPrefill"
			@close="addTask = null" />
	</div>
</template>

<script>
import { useRoute, useRouter } from 'vue-router'
import ErrorState from '../components/Common/ErrorState.vue'
import Icon from '../components/Common/Icon.vue'
import SegmentedSwitch from '../components/Common/SegmentedSwitch.vue'
import TaskFilterBar from '../components/Tasks/TaskFilterBar.vue'
import TaskForm from '../components/Tasks/TaskForm.vue'
import TaskGroupList from '../components/Tasks/TaskGroupList.vue'
import TaskList from '../components/Tasks/TaskList.vue'
import TaskPager from '../components/Tasks/TaskPager.vue'
import TaskSelectionBar from '../components/Tasks/TaskSelectionBar.vue'
import { useHouseMemberNames } from '../composables/useHouseMemberNames.js'
import { useTaskCompletion } from '../composables/useTaskCompletion.js'
import { provideTaskSelection } from '../composables/useTaskSelection.js'
import { useHouseStore } from '../store/house.js'
import { useRoomsStore } from '../store/rooms.js'
import { useRoomTasksStore } from '../store/roomTasks.js'
import { useTasksStore } from '../store/tasks.js'
import { useUserStore } from '../store/user.js'
import { showErrorWithReference } from '../utils/errorToast.js'
import { t } from '../utils/l10n.js'
import { logger } from '../utils/logger.js'
import { categoryOptions } from '../utils/taskCategories.js'
import { groupingOptions } from '../utils/taskDisplay.js'
import { filtersFromQuery, filterTaskItems, pageFromQuery } from '../utils/taskFilters.js'
import { compareByDueGroup, dueGroupOf, floorCleanliness, groupByDue, groupByPerson, groupByRoom, groupingFromQuery, openGroupFromQuery, sortByDueGroup, UNASSIGNED } from '../utils/taskGrouping.js'

// Client-side page size of the all-tasks list (CS-PLAN-084 D-084-02).
const PAGE_SIZE = 20

export default {
	name: 'TaskManager',

	components: {
		Icon,
		TaskList,
		TaskPager,
		TaskGroupList,
		TaskSelectionBar,
		SegmentedSwitch,
		TaskFilterBar,
		TaskForm,
		ErrorState,
	},

	emits: ['taskCompleted'],

	setup(props, { emit }) {
		const roomTasksStore = useRoomTasksStore()
		const roomsStore = useRoomsStore()
		const tasksStore = useTasksStore()
		const userStore = useUserStore()
		const houseStore = useHouseStore()
		const route = useRoute()
		const router = useRouter()
		const completion = useTaskCompletion({
			roomTasksStore,
			view: 'TaskManager',
			onCompleted: (roomTaskId) => emit('taskCompleted', roomTaskId),
		})
		provideTaskSelection(() => [...roomTasksStore.roomTasks, ...roomTasksStore.finishedRoomTasks].map((row) => row.id))
		return { roomTasksStore, roomsStore, tasksStore, userStore, houseStore, route, router, ...useHouseMemberNames(userStore), ...completion }
	},

	data() {
		return {
			loading: false,
			initError: false,
			filters: filtersFromQuery(this.route?.query),
			page: pageFromQuery(this.route?.query?.page),
			// By due date, by room or by person, mirrored in `?group=`; a
			// grouped list has one open group, a room's mirrored in `?room=`.
			group: groupingFromQuery(this.route?.query?.group),
			openGroup: openGroupFromQuery(this.route?.query),
			// D-084-07: the on-demand finished-task read behind "Completed".
			finishedLoading: false,
			// The form of a new task: `{ room }`, a room when opened from its heading.
			addTask: null,
		}
	},

	computed: {
		allTasks() {
			return this.roomTasksStore.roomTasks.map((roomTask) => this.enrich(roomTask))
		},

		filteredTasks() {
			// D-084-07: "Completed" lists the finished rows read on demand.
			const tasks = this.filters.status === 'completed'
				? this.roomTasksStore.finishedRoomTasks.map((roomTask) => this.enrich(roomTask))
				: this.allTasks
			// Sorted here so each page holds the next rows of the visible order.
			return sortByDueGroup(filterTaskItems(tasks, this.filters, {
				rooms: this.roomsStore.rooms,
				actorId: this.userStore.currentUser?.nextcloudUserId,
				timezone: this.houseStore.timezone,
				categories: this.houseStore.taskCategories.items,
			}), this.houseStore.timezone)
		},

		categoryChoices() {
			return categoryOptions(this.houseStore.taskCategories.items)
		},

		dueOrder() {
			return compareByDueGroup(this.houseStore.timezone)
		},

		/** Heading per due class with its count over all pages. */
		dueHeadings() {
			const labels = {
				overdue: (count) => t('chorestrike', 'Overdue · {count}', { count }),
				buffer: (count) => t('chorestrike', 'In the buffer · {count}', { count }),
				today: (count) => t('chorestrike', 'Due today · {count}', { count }),
				upcoming: (count) => t('chorestrike', 'Later · {count}', { count }),
				completed: (count) => t('chorestrike', 'Completed · {count}', { count }),
			}
			return Object.fromEntries(groupByDue(this.filteredTasks, this.houseStore.timezone)
				.map((group) => [group.key, labels[group.key](group.items.length)]))
		},

		/**
		 * The grouped list: floors with their rooms (narrowed by the floor
		 * and room filters), or one section of people. A floor's cleanliness
		 * is that of all its rooms, whatever the filters show.
		 * @return {object[]} Sections for TaskGroupList.
		 */
		sections() {
			if (this.group === 'person') {
				const groups = groupByPerson(this.filteredTasks, this.userStore.houseUsers)
					.map((entry) => ({
						...entry,
						key: entry.key === UNASSIGNED ? 'unassigned' : `user:${entry.key}`,
						label: entry.key === UNASSIGNED ? t('chorestrike', 'Unassigned') : entry.name,
					}))
				return groups.length > 0 ? [{ key: 'people', label: '', groups }] : []
			}
			const { floor, room } = this.filters
			const rooms = this.roomsStore.rooms.filter((entry) => (!floor || String(entry.floorId) === floor) && (!room || String(entry.id) === room))
			return groupByRoom(this.filteredTasks, this.roomsStore.floors, rooms).map((entry) => ({
				key: entry.floor.id,
				label: entry.floor.name,
				open: entry.open,
				cleanliness: floorCleanliness(this.roomsStore.rooms.filter((candidate) => candidate.floorId === entry.floor.id)),
				tile: this.roomsStore.floorTile(entry.floor.id),
				groups: entry.rooms.map((roomGroup) => ({
					...roomGroup,
					key: roomGroup.room.id,
					label: roomGroup.room.name,
					tile: this.roomsStore.roomTile(roomGroup.room.id),
				})),
			}))
		},

		pageCount() {
			return Math.max(1, Math.ceil(this.filteredTasks.length / PAGE_SIZE))
		},

		// A page beyond the end (fewer rows after a refresh) shows the last page.
		currentPage() {
			return Math.min(this.page, this.pageCount)
		},

		pagedTasks() {
			const start = (this.currentPage - 1) * PAGE_SIZE
			return this.filteredTasks.slice(start, start + PAGE_SIZE)
		},

		totalTasks() {
			return this.allTasks.length
		},

		canManageTasks() {
			return this.userStore.canManageTasks
		},

		/**
		 * FEAT-UX-038: the active floor/room filter and a custom choice of
		 * people prefill a new task; the scope presets preselect nobody
		 * (D-088-13).
		 * @return {{roomId: ?number, floorId: ?number, assigneeIds: string[]}}
		 */
		newTaskPrefill() {
			const { floor, room, scope, people } = this.filters
			const members = this.userStore.houseUsers.map((member) => member.nextcloudUserId)
			return {
				roomId: room ? Number(room) : null,
				floorId: floor ? Number(floor) : null,
				assigneeIds: scope === 'custom' ? people.filter((id) => members.includes(id)) : [],
			}
		},

		overdueTasks() {
			return this.roomTasksStore.totalOverdueTasks
		},

		dueTodayTasks() {
			return this.roomTasksStore.totalDueTodayTasks
		},
	},

	watch: {
		// Browser back/forward keeps the view mounted.
		'route.query.page': function(value) {
			this.page = pageFromQuery(value)
		},

		// A link into a grouped list shows everyone's tasks, like the switch.
		'route.query.group': function(value) {
			this.group = groupingFromQuery(value)
			this.showEveryoneWhenGrouped()
		},

		'route.query.room': function() {
			if (this.group === 'room') {
				this.openGroup = openGroupFromQuery(this.route?.query)
			}
		},
	},

	async mounted() {
		await this.initializeTasks()
	},

	methods: {
		t,
		groupingOptions,

		/**
		 * Enriched list row; a missing definition gets a neutral placeholder.
		 * @param {object} roomTask Room task payload.
		 * @return {{roomTask: object, task: object}}
		 */
		enrich(roomTask) {
			return {
				roomTask,
				task: this.tasksStore.getTaskById(roomTask.taskId) || {
					id: roomTask.taskId,
					name: this.t('chorestrike', 'Unknown Task'),
					description: '',
					energyCost: 0,
					priority: 2,
					frequencyType: 'weekly',
					frequencyValue: 1,
				},
			}
		},

		/**
		 * Apply new filter values: back to page 1, and selecting "Completed"
		 * reads the finished tasks on demand (D-084-07).
		 * @param {object} next Filter values from TaskFilterBar.
		 */
		setFilters(next) {
			const enteringCompleted = next.status === 'completed' && this.filters.status !== 'completed'
			this.filters = next
			this.goToPage(1, false)
			if (enteringCompleted) {
				this.loadFinishedTasks()
			}
		},

		async loadFinishedTasks() {
			this.finishedLoading = true
			try {
				await this.roomTasksStore.fetchInactiveHouseRoomTasks()
			} catch (error) {
				showErrorWithReference(t('chorestrike', 'Could not load finished tasks'), error)
				logger.error('Failed to load finished tasks', error, { view: 'TaskManager', action: 'loadFinishedTasks' })
			} finally {
				this.finishedLoading = false
			}
		},

		// The due-class heading of a row, for TaskList.
		dueSectionLabel(item) {
			return this.dueHeadings[dueGroupOf(item, this.houseStore.timezone)] ?? ''
		},

		/**
		 * Mirror view state in the route query; a null value drops its key.
		 * The state is already shown, so a failed mirror only loses the deep link.
		 * @param {object} patch Query keys to set or drop.
		 */
		mirrorQuery(patch) {
			const current = this.route?.query ?? {}
			const query = { ...current }
			for (const [key, value] of Object.entries(patch)) {
				if (value === null) {
					delete query[key]
				} else {
					query[key] = String(value)
				}
			}
			if (Object.keys({ ...current, ...query }).some((key) => query[key] !== current[key])) {
				this.router?.replace({ query }).catch((error) => logger.warn('Could not mirror the task list in the URL', { view: 'TaskManager', action: 'mirrorQuery', error: error?.message }))
			}
		},

		/**
		 * Show a page and mirror it in `?page=` (omitted for page 1).
		 * @param {number} page Target page.
		 * @param {boolean} scroll Whether to bring the list start into view.
		 */
		goToPage(page, scroll = true) {
			this.page = page
			this.mirrorQuery({ page: page > 1 ? page : null })
			if (scroll) {
				this.$refs.listTop?.scrollIntoView?.({ block: 'start' })
			}
		},

		/**
		 * Switch the grouping. A grouped list starts with everyone's tasks
		 * and no open group (D-090-41).
		 * @param {string} group 'due' | 'room' | 'person'.
		 */
		setGroup(group) {
			this.group = group
			this.openGroup = null
			this.page = 1
			this.showEveryoneWhenGrouped()
			this.mirrorQuery({ group: group === 'due' ? null : group, room: null, page: null })
		},

		showEveryoneWhenGrouped() {
			if (this.group !== 'due' && this.filters.scope === 'mine') {
				this.filters = { ...this.filters, scope: 'all' }
			}
		},

		/**
		 * Open a group, or close the open one; a room's is mirrored in `?room=`.
		 * @param {string|number} key Group key.
		 */
		toggleGroup(key) {
			this.openGroup = this.openGroup === key ? null : key
			if (this.group === 'room') {
				this.mirrorQuery({ room: this.openGroup })
			}
		},

		async initializeTasks() {
			this.loading = true
			this.initError = false
			try {
				await this.roomsStore.fetchFloorsWithRooms()
				await this.tasksStore.fetchTasks()
				// CS-PLAN-067 (D1): ONE house-wide instance request replaces
				// the per-room fetch loop; the stats bar reads the dedicated
				// count projections (CS-PLAN-066 D2).
				await Promise.all([
					this.roomTasksStore.fetchDueTodayTasks(),
					this.roomTasksStore.fetchOverdueTasks(),
					this.roomTasksStore.fetchHouseRoomTasks(),
				])
			} catch (error) {
				// CS-PLAN-066 §3.5: an initialization failure is an explicit
				// localized error + retry state, never a silent empty list.
				this.initError = true
				logger.error('Failed to initialize tasks', error, { view: 'TaskManager', action: 'initializeTasks' })
			} finally {
				this.loading = false
			}
		},

		/**
		 * Complete a row through the shared flow (`useTaskCompletion`).
		 * @param {number} roomTaskId The row's room task.
		 * @param {?object} split The split of the row's picker.
		 */
		async handleCompleteTask(roomTaskId, split = null) {
			await this.requestCompletion(roomTaskId, split)
		},
	},
}
</script>

<style scoped>
.task-manager {
	padding: 1rem var(--cs-view-gutter) 2rem;
	max-width: 1400px;
	margin: 0 auto;
}

.manager-header {
	display: flex;
	justify-content: space-between;
	align-items: center;
	margin-bottom: 2rem;
	flex-wrap: wrap;
	gap: 1rem;
	padding-inline-start: var(--cs-view-heading-inset);
}

.manager-header h1 {
	font-size: 2rem;
	font-weight: bold;
	margin: 0;
}

.primary-button {
	display: flex;
	align-items: center;
	gap: 0.5rem;
	padding: 0.75rem 1.25rem;
	background: var(--color-primary);
	color: var(--color-primary-text);
	border: none;
	border-radius: 8px;
	cursor: pointer;
	font-size: 0.95rem;
	font-weight: 500;
	transition: background-color 0.2s;
}

.primary-button:hover {
	background: var(--color-primary-hover);
}

.stats-bar {
	display: flex;
	gap: 2rem;
	margin-bottom: 1.5rem;
	padding: 1rem;
	background: var(--color-background-dark);
	border-radius: 8px;
}

.stat {
	display: flex;
	flex-direction: column;
	align-items: center;
	gap: 0.25rem;
}

.stat-number {
	font-size: 1.5rem;
	font-weight: bold;
	color: var(--color-main-text);
}

.stat-number.warning {
	color: var(--color-error-text);
}

.stat-number.success {
	color: var(--color-success-text);
}

.stat-label {
	font-size: 0.75rem;
	color: var(--color-text-maxcontrast);
	text-transform: uppercase;
	letter-spacing: 0.5px;
}

@media (max-width: 768px) {
	.stats-bar {
		justify-content: space-around;
		gap: 1rem;
	}
}
</style>
