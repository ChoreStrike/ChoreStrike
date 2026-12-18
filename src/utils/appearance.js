/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { t } from './l10n.js'
import { iconForRoomType } from './roomIcons.js'

/**
 * Icons and colours of floors and rooms (CS-PLAN-092 WP-S, FEAT-UX-055,
 * D-092-56 and D-092-67 to D-092-72).
 *
 * A stored value is a key of this catalog, never a colour value; the lists
 * equal `AppearanceCatalog` on the server and the colours are the
 * `--cs-place-*` tokens of `src/styles/tokens.css`. What a floor or room
 * shows without a stored value is worked out here and stored nowhere.
 */
export const PLACE_ICONS = [
	'Home',
	'Building',
	'Townhouse',
	'Garage',
	'Utensils',
	'Oven',
	'Coffee',
	'Sofa',
	'Tv',
	'Fireplace',
	'Bed',
	'Baby',
	'Bath',
	'Toilet',
	'DoorOpen',
	'Briefcase',
	'Desktop',
	'BookOpen',
	'Gamepad2',
	'Guitar',
	'PaintBrush',
	'Dumbbell',
	'WashingMachine',
	'Shirt',
	'Package',
	'Toolbox',
	'Car',
	'Bicycle',
	'Trees',
	'Plant',
	'Sun',
	'Pool',
	'Paw',
]

export const PLACE_COLORS = ['red', 'orange', 'yellow', 'lime', 'green', 'teal', 'sky', 'blue', 'indigo', 'purple', 'pink', 'grey']

/** The colours a floor gets by its position; neighbours are far apart, grey is a choice only. */
export const AUTOMATIC_COLORS = ['blue', 'orange', 'green', 'purple', 'teal', 'pink', 'yellow', 'red', 'indigo', 'lime', 'sky']

/** The icon of a floor without a chosen one. */
export const FLOOR_ICON = 'Building'

/**
 * The name of every icon, for the choice and for assistive technology.
 * @return {Record<string, string>}
 */
export function placeIconNames() {
	return {
		Home: t('chorestrike', 'Home'),
		Building: t('chorestrike', 'Building'),
		Townhouse: t('chorestrike', 'Townhouse'),
		Garage: t('chorestrike', 'Garage'),
		Utensils: t('chorestrike', 'Kitchen'),
		Oven: t('chorestrike', 'Oven'),
		Coffee: t('chorestrike', 'Coffee'),
		Sofa: t('chorestrike', 'Sofa'),
		Tv: t('chorestrike', 'Television'),
		Fireplace: t('chorestrike', 'Fireplace'),
		Bed: t('chorestrike', 'Bed'),
		Baby: t('chorestrike', 'Children'),
		Bath: t('chorestrike', 'Shower'),
		Toilet: t('chorestrike', 'Toilet'),
		DoorOpen: t('chorestrike', 'Door'),
		Briefcase: t('chorestrike', 'Office'),
		Desktop: t('chorestrike', 'Computer'),
		BookOpen: t('chorestrike', 'Book'),
		Gamepad2: t('chorestrike', 'Games'),
		Guitar: t('chorestrike', 'Music'),
		PaintBrush: t('chorestrike', 'Painting'),
		Dumbbell: t('chorestrike', 'Fitness'),
		WashingMachine: t('chorestrike', 'Laundry'),
		Shirt: t('chorestrike', 'Clothes'),
		Package: t('chorestrike', 'Storage'),
		Toolbox: t('chorestrike', 'Tools'),
		Car: t('chorestrike', 'Car'),
		Bicycle: t('chorestrike', 'Bicycle'),
		Trees: t('chorestrike', 'Tree'),
		Plant: t('chorestrike', 'Plant'),
		Sun: t('chorestrike', 'Sunshine'),
		Pool: t('chorestrike', 'Pool'),
		Paw: t('chorestrike', 'Pet'),
	}
}

/**
 * The name of every colour.
 * @return {Record<string, string>}
 */
export function placeColorNames() {
	return {
		red: t('chorestrike', 'Red'),
		orange: t('chorestrike', 'Orange'),
		yellow: t('chorestrike', 'Yellow'),
		lime: t('chorestrike', 'Lime'),
		green: t('chorestrike', 'Green'),
		teal: t('chorestrike', 'Teal'),
		sky: t('chorestrike', 'Sky blue'),
		blue: t('chorestrike', 'Blue'),
		indigo: t('chorestrike', 'Indigo'),
		purple: t('chorestrike', 'Purple'),
		pink: t('chorestrike', 'Pink'),
		grey: t('chorestrike', 'Grey'),
	}
}

/**
 * A colour of the catalog, or null for anything else (automatic).
 * @param {unknown} value Stored value.
 * @return {?string}
 */
export function chosenColor(value) {
	return PLACE_COLORS.includes(value) ? value : null
}

/**
 * The colour a floor gets by its position in the house.
 * @param {number} position Zero-based position in the order of the floors.
 * @return {string}
 */
export function automaticColor(position) {
	return AUTOMATIC_COLORS[Math.max(0, position) % AUTOMATIC_COLORS.length]
}

/**
 * The icon a floor shows: its own, else the default.
 * @param {?object} floor Floor payload.
 * @return {string}
 */
export function floorIcon(floor) {
	return PLACE_ICONS.includes(floor?.icon) ? floor.icon : FLOOR_ICON
}

/**
 * The icon a room shows: its stored one, else the icon of its type. A
 * stored value from before the catalog that it does not hold shows the
 * same default.
 * @param {?object} room Room payload.
 * @return {string}
 */
export function roomIcon(room) {
	return PLACE_ICONS.includes(room?.icon) ? room.icon : iconForRoomType(room?.roomType)
}

/**
 * Floors in the order the house shows them: by their position, then by
 * id, so two floors on one position keep one order everywhere (the server
 * reads them the same way).
 * @param {object[]} floors Floor payloads.
 * @return {object[]}
 */
export function orderFloors(floors) {
	return [...floors].sort((a, b) => (a.sortOrder - b.sortOrder) || (a.id - b.id))
}

const tiles = new Map()

/**
 * One frozen object per look: a reread of the structure gives an unchanged
 * place the same tile, so the rows that show it do not render again.
 * @param {string} icon Icon key.
 * @param {string} color Colour key.
 * @param {string} automatic Colour without a choice.
 * @return {{icon: string, color: string, automatic: string}}
 */
function tileOf(icon, color, automatic) {
	const key = `${icon}|${color}|${automatic}`
	if (!tiles.has(key)) {
		tiles.set(key, Object.freeze({ icon, color, automatic }))
	}
	return tiles.get(key)
}

/**
 * What every floor and room shows: `{ icon, color, automatic }`, where
 * `automatic` is the colour it would have without a choice of its own.
 * @param {object[]} floors Floor payloads.
 * @param {object[]} rooms Room payloads.
 * @return {{floors: Map<number, object>, rooms: Map<number, object>}}
 */
export function resolveTiles(floors, rooms) {
	const floorTiles = new Map(orderFloors(floors).map((floor, position) => {
		const automatic = automaticColor(position)
		return [floor.id, tileOf(floorIcon(floor), chosenColor(floor.color) ?? automatic, automatic)]
	}))
	const roomTiles = new Map(rooms.map((room) => {
		const automatic = floorTiles.get(room.floorId)?.color ?? AUTOMATIC_COLORS[0]
		return [room.id, tileOf(roomIcon(room), chosenColor(room.color) ?? automatic, automatic)]
	}))
	return { floors: floorTiles, rooms: roomTiles }
}
