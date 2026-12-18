<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<div class="appearance-picker" data-testid="appearance-picker">
		<fieldset class="picker-group">
			<legend>{{ t('chorestrike', 'Icon') }}</legend>
			<div class="option-grid">
				<label v-for="key in PLACE_ICONS"
					:key="key"
					class="option"
					:title="iconNames[key]">
					<input type="radio"
						class="cs-visually-hidden"
						:name="`${uid}-icon`"
						:value="key"
						:checked="key === icon"
						:aria-label="iconNames[key]"
						:data-testid="`appearance-icon-${key}`"
						@change="$emit('update:icon', key)">
					<span class="option-face icon-face"><Icon :name="key" :size="20" /></span>
				</label>
			</div>
		</fieldset>
		<fieldset class="picker-group">
			<legend>{{ t('chorestrike', 'Colour') }}</legend>
			<label class="option automatic">
				<input type="radio"
					class="cs-visually-hidden"
					:name="`${uid}-color`"
					value=""
					:checked="color === null"
					data-testid="appearance-color-automatic"
					@change="$emit('update:color', null)">
				<span class="option-face automatic-face">
					<PlaceTile :icon="icon" :color="automaticColor" size="small" />
					{{ automaticLabel || t('chorestrike', 'Automatic') }}
				</span>
			</label>
			<div class="option-grid">
				<label v-for="key in PLACE_COLORS"
					:key="key"
					class="option"
					:title="colorNames[key]">
					<input type="radio"
						class="cs-visually-hidden"
						:name="`${uid}-color`"
						:value="key"
						:checked="key === color"
						:aria-label="colorNames[key]"
						:data-testid="`appearance-color-${key}`"
						@change="$emit('update:color', key)">
					<span class="option-face"><PlaceTile :icon="icon" :color="key" size="large" /></span>
				</label>
			</div>
		</fieldset>
	</div>
</template>

<script setup>
import { useId } from 'vue'
import Icon from './Icon.vue'
import PlaceTile from './PlaceTile.vue'
import { PLACE_COLORS, PLACE_ICONS, placeColorNames, placeIconNames } from '../../utils/appearance.js'
import { t } from '../../utils/l10n.js'

/**
 * The choice of an icon and a colour for a floor or room (CS-PLAN-092
 * WP-S, FEAT-UX-055). Two groups of radio buttons, so the arrow keys move
 * within a group and every choice has a name; each colour shows the tile
 * the place would get. *Automatic* is the colour without a choice.
 */
defineProps({
	/** The chosen icon key. */
	icon: { type: String, required: true },
	/** The chosen colour key, or null for automatic. */
	color: { type: String, default: null },
	/** The colour *automatic* gives. */
	automaticColor: { type: String, default: null },
	/** What *automatic* means here, e.g. "Automatic: like Ground floor". */
	automaticLabel: { type: String, default: '' },
})
defineEmits(['update:icon', 'update:color'])

const uid = useId()
const iconNames = placeIconNames()
const colorNames = placeColorNames()
</script>

<style scoped>
.picker-group {
	min-width: 0;
	margin: 0 0 1rem;
	padding: 0;
	border: 0;
}

.picker-group legend {
	margin-bottom: 0.5rem;
	padding: 0;
	font-size: 0.9rem;
	font-weight: 500;
	color: var(--color-main-text);
}

.option-grid {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(2.75rem, 1fr));
	gap: 0.25rem;
}

/* The hidden radio button is anchored in its label. */
.option {
	position: relative;
	display: flex;
	cursor: pointer;
}

.option-face {
	flex: 1;
	display: flex;
	align-items: center;
	justify-content: center;
	min-height: 2.75rem;
	border: 2px solid transparent;
	border-radius: var(--border-radius-large, 0.75rem);
	color: var(--color-main-text);
}

.option:hover .option-face {
	background: var(--color-background-hover);
}

.option input:checked + .option-face {
	border-color: var(--color-primary-element);
	background: var(--color-primary-element-light);
}

.option input:focus-visible + .option-face {
	outline: 2px solid var(--color-main-text);
	outline-offset: 2px;
}

.automatic {
	display: inline-flex;
	margin-bottom: 0.5rem;
}

.automatic-face {
	justify-content: flex-start;
	gap: 0.5rem;
	padding: 0 0.875rem 0 0.625rem;
	border-color: var(--color-border-maxcontrast);
	border-radius: var(--border-radius-pill, 1.5rem);
	color: var(--color-main-text);
}
</style>
