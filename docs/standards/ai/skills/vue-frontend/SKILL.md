---
name: vue-frontend
description: Writing and reviewing ChoreStrike Vue 3 + Pinia frontend code
---

# Skill: Vue Frontend

**Load when:** Writing or reviewing code in `src/` (views, components, stores, services).

**Canonical references:**
- [`coding-conventions.md`](../../../guidelines/coding-conventions.md)
- [`design.md`](../../../guidelines/design.md)
- [`i18n.md`](../../../guidelines/i18n.md)

---

## Stack

- **Vue 3** with `<script setup>` (Composition API), **Pinia** stores, **Vue Router**, **@nextcloud/vue** components, **Webpack 5**.

## Must-Haves for Any Change

- User-visible text → `t()` from `src/utils/l10n.js` (plain text, Vue escapes it); toasts → `src/utils/toast.js`. The direct imports from `@nextcloud/l10n` and `@nextcloud/dialogs` fail the lint. No hardcoded EN/DE copy.
- Network access → Pinia stores (`src/store/*.js`) through the shared `src/services/api.js` client (owns `@nextcloud/axios` and response normalization). No axios calls in components.
- Logging → `src/utils/logger.js`. **No `console.*`** in production code.
- **No `v-html`** with user-provided content, and none with translated text.
- Prefer `@nextcloud/vue` components over hand-rolled UI to stay consistent and accessible.
- Feedback, dialogs, empty/error states, touch targets, and vocabulary follow [`design.md`](../../../guidelines/design.md) §5–§8 (`ConfirmDialog`, `Modal`, `EmptyState`/`ErrorState`, ≥44 px targets).
- New E2E-touched elements need a role/label or `data-testid` ([`e2e-testid-conventions.md`](../../../guidelines/e2e-testid-conventions.md)).

## Patterns

- Small, composable components. Colocate scoped styles. Reuse CSS variables / theme tokens from [`design.md`](../../../guidelines/design.md).
- Keep Pinia stores focused (one concern each). Components consume stores, services, composables.
- Handle loading + error + empty states explicitly; never leave a view silently broken.

## Cross-Layer Contracts

When task/room payload shapes change, keep these in sync in the same change:
- backend payload → Pinia store (`src/store/*`) → component (`src/components/*`) → Playwright selectors.

## Verification

```bash
npm test            # Jest unit (components, stores, l10n consistency)
npm run lint        # ESLint (js + vue)
npm run stylelint   # when styles changed
npm run build       # when build config or entry points changed
```
