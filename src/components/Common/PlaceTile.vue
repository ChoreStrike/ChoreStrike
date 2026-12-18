<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<span class="place-tile"
		:class="`place-tile--${size}`"
		:style="colors"
		:data-color="shown.color"
		:data-icon="shown.icon"
		aria-hidden="true">
		<Icon :name="shown.icon" :size="GLYPH[size]" />
	</span>
</template>

<script setup>
import { computed } from 'vue'
import Icon from './Icon.vue'
import { PLACE_COLORS } from '../../utils/appearance.js'

/**
 * The icon of a floor or room on its colour (CS-PLAN-092 WP-S,
 * FEAT-UX-055): decoration next to the name, which always stays, so the
 * tile is hidden from assistive technology. The colour is a key of the
 * catalog; its two values per theme are the `--cs-place-*` tokens.
 */
const props = defineProps({
	/** `{ icon, color }` as the rooms store gives it; `icon` and `color` go before it. */
	tile: { type: Object, default: null },
	icon: { type: String, default: null },
	/** A colour key of the catalog; anything else shows a neutral tile. */
	color: { type: String, default: null },
	size: { type: String, default: 'medium', validator: (value) => ['small', 'medium', 'large'].includes(value) },
})

const GLYPH = { small: 14, medium: 16, large: 20 }

const shown = computed(() => ({
	icon: props.icon ?? props.tile?.icon ?? 'Home',
	color: props.color ?? props.tile?.color ?? null,
}))
const colors = computed(() => (PLACE_COLORS.includes(shown.value.color)
	? { '--place-tile-bg': `var(--cs-place-${shown.value.color}-bg)`, '--place-tile-fg': `var(--cs-place-${shown.value.color}-fg)` }
	: null))
</script>

<style scoped>
.place-tile {
	flex: none;
	display: inline-flex;
	align-items: center;
	justify-content: center;
	background: var(--place-tile-bg, var(--color-background-dark));
	color: var(--place-tile-fg, var(--color-main-text));
}

.place-tile--small {
	width: 1.375rem;
	height: 1.375rem;
	border-radius: 0.375rem;
}

.place-tile--medium {
	width: 1.75rem;
	height: 1.75rem;
	border-radius: 0.5rem;
}

.place-tile--large {
	width: 2.25rem;
	height: 2.25rem;
	border-radius: 0.625rem;
}
</style>
