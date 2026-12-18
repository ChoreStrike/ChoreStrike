<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<Modal persistent
		:aria-label="title"
		@close="$emit('close')">
		<div class="modal-content">
			<h3>{{ title }}</h3>
			<div class="name-row">
				<PlaceTile :icon="icon"
					:color="color ?? automaticColor"
					size="large"
					data-testid="place-edit-preview" />
				<div class="form-group">
					<label :for="inputId">{{ isRoom ? t('chorestrike', 'Room Name') : t('chorestrike', 'Floor Name') }}</label>
					<input
						:id="inputId"
						v-model="name"
						type="text"
						class="text-input"
						:data-testid="`${kind}-rename-input`"
						@keyup.enter="save">
				</div>
			</div>
			<AppearancePicker v-model:icon="icon"
				v-model:color="color"
				:automaticColor="automaticColor"
				:automaticLabel="automaticLabel" />
			<div class="modal-actions cs-dialog-actions">
				<button class="secondary-button" @click="$emit('close')">
					{{ t('chorestrike', 'Cancel') }}
				</button>
				<button
					class="primary-button"
					:data-testid="`${kind}-rename-save`"
					:disabled="!canSave"
					@click="save">
					{{ t('chorestrike', 'Save') }}
				</button>
			</div>
		</div>
	</Modal>
</template>

<script setup>
import { computed, ref, useId } from 'vue'
import AppearancePicker from './AppearancePicker.vue'
import Modal from './Modal.vue'
import PlaceTile from './PlaceTile.vue'
import { useRoomsStore } from '../../store/rooms.js'
import { chosenColor } from '../../utils/appearance.js'
import { t } from '../../utils/l10n.js'
import { logger } from '../../utils/logger.js'
import { showError, showSuccess } from '../../utils/toast.js'

/**
 * Name, icon and colour of a floor or room (owner only; the Floors & Rooms
 * list in Settings, CS-PLAN-042, FEAT-UX-049 and FEAT-UX-055). Only what
 * changed is sent: a field left out stays as it is, and the empty colour
 * is *automatic*.
 */
const props = defineProps({
	kind: { type: String, required: true, validator: (value) => ['floor', 'room'].includes(value) },
	place: { type: Object, required: true },
})
const emit = defineEmits(['close'])

const roomsStore = useRoomsStore()
const inputId = `place-edit-name-${useId()}`
const isRoom = props.kind === 'room'
const shown = (isRoom ? roomsStore.roomTile(props.place.id) : roomsStore.floorTile(props.place.id)) ?? {}

const name = ref(props.place.name)
const icon = ref(shown.icon ?? 'Home')
const color = ref(chosenColor(props.place.color))
const saving = ref(false)

const title = isRoom ? t('chorestrike', 'Edit Room') : t('chorestrike', 'Edit Floor')
const automaticColor = shown.automatic ?? null
const floorName = isRoom ? roomsStore.getFloorById(props.place.floorId)?.name : null
const automaticLabel = floorName ? t('chorestrike', 'Automatic: like {floor}', { floor: floorName }) : t('chorestrike', 'Automatic')

const trimmedName = computed(() => name.value.trim())
/** Name always; icon and colour only when they changed. */
const changes = computed(() => ({
	name: trimmedName.value,
	...(icon.value !== shown.icon ? { icon: icon.value } : {}),
	...(color.value !== chosenColor(props.place.color) ? { color: color.value ?? '' } : {}),
}))
const changed = computed(() => trimmedName.value !== props.place.name || Object.keys(changes.value).length > 1)
const canSave = computed(() => trimmedName.value !== '' && changed.value && !saving.value)

/**
 * The message after a save; a taken room name comes back numbered (FEAT-UX-044).
 * @param {?object} saved The saved place.
 * @return {string}
 */
function savedMessage(saved) {
	if (!isRoom) {
		return t('chorestrike', 'Floor saved')
	}
	return saved && saved.name !== trimmedName.value
		? t('chorestrike', 'Name already taken — room renamed to "{name}"', { name: saved.name })
		: t('chorestrike', 'Room saved')
}

/**
 * Save the changes and close; a refused save keeps the draft.
 */
async function save() {
	if (!canSave.value) {
		return
	}
	saving.value = true
	try {
		const saved = isRoom
			? await roomsStore.updateRoom(props.place.id, changes.value)
			: await roomsStore.updateFloor(props.place.id, changes.value)
		showSuccess(savedMessage(saved))
		emit('close')
	} catch (error) {
		showError(isRoom ? t('chorestrike', 'Failed to update room') : t('chorestrike', 'Failed to update floor'))
		logger.error('Failed to save a floor or room', error, { component: 'PlaceEditDialog', action: 'save', kind: props.kind, id: props.place.id })
	} finally {
		saving.value = false
	}
}
</script>

<style scoped>
.modal-content {
	padding: 1rem;
}

.modal-content h3 {
	margin: 0 0 1rem 0;
	font-size: 1.2rem;
}

.name-row {
	display: flex;
	align-items: flex-end;
	gap: 0.75rem;
	margin-bottom: 1rem;
}

.form-group {
	flex: 1;
	min-width: 0;
	display: flex;
	flex-direction: column;
	gap: 0.5rem;
}

.form-group label {
	font-size: 0.9rem;
	font-weight: 500;
	color: var(--color-main-text);
}

.text-input {
	padding: 0.6rem;
	border: 1px solid var(--color-border);
	border-radius: 6px;
	background: var(--color-main-background);
	color: var(--color-main-text);
	font-size: 0.95rem;
}

.text-input:focus {
	outline: none;
	border-color: var(--color-primary-element);
}

.modal-actions {
	display: flex;
	justify-content: flex-end;
	gap: 0.75rem;
	margin-top: 1rem;
}

.primary-button,
.secondary-button {
	padding: 0.6rem 1rem;
	border-radius: 6px;
	cursor: pointer;
	font-size: 0.9rem;
}

.primary-button {
	background: var(--color-primary);
	color: var(--color-primary-text);
	border: none;
}

.primary-button:disabled {
	opacity: 0.5;
	cursor: not-allowed;
}

.secondary-button {
	background: var(--color-background-dark);
	color: var(--color-main-text);
	border: 1px solid var(--color-border);
}
</style>
