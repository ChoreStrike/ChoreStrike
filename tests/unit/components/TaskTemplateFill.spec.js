/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { beforeEach, describe, expect, it, jest } from '@jest/globals'
import { flushPromises, mount } from '@vue/test-utils'
import { reactive } from 'vue'
import TaskTemplateFill from '../../../src/components/Tasks/TaskTemplateFill.vue'
import { logger } from '../../../src/utils/logger.js'

jest.mock('@nextcloud/l10n', () => ({
	translate: jest.fn((app, text, params) => Object.entries(params ?? {})
		.reduce((label, [key, value]) => label.replaceAll(`{${key}}`, String(value)), text)),
}))
jest.mock('@/utils/logger', () => ({ logger: { error: jest.fn(), warn: jest.fn(), info: jest.fn(), debug: jest.fn() } }))

let mockSetupStore
jest.mock('../../../src/store/setup.js', () => ({ useSetupStore: () => mockSetupStore }))

const LEVEL_KEY = 'chorestrike:template-level'
const rule = (frequencyType, frequencyValue) => ({ frequencyType, frequencyValue, estimatedMinutes: 10 })
// As the catalog has them: every template in Putzteufel, a part of them in Putzmuffel.
const templates = [
	{ id: 'kitchen_counters', name: 'Wipe counters', description: 'All of them', energyCost: 2, priority: 2, category: 'kitchen', roomTypes: ['kitchen'], topic: null, levels: { putzteufel: rule('daily', 1), putzmuffel: null } },
	{ id: 'kitchen_oven', name: 'Clean the oven', energyCost: 4, roomTypes: ['kitchen'], topic: null, levels: { putzteufel: rule('monthly', 1), putzmuffel: rule('monthly', 2) } },
	{ id: 'household_trash', name: 'Take out trash', energyCost: 1, roomTypes: ['household'], topic: null, levels: { putzteufel: rule('weekly', 1), putzmuffel: rule('weekly', 1) } },
	{ id: 'bathroom_toilet', name: 'Clean toilet', energyCost: 2, roomTypes: ['bathroom', 'generic'], topic: null, levels: { putzteufel: rule('weekly', 1), putzmuffel: rule('weekly', 2) } },
	{ id: 'pets_bowls', name: 'Wash pet bowls', energyCost: 1, roomTypes: [], topic: 'pets', levels: { putzteufel: rule('daily', 1), putzmuffel: rule('daily', 2) } },
	{ id: 'household_laundry', name: 'Do laundry', energyCost: 4, roomTypes: ['household'], topic: 'laundry', levels: { putzteufel: rule('weekly', 1), putzmuffel: null } },
]

/**
 * *From template* of the one form (FEAT-UX-043): a catalog template only
 * fills the form; the level and the room type or topic decide which ones
 * are offered.
 */
