<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<div class="task-selection" data-testid="task-selection">
		<div class="selection-actions">
			<button type="button"
				class="selection-button"
				:aria-pressed="selection.active.value ? 'true' : 'false'"
				data-testid="task-selection-toggle"
				:disabled="busy"
				@click="toggleMode">
				{{ t('chorestrike', 'Select tasks') }}
			</button>
			<template v-if="selection.active.value">
				<span class="selection-count" data-testid="task-selection-count">
					{{ t('chorestrike', 'Selected: {count}', { count: selection.count.value }) }}
				</span>
				<button type="button"
					class="selection-button"
					data-testid="task-selection-sleep"
					:disabled="busy || selection.count.value === 0"
					@click="choosingWakeDay = true">
					{{ t('chorestrike', 'Sleep until…') }}
				</button>
				<button type="button"
					class="selection-button"
					data-testid="task-selection-wake"
					:disabled="busy || selection.count.value === 0"
					@click="run(false, null)">
					{{ t('chorestrike', 'Wake up') }}
				</button>
			</template>
		</div>
		<!-- Announced when a run ends (D-092-78): how many changed, how many stay selected. -->
		<p class="selection-result" role="status" data-testid="task-selection-result">
			{{ result }}
		</p>

		<Modal :show="choosingWakeDay"
			:ariaLabel="t('chorestrike', 'Put the selected tasks to sleep')"
			@close="choosingWakeDay = false">
			<form class="wake-day-form" data-testid="task-selection-dialog" @submit.prevent="run(true, wakeOn || null)">
				<h4>{{ t('chorestrike', 'Put the selected tasks to sleep') }}</h4>
				<label class="field">
					<span>{{ t('chorestrike', 'Wake up on (optional)') }}</span>
					<input v-model="wakeOn"
						type="date"
						:min="tomorrow"
						:max="lastWakeDay"
						data-testid="task-selection-wake-on">
				</label>
				<p class="hint">
					{{ t('chorestrike', 'Without a day they sleep until someone wakes them up.') }}
				</p>
				<div class="dialog-actions">
					<button type="button" class="selection-button" @click="choosingWakeDay = false">
						{{ t('chorestrike', 'Cancel') }}
					</button>
					<button type="submit" class="selection-button primary" data-testid="task-selection-sleep-confirm">
						{{ t('chorestrike', 'Put to sleep') }}
					</button>
				</div>
			</form>
		</Modal>
	</div>
</template>

<script>
import Modal from '../Common/Modal.vue'
import { useTaskSelection } from '../../composables/useTaskSelection.js'
import { useHouseStore } from '../../store/house.js'
import { useTaskCycleStore } from '../../store/taskCycle.js'
import { addDaysToKey, todayKeyInZone } from '../../utils/dateKeys.js'
import { t } from '../../utils/l10n.js'

/** The latest wake day the server takes, in days after today (`SleepService::WAKE_RANGE_DAYS`). */
const WAKE_RANGE_DAYS = 366

/**
 * Several tasks at once (FEAT-UX-029, CS-PLAN-092 D-092-78): the toggle of
 * the task list's selection mode and its two actions, *Sleep until…* with
 * an optional wake day and *Wake up*. The view shows it to adults and
 * owners, who may put a task to sleep. The tasks are changed one after the
 * other; a refused task stays selected and is counted in the result.
 */
export default {
	name: 'TaskSelectionBar',

	components: { Modal },

	setup() {
		return { selection: useTaskSelection(), taskCycleStore: useTaskCycleStore(), houseStore: useHouseStore() }
	},

	data() {
		return { busy: false, choosingWakeDay: false, wakeOn: '', result: '' }
	},

	computed: {
		tomorrow() {
			return addDaysToKey(todayKeyInZone(this.houseStore.timezone), 1)
		},

		lastWakeDay() {
			return addDaysToKey(todayKeyInZone(this.houseStore.timezone), WAKE_RANGE_DAYS)
		},
	},

	methods: {
		t,

		toggleMode() {
			this.result = ''
			if (this.selection.active.value) {
				this.selection.stop()
			} else {
				this.selection.start()
			}
		},

		async run(sleeping, wakeOn) {
			this.choosingWakeDay = false
			this.busy = true
			try {
				const { done, refused } = await this.taskCycleStore.setSleepingMany([...this.selection.ids.value], sleeping, wakeOn)
				this.selection.keep(refused)
				this.result = this.resultText(sleeping, done.length, refused.length)
			} finally {
				this.busy = false
				this.wakeOn = ''
			}
		},

		resultText(sleeping, done, refused) {
			if (refused === 0) {
				return sleeping
					? t('chorestrike', 'Put to sleep: {count}.', { count: done })
					: t('chorestrike', 'Woken up: {count}.', { count: done })
			}
			if (refused === 1) {
				return sleeping
					? t('chorestrike', 'Put to sleep: {done}. Not changed: 1. It stays selected.', { done })
					: t('chorestrike', 'Woken up: {done}. Not changed: 1. It stays selected.', { done })
			}
			return sleeping
				? t('chorestrike', 'Put to sleep: {done}. Not changed: {refused}. They stay selected.', { done, refused })
				: t('chorestrike', 'Woken up: {done}. Not changed: {refused}. They stay selected.', { done, refused })
		},
	},
}
</script>

<style scoped>
.task-selection {
	display: flex;
	flex-direction: column;
	gap: 0.25rem;
}

.selection-actions {
	display: flex;
	flex-wrap: wrap;
	align-items: center;
	gap: 0.5rem;
}

.selection-button {
	min-height: 44px;
	padding: 0 0.9rem;
	border: 1px solid var(--color-border-dark);
	border-radius: 22px;
	background: var(--color-main-background);
	color: var(--color-main-text);
	cursor: pointer;
}

.selection-button[aria-pressed='true'],
.selection-button.primary {
	border-color: var(--color-primary-element);
	background: var(--color-primary-element);
	color: var(--color-primary-element-text);
}

.selection-button:disabled {
	opacity: 0.6;
	cursor: not-allowed;
}

.selection-button:focus-visible {
	outline: 2px solid var(--color-main-text);
	outline-offset: 2px;
}

.selection-count {
	font-weight: 600;
}

/* Always rendered, so a screen reader announces what a run changed. */
.selection-result {
	margin: 0;
	color: var(--color-text-maxcontrast);
}

.wake-day-form {
	display: flex;
	flex-direction: column;
	gap: 0.75rem;
}

.wake-day-form h4 {
	margin: 0;
}

.field {
	display: flex;
	flex-direction: column;
	gap: 0.25rem;
}

.hint {
	margin: 0;
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
}

.dialog-actions {
	display: flex;
	justify-content: flex-end;
	gap: 0.5rem;
}
</style>
