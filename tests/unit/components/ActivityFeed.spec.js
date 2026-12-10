/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 *
 * ActivityFeed component suite (CR-053-22, CS-PLAN-068 §3.6; one line per
 * entry and day groups since CS-PLAN-090 WP-E; the events and the narrowed
 * correction rights since CS-PLAN-091 WP-B3).
 */

import { describe, it, expect, jest, afterEach } from '@jest/globals'
import { mount } from '@vue/test-utils'

import ActivityFeed from '../../../src/components/Insights/ActivityFeed.vue'

jest.mock('@nextcloud/l10n', () => ({ translate: jest.fn((app, text) => text) }))

// A fixed "now": 12 November 2026, 10:00 UTC.
const NOW = new Date('2026-11-12T10:00:00Z')
const at = (iso) => iso

function mountFeed(items, props = {}) {
	jest.useFakeTimers()
	jest.setSystemTime(NOW)
	return mount(ActivityFeed, { props: { items, timezone: 'UTC', ...props } })
}
const row = (wrapper, id) => wrapper.get(`[data-testid="activity-row-${id}"]`)
const share = (userId, coinMinor, sharePct = 100) => ({ userId, displayName: userId[0].toUpperCase() + userId.slice(1), sharePct, energyMinor: coinMinor / 10, coinMinor })

// The app's t() asks translate() for plain text (utils/l10n.js, BUG-I18N-002).
const PLAIN_TEXT = { escape: false, sanitize: false }