describe('TaskTemplateFill', () => {
	beforeEach(() => {
		jest.clearAllMocks()
		window.localStorage.clear()
		mockSetupStore = reactive({
			hasCatalog: true,
			levels: [{ id: 'putzteufel', label: 'Putzteufel' }, { id: 'putzmuffel', label: 'Putzmuffel' }],
			roomTypes: [{ id: 'kitchen', defaultName: 'Kitchen' }, { id: 'household', defaultName: 'Household' }, { id: 'bathroom', defaultName: 'Bathroom' }, { id: 'generic', defaultName: 'Other room' }],
			topics: [{ id: 'pets', name: 'Pets' }, { id: 'laundry', name: 'Laundry' }],
			templates,
			fetchCatalog: jest.fn().mockResolvedValue({}),
		})
	})

	const mountFill = async (props = {}) => {
		const wrapper = mount(TaskTemplateFill, { props })
		await wrapper.get('[data-testid="task-template-open"]').trigger('click')
		await flushPromises()
		return wrapper
	}
	const offered = (wrapper) => wrapper.findAll('.template-row').map((button) => button.attributes('data-testid'))
	const levelButton = (wrapper, level) => wrapper.get(`[data-testid="task-template-level-${level}"]`)

	it('opens and closes with its state on the toggle, without a read when the catalog is there', async () => {
		const wrapper = mount(TaskTemplateFill)
		const toggle = wrapper.get('[data-testid="task-template-open"]')
		expect(toggle.attributes('aria-expanded')).toBe('false')

		await toggle.trigger('click')
		expect(toggle.attributes('aria-expanded')).toBe('true')
		expect(wrapper.get('.template-panel').attributes('id')).toBe(toggle.attributes('aria-controls'))
		expect(mockSetupStore.fetchCatalog).not.toHaveBeenCalled()

		await toggle.trigger('click')
		expect(wrapper.find('[data-testid="task-template-room-type"]').exists()).toBe(false)
	})

	it('offers the templates of the chosen room\'s type first, with the household\'s, and the others by their type', async () => {
		const wrapper = await mountFill({ preferredRoomType: 'kitchen' })
		expect(wrapper.get('[data-testid="task-template-room-type"]').element.value).toBe('kitchen')
		expect(offered(wrapper)).toEqual(['task-template-kitchen_counters', 'task-template-kitchen_oven', 'task-template-household_trash', 'task-template-household_laundry'])

		await wrapper.get('[data-testid="task-template-room-type"]').setValue('household')
		expect(offered(wrapper)).toEqual(['task-template-household_trash', 'task-template-household_laundry'])
	})

	it('follows a room chosen later, and starts with the generic type without one', async () => {
		const wrapper = await mountFill()
		expect(offered(wrapper)).toEqual(['task-template-household_trash', 'task-template-bathroom_toilet', 'task-template-household_laundry'])

		await wrapper.setProps({ preferredRoomType: 'kitchen' })
		expect(offered(wrapper)).toEqual(['task-template-kitchen_counters', 'task-template-kitchen_oven', 'task-template-household_trash', 'task-template-household_laundry'])
	})

	it('lists the topics below the room types; a topic offers its own templates only', async () => {
		const wrapper = await mountFill({ preferredRoomType: 'kitchen' })
		const groups = wrapper.findAll('[data-testid="task-template-room-type"] optgroup')
		expect(groups.map((group) => group.attributes('label'))).toEqual(['Room types', 'Topics'])
		expect(groups[1].findAll('option').map((option) => [option.element.value, option.text()])).toEqual([['topic:pets', 'Pets'], ['topic:laundry', 'Laundry']])

		await wrapper.get('[data-testid="task-template-room-type"]').setValue('topic:pets')
		expect(offered(wrapper)).toEqual(['task-template-pets_bowls'])

		// A household template may belong to a topic as well.
		await wrapper.get('[data-testid="task-template-room-type"]').setValue('topic:laundry')
		expect(offered(wrapper)).toEqual(['task-template-household_laundry'])
	})

	it('leaves out the topics while the catalog has none', async () => {
		mockSetupStore.topics = []

		const wrapper = await mountFill()

		expect(wrapper.findAll('optgroup').map((group) => group.attributes('label'))).toEqual(['Room types'])
	})

	it('starts in Putzteufel; Putzmuffel offers a part of the templates with its own rhythm', async () => {
		const wrapper = await mountFill({ preferredRoomType: 'kitchen' })
		expect(levelButton(wrapper, 'putzteufel').attributes('aria-pressed')).toBe('true')
		expect(wrapper.get('[data-testid="task-template-kitchen_oven"] .template-preview').text()).toBe('Monthly · 4 energy')

		await levelButton(wrapper, 'putzmuffel').trigger('click')

		expect(levelButton(wrapper, 'putzmuffel').attributes('aria-pressed')).toBe('true')
		expect(offered(wrapper)).toEqual(['task-template-kitchen_oven', 'task-template-household_trash'])
		expect(wrapper.get('[data-testid="task-template-kitchen_oven"] .template-preview').text()).toBe('Every 2 months · 4 energy')

		await wrapper.get('[data-testid="task-template-kitchen_oven"]').trigger('click')
		expect(wrapper.emitted('fill')[0][0].rhythm).toMatchObject({ every: 2, unit: 'month' })
	})

	it('says when a topic has nothing at the chosen level', async () => {
		const wrapper = await mountFill()
		await wrapper.get('[data-testid="task-template-room-type"]').setValue('topic:laundry')

		await levelButton(wrapper, 'putzmuffel').trigger('click')

		expect(offered(wrapper)).toEqual([])
		expect(wrapper.text()).toContain('No templates for this choice')
	})

	it('keeps the chosen level on this browser for the next task', async () => {
		const first = await mountFill()
		await levelButton(first, 'putzmuffel').trigger('click')
		expect(window.localStorage.getItem(LEVEL_KEY)).toBe('putzmuffel')

		const next = await mountFill({ preferredRoomType: 'kitchen' })

		expect(levelButton(next, 'putzmuffel').attributes('aria-pressed')).toBe('true')
		expect(offered(next)).toEqual(['task-template-kitchen_oven', 'task-template-household_trash'])
	})

	it('falls back to Putzteufel when the kept level is not one of the catalog', async () => {
		window.localStorage.setItem(LEVEL_KEY, 'spotless')

		const wrapper = await mountFill({ preferredRoomType: 'kitchen' })

		expect(levelButton(wrapper, 'putzteufel').attributes('aria-pressed')).toBe('true')
		expect(offered(wrapper)).toContain('task-template-kitchen_counters')
	})

	it('starts in Putzteufel and says so in the log when the browser refuses to tell the kept level', async () => {
		const refuse = jest.spyOn(Storage.prototype, 'getItem').mockImplementation(() => {
			throw new Error('denied')
		})
		try {
			const wrapper = await mountFill({ preferredRoomType: 'kitchen' })

			expect(levelButton(wrapper, 'putzteufel').attributes('aria-pressed')).toBe('true')
			expect(logger.warn).toHaveBeenCalledWith('Could not read the remembered template level', expect.objectContaining({ component: 'TaskTemplateFill' }))
		} finally {
			refuse.mockRestore()
		}
	})

	it('still switches the level when the browser refuses to keep it', async () => {
		const refuse = jest.spyOn(Storage.prototype, 'setItem').mockImplementation(() => {
			throw new Error('denied')
		})
		try {
			const wrapper = await mountFill({ preferredRoomType: 'kitchen' })

			await levelButton(wrapper, 'putzmuffel').trigger('click')

			expect(levelButton(wrapper, 'putzmuffel').attributes('aria-pressed')).toBe('true')
			expect(logger.warn).toHaveBeenCalledWith('Could not remember the template level', expect.objectContaining({ component: 'TaskTemplateFill' }))
		} finally {
			refuse.mockRestore()
		}
	})

	it('shows no switch while the catalog names fewer than two levels', async () => {
		mockSetupStore.levels = []

		const wrapper = await mountFill({ preferredRoomType: 'kitchen' })

		expect(wrapper.find('[data-testid="task-template-level-putzteufel"]').exists()).toBe(false)
		expect(offered(wrapper)).toContain('task-template-kitchen_counters')
	})

	it('says when a type has no templates', async () => {
		mockSetupStore.templates = []

		expect((await mountFill({ preferredRoomType: 'kitchen' })).text()).toContain('No templates for this choice')
	})

	it('previews the rhythm and the energy of a template', async () => {
		const wrapper = await mountFill({ preferredRoomType: 'kitchen' })

		expect(wrapper.get('[data-testid="task-template-kitchen_counters"] .template-preview').text()).toMatch(/· 2 energy$/)
	})

	it('fills the form with a template and closes', async () => {
		const wrapper = await mountFill({ preferredRoomType: 'kitchen' })

		await wrapper.get('[data-testid="task-template-kitchen_counters"]').trigger('click')

		expect(wrapper.emitted('fill')).toEqual([[{
			details: { name: 'Wipe counters', description: 'All of them', instructions: '', energyCost: 2, priority: 2, category: 'kitchen' },
			rhythm: { mode: 'after', every: 1, unit: 'day', weekdays: [], monthDay: null, flexDays: 1 },
		}]])
		expect(wrapper.find('[data-testid="task-template-room-type"]').exists()).toBe(false)
	})

	it('keeps the focus in the form after a pick: on the button that opened the templates', async () => {
		const wrapper = mount(TaskTemplateFill, { props: { preferredRoomType: 'kitchen' }, attachTo: document.body })
		await wrapper.get('[data-testid="task-template-open"]').trigger('click')
		await flushPromises()

		await wrapper.get('[data-testid="task-template-kitchen_counters"]').trigger('click')
		await flushPromises()

		expect(document.activeElement).toBe(wrapper.get('[data-testid="task-template-open"]').element)
		wrapper.unmount()
	})

	it('reads a missing catalog once and says when it cannot', async () => {
		mockSetupStore.hasCatalog = false
		mockSetupStore.fetchCatalog.mockRejectedValueOnce(new Error('offline'))

		const wrapper = await mountFill()

		expect(mockSetupStore.fetchCatalog).toHaveBeenCalledTimes(1)
		expect(wrapper.get('[role="alert"]').text()).toBe('Could not load the templates')
		expect(logger.error).toHaveBeenCalledWith('Template catalog load failed', expect.any(Error), expect.objectContaining({ component: 'TaskTemplateFill' }))

		// Opening again is the retry: a read that works now shows the templates.
		mockSetupStore.fetchCatalog.mockImplementationOnce(async () => {
			mockSetupStore.hasCatalog = true
		})
		await wrapper.get('[data-testid="task-template-open"]').trigger('click')
		await wrapper.get('[data-testid="task-template-open"]').trigger('click')
		await flushPromises()

		expect(mockSetupStore.fetchCatalog).toHaveBeenCalledTimes(2)
		expect(wrapper.find('[role="alert"]').exists()).toBe(false)
		expect(wrapper.find('[data-testid="task-template-room-type"]').exists()).toBe(true)
	})
})
