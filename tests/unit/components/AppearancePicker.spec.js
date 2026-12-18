/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { describe, it, expect, jest } from '@jest/globals'
import { mount } from '@vue/test-utils'
import AppearancePicker from '../../../src/components/Common/AppearancePicker.vue'
import { PLACE_COLORS, PLACE_ICONS } from '../../../src/utils/appearance.js'

jest.mock('@nextcloud/l10n', () => ({ translate: jest.fn((app, text) => text) }))

const mountPicker = (props = {}) => mount(AppearancePicker, {
	props: { icon: 'Utensils', color: null, automaticColor: 'blue', automaticLabel: 'Automatic: like Ground floor', ...props },
})
const radios = (wrapper, group) => wrapper.findAll(`input[type="radio"][data-testid^="appearance-${group}-"]`)

/**
 * The choice of an icon and a colour (CS-PLAN-092 WP-S, FEAT-UX-055): two
 * groups of radio buttons, each choice named.
 */
describe('AppearancePicker', () => {
	it('offers every icon of the catalog as one named group with the current one checked', () => {
		const wrapper = mountPicker()
		const icons = radios(wrapper, 'icon')

		expect(icons.map((radio) => radio.attributes('value'))).toEqual(PLACE_ICONS)
		expect(new Set(icons.map((radio) => radio.attributes('name'))).size).toBe(1)
		expect(icons.filter((radio) => radio.element.checked).map((radio) => radio.attributes('value'))).toEqual(['Utensils'])
		expect(wrapper.get('[data-testid="appearance-icon-Utensils"]').attributes('aria-label')).toBe('Kitchen')
		expect(icons.every((radio) => (radio.attributes('aria-label') ?? '') !== '')).toBe(true)
		expect(wrapper.findAll('fieldset legend').map((legend) => legend.text())).toEqual(['Icon', 'Colour'])
	})

	it('offers automatic and every colour as a second group, apart from the icons', () => {
		const wrapper = mountPicker()
		const colors = radios(wrapper, 'color')

		expect(colors.map((radio) => radio.attributes('value'))).toEqual(['', ...PLACE_COLORS])
		expect(new Set(colors.map((radio) => radio.attributes('name'))).size).toBe(1)
		expect(colors[0].attributes('name')).not.toBe(radios(wrapper, 'icon')[0].attributes('name'))
		expect(wrapper.get('[data-testid="appearance-color-sky"]').attributes('aria-label')).toBe('Sky blue')
	})

	it('checks automatic without a colour and says what it gives', () => {
		const wrapper = mountPicker()

		expect(wrapper.get('[data-testid="appearance-color-automatic"]').element.checked).toBe(true)
		expect(wrapper.get('.automatic').text()).toContain('Automatic: like Ground floor')
		expect(wrapper.get('.automatic .place-tile').attributes()).toMatchObject({ 'data-icon': 'Utensils', 'data-color': 'blue' })
	})

	it('falls back to the plain word without a label', () => {
		expect(mountPicker({ automaticLabel: '' }).get('.automatic').text()).toMatch(/Automatic$/)
	})

	it('checks the chosen colour and shows every colour as the tile the place would get', () => {
		const wrapper = mountPicker({ icon: 'Bed', color: 'pink' })

		expect(wrapper.get('[data-testid="appearance-color-pink"]').element.checked).toBe(true)
		expect(wrapper.get('[data-testid="appearance-color-automatic"]').element.checked).toBe(false)
		const tiles = wrapper.findAll('.option-grid .place-tile')
		expect(tiles.map((tile) => tile.attributes('data-color'))).toEqual(PLACE_COLORS)
		expect(tiles.every((tile) => tile.attributes('data-icon') === 'Bed')).toBe(true)
	})

	it('emits the chosen icon, the chosen colour, and null for automatic', async () => {
		const wrapper = mountPicker({ color: 'pink' })

		await wrapper.get('[data-testid="appearance-icon-Coffee"]').trigger('change')
		await wrapper.get('[data-testid="appearance-color-teal"]').trigger('change')
		await wrapper.get('[data-testid="appearance-color-automatic"]').trigger('change')

		expect(wrapper.emitted('update:icon')).toEqual([['Coffee']])
		expect(wrapper.emitted('update:color')).toEqual([['teal'], [null]])
	})

	it('keeps the radio buttons in the tab order and anchored in their labels', () => {
		const wrapper = mountPicker()

		for (const radio of [...radios(wrapper, 'icon'), ...radios(wrapper, 'color')]) {
			expect(radio.classes()).toContain('cs-visually-hidden')
			expect(radio.attributes('tabindex')).toBeUndefined()
			expect(radio.element.closest('label')).not.toBeNull()
		}
	})

	it('gives two pickers on one page groups of their own', () => {
		const page = mount({
			components: { AppearancePicker },
			template: '<div><AppearancePicker icon="Home" /><AppearancePicker icon="Home" /></div>',
		})
		const names = page.findAll('[data-testid="appearance-icon-Home"]').map((radio) => radio.attributes('name'))

		expect(names).toHaveLength(2)
		expect(names[0]).not.toBe(names[1])
	})
})
