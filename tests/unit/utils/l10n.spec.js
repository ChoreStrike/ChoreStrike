/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { describe, expect, it, jest } from '@jest/globals'
import { mount } from '@vue/test-utils'
import fs from 'node:fs'
import path from 'node:path'
import { t } from '@/utils/l10n.js'

// The real `translate()`: its escaping and sanitizing are what the wrapper
// turns off, so the suite's interpolating stand-in would prove nothing.
jest.mock('@nextcloud/l10n', () => jest.requireActual('../../../node_modules/@nextcloud/l10n/dist/index.cjs'))

const { register, translate } = jest.requireMock('@nextcloud/l10n')

const NAMES = ['Bad & WC', "Mom's room", 'a < b', '<b>Bold</b> & <img src=x onerror=alert(1)>']

describe('utils/l10n t() (BUG-I18N-002)', () => {
	it.each(NAMES)('keeps the name %s as the text it is', (name) => {
		expect(t('chorestrike', 'Move {category} up', { category: name })).toBe(`Move ${name} up`)
	})

	it('shows why: the original escapes a placeholder and sanitizes the result', () => {
		expect(translate('chorestrike', 'Move {category} up', { category: 'Bad & WC' })).toBe('Move Bad &amp; WC up')
		expect(translate('chorestrike', 'Move {category} up', { category: "Mom's room" })).toBe('Move Mom&#39;s room up')
	})

	it('translates, with and without placeholders', () => {
		register('chorestrike', { 'Move {category} up': '{category} nach oben', Save: 'Speichern' })

		expect(t('chorestrike', 'Move {category} up', { category: 'Bad & WC' })).toBe('Bad & WC nach oben')
		expect(t('chorestrike', 'Save')).toBe('Speichern')
		expect(t('chorestrike', 'No translation for {this}', { this: 'a < b' })).toBe('No translation for a < b')
	})

	it('renders as text in a Vue binding: the name reads as typed and no markup is parsed', () => {
		const name = NAMES[3]
		const wrapper = mount({
			data: () => ({ name }),
			methods: { t },
			template: '<button :aria-label="t(\'chorestrike\', \'New task in {room}\', { room: name })">{{ t(\'chorestrike\', \'Open {room}\', { room: name }) }}</button>',
		})

		expect(wrapper.text()).toBe(`Open ${name}`)
		expect(wrapper.attributes('aria-label')).toBe(`New task in ${name}`)
		expect(wrapper.find('img').exists()).toBe(false)
		expect(wrapper.find('b').exists()).toBe(false)
	})

	// The plain text of t() must never meet a directive that parses markup.
	it('no component binds markup with v-html', () => {
		const offenders = []
		const walk = (dir) => {
			for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
				const full = path.join(dir, entry.name)
				if (entry.isDirectory()) {
					walk(full)
				} else if (/\.(vue|js)$/.test(entry.name) && /\bv-html\s*=/.test(fs.readFileSync(full, 'utf8'))) {
					offenders.push(path.relative(process.cwd(), full))
				}
			}
		}
		walk(path.join(process.cwd(), 'src'))

		expect(offenders).toEqual([])
	})
})
