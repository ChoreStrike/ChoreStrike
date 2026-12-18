import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import CalendarView from '../../../src/views/CalendarView.vue'
import { useRoomTasksStore } from '../../../src/store/roomTasks.js'
import { useUserStore } from '../../../src/store/user.js'
import { api } from '../../../src/services/api.js'
import { addDaysToKey, todayKeyInZone } from '../../../src/utils/dateKeys.js'

jest.mock('@nextcloud/l10n', () => ({
	// The print heading fills its placeholders; every other text stays its key.
	translate: jest.fn((app, text, params) => (text.startsWith('{house}')
		? Object.entries(params ?? {}).reduce((label, [key, value]) => label.replaceAll(`{${key}}`, String(value)), text)
		: text)),
}))

jest.mock('../../../src/services/api.js', () => ({
	api: {
		get: jest.fn(),
	},
}))

/** What the three reads of the view answer, by path. */
// The server names the horizon with every suggestion: 14 days, today included.
const horizon = () => ({ horizonDays: 14, horizonEndOn: addDaysToKey(todayKeyInZone('UTC'), 13) })
const answers = (suggestion = { days: [], overdue: [], members: [] }) => (path) => {
	if (path === '/api/v1/scheduling/suggestion') {
		return Promise.resolve({ ...horizon(), ...suggestion })
	}
	return Promise.resolve(path === '/api/v1/users' ? [] : { scheduled: [], completed: [] })
}
const flush = () => new Promise((resolve) => setTimeout(resolve, 0))
const suggestionCalls = () => api.get.mock.calls.filter(([path]) => path === '/api/v1/scheduling/suggestion')

jest.mock('../../../src/utils/logger.js', () => ({
	logger: { error: jest.fn(), info: jest.fn(), warn: jest.fn() },
}))

