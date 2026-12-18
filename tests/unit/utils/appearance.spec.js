/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { readFileSync } from 'fs'
import { resolve } from 'path'
import {
	AUTOMATIC_COLORS,
	automaticColor,
	chosenColor,
	FLOOR_ICON,
	floorIcon,
	orderFloors,
	PLACE_COLORS,
	PLACE_ICONS,
	placeColorNames,
	placeIconNames,
	resolveTiles,
	roomIcon,
} from '../../../src/utils/appearance.js'
// The alias reaches the real registry; a relative path would get the shared mock.
import { hasIcon, icons } from '@/utils/icons'
import { ROOM_TYPE_TO_ICON } from '../../../src/utils/roomIcons.js'

jest.mock('@nextcloud/l10n', () => ({ translate: jest.fn((app, text) => text) }))

const ROOT = resolve(__dirname, '..', '..', '..')
const serverList = (name) => readFileSync(resolve(ROOT, 'lib/Service/AppearanceCatalog.php'), 'utf8')
	.match(new RegExp(`const ${name} = \\[([^\\]]*)\\]`))[1]
	.match(/'(\w+)'/g)
	.map((key) => key.slice(1, -1))

/**
 * CS-PLAN-092 WP-S (FEAT-UX-055, D-092-56 and D-092-67 to D-092-72): the
 * catalog of icons and colours for floors and rooms, and what a floor or
 * room shows without a stored value.
 */
