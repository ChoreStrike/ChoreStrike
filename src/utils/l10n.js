/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { translate } from '@nextcloud/l10n'

/**
 * The app's one `t()` (BUG-I18N-002): a translated string as plain text.
 *
 * `translate()` escapes its placeholder values as HTML and sanitizes the
 * result as markup by default. Vue renders every string as text and
 * escapes it there, so with those defaults "Bad & WC" read "Bad &amp; WC"
 * in a text binding, an accessible name or a title. This one neither
 * escapes nor sanitizes: the result is the text as it is.
 *
 * It follows that the result is never markup. Do not bind it with
 * `v-html`, and do not hand it to a sink that parses markup; a toast
 * takes it through `utils/toast.js`, which escapes the whole text once.
 * ESLint keeps `translate` of `@nextcloud/l10n` out of every other module.
 *
 * @param {string} app The app id.
 * @param {string} text The English source string.
 * @param {object} [placeholders] Values for the `{name}` placeholders.
 * @return {string} The translated plain text.
 */
export function t(app, text, placeholders) {
	return translate(app, text, placeholders, undefined, { escape: false, sanitize: false })
}
