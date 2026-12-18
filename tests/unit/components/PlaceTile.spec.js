/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { describe, it, expect } from '@jest/globals'
import { mount } from '@vue/test-utils'
import PlaceTile from '../../../src/components/Common/PlaceTile.vue'

const mountTile = (props) => mount(PlaceTile, { props })

/**
 * The icon of a floor or room on its colour (CS-PLAN-092 WP-S,
 * FEAT-UX-055): decoration beside a name.
 */
describe('PlaceTile', () => {
	it('shows the icon on the two tokens of its colour and hides itself from assistive technology', () => {
		const wrapper = mountTile({ icon: 'Bath', color: 'teal' })

		expect(wrapper.attributes()).toMatchObject({ 'data-icon': 'Bath', 'data-color': 'teal', 'aria-hidden': 'true' })
		expect(wrapper.attributes('style')).toContain('--place-tile-bg: var(--cs-place-teal-bg)')
		expect(wrapper.attributes('style')).toContain('--place-tile-fg: var(--cs-place-teal-fg)')
		expect(wrapper.findComponent({ name: 'Icon' }).props('name')).toBe('Bath')
	})

	it('takes the tile object of the rooms store', () => {
		const wrapper = mountTile({ tile: { icon: 'Sofa', color: 'pink', automatic: 'blue' } })

		expect(wrapper.attributes()).toMatchObject({ 'data-icon': 'Sofa', 'data-color': 'pink' })
		expect(wrapper.attributes('automatic')).toBeUndefined()
	})

	it('lets an icon or colour given directly go before the tile object', () => {
		expect(mountTile({ tile: { icon: 'Sofa', color: 'pink' }, icon: 'Bed', color: 'lime' }).attributes())
			.toMatchObject({ 'data-icon': 'Bed', 'data-color': 'lime' })
	})

	it('stays neutral for a colour outside the catalog and never puts a raw value into a style', () => {
		for (const color of ['#ff0000', 'red; background: url(x)', 'Teal']) {
			const wrapper = mountTile({ icon: 'Home', color })

			expect(wrapper.attributes('style')).toBeUndefined()
		}
		expect(mountTile({ icon: 'Home' }).attributes('style')).toBeUndefined()
	})

	it('shows Home without anything to go by', () => {
		expect(mountTile({}).attributes('data-icon')).toBe('Home')
		expect(mountTile({ tile: null }).attributes('data-icon')).toBe('Home')
	})

	it.each([['small', 14], ['medium', 16], ['large', 20]])('sizes the glyph with the tile (%s)', (size, glyph) => {
		const wrapper = mountTile({ icon: 'Home', size })

		expect(wrapper.classes()).toContain(`place-tile--${size}`)
		expect(wrapper.findComponent({ name: 'Icon' }).props('size')).toBe(glyph)
	})
})