describe('CalendarView', () => {
	beforeEach(() => {
		setActivePinia(createPinia())
		jest.clearAllMocks()
		api.get.mockImplementation(answers())
	})

	it('renders the calendar view with testids', () => {
		const wrapper = mount(CalendarView, {
			global: { stubs: { TaskCalendar: true, RouterLink: true } },
		})
		expect(wrapper.find('[data-testid="calendar-view"]').exists()).toBe(true)
		expect(wrapper.find('[data-testid="calendar-mode-toggle"]').exists()).toBe(true)
		expect(wrapper.find('[data-testid="calendar-mode-week"]').exists()).toBe(true)
		expect(wrapper.find('[data-testid="calendar-mode-month"]').exists()).toBe(true)
		expect(wrapper.find('[data-testid="calendar-prev"]').exists()).toBe(true)
		expect(wrapper.find('[data-testid="calendar-next"]').exists()).toBe(true)
		expect(wrapper.find('[data-testid="calendar-range-label"]').exists()).toBe(true)
	})

	it('defaults to week mode', () => {
		const wrapper = mount(CalendarView, {
			global: { stubs: { TaskCalendar: true, RouterLink: true } },
		})
		expect(wrapper.find('[data-testid="calendar-mode-week"]').classes()).toContain('active')
	})

	it('switches to month mode on toggle click', async () => {
		const wrapper = mount(CalendarView, {
			global: { stubs: { TaskCalendar: true, RouterLink: true } },
		})
		await wrapper.find('[data-testid="calendar-mode-month"]').trigger('click')
		expect(wrapper.find('[data-testid="calendar-mode-month"]').classes()).toContain('active')
		expect(wrapper.find('[data-testid="calendar-mode-week"]').classes()).not.toContain('active')
	})

	it('changes range label on next navigation', async () => {
		const wrapper = mount(CalendarView, {
			global: { stubs: { TaskCalendar: true, RouterLink: true } },
		})
		const labelBefore = wrapper.find('[data-testid="calendar-range-label"]').text()
		await wrapper.find('[data-testid="calendar-next"]').trigger('click')
		const labelAfter = wrapper.find('[data-testid="calendar-range-label"]').text()
		expect(labelAfter).not.toBe(labelBefore)
	})

	it('shows 7 days in week mode and 30 in month mode', async () => {
		const wrapper = mount(CalendarView, {
			global: { stubs: { TaskCalendar: true, RouterLink: true } },
		})
		expect(wrapper.vm.visibleDays).toHaveLength(7)
		await wrapper.find('[data-testid="calendar-mode-month"]').trigger('click')
		expect(wrapper.vm.visibleDays).toHaveLength(30)
	})

	it('renders a recurring marker for recurring tasks in the day detail', async () => {
		const store = useRoomTasksStore()
		const wrapper = mount(CalendarView, {
			global: { stubs: { TaskCalendar: true, RouterLink: true } },
		})
		// Let the mount-time range fetch settle before seeding the store.
		await wrapper.vm.$nextTick()

		const day = wrapper.vm.visibleDays[0]
		store.rangeTasks = {
			scheduled: [{
				roomTask: { id: 1, nextDue: day + 'T10:00:00' },
				task: { name: 'Dishes', recurrenceMode: 'recurring' },
				room: { name: 'Kitchen' },
				flexWindow: {},
				occurrences: [day],
			}],
			completed: [],
			from: day,
			to: day,
		}
		await wrapper.setData({ selectedDay: day })
		await wrapper.vm.$nextTick()

		expect(wrapper.find('[data-testid="calendar-day-list"]').exists()).toBe(true)
		expect(wrapper.find('.task-repeat').exists()).toBe(true)
	})

	// CR-084-01: a past planned day whose flex window is still open is due,
	// not overdue — the day entry follows the server's per-day late mark.
	it('marks only day entries whose window has ended as overdue', async () => {
		const store = useRoomTasksStore()
		const wrapper = mount(CalendarView, {
			global: { stubs: { TaskCalendar: true, RouterLink: true } },
		})
		await wrapper.vm.$nextTick()

		const [missedDay, openDay] = wrapper.vm.visibleDays
		store.rangeTasks = {
			scheduled: [{
				roomTask: { id: 1, isActive: true, nextDue: missedDay + 'T00:00:00', status: 'overdue' },
				task: { name: 'Dishes', recurrenceMode: 'recurring' },
				room: { name: 'Kitchen' },
				cycles: [
					{ date: missedDay, cycleKey: `d${missedDay}`, current: true, late: true },
					{ date: openDay, cycleKey: null, current: false, late: false },
				],
			}],
			completed: [],
			from: missedDay,
			to: openDay,
		}

		await wrapper.setData({ selectedDay: missedDay })
		expect(wrapper.find('[data-testid="calendar-day-list"] .task-item').classes()).toContain('overdue')

		await wrapper.setData({ selectedDay: openDay })
		expect(wrapper.find('[data-testid="calendar-day-list"] .task-item').classes()).not.toContain('overdue')
	})

	it('falls back to the row rule for a day entry without a late mark', () => {
		const wrapper = mount(CalendarView, {
			global: { stubs: { TaskCalendar: true, RouterLink: true } },
		})
		const roomTask = { isActive: true, nextDue: '2000-01-01T00:00:00', status: 'due_today' }
		expect(wrapper.vm.isOverdue({ roomTask, dueDate: '2000-01-01', late: null })).toBe(false)
		expect(wrapper.vm.isOverdue({ roomTask: { ...roomTask, status: 'overdue' }, dueDate: '2000-01-01', late: null })).toBe(true)
	})

	// CS-PLAN-091 WP-C (ADR-022): the week is a list of days with the live
	// suggestion; the weekly plan's page and its link are gone.
	describe('the week with the live suggestion', () => {
		const today = todayKeyInZone('UTC')
		const entry = (userIds, taskName) => ({ roomTaskId: 1, cycleKey: 'c1', userIds, energy: 2, overload: false, windowStartOn: today, windowEndOn: today, taskName, roomName: 'Kitchen' })
		const mountWeek = async (suggestion) => {
			if (suggestion) {
				api.get.mockImplementation(answers(suggestion))
			}
			useUserStore().currentUser = { id: 1, nextcloudUserId: 'mom', role: 'owner' }
			const wrapper = mount(CalendarView)
			await flush()
			return wrapper
		}

		it('shows the week as a list of days, without the grid and without a link to a weekly plan', async () => {
			const wrapper = await mountWeek()

			expect(wrapper.findAll('[data-testid^="calendar-agenda-day-"]')).toHaveLength(7)
			expect(wrapper.find('[data-testid="task-calendar"]').exists()).toBe(false)
			expect(wrapper.find('[data-testid="calendar-open-plan"]').exists()).toBe(false)
			expect(wrapper.get('[data-testid="calendar-hint"]').text()).toContain('A suggestion, not a plan')
		})

		it('asks for the suggestion of the shown week and leaves the cut to the server', async () => {
			const wrapper = await mountWeek()

			// The server cuts the range to today and its horizon (D-091-139).
			expect(suggestionCalls()).toEqual([['/api/v1/scheduling/suggestion', { params: { from: wrapper.vm.rangeStart, to: wrapper.vm.rangeEnd } }]])
		})

		it('learns the horizon from the answer: a week beyond it shows when the work is due, a week that is over reads none', async () => {
			const due = { roomTask: { id: 5 }, task: { name: 'Far ahead', energyCost: 1 }, room: { name: 'Hall' }, assignees: ['mom'] }
			api.get.mockImplementation((path, config) => (path === '/api/v1/room-tasks/range'
				? Promise.resolve({ scheduled: [{ ...due, cycles: [{ date: config.params.from, late: false }] }], completed: [] })
				: answers()(path)))
			const wrapper = await mountWeek()
			expect(wrapper.find('[data-testid="calendar-agenda-beyond"]').exists()).toBe(false)

			await wrapper.get('[data-testid="calendar-next"]').trigger('click')
			await wrapper.get('[data-testid="calendar-next"]').trigger('click')
			await wrapper.get('[data-testid="calendar-next"]').trigger('click')
			await flush()
			// Three weeks ahead no day of the week lies inside the 14-day horizon.
			expect(wrapper.vm.rangeStart > horizon().horizonEndOn).toBe(true)
			expect(suggestionCalls().at(-1)[1].params).toEqual({ from: wrapper.vm.rangeStart, to: wrapper.vm.rangeEnd })
			expect(wrapper.find('[data-testid="calendar-agenda-beyond"]').exists()).toBe(true)
			expect(wrapper.findAll('[data-testid="calendar-agenda-entry"] .entry-name').map((name) => name.text())).toEqual(['Far ahead'])

			await wrapper.get('[data-testid="calendar-prev"]').trigger('click')
			await wrapper.get('[data-testid="calendar-prev"]').trigger('click')
			await wrapper.get('[data-testid="calendar-prev"]').trigger('click')
			await flush()
			const calls = suggestionCalls().length
			await wrapper.get('[data-testid="calendar-prev"]').trigger('click')
			await flush()
			// A week that is over shows what was done, without a suggestion read.
			expect(wrapper.vm.rangeEnd < today).toBe(true)
			expect(suggestionCalls()).toHaveLength(calls)
			expect(wrapper.find('[data-testid="calendar-agenda-beyond"]').exists()).toBe(false)
		})

		it('shows the viewer\'s suggestion first and everyone\'s on request', async () => {
			const wrapper = await mountWeek({
				days: [{ day: today, entries: [entry(['mom'], 'Mine'), entry(['kid'], 'The kid\'s')] }],
				overdue: [],
				members: [{ userId: 'mom', day: today, budget: 6, placed: 2, doneMinor: 0, preferred: false, absent: false }],
			})
			const names = () => wrapper.findAll('[data-testid="calendar-agenda-entry"] .entry-name').map((name) => name.text())

			expect(wrapper.get('[data-testid="calendar-filter-mine"]').attributes('aria-pressed')).toBe('true')
			expect(names()).toEqual(['Mine'])
			expect(wrapper.get(`[data-testid="calendar-agenda-load-${today}"]`).text()).toBe('2/6')

			await wrapper.get('[data-testid="calendar-filter-all"]').trigger('click')
			expect(names()).toHaveLength(2)
		})

		it('keeps the grid for the month and reads no suggestion there', async () => {
			const wrapper = await mountWeek()
			const calls = suggestionCalls().length

			await wrapper.get('[data-testid="calendar-mode-month"]').trigger('click')
			await flush()

			expect(wrapper.find('[data-testid="task-calendar"]').exists()).toBe(true)
			expect(wrapper.find('[data-testid="calendar-agenda"]').exists()).toBe(false)
			expect(wrapper.find('[data-testid="calendar-filter-mine"]').exists()).toBe(false)
			expect(suggestionCalls()).toHaveLength(calls)
		})

		it('shows the error state when the suggestion cannot be read', async () => {
			api.get.mockImplementation((path) => (path === '/api/v1/scheduling/suggestion' ? Promise.reject(new Error('down')) : answers()(path)))
			const wrapper = await mountWeek()

			expect(wrapper.find('[data-testid="calendar-error"]').exists()).toBe(true)
			expect(wrapper.find('[data-testid="calendar-agenda"]').exists()).toBe(false)
		})

		it('keeps a week beyond the known horizon when only its suggestion read fails (RF-091-14 review)', async () => {
			const due = { roomTask: { id: 5 }, task: { name: 'Far ahead', energyCost: 1 }, room: { name: 'Hall' }, assignees: ['mom'] }
			const wrapper = await mountWeek()
			api.get.mockImplementation((path, config) => {
				if (path === '/api/v1/scheduling/suggestion') {
					return Promise.reject(new Error('down'))
				}
				return path === '/api/v1/room-tasks/range'
					? Promise.resolve({ scheduled: [{ ...due, cycles: [{ date: config.params.from, late: false }] }], completed: [] })
					: answers()(path)
			})

			for (let week = 0; week < 3; week++) {
				await wrapper.get('[data-testid="calendar-next"]').trigger('click')
			}
			await flush()

			expect(wrapper.vm.rangeStart > horizon().horizonEndOn).toBe(true)
			expect(wrapper.find('[data-testid="calendar-error"]').exists()).toBe(false)
			expect(wrapper.findAll('[data-testid="calendar-agenda-entry"] .entry-name').map((name) => name.text())).toEqual(['Far ahead'])
		})

		// FEAT-UX-027 (CS-PLAN-092 D-092-79): the printable week.
		it('prints the week through the browser\'s dialog, without a read, under a heading for the paper', async () => {
			const print = jest.spyOn(window, 'print').mockImplementation(() => {})
			try {
				const wrapper = await mountWeek()
				useUserStore().currentUser = { ...useUserStore().currentUser, displayName: 'Mom' }
				await flush()
				const reads = api.get.mock.calls.length

				await wrapper.get('[data-testid="calendar-print"]').trigger('click')

				expect(print).toHaveBeenCalledTimes(1)
				expect(api.get.mock.calls.length).toBe(reads)
				expect(wrapper.get('[data-testid="calendar-view"]').classes()).toContain('cs-print-week')
				const heading = () => wrapper.get('[data-testid="calendar-print-heading"]').text()
				// One text with its placeholders, so a language may order it (i18n.md).
				expect(heading()).toBe(`My House · ${wrapper.vm.rangeLabel} · Tasks of Mom`)
				await wrapper.get('[data-testid="calendar-filter-all"]').trigger('click')
				expect(heading()).toBe(`My House · ${wrapper.vm.rangeLabel} · Tasks of everyone`)
			} finally {
				print.mockRestore()
			}
		})

		it('offers no print for the month grid', async () => {
			const wrapper = await mountWeek()

			await wrapper.get('[data-testid="calendar-mode-month"]').trigger('click')

			expect(wrapper.find('[data-testid="calendar-print"]').exists()).toBe(false)
			expect(wrapper.get('[data-testid="calendar-view"]').classes()).not.toContain('cs-print-week')
		})
	})
})
