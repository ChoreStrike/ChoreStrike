/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { computed, inject, provide, ref, watch } from 'vue'

const SELECTION = Symbol('taskSelection')

/**
 * The selection mode of the task list (FEAT-UX-029, CS-PLAN-092 D-092-78):
 * the view provides it, the selection bar and each row of the list take it.
 * Outside the task list there is none, so a row on Today never shows a box.
 * A selected task whose row leaves the list (it ended or was deleted
 * meanwhile) leaves the selection, so the count names only what can be seen.
 *
 * @param {?function(): number[]} [presentIds] The ids of the room tasks the list holds.
 * @return {object} The selection: `active`, `ids`, `count`, `isSelected(id)`, `toggle(id)`, `start()`, `stop()`, `drop(ids)`.
 */
export function provideTaskSelection(presentIds = null) {
	const active = ref(false)
	const ids = ref([])
	const selection = {
		active,
		ids,
		count: computed(() => ids.value.length),
		isSelected: (id) => ids.value.includes(id),
		toggle(id) {
			ids.value = ids.value.includes(id) ? ids.value.filter((selected) => selected !== id) : [...ids.value, id]
		},
		start() {
			ids.value = []
			active.value = true
		},
		stop() {
			ids.value = []
			active.value = false
		},
		/**
		 * After a run: the changed tasks leave the selection. The refused ones
		 * stay, and so does what was ticked while it ran.
		 * @param {number[]} changed Ids of the changed room tasks.
		 */
		drop(changed) {
			ids.value = ids.value.filter((id) => !changed.includes(id))
		},
	}
	if (presentIds) {
		watch(presentIds, (present) => {
			const kept = ids.value.filter((id) => present.includes(id))
			if (kept.length !== ids.value.length) {
				ids.value = kept
			}
		})
	}
	provide(SELECTION, selection)
	return selection
}

/**
 * The selection the task list provides, or null elsewhere.
 *
 * @return {?object} The selection of {@link provideTaskSelection}.
 */
export function useTaskSelection() {
	return inject(SELECTION, null)
}
