/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

/**
 * CS-PLAN-092 WP-S (FEAT-UX-055, D-092-56): every colour of the appearance
 * catalog has a tile and an icon value for the light and for the dark
 * theme, and they pass contrast there. The ratios use WCAG 2 relative
 * luminance: the icon on its tile at 4.5:1 (it is a graphic, 3:1 would do),
 * and the app's text on a tile at 4.5:1, should a name ever sit on one.
 * The dark values are set for an explicit dark theme and for the default
 * theme on a dark system, as every other token.
 */
import { readFileSync } from 'fs'
import { resolve } from 'path'
import { PLACE_COLORS } from '../../../src/utils/appearance.js'

const css = readFileSync(resolve(__dirname, '..', '..', '..', 'src/styles/tokens.css'), 'utf8').replace(/\/\*[\s\S]*?\*\//g, '')

const MAIN_TEXT = { light: '#222222', dark: '#EBEBEB' }

function luminance(hex) {
	const [r, g, b] = [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16) / 255)
		.map((v) => (v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4))
	return 0.2126 * r + 0.7152 * g + 0.0722 * b
}

function ratio(a, b) {
	const [x, y] = [luminance(a) + 0.05, luminance(b) + 0.05]
	return Math.max(x, y) / Math.min(x, y)
}

/** `--cs-place-*` declarations of the block that opens at `start`. */
function tokens(start) {
	const from = css.indexOf(start)
	expect(from).toBeGreaterThanOrEqual(0)
	const block = css.slice(from, css.indexOf('}', from))
	return Object.fromEntries([...block.matchAll(/(--cs-place-[a-z]+-(?:bg|fg)):\s*([^;]+);/g)].map((match) => [match[1], match[2].trim()]))
}

const BLOCKS = {
	light: tokens(':root {'),
	dark: tokens('body[data-theme-dark],'),
	'dark system': tokens('body[data-theme-default] {'),
}
const EXPECTED = PLACE_COLORS.flatMap((key) => [`--cs-place-${key}-bg`, `--cs-place-${key}-fg`]).sort()

describe('colours of floors and rooms', () => {
	it.each(Object.keys(BLOCKS))('has a tile and an icon value per colour of the catalog, and none else (%s)', (theme) => {
		expect(Object.keys(BLOCKS[theme]).sort()).toEqual(EXPECTED)
		for (const value of Object.values(BLOCKS[theme])) {
			expect(value).toMatch(/^#[0-9A-F]{6}$/)
		}
	})

	it('sets the same dark values for the dark theme and for a dark system', () => {
		expect(BLOCKS['dark system']).toEqual(BLOCKS.dark)
		expect(css).toMatch(/@media \(prefers-color-scheme: dark\)\s*\{\s*body\[data-theme-default\] \{/)
	})

	it.each(['light', 'dark'])('keeps the icon and the app text readable on every tile (%s)', (theme) => {
		for (const key of PLACE_COLORS) {
			const tile = BLOCKS[theme][`--cs-place-${key}-bg`]
			const icon = BLOCKS[theme][`--cs-place-${key}-fg`]

			expect(ratio(icon, tile)).toBeGreaterThanOrEqual(4.5)
			expect(ratio(MAIN_TEXT[theme], tile)).toBeGreaterThanOrEqual(4.5)
		}
	})

	it('gives every colour values of its own in each theme', () => {
		for (const theme of ['light', 'dark']) {
			const pairs = PLACE_COLORS.map((key) => `${BLOCKS[theme][`--cs-place-${key}-bg`]}/${BLOCKS[theme][`--cs-place-${key}-fg`]}`)

			expect(new Set(pairs).size).toBe(PLACE_COLORS.length)
		}
		expect(BLOCKS.dark).not.toEqual(BLOCKS.light)
	})
})