describe('ActivityFeed', () => {
	afterEach(() => {
		jest.useRealTimers()
	})

	it('renders the empty state when no activity exists', () => {
		const wrapper = mountFeed([])
		expect(wrapper.find('[data-testid="activity-empty"]').exists()).toBe(true)
		expect(wrapper.find('[data-testid="activity-item"]').exists()).toBe(false)
	})

	it('shows one line per completion: time, person, task and the coins it paid', () => {
		const wrapper = mountFeed([
			{ id: 1, displayName: 'Mom', taskTitle: 'Do the dishes', roomName: 'Kitchen', completedAt: at('2026-11-12T08:10:00Z'), totalEnergy: 3, allocation: [share('mom', 3000)] },
		])

		const line = row(wrapper, 1)
		expect(line.find('.activity-time').text()).toMatch(/^0?8:10/)
		expect(line.find('.activity-actor').text()).toBe('Mom')
		expect(line.find('.activity-task').text()).toBe('Do the dishes')
		expect(line.get('[data-testid="activity-coins-1"]').text()).toBe('+30')
		// The room, the energy and the corrections wait behind a tap.
		expect(line.text()).not.toContain('Kitchen')
		expect(wrapper.find('[data-testid="activity-details-1"]').exists()).toBe(false)
	})

	it('adds up the coins of every share of a split completion', () => {
		const wrapper = mountFeed([
			{ id: 1, displayName: 'Mom', taskTitle: 'T', completedAt: at('2026-11-12T08:00:00Z'), totalEnergy: 4, allocation: [share('mom', 2400, 60), share('kid', 1600, 40)] },
		])

		expect(wrapper.get('[data-testid="activity-coins-1"]').text()).toBe('+40')
		// RF-091-09: the line names everyone the split credits, as the history does.
		expect(row(wrapper, 1).find('.activity-actor').text()).toBe('Mom, Kid')
	})

	it('names who recorded a completion whose split is withheld', () => {
		const wrapper = mountFeed([
			{ id: 1, displayName: 'Dad', taskTitle: 'T', completedAt: at('2026-11-12T08:00:00Z'), totalEnergy: 2, allocation: [] },
		])

		expect(row(wrapper, 1).find('.activity-actor').text()).toBe('Dad')
	})

	it('groups the lines by the household\'s day, today and yesterday by name', () => {
		const wrapper = mountFeed([
			{ id: 1, displayName: 'A', taskTitle: 'T1', completedAt: at('2026-11-12T08:00:00Z') },
			{ id: 2, displayName: 'B', taskTitle: 'T2', completedAt: at('2026-11-12T00:30:00Z') },
			{ id: 3, displayName: 'C', taskTitle: 'T3', completedAt: at('2026-11-11T23:30:00Z') },
			{ id: 4, displayName: 'D', taskTitle: 'T4', completedAt: at('2026-11-05T12:00:00Z') },
		])

		const days = wrapper.findAll('.activity-day')
		expect(days.map((day) => day.findAll('[data-testid="activity-item"]').length)).toEqual([2, 1, 1])
		const labels = wrapper.findAll('[data-testid="activity-day"]').map((heading) => heading.text())
		expect(labels.slice(0, 2)).toEqual(['Today', 'Yesterday'])
		expect(labels[2]).toMatch(/5/)
	})

	it('reads day and time in the household\'s timezone, not the browser\'s', () => {
		// 00:30 UTC on the 12th is still the 11th in Los Angeles (16:30).
		const wrapper = mountFeed([
			{ id: 2, displayName: 'B', taskTitle: 'T2', completedAt: at('2026-11-12T00:30:00Z') },
		], { timezone: 'America/Los_Angeles' })

		// "Now" is 02:00 on the 12th there, so the entry was yesterday.
		expect(wrapper.get('[data-testid="activity-day"]').text()).toBe('Yesterday')
		expect(row(wrapper, 2).find('.activity-time').text()).toMatch(/^0?4:30/)
	})

	it('marks undone lines, pays them no coins, and falls back for an unknown actor or task', () => {
		const wrapper = mountFeed([
			{ id: 1, displayName: '', taskTitle: '', roomName: 'Kitchen', completedAt: at('2026-11-12T08:00:00Z'), undoneAt: at('2026-11-12T08:05:00Z'), totalEnergy: 2, allocation: [{ ...share('mom', 2000), displayName: null }] },
		])

		const item = wrapper.get('[data-testid="activity-item"]')
		expect(item.classes()).toContain('undone')
		expect(item.text()).toContain('↩')
		expect(item.text()).toContain('Unknown member')
		expect(item.text()).toContain('Unknown task')
		expect(wrapper.find('[data-testid="activity-coins-1"]').exists()).toBe(false)
	})

	it('shows neither coins nor effort for work the viewer may not see', async () => {
		const wrapper = mountFeed([
			{ id: 2, displayName: 'Dad', taskTitle: null, completedAt: at('2026-11-12T08:00:00Z'), totalEnergy: null, allocation: [], canCorrect: false },
		])

		expect(wrapper.find('[data-testid="activity-coins-2"]').exists()).toBe(false)
		await row(wrapper, 2).trigger('click')
		expect(wrapper.find('[data-testid="activity-energy-2"]').exists()).toBe(false)
		expect(wrapper.find('[data-testid="activity-correct-2"]').exists()).toBe(false)
	})

	it('opens the details of one line at a time: room, frozen effort and who did how much', async () => {
		const wrapper = mountFeed([
			{ id: 1, displayName: 'Mom', taskTitle: 'T1', roomName: 'Kitchen', completedAt: at('2026-11-12T08:00:00Z'), totalEnergy: 4, allocation: [share('Mom', 2400, 60), share('Kid', 1600, 40)] },
			{ id: 2, displayName: 'Kid', taskTitle: 'T2', roomName: '', completedAt: at('2026-11-12T07:00:00Z'), totalEnergy: 1, allocation: [share('Kid', 1000)] },
		])

		await row(wrapper, 1).trigger('click')
		expect(row(wrapper, 1).attributes('aria-expanded')).toBe('true')
		const details = wrapper.get('[data-testid="activity-details-1"]')
		expect(details.text()).toContain('Kitchen')
		expect(details.get('[data-testid="activity-energy-1"]').text()).toContain('4')
		expect(details.text()).toContain('Mom 60%')
		expect(details.text()).toContain('Kid 40%')

		await row(wrapper, 2).trigger('click')
		expect(wrapper.find('[data-testid="activity-details-1"]').exists()).toBe(false)
		expect(row(wrapper, 1).attributes('aria-expanded')).toBe('false')
		// Without a room the room fragment is omitted entirely.
		expect(wrapper.get('[data-testid="activity-details-2"]').find('.activity-room').exists()).toBe(false)

		await row(wrapper, 2).trigger('click')
		expect(wrapper.find('[data-testid="activity-details-2"]').exists()).toBe(false)
	})

	describe('WP3 history correction (§3.6), behind a tap on the line', () => {
		const items = () => [
			{ id: 1, displayName: 'Mom', taskTitle: 'T', completedAt: at('2026-11-12T08:00:00Z'), totalEnergy: 2, canCorrect: true, canAttribute: true },
			{ id: 2, displayName: 'Dad', taskTitle: 'T', completedAt: at('2026-11-12T07:00:00Z'), totalEnergy: 2, canCorrect: false, canAttribute: false },
			{ id: 3, displayName: 'Kid', taskTitle: 'T', completedAt: at('2026-11-12T06:00:00Z'), totalEnergy: 1, canCorrect: true, canAttribute: true, undoneAt: at('2026-11-12T06:05:00Z') },
			// The recorder of their own latest entry: may delete it, not change its people.
			{ id: 4, displayName: 'Kid', taskTitle: 'T', completedAt: at('2026-11-12T05:00:00Z'), totalEnergy: 1, canCorrect: true, canAttribute: false },
		]
		const actions = async (wrapper, id) => {
			await row(wrapper, id).trigger('click')
			return ['correct', 'undo'].map((action) => wrapper.find(`[data-testid="activity-${action}-${id}"]`).exists())
		}

		it('shows no correction on a closed line', () => {
			const wrapper = mountFeed(items())
			expect(wrapper.find('[data-testid="activity-correct-1"]').exists()).toBe(false)
			expect(wrapper.find('[data-testid="activity-undo-1"]').exists()).toBe(false)
		})

		it('offers both corrections only on a correctable, still-valid line', async () => {
			const wrapper = mountFeed(items())
			expect(await actions(wrapper, 1)).toEqual([true, true])
			expect(await actions(wrapper, 2)).toEqual([false, false])
			// An undone line keeps its history but is not correctable anymore.
			expect(await actions(wrapper, 3)).toEqual([false, false])
		})

		it('offers the split correction only to who may change the people (D-091-23)', async () => {
			const wrapper = mountFeed(items())
			expect(await actions(wrapper, 4)).toEqual([false, true])
		})

		it('emits the correction with its item', async () => {
			const item = { id: 7, displayName: 'Mom', taskTitle: 'T', completedAt: at('2026-11-12T08:00:00Z'), totalEnergy: 2, canCorrect: true, canAttribute: true }
			const wrapper = mountFeed([item])
			await row(wrapper, 7).trigger('click')
			await wrapper.get('[data-testid="activity-correct-7"]').trigger('click')
			expect(wrapper.emitted('correct')).toEqual([[item]])
		})

		it('emits a targeted undo and disables stale or in-flight lines', async () => {
			const item = { id: 7, version: 3, canCorrect: true, canAttribute: true, totalEnergy: 2, completedAt: at('2026-11-12T08:00:00Z') }
			const wrapper = mountFeed([item])
			await row(wrapper, 7).trigger('click')
			expect(wrapper.get('[data-testid="activity-undo-7"]').attributes('data-version')).toBe('3')
			await wrapper.get('[data-testid="activity-undo-7"]').trigger('click')
			expect(wrapper.emitted('undo')).toEqual([[item]])
			await wrapper.setProps({ busyId: 7 })
			expect(wrapper.get('[data-testid="activity-undo-7"]').attributes('disabled')).toBeDefined()
			await wrapper.setProps({ busyId: null, blockedIds: [7] })
			expect(wrapper.get('[data-testid="activity-undo-7"]').attributes('disabled')).toBeDefined()
			expect(wrapper.get('[data-testid="activity-correct-7"]').attributes('disabled')).toBeDefined()
		})
	})

	it('renders no time for a missing date', () => {
		const wrapper = mountFeed([{ id: 1, displayName: 'M', taskTitle: 'T', completedAt: null }])
		expect(row(wrapper, 1).find('.activity-time').text()).toBe('')
	})

	describe('what happened besides completions (CS-PLAN-091 WP-B3)', () => {
		const completion = { id: 1, displayName: 'Mom', taskTitle: 'Dishes', completedAt: at('2026-11-12T08:00:00Z'), totalEnergy: 2 }
		const events = [
			{ type: 'postponed', at: at('2026-11-12T09:00:00Z'), displayName: 'Kid', taskTitle: 'Tidy room', roomTaskId: 4, postponeCount: 2, postponeLimit: 3 },
			{ type: 'date_changed', at: at('2026-11-12T07:00:00Z'), displayName: 'Mom', taskTitle: null, roomTaskId: 5, completionId: 9 },
			{ type: 'deleted', at: at('2026-11-11T18:00:00Z'), displayName: 'Dad', taskTitle: 'Vacuum', roomTaskId: 6, completionId: 8 },
			// The owner entered the kid's absence: the line's person is the owner.
			{ type: 'absence', at: at('2026-11-11T17:00:00Z'), displayName: 'Mom', scope: 'personal', subjectDisplayName: 'Kid', from: '2026-11-23', to: '2026-11-27' },
			{ type: 'absence_removed', at: at('2026-11-11T16:00:00Z'), displayName: 'Mom', scope: 'house', from: '2026-12-24', to: '2026-12-26' },
		]

		it('shows them as quiet lines between the completions of their day', () => {
			const wrapper = mountFeed([completion], { events })

			const today = wrapper.findAll('.activity-day')[0].findAll('.activity-item')
			expect(today.map((line) => line.attributes('data-testid'))).toEqual(['activity-event-postponed', 'activity-item', 'activity-event-date_changed'])
			expect(today[0].text()).toContain('Kid')
			expect(today[0].find('.activity-task').text()).toBe('{task} postponed')
			expect(today[0].find('.activity-count').text()).toBe('{count} of {limit}')
			// A withheld title falls back like a completion's does.
			expect(today[2].find('.activity-task').text()).toBe('{task}: date changed')

			const yesterday = wrapper.findAll('.activity-day')[1].findAll('.activity-item')
			expect(yesterday.map((line) => line.attributes('data-testid'))).toEqual(['activity-event-deleted', 'activity-event-absence', 'activity-event-absence_removed'])
			// An event is no button: nothing to open, nothing to correct.
			expect(wrapper.findAll('.activity-event button')).toHaveLength(0)
		})

		it('names the task, the count and the period in the line', () => {
			const { translate } = jest.requireMock('@nextcloud/l10n')
			mountFeed([], { events })

			expect(translate).toHaveBeenCalledWith('chorestrike', '{task} postponed', { task: 'Tidy room' }, undefined, PLAIN_TEXT)
			// The limit is the server's, not a constant of the client.
			expect(translate).toHaveBeenCalledWith('chorestrike', '{count} of {limit}', { count: 2, limit: 3 }, undefined, PLAIN_TEXT)
			expect(translate).toHaveBeenCalledWith('chorestrike', '{task}: date changed', { task: 'Unknown task' }, undefined, PLAIN_TEXT)
			expect(translate).toHaveBeenCalledWith('chorestrike', '{task}: entry deleted', { task: 'Vacuum' }, undefined, PLAIN_TEXT)
			// The absent person is named, in whole sentences per kind.
			expect(translate).toHaveBeenCalledWith('chorestrike', '{name} away {from} – {to}', expect.objectContaining({ name: 'Kid' }), undefined, PLAIN_TEXT)
			expect(translate).toHaveBeenCalledWith('chorestrike', 'Household absence {from} – {to} removed', expect.objectContaining({ from: expect.any(String), to: expect.any(String) }), undefined, PLAIN_TEXT)
		})

		it('names a member who left as a former member', () => {
			const { translate } = jest.requireMock('@nextcloud/l10n')
			mountFeed([], { events: [{ type: 'absence_removed', at: at('2026-11-11T16:00:00Z'), displayName: 'Mom', scope: 'personal', subjectDisplayName: null, from: '2026-11-23', to: '2026-11-27' }] })

			expect(translate).toHaveBeenCalledWith('chorestrike', 'Absence of {name} {from} – {to} removed', expect.objectContaining({ name: 'Former member' }), undefined, PLAIN_TEXT)
		})

		it('shows whose work it was when someone recorded it for others', async () => {
			const recorded = {
				...completion,
				displayName: 'Dad',
				recordedForOthers: true,
				allocation: [{ userId: 'kid', displayName: 'Kid', sharePct: 50, coinMinor: 1000 }, { userId: 'mom', displayName: 'Mom', sharePct: 50, coinMinor: 1000 }],
			}
			const wrapper = mountFeed([recorded])

			expect(row(wrapper, 1).find('.activity-actor').text()).toBe('Kid, Mom')
			await row(wrapper, 1).trigger('click')
			expect(wrapper.get('[data-testid="activity-recorder-1"]').text()).toBe('recorded by {name}')
		})
	})
})
