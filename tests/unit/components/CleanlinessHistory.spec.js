/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { beforeEach, describe, expect, it, jest } from '@jest/globals'
import { flushPromises, mount } from '@vue/test-utils'
import { reactive } from 'vue'
import CleanlinessHistory from '../../../src/components/Insights/CleanlinessHistory.vue'
import { logger } from '../../../src/utils/logger.js'

jest.mock('@nextcloud/l10n', () => ({
	translate: jest.fn((app, text, params) => Object.entries(params ?? {})
		.reduce((label, [key, value]) => label.replaceAll(`{${key}}`, String(value)), text)),
}))
jest.mock('@/utils/logger', () => ({ logger: { error: jest.fn(), warn: jest.fn(), info: jest.fn(), debug: jest.fn() } }))

let mockStore
let mockRoomsStore
jest.mock('../../../src/store/cleanlinessHistory.js', () => ({ useCleanlinessHistoryStore: () => mockStore }))
jest.mock('../../../src/store/rooms.js', () => ({ useRoomsStore: () => mockRoomsStore }))

function view() {
	return {
		weeks: 4,
		from: '2026-12-14',
		to: '2026-12-17',
		firstDay: '2026-12-15',
		days: ['2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17'],
		house: [null, 40, null, 69],
		floors: [{ id: 1, values: [null, 50, null, 69] }, { id: 2, values: [null, null, null, null] }],
		rooms: [
			{ id: 11, floorId: 1, values: [null, 20, null, 38] },
			{ id: 12, floorId: 1, values: [null, 80, null, 100] },
			{ id: 13, floorId: 2, values: [null, null, null, null] },
		],
	}
}

/**
 * The cleanliness history of Insights (ADR-025): the line of the whole
 * household, a floor or a room over the last weeks, and the same values
 * as a table.
 */
