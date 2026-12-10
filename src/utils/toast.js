/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { showError as showErrorToast, showSuccess as showSuccessToast } from '@nextcloud/dialogs'

/**
 * The app's toasts (BUG-I18N-002). `@nextcloud/dialogs` decodes the text
 * of a toast once (innerHTML → innerText) on an element of the live
 * document, so it needs escaped input: escaped, a name or a server's
 * reason shows as the plain text it is, and no markup in it is ever
 * parsed — an `<img onerror>` would run during that decode. Every toast
 * of the app goes through here with plain text, as `utils/l10n.js`
 * returns it; ESLint keeps the toasts of `@nextcloud/dialogs` out of
 * every other module.
 *
 * @param {string} text Plain text.
 * @return {string} The text with its markup characters escaped.
 */
function escapeForToast(text) {
	return String(text)
		.replace(/&/g, '&amp;')
		.replace(/</g, '&lt;')
		.replace(/>/g, '&gt;')
}

/**
 * A failure toast.
 *
 * @param {string} text Plain text, never markup.
 * @return {object} The toast.
 */
export function showError(text) {
	return showErrorToast(escapeForToast(text))
}

/**
 * A success toast.
 *
 * @param {string} text Plain text, never markup.
 * @return {object} The toast.
 */
export function showSuccess(text) {
	return showSuccessToast(escapeForToast(text))
}
