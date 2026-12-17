/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { beforeEach, describe, expect, it, jest } from '@jest/globals'
import { flushPromises, mount } from '@vue/test-utils'
import { reactive } from 'vue'
import TaskRegularity from '../../../src/components/Insights/TaskRegularity.vue'
import { dueDayPercent, regularityFigures } from '../../../src/utils/regularity.js'

jest.mock('@nextcloud/l10n', () => ({
	translate: jest.fn((app, text, params) => Object.entries(params ?? {})
		.reduce((label, [key, value]) => label.replaceAll(`{${key}}`, String(value)), text)),
}))
jest.mock('@/utils/logger', () => ({ logger: { error: jest.fn(), warn: jest.fn(), info: jest.fn(), debug: jest.fn() } }))

let mockStore
let mockHouseStore
jest.mock('../../../src/store/regularity.js', () => ({ useRegularityStore: () => mockStore }))
jest.mock('../../../src/store/house.js', () => ({ useHouseStore: () => mockHouseStore }))

const counts = (byDueDay, inBuffer, late, missed) => ({ closed: byDueDay + inBuffer + late + missed, byDueDay, inBuffer, late, missed })
const task = (roomTaskId, name, roomName, category, ...figures) => ({ roomTaskId, name, roomId: 1, roomName, category, ...counts(...figures) })

const view = () => ({
	weeks: 4,
	from: '2026-11-24',
	to: '2026-12-17',
	tasks: [
		task(3, 'Bins', 'Kitchen', 'cleaning', 0, 0, 0, 2),
		task(1, 'Dishes', 'Kitchen', 'kitchen', 1, 1, 1, 1),
		task(2, 'Windows', 'Hall', 'pets', 2, 0, 0, 0),
	],
	categories: [
		{ key: 'kitchen', ...counts(1, 1, 1, 1) },
		{ key: 'cleaning', ...counts(0, 0, 0, 2) },
		{ key: 'pets', ...counts(2, 0, 0, 0) },
	],
})

/**
 * The statistics section of Insights (FEAT-UX-058): which tasks get done
 * regularly. Every row gives its counts in words; the bar shows the split.
 */
