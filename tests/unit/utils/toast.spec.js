/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { beforeEach, describe, expect, it } from '@jest/globals'
import { showError as showErrorToast, showSuccess as showSuccessToast } from '@nextcloud/dialogs'
import { showError, showSuccess } from '@/utils/toast.js'

/**
 * What `@nextcloud/dialogs` does with the text of a toast: it decodes it
 * once on an element of the live document.
 *
 * @param {string} text The text handed to the toast.
 * @return {{ shown: string, parsed: number }} The text shown and the elements the decode created.
 */
function decodeLikeTheToast(text) {
	const element = document.createElement('div')
	element.innerHTML = text
	return { shown: element.textContent, parsed: element.children.length }
}

describe('utils/toast (BUG-I18N-002)', () => {
	beforeEach(() => {
		showErrorToast.mockClear()
		showSuccessToast.mockClear()
	})

	it.each([
		['Bad & WC joined the house'],
		["Mom's room was renamed"],
		['a < b > c'],
		['<img src=x onerror=alert(1)> was removed from the house'],
		['Tom &amp; Jerry'],
	])('shows %s as the text it is, and parses no markup', (text) => {
		showSuccess(text)
		showError(text)

		for (const toast of [showSuccessToast, showErrorToast]) {
			expect(toast).toHaveBeenCalledTimes(1)
			expect(decodeLikeTheToast(toast.mock.calls[0][0])).toEqual({ shown: text, parsed: 0 })
		}
	})

	it('leaves plain text unchanged', () => {
		showSuccess('Role updated for Kid')

		expect(showSuccessToast).toHaveBeenCalledWith('Role updated for Kid')
	})
})