describe('appearance catalog', () => {
	it('lists the same icons and colours as the server, each once', () => {
		expect(PLACE_ICONS).toHaveLength(33)
		expect(PLACE_COLORS).toHaveLength(12)
		expect(new Set(PLACE_ICONS).size).toBe(33)
		expect(new Set(PLACE_COLORS).size).toBe(12)
		expect(serverList('ICONS')).toEqual(PLACE_ICONS)
		expect(serverList('COLORS')).toEqual(PLACE_COLORS)
	})

	it('has a bundled glyph of the Fluent set for every icon', () => {
		for (const key of PLACE_ICONS) {
			expect(hasIcon(key)).toBe(true)
			expect(icons[key].name).toBe(`${key}FluentSvgIcon`)
		}
	})

	it('holds every icon the room types and the setup store', () => {
		const roomTypes = JSON.parse(readFileSync(resolve(ROOT, 'lib/Templates/RoomTypes.json'), 'utf8')).roomTypes

		expect(roomTypes.length).toBeGreaterThan(0)
		for (const type of roomTypes) {
			expect(PLACE_ICONS).toContain(type.icon)
			expect(ROOM_TYPE_TO_ICON[type.id]).toBe(type.icon)
		}
		expect(PLACE_ICONS).toContain('Home')
		expect(PLACE_ICONS).toContain(FLOOR_ICON)
	})

	it('names every icon and every colour, each differently', () => {
		const iconNames = placeIconNames()
		const colorNames = placeColorNames()

		expect(Object.keys(iconNames)).toEqual(PLACE_ICONS)
		expect(Object.keys(colorNames)).toEqual(PLACE_COLORS)
		for (const names of [iconNames, colorNames]) {
			const values = Object.values(names)
			expect(values.every((name) => typeof name === 'string' && name.trim() !== '')).toBe(true)
			expect(new Set(values).size).toBe(values.length)
		}
	})

	it('gives floors colours of the catalog by position, never grey, and starts again after the last', () => {
		expect(AUTOMATIC_COLORS.every((key) => PLACE_COLORS.includes(key))).toBe(true)
		expect(new Set(AUTOMATIC_COLORS).size).toBe(AUTOMATIC_COLORS.length)
		expect(AUTOMATIC_COLORS).not.toContain('grey')
		expect([0, 1, 2].map(automaticColor)).toEqual(['blue', 'orange', 'green'])
		expect(automaticColor(AUTOMATIC_COLORS.length)).toBe('blue')
		expect(automaticColor(-1)).toBe('blue')
	})

	it('reads anything but a colour of the catalog as automatic', () => {
		expect(chosenColor('teal')).toBe('teal')
		for (const value of [null, undefined, '', 'Teal', '#00679e', 7]) {
			expect(chosenColor(value)).toBeNull()
		}
	})

	it('shows the default icon of a floor without a known one', () => {
		expect(floorIcon({ icon: 'Trees' })).toBe('Trees')
		expect(floorIcon({ icon: null })).toBe('Building')
		expect(floorIcon({ icon: 'Rocket' })).toBe('Building')
		expect(floorIcon(undefined)).toBe('Building')
	})

	it('shows the stored icon of a room, else the icon of its type, else Home', () => {
		expect(roomIcon({ icon: 'Coffee', roomType: 'kitchen' })).toBe('Coffee')
		expect(roomIcon({ icon: 'Rocket', roomType: 'kitchen' })).toBe('Utensils')
		expect(roomIcon({ icon: null, roomType: 'kids' })).toBe('Baby')
		expect(roomIcon({ icon: null, roomType: 'unknown' })).toBe('Home')
		expect(roomIcon(undefined)).toBe('Home')
	})

	describe('resolveTiles', () => {
		const floors = [
			{ id: 5, sortOrder: 1, icon: null, color: null },
			{ id: 8, sortOrder: 0, icon: 'Home', color: 'grey' },
			{ id: 6, sortOrder: 1, icon: null, color: 'neon' },
		]
		const rooms = [
			{ id: 1, floorId: 8, icon: 'Sofa', roomType: 'living', color: null },
			{ id: 2, floorId: 5, icon: 'Bed', roomType: 'bedroom', color: 'pink' },
			{ id: 3, floorId: 99, icon: 'Bed', roomType: 'bedroom', color: null },
		]

		it('orders the floors as the house does and remembers what automatic would be', () => {
			const { floors: tiles } = resolveTiles(floors, rooms)

			expect(tiles.get(8)).toEqual({ icon: 'Home', color: 'grey', automatic: 'blue' })
			expect(tiles.get(5)).toEqual({ icon: 'Building', color: 'orange', automatic: 'orange' })
			// Equal sort orders fall back to the id; an unknown stored colour is automatic.
			expect(tiles.get(6)).toEqual({ icon: 'Building', color: 'green', automatic: 'green' })
		})

		it('lets a room follow the colour its floor shows, chosen or automatic', () => {
			const { rooms: tiles } = resolveTiles(floors, rooms)

			expect(tiles.get(1)).toEqual({ icon: 'Sofa', color: 'grey', automatic: 'grey' })
			expect(tiles.get(2)).toEqual({ icon: 'Bed', color: 'pink', automatic: 'orange' })
		})

		it('still shows a room whose floor is not loaded', () => {
			expect(resolveTiles(floors, rooms).rooms.get(3)).toEqual({ icon: 'Bed', color: 'blue', automatic: 'blue' })
		})

		it('gives an unchanged place the same tile on every read, and a changed one a new tile', () => {
			const first = resolveTiles(floors, rooms)
			const again = resolveTiles(floors.map((floor) => ({ ...floor })), rooms.map((room) => ({ ...room })))
			const recoloured = resolveTiles(floors, rooms.map((room) => (room.id === 1 ? { ...room, color: 'teal' } : room)))

			expect(again.rooms.get(2)).toBe(first.rooms.get(2))
			expect(again.floors.get(5)).toBe(first.floors.get(5))
			expect(recoloured.rooms.get(1)).not.toBe(first.rooms.get(1))
			expect(recoloured.rooms.get(1).color).toBe('teal')
			expect(Object.isFrozen(first.rooms.get(2))).toBe(true)
		})

		it('orders floors by their position, then by id, as the server reads them', () => {
			expect(orderFloors(floors).map((floor) => floor.id)).toEqual([8, 5, 6])
		})

		it('does not reorder the list it was given', () => {
			const before = floors.map((floor) => floor.id)
			resolveTiles(floors, rooms)

			expect(floors.map((floor) => floor.id)).toEqual(before)
		})
	})
})