describe('CleanlinessHistory', () => {
	beforeEach(() => {
		jest.clearAllMocks()
		mockStore = reactive({
			view: view(),
			loading: false,
			failed: false,
			fetch: jest.fn().mockResolvedValue(undefined),
		})
		mockRoomsStore = reactive({
			// The household's order: the upper floor first, by its position and not by its id.
			floors: [{ id: 1, name: 'Ground', sortOrder: 1 }, { id: 2, name: 'Upper', sortOrder: 0 }],
			get orderedFloors() {
				return [...this.floors].sort((a, b) => (a.sortOrder - b.sortOrder) || (a.id - b.id))
			},
			rooms: [{ id: 13, floorId: 2, name: 'Attic' }, { id: 12, floorId: 1, name: 'Bath' }, { id: 11, floorId: 1, name: 'Kitchen' }],
			fetchFloorsWithRooms: jest.fn().mockResolvedValue([]),
		})
	})

	const mountSection = async () => {
		const wrapper = mount(CleanlinessHistory)
		await flushPromises()
		return wrapper
	}
	const chart = (wrapper) => wrapper.getComponent({ name: 'CleanlinessChart' })
	const tableRows = (wrapper) => wrapper.findAll('[data-testid="cleanliness-table"] tbody tr').map((row) => row.findAll('th, td').map((cell) => cell.text()))
	const choose = (wrapper, value) => wrapper.get('[data-testid="cleanliness-subject"]').setValue(value)

	it('reads four weeks first and the other period on the switch', async () => {
		const wrapper = await mountSection()
		expect(mockStore.fetch).toHaveBeenCalledTimes(1)
		expect(mockStore.fetch).toHaveBeenCalledWith(4)
		expect(wrapper.get('[data-testid="cleanliness-weeks-4"]').attributes('aria-pressed')).toBe('true')

		await wrapper.get('[data-testid="cleanliness-weeks-12"]').trigger('click')

		expect(mockStore.fetch).toHaveBeenLastCalledWith(12)
		expect(wrapper.get('[data-testid="cleanliness-weeks-12"]').attributes('aria-pressed')).toBe('true')
	})

	it('starts on the period the kept answer shows and dims the line while a read runs', async () => {
		mockStore.view.weeks = 12
		mockStore.loading = true

		const wrapper = await mountSection()

		expect(mockStore.fetch).toHaveBeenCalledWith(12)
		expect(chart(wrapper).props('busy')).toBe(true)
	})

	it('shows the whole household first', async () => {
		const wrapper = await mountSection()

		expect(chart(wrapper).props()).toMatchObject({
			days: view().days,
			values: [null, 40, null, 69],
			label: 'Whole household: cleanliness of the last 4 weeks',
		})
	})

	it('offers the floors and their rooms in the household\'s order', async () => {
		const wrapper = await mountSection()
		const select = wrapper.get('[data-testid="cleanliness-subject"]')

		expect(select.findAll('optgroup').map((group) => group.attributes('label'))).toEqual(['Floors', 'Upper', 'Ground'])
		expect(select.findAll('option').map((option) => [option.attributes('value'), option.text()])).toEqual([
			['house', 'Whole household'],
			['floor:2', 'Upper'],
			['floor:1', 'Ground'],
			['room:13', 'Attic'],
			['room:12', 'Bath'],
			['room:11', 'Kitchen'],
		])
		expect(mockRoomsStore.fetchFloorsWithRooms).not.toHaveBeenCalled()
	})

	it('shows the line of the chosen floor or room', async () => {
		const wrapper = await mountSection()

		await choose(wrapper, 'floor:1')
		expect(chart(wrapper).props()).toMatchObject({ values: [null, 50, null, 69], label: 'Ground: cleanliness of the last 4 weeks' })

		await choose(wrapper, 'room:11')
		expect(chart(wrapper).props()).toMatchObject({ values: [null, 20, null, 38], label: 'Kitchen: cleanliness of the last 4 weeks' })
	})

	it('lists the days that have a value as a table, newest first', async () => {
		const wrapper = await mountSection()
		await choose(wrapper, 'room:12')

		expect(wrapper.get('[data-testid="cleanliness-table"] caption').text()).toBe('Bath')
		const rows = tableRows(wrapper)
		expect(rows).toHaveLength(2)
		expect(rows[0]).toEqual(['Today', '100%'])
		expect(rows[1][0]).toMatch(/15/)
		expect(rows[1][1]).toBe('80%')
	})

	it('says so instead of drawing when the chosen room has no value in the period', async () => {
		const wrapper = await mountSection()

		await choose(wrapper, 'room:13')

		expect(wrapper.get('[data-testid="cleanliness-history-empty"]').text()).toBe('No value in this period.')
		expect(wrapper.findComponent({ name: 'CleanlinessChart' }).exists()).toBe(false)
		expect(wrapper.find('[data-testid="cleanliness-table"]').exists()).toBe(false)
	})

	it('falls back to the whole household when the chosen room is gone from the answer', async () => {
		const wrapper = await mountSection()
		await choose(wrapper, 'room:11')

		mockStore.view = { ...view(), rooms: view().rooms.filter((room) => room.id !== 11) }
		await flushPromises()

		expect(chart(wrapper).props('label')).toBe('Whole household: cleanliness of the last 4 weeks')
	})

	it('says since when values are kept when the period reaches further back', async () => {
		const wrapper = await mountSection()

		expect(wrapper.get('[data-testid="cleanliness-history-start"]').text()).toMatch(/^No value was kept before .*15.*\.$/)
	})

	it('says that the history starts today while no day is kept', async () => {
		mockStore.view = { ...view(), firstDay: null, house: [null, null, null, 69] }

		const wrapper = await mountSection()

		expect(wrapper.get('[data-testid="cleanliness-history-start"]').text()).toBe('The history starts today: from now on, the value of each day is kept.')
		expect(chart(wrapper).props('values')).toEqual([null, null, null, 69])
	})

	it('says nothing about the start when the whole period is kept', async () => {
		mockStore.view = { ...view(), firstDay: '2026-12-14' }

		const wrapper = await mountSection()

		expect(wrapper.find('[data-testid="cleanliness-history-start"]').exists()).toBe(false)
	})

	it('reads the structure when no page did yet, and keeps the whole household when that fails', async () => {
		mockRoomsStore.floors = []
		mockRoomsStore.rooms = []
		mockRoomsStore.fetchFloorsWithRooms.mockRejectedValue(new Error('offline'))

		const wrapper = await mountSection()

		expect(mockRoomsStore.fetchFloorsWithRooms).toHaveBeenCalledTimes(1)
		// The store logged the failure as an error; the section says once that it goes on without the structure.
		expect(logger.error).not.toHaveBeenCalled()
		expect(logger.warn).toHaveBeenCalledWith('Cleanliness history without floors and rooms', expect.objectContaining({ component: 'CleanlinessHistory' }))
		expect(wrapper.findAll('[data-testid="cleanliness-subject"] option').map((option) => option.text())).toEqual(['Whole household'])
		expect(chart(wrapper).props('values')).toEqual([null, 40, null, 69])
	})

	it('shows the loading line before the first answer and the error with a retry', async () => {
		mockStore.view = null
		const wrapper = await mountSection()
		expect(wrapper.get('[data-testid="cleanliness-history-loading"]').text()).toBe('Loading…')

		mockStore.failed = true
		await flushPromises()

		const error = wrapper.get('[data-testid="cleanliness-history-error"]')
		expect(error.text()).toContain('Could not load the cleanliness history')
		await error.get('button').trigger('click')
		expect(mockStore.fetch).toHaveBeenLastCalledWith(4)
	})
})
