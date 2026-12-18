/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { describe, expect, it, jest } from '@jest/globals'
import { mount } from '@vue/test-utils'
import CleanlinessChart from '../../../src/components/Insights/CleanlinessChart.vue'

jest.mock('@nextcloud/l10n', () => ({
	translate: jest.fn((app, text, params) => Object.entries(params ?? {})
		.reduce((label, [key, value]) => label.replaceAll(`{${key}}`, String(value)), text)),
}))

const days = ['2026-12-13', '2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17']
const mountChart = (values, props = {}) => mount(CleanlinessChart, { props: { days, values, label: 'Kitchen: cleanliness of the last 4 weeks', ...props } })
// Value and day are two elements a gap separates.
const readout = (wrapper) => wrapper.findAll('[data-testid="cleanliness-readout"] > *').map((part) => part.text()).join(' ')
// jsdom lays nothing out: the chart keeps its fallback width of 320 px, the plot runs from x 44 to 272.
const pointer = (clientX, pointerType = 'mouse') => ({ clientX, pointerType })

/**
 * The line of the cleanliness history (ADR-025): one value per day, a gap
 * where a day has none, and a readout the pointer or the keyboard moves.
 */
describe('CleanlinessChart', () => {
	it('draws the line, marks today and prints its value at the end', () => {
		const wrapper = mountChart([40, 60, 80, 70, 69])

		expect(wrapper.findAll('path.line')).toHaveLength(1)
		expect(wrapper.findAll('circle.dot')).toHaveLength(1)
		expect(wrapper.get('circle.dot').attributes('cx')).toBe('272')
		expect(wrapper.get('[data-testid="cleanliness-end-label"]').text()).toBe('69%')
		expect(readout(wrapper)).toBe('69% Today')
		// The drawing is for the eye; the slider and the table of the section carry the values.
		expect(wrapper.get('svg').attributes('aria-hidden')).toBe('true')
	})

	it('breaks the line at a day without a value and dots a day that stands alone', () => {
		const wrapper = mountChart([40, 60, null, 70, null])

		expect(wrapper.findAll('path.line')).toHaveLength(1)
		expect(wrapper.findAll('circle.dot')).toHaveLength(1)
		expect(wrapper.find('[data-testid="cleanliness-end-label"]').exists()).toBe(false)
		expect(readout(wrapper)).toBe('No value Today')
	})

	it('labels the axis in percent and today by its word', () => {
		const wrapper = mountChart([40, 60, 80, 70, 69])

		const ticks = wrapper.findAll('text.tick').map((tick) => tick.text())
		expect(ticks.slice(0, 3)).toEqual(['0%', '50%', '100%'])
		expect(ticks.at(-1)).toBe('Today')
	})

	it('is a slider over the days that says the shown day and its value', () => {
		const wrapper = mountChart([40, 60, 80, 70, 69])
		const frame = wrapper.get('[data-testid="cleanliness-chart"]')

		expect(frame.attributes()).toMatchObject({
			role: 'slider',
			tabindex: '0',
			'aria-label': 'Kitchen: cleanliness of the last 4 weeks',
			'aria-valuemin': '0',
			'aria-valuemax': '4',
			'aria-valuenow': '4',
			'aria-valuetext': 'Today: 69%',
		})
	})

	it('follows the pointer to the nearest day and returns to today when the mouse leaves', async () => {
		const wrapper = mountChart([40, 60, 80, 70, 69])
		const frame = wrapper.get('[data-testid="cleanliness-chart"]')
		expect(wrapper.find('[data-testid="cleanliness-crosshair"]').exists()).toBe(false)

		await frame.trigger('pointermove', pointer(105))

		expect(readout(wrapper)).toMatch(/^60% .*14/)
		expect(frame.attributes('aria-valuenow')).toBe('1')
		expect(wrapper.get('[data-testid="cleanliness-crosshair"]').attributes('x1')).toBe('101')
		// Today keeps its marker; the picked day gets one too.
		expect(wrapper.findAll('circle.dot')).toHaveLength(2)

		await frame.trigger('pointerleave', pointer(0))
		expect(readout(wrapper)).toBe('69% Today')
		expect(wrapper.find('[data-testid="cleanliness-crosshair"]').exists()).toBe(false)
	})

	it('measures where the plot sits once per hover, not on every move', async () => {
		const wrapper = mountChart([40, 60, 80, 70, 69])
		const frame = wrapper.get('[data-testid="cleanliness-chart"]')
		const rect = jest.spyOn(wrapper.get('svg').element, 'getBoundingClientRect')

		await frame.trigger('pointermove', pointer(60))
		await frame.trigger('pointermove', pointer(105))
		await frame.trigger('pointermove', pointer(160))
		expect(rect).toHaveBeenCalledTimes(1)
		expect(frame.attributes('aria-valuenow')).toBe('2')

		await frame.trigger('pointerleave', pointer(0))
		await frame.trigger('pointermove', pointer(105))
		expect(rect).toHaveBeenCalledTimes(2)
	})

	it('keeps the day a finger picked until the focus moves on', async () => {
		const wrapper = mountChart([40, 60, 80, 70, 69])
		const frame = wrapper.get('[data-testid="cleanliness-chart"]')

		await frame.trigger('pointerdown', pointer(44, 'touch'))
		await frame.trigger('pointerleave', pointer(44, 'touch'))
		expect(readout(wrapper)).toMatch(/^40% /)

		await frame.trigger('blur')
		expect(readout(wrapper)).toBe('69% Today')
	})

	it('moves by the arrow keys, by a week, to both ends, and back to today on Escape', async () => {
		const wrapper = mountChart([40, 60, null, 70, 69])
		const frame = wrapper.get('[data-testid="cleanliness-chart"]')
		const press = async (key) => {
			await frame.trigger('keydown', { key })
			return frame.attributes('aria-valuenow')
		}

		expect(await press('ArrowLeft')).toBe('3')
		expect(await press('ArrowLeft')).toBe('2')
		expect(frame.attributes('aria-valuetext')).toMatch(/15.*: No value$/)
		expect(await press('PageDown')).toBe('0')
		expect(await press('ArrowLeft')).toBe('0')
		expect(await press('End')).toBe('4')
		expect(await press('ArrowRight')).toBe('4')
		expect(await press('Home')).toBe('0')
		expect(wrapper.find('[data-testid="cleanliness-crosshair"]').exists()).toBe(true)
		expect(await press('Escape')).toBe('4')
		expect(wrapper.find('[data-testid="cleanliness-crosshair"]').exists()).toBe(false)
	})

	it('leaves other keys to the page', async () => {
		const wrapper = mountChart([40, 60, 80, 70, 69])
		const event = new KeyboardEvent('keydown', { key: 'Tab', cancelable: true })

		wrapper.get('[data-testid="cleanliness-chart"]').element.dispatchEvent(event)

		expect(event.defaultPrevented).toBe(false)
	})

	it('dims the old line while a newer read runs', () => {
		expect(mountChart([40, 60, 80, 70, 69], { busy: true }).get('[data-testid="cleanliness-chart"]').classes()).toContain('busy')
	})
})
