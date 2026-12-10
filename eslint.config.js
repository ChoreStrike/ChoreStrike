/**
 * ESLint flat configuration (CS-PLAN-088 / TECH-LINT-008).
 *
 * Builds on the shared Nextcloud preset; everything below is a deliberate,
 * reviewed project policy carried over from the former `.eslintrc.js`.
 */
const { recommended } = require('@nextcloud/eslint-config')

// The preset sorts side-effect imports behind all others. `src/main.js` must
// run `public-path.js` first (it sets the webpack public path before any other
// module is evaluated), so that one import leads there; the stylesheets stay
// behind the application imports and every other sorting option stays the
// preset's own.
const [severity, sortImportsOptions] = recommended
	.map((config) => config.rules?.['perfectionist/sort-imports'])
	.find(Boolean)

module.exports = [
	...recommended,
	{
		files: ['src/main.js'],
		rules: {
			'perfectionist/sort-imports': [severity, {
				...sortImportsOptions,
				groups: ['runtimePublicPath', ...sortImportsOptions.groups],
				customGroups: [
					...sortImportsOptions.customGroups,
					{ groupName: 'runtimePublicPath', elementNamePattern: ['^\\./public-path\\.js$'] },
				],
			}],
		},
	},
	{
		rules: {
			// Policy kept from the legacy configuration: no mandatory JSDoc
			// blocks or tag-line spacing, and no forced attribute line break.
			'jsdoc/require-jsdoc': 'off',
			'jsdoc/tag-lines': 'off',
			'vue/first-attribute-linebreak': 'off',
		},
	},
	{
		// Reviewed exception (CS-PLAN-088 D-088-10, follow-up TECH-LINT-009):
		// these components default a Boolean prop to `true`, which the preset
		// wants inverted. Inverting changes each component's public API and
		// every caller, which does not belong in a toolchain change. New
		// components stay under the rule.
		files: [
			'src/components/Common/ErrorState.vue',
			'src/components/Common/Modal.vue',
			'src/components/Setup/SetupWizard.vue',
		],
		rules: { 'vue/no-boolean-default': 'off' },
	},
	{
		// Injected by webpack, not declared anywhere.
		files: ['src/public-path.js'],
		languageOptions: { globals: { __webpack_public_path__: 'writable' } },
	},
	{
		// The sanctioned console wrapper (project rules: no raw `console.*`
		// elsewhere); `process.env.NODE_ENV` is replaced by webpack.
		files: ['src/utils/logger.js'],
		languageOptions: { globals: { process: 'readonly' } },
		rules: { 'no-console': 'off' },
	},
	{
		// The only Jest spec inside `src/`; the others live in `tests/`.
		files: ['src/**/*.spec.js'],
		languageOptions: {
			globals: {
				describe: 'readonly',
				expect: 'readonly',
				it: 'readonly',
				jest: 'readonly',
			},
		},
	},
	{
		// BUG-I18N-002: one `t()` and one pair of toasts. `utils/l10n.js`
		// returns plain text, which Vue renders as text; `utils/toast.js`
		// escapes it once for the toast, which decodes its input. Importing
		// the originals elsewhere would bring back `&amp;` in names, or hand
		// unescaped text to the toast's decode. The server's globals do the
		// same as the packages, so they are closed as well. What a rule on
		// names cannot see — a computed member, a re-export — is left to
		// review.
		files: ['src/**/*.js', 'src/**/*.vue'],
		ignores: ['src/utils/l10n.js', 'src/utils/toast.js'],
		rules: {
			'no-restricted-imports': ['error', {
				paths: [
					{
						name: '@nextcloud/l10n',
						importNames: ['t', 'translate', 'n', 'translatePlural'],
						message: 'Import t from src/utils/l10n.js (plain text for Vue text bindings).',
					},
					{
						name: '@nextcloud/dialogs',
						message: 'Import the toasts from src/utils/toast.js (they escape plain text once); anything else of the package gets a wrapper there first.',
					},
				],
				patterns: [{
					group: ['@nextcloud/l10n/*', '@nextcloud/dialogs/*'],
					message: 'Deep imports pass by src/utils/l10n.js and src/utils/toast.js.',
				}],
			}],
			'no-restricted-globals': ['error',
				{ name: 't', message: 'Import t from src/utils/l10n.js (the global escapes its result).' },
				{ name: 'n', message: 'Add a plural helper to src/utils/l10n.js (the global escapes its result).' },
				{ name: 'OC', message: 'Use the @nextcloud packages, src/utils/l10n.js and src/utils/toast.js.' },
				{ name: 'OCP', message: 'Use the @nextcloud packages, src/utils/l10n.js and src/utils/toast.js.' },
			],
			'no-restricted-properties': ['error',
				{ object: 'window', property: 't', message: 'Import t from src/utils/l10n.js (the global escapes its result).' },
				{ object: 'window', property: 'n', message: 'Add a plural helper to src/utils/l10n.js (the global escapes its result).' },
				{ object: 'window', property: 'OCP', message: 'Import the toasts from src/utils/toast.js.' },
			],
			'no-restricted-syntax': ['error',
				{
					selector: 'ImportExpression[source.value=/^@nextcloud\\u002F(l10n|dialogs)/]',
					message: 'Translations and toasts come from src/utils/l10n.js and src/utils/toast.js.',
				},
				{
					selector: 'CallExpression[callee.name="require"][arguments.0.value=/^@nextcloud\\u002F(l10n|dialogs)/]',
					message: 'Translations and toasts come from src/utils/l10n.js and src/utils/toast.js.',
				},
			],
		},
	},
	{
		// Playwright suites: console output and loose typing are acceptable,
		// they never ship with the app.
		files: ['tests/e2e/**/*.ts', 'tests/docs-screenshots/**/*.ts'],
		rules: {
			'@typescript-eslint/no-explicit-any': 'off',
			'@typescript-eslint/no-unused-vars': ['warn', { argsIgnorePattern: '^_' }],
			'no-console': 'off',
		},
	},
]