describe('TaskRegularity', () => {
	beforeEach(() => {
		jest.clearAllMocks()
		mockStore = reactive({
			view: view(),
			loading: false,
			failed: false,
			fetch: jest.fn().mockResolvedValue(undefined),
		})
		mockHouseStore = reactive({
			taskCategories: { revision: 1, items: [{ key: 'kitchen', label: null }, { key: 'cleaning', label: null }, { key: 'pets', label: 'Our animals' }] },
		})
	})

	const mountSection = async () => {
		const wrapper = mount(TaskRegularity)
		await flushPromises()
		return wrapper
	}
	const segmentsOf = (row) => row.findAll('.segment').map((segment) => [segment.classes().find((name) => name !== 'segment'), segment.attributes('style'), segment.attributes('title')])

	it('reads four weeks first and the other period on the switch', async () => {
		const wrapper = await mountSection()
		expect(mockStore.fetch).toHaveBeenCalledTimes(1)
		expect(mockStore.fetch).toHaveBeenCalledWith(4)
		expect(wrapper.get('[data-testid="regularity-weeks-4"]').attributes('aria-pressed')).toBe('true')
		expect(wrapper.get('[data-testid="regularity-weeks-12"]').text()).toBe('Last 12 weeks')

		await wrapper.get('[data-testid="regularity-weeks-12"]').trigger('click')

		expect(mockStore.fetch).toHaveBeenLastCalledWith(12)
		expect(wrapper.get('[data-testid="regularity-weeks-12"]').attributes('aria-pressed')).toBe('true')
	})

	it('says from which day it counts and names the four outcomes once', async () => {
		const wrapper = await mountSection()

		expect(wrapper.get('[data-testid="regularity-hint"]').text()).toMatch(/since .*24.*\. Open tasks are not counted\.$/)
		expect(wrapper.findAll('[data-testid="regularity-legend"] li').map((item) => item.text())).toEqual(['By the due day', 'In the buffer', 'Late', 'Missed'])
	})

	it('shows a task with its room, its share by the due day and its counts in words', async () => {
		const wrapper = await mountSection()

		const dishes = wrapper.get('[data-testid="regularity-task-1"]')
		expect(dishes.get('.name').text()).toBe('Dishes')
		expect(dishes.get('.place').text()).toBe('Kitchen')
		expect(dishes.get('[data-testid="regularity-share"]').text()).toBe('25%')
		expect(dishes.get('[data-testid="regularity-figures"]').text()).toBe('1 by the due day · 1 in the buffer · 1 late · 1 missed')
		// The words carry the counts; the bar is drawing only.
		expect(dishes.get('.bar').attributes('aria-hidden')).toBe('true')
	})

	it('draws one segment per outcome that happened, as wide as its count', async () => {
		const wrapper = await mountSection()

		expect(segmentsOf(wrapper.get('[data-testid="regularity-task-1"]')).map(([name]) => name)).toEqual(['byDueDay', 'inBuffer', 'late', 'missed'])
		expect(segmentsOf(wrapper.get('[data-testid="regularity-task-3"]'))).toEqual([['missed', 'flex-grow: 2;', 'Missed: 2']])
		expect(segmentsOf(wrapper.get('[data-testid="regularity-task-2"]'))).toEqual([['byDueDay', 'flex-grow: 2;', 'By the due day: 2']])
	})

	it('starts on the period the kept answer shows and marks the lists busy while a read runs', async () => {
		mockStore.view.weeks = 12
		mockStore.loading = true

		const wrapper = await mountSection()

		expect(mockStore.fetch).toHaveBeenCalledWith(12)
		expect(wrapper.get('[data-testid="regularity-weeks-12"]').attributes('aria-pressed')).toBe('true')
		expect(wrapper.get('[data-testid="regularity-lists"]').attributes('aria-busy')).toBe('true')
	})

	it('keeps the order of the answer: the least regular task first', async () => {
		const wrapper = await mountSection()

		expect(wrapper.findAll('[data-testid="regularity-tasks"] .name').map((name) => name.text())).toEqual(['Bins', 'Dishes', 'Windows'])
	})

	it('names the categories as the household does, without a room', async () => {
		const wrapper = await mountSection()

		expect(wrapper.findAll('[data-testid="regularity-categories"] .name').map((name) => name.text())).toEqual(['Kitchen', 'Cleaning', 'Our animals'])
		const cleaning = wrapper.get('[data-testid="regularity-category-cleaning"]')
		expect(cleaning.find('.place').exists()).toBe(false)
		expect(cleaning.get('[data-testid="regularity-share"]').text()).toBe('0%')
	})

	it('shows the five least regular tasks until all are asked for', async () => {
		mockStore.view.tasks = Array.from({ length: 7 }, (_, index) => task(index + 1, `Task ${index + 1}`, 'Hall', 'cleaning', index, 0, 0, 1))
		const wrapper = await mountSection()
		const names = () => wrapper.findAll('[data-testid="regularity-tasks"] .name').map((name) => name.text())
		expect(names()).toEqual(['Task 1', 'Task 2', 'Task 3', 'Task 4', 'Task 5'])
		const more = wrapper.get('[data-testid="regularity-more"]')
		expect(more.text()).toBe('Show all 7 tasks')
		expect(more.attributes('aria-expanded')).toBe('false')

		await more.trigger('click')

		expect(names()).toHaveLength(7)
		expect(more.text()).toBe('Show fewer')
		expect(more.attributes('aria-expanded')).toBe('true')
	})

	it('offers no "show all" for a short list', async () => {
		expect((await mountSection()).find('[data-testid="regularity-more"]').exists()).toBe(false)
	})

	it('says when nothing was done or missed in the period', async () => {
		mockStore.view = { ...view(), tasks: [], categories: [] }

		const wrapper = await mountSection()

		expect(wrapper.get('[data-testid="regularity-empty"]').text()).toBe('No task was done or missed in this period yet.')
		expect(wrapper.find('[data-testid="regularity-legend"]').exists()).toBe(false)
	})

	it('waits for the first answer', async () => {
		mockStore.view = null

		const wrapper = await mountSection()

		expect(wrapper.get('[data-testid="regularity-loading"]').text()).toBe('Loading…')
	})

	it('says when the read failed and reads the chosen period again', async () => {
		mockStore.failed = true
		const wrapper = await mountSection()
		expect(wrapper.find('[data-testid="regularity-tasks"]').exists()).toBe(false)
		expect(wrapper.get('[data-testid="regularity-error"]').text()).toContain('Could not load the statistics')

		await wrapper.get('[data-testid="regularity-weeks-12"]').trigger('click')
		await wrapper.get('[data-testid="regularity-error"] button').trigger('click')

		expect(mockStore.fetch).toHaveBeenLastCalledWith(12)
		expect(mockStore.fetch).toHaveBeenCalledTimes(3)
	})
})

describe('regularity figures', () => {
	it('rounds the share by the due day to whole percent', () => {
		expect(dueDayPercent(counts(1, 1, 1, 0))).toBe(33)
		expect(dueDayPercent(counts(2, 0, 0, 1))).toBe(67)
		expect(dueDayPercent(counts(0, 0, 0, 0))).toBe(0)
	})

	it('gives the four counts in words', () => {
		expect(regularityFigures(counts(3, 0, 2, 1))).toBe('3 by the due day · 2 late · 1 missed')
		expect(regularityFigures(counts(0, 4, 0, 0))).toBe('4 in the buffer')
	})
})
