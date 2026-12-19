/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { beforeEach, describe, expect, it, jest } from '@jest/globals'
import { flushPromises, mount } from '@vue/test-utils'
import { ref } from 'vue'
import TaskSelectionBar from '../../../src/components/Tasks/TaskSelectionBar.vue'
import { provideTaskSelection } from '../../../src/composables/useTaskSelection.js'
import { addDaysToKey, todayKeyInZone } from '../../../src/utils/dateKeys.js'

jest.mock('@nextcloud/l10n', () => ({
	translate: jest.fn((app, text, params) => Object.entries(params ?? {})
		.reduce((label, [key, value]) => label.replaceAll(`{${key}}`, String(value)), text)),
}))
jest.mock('@/utils/logger', () => ({ logger: { error: jest.fn(), warn: jest.fn(), info: jest.fn(), debug: jest.fn() } }))
jest.mock('../../../src/components/Common/Modal.vue', () => ({
	name: 'CsModal',
	props: ['show', 'ariaLabel'],
	emits: ['close'],
	template: '<div v-if="show" data-testid="modal"><slot /></div>',
}))

const mockCycle = { setSleepingMany: jest.fn() }
jest.mock('../../../src/store/taskCycle.js', () => ({ useTaskCycleStore: () => mockCycle }))
jest.mock('../../../src/store/house.js', () => ({ useHouseStore: () => ({ timezone: 'UTC' }) }))

// The view provides the selection the bar and the rows share, with the rows of its list.
const rows = ref([7, 3, 9])
const Host = {
	components: { TaskSelectionBar },
	setup() {
		return { selection: provideTaskSelection(() => rows.value) }
	},
	template: '<TaskSelectionBar />',
}

const get = (wrapper, id) => wrapper.get(`[data-testid="${id}"]`)

/** FEAT-UX-029 (CS-PLAN-092 D-092-78): several tasks put to sleep or woken at once. */
describe('TaskSelectionBar', () => {
	let wrapper

	beforeEach(async () => {
		mockCycle.setSleepingMany.mockReset().mockResolvedValue({ done: [7, 3], refused: [] })
		rows.value = [7, 3, 9]
		wrapper = mount(Host)
		await get(wrapper, 'task-selection-toggle').trigger('click')
		wrapper.vm.selection.toggle(7)
		wrapper.vm.selection.toggle(3)
		await flushPromises()
	})

	it('is a toggle button, and the mode shows the count and the two actions', async () => {
		expect(get(wrapper, 'task-selection-toggle').attributes('aria-pressed')).toBe('true')
		expect(get(wrapper, 'task-selection-count').text()).toBe('Selected: 2')

		await get(wrapper, 'task-selection-toggle').trigger('click')

		expect(get(wrapper, 'task-selection-toggle').attributes('aria-pressed')).toBe('false')
		expect(wrapper.find('[data-testid="task-selection-sleep"]').exists()).toBe(false)
		expect(wrapper.vm.selection.ids.value).toEqual([])
	})

	it('puts the selection to sleep until the chosen day and announces the result', async () => {
		await get(wrapper, 'task-selection-sleep').trigger('click')
		await get(wrapper, 'task-selection-wake-on').setValue('2027-01-10')
		await get(wrapper, 'task-selection-dialog').trigger('submit')
		await flushPromises()

		expect(mockCycle.setSleepingMany).toHaveBeenCalledWith([7, 3], true, '2027-01-10')
		const result = get(wrapper, 'task-selection-result')
		expect(result.attributes('role')).toBe('status')
		expect(result.text()).toBe('Put to sleep: 2.')
		expect(wrapper.vm.selection.ids.value).toEqual([])
		expect(wrapper.find('[data-testid="modal"]').exists()).toBe(false)
	})

	it('sleeps without a wake day when none is chosen', async () => {
		await get(wrapper, 'task-selection-sleep').trigger('click')
		await get(wrapper, 'task-selection-dialog').trigger('submit')
		await flushPromises()

		expect(mockCycle.setSleepingMany).toHaveBeenCalledWith([7, 3], true, null)
	})

	it('offers a wake day from tomorrow up to the last one the server takes', async () => {
		await get(wrapper, 'task-selection-sleep').trigger('click')

		// SleepService refuses a wake day more than 366 days after today.
		const today = todayKeyInZone('UTC')
		const day = get(wrapper, 'task-selection-wake-on')
		expect([day.attributes('min'), day.attributes('max')]).toEqual([addDaysToKey(today, 1), addDaysToKey(today, 366)])
	})

	it('wakes the selection; a refused task stays selected and is counted', async () => {
		mockCycle.setSleepingMany.mockResolvedValue({ done: [7], refused: [3] })

		await get(wrapper, 'task-selection-wake').trigger('click')
		await flushPromises()

		expect(mockCycle.setSleepingMany).toHaveBeenCalledWith([7, 3], false, null)
		expect(get(wrapper, 'task-selection-result').text()).toBe('Woken up: 1. Not changed: 1. It stays selected.')
		expect(wrapper.vm.selection.ids.value).toEqual([3])
		expect(get(wrapper, 'task-selection-count').text()).toBe('Selected: 1')
	})

	it('counts several refused tasks in one text', async () => {
		mockCycle.setSleepingMany.mockResolvedValue({ done: [], refused: [7, 3] })

		await get(wrapper, 'task-selection-sleep').trigger('click')
		await get(wrapper, 'task-selection-dialog').trigger('submit')
		await flushPromises()

		expect(get(wrapper, 'task-selection-result').text()).toBe('Put to sleep: 0. Not changed: 2. They stay selected.')
	})

	it('keeps a task selected that was ticked while the run was under way', async () => {
		let finish
		mockCycle.setSleepingMany.mockImplementation(() => new Promise((resolve) => { finish = resolve }))
		await get(wrapper, 'task-selection-wake').trigger('click')

		wrapper.vm.selection.toggle(9)
		finish({ done: [7], refused: [3] })
		await flushPromises()

		expect(wrapper.vm.selection.ids.value).toEqual([3, 9])
	})

	it('lets go of a selected task whose row left the list', async () => {
		mockCycle.setSleepingMany.mockResolvedValue({ done: [7], refused: [3] })
		await get(wrapper, 'task-selection-wake').trigger('click')
		await flushPromises()

		// The reread after the run: the refused task ended meanwhile.
		rows.value = [7, 9]
		await flushPromises()

		expect(wrapper.vm.selection.ids.value).toEqual([])
		expect(get(wrapper, 'task-selection-count').text()).toBe('Selected: 0')
	})

	it('offers no action without a selected task', async () => {
		wrapper.vm.selection.drop([7, 3])
		await flushPromises()

		expect(get(wrapper, 'task-selection-sleep').attributes('disabled')).toBeDefined()
		expect(get(wrapper, 'task-selection-wake').attributes('disabled')).toBeDefined()
	})
})
