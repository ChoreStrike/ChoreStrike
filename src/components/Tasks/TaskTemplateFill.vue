<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<div class="template-fill" data-testid="task-template-fill">
		<button ref="toggleButton"
			type="button"
			class="template-toggle"
			:aria-expanded="open ? 'true' : 'false'"
			:aria-controls="panelId"
			data-testid="task-template-open"
			@click="toggle">
			<Icon name="ClipboardList" :size="18" />
			<span>{{ t('chorestrike', 'From template') }}</span>
		</button>
		<div v-if="open" :id="panelId" class="template-panel">
			<p v-if="failed" class="hint" role="alert">
				{{ t('chorestrike', 'Could not load the templates') }}
			</p>
			<template v-else>
				<SegmentedSwitch v-if="levelOptions.length > 1"
					:modelValue="level"
					:options="levelOptions"
					:label="t('chorestrike', 'Cleaning level')"
					testidPrefix="task-template-level"
					@update:modelValue="chooseLevel" />
				<label class="field">
					<span>{{ t('chorestrike', 'Room type or topic') }}</span>
					<select v-model="group" data-testid="task-template-room-type">
						<optgroup :label="t('chorestrike', 'Room types')">
							<option v-for="type in setupStore.roomTypes" :key="type.id" :value="type.id">
								{{ type.defaultName }}
							</option>
						</optgroup>
						<optgroup v-if="setupStore.topics.length > 0" :label="t('chorestrike', 'Topics')">
							<option v-for="topic in setupStore.topics" :key="topic.id" :value="TOPIC_PREFIX + topic.id">
								{{ topic.name }}
							</option>
						</optgroup>
					</select>
				</label>
				<ul class="template-list">
					<li v-for="template in templates" :key="template.id">
						<button type="button"
							class="template-row"
							:data-testid="`task-template-${template.id}`"
							@click="pick(template)">
							<span class="template-name">{{ template.name }}</span>
							<span class="template-preview">{{ preview(template) }}</span>
						</button>
					</li>
				</ul>
				<p v-if="templates.length === 0" class="hint">
					{{ t('chorestrike', 'No templates for this choice') }}
				</p>
			</template>
		</div>
	</div>
</template>

<script setup>
import { computed, nextTick, ref, useId, watch } from 'vue'
import Icon from '../Common/Icon.vue'
import SegmentedSwitch from '../Common/SegmentedSwitch.vue'
import { useSetupStore } from '../../store/setup.js'
import { t } from '../../utils/l10n.js'
import { logger } from '../../utils/logger.js'
import { frequencyLabel } from '../../utils/taskDisplay.js'
import { templateFill } from '../../utils/taskFormModel.js'

/**
 * The *From template* panel of the one form (FEAT-UX-043, form part): a catalog
 * template only fills the form; whatever is saved is a task of its own.
 * The room type of the chosen room comes first; the topics (pets, laundry, …)
 * belong to no room type and are offered below the room types. The level
 * decides which templates are offered and how often each one comes: Putzmuffel
 * is a part of Putzteufel with the same or a longer rhythm (catalog part).
 */
const props = defineProps({
	/** The room type of the room the form has chosen, when one is chosen. */
	preferredRoomType: { type: String, default: null },
})
const emit = defineEmits(['fill'])

/** The setup wizard's default; the level of a household's setup is not stored. */
const DEFAULT_LEVEL = 'putzteufel'
/** Where this browser keeps the level a member chose last. */
const LEVEL_KEY = 'chorestrike:template-level'
/** A topic in the one select: its value is told from a room type by this prefix. */
const TOPIC_PREFIX = 'topic:'

const setupStore = useSetupStore()
const panelId = `task-template-panel-${useId()}`
const toggleButton = ref(null)
const open = ref(false)
const failed = ref(false)
const group = ref(props.preferredRoomType ?? 'generic')
const chosenLevel = ref(rememberedLevel())

watch(() => props.preferredRoomType, (type) => {
	if (type) {
		group.value = type
	}
})

const levelOptions = computed(() => setupStore.levels.map((entry) => ({ value: entry.id, label: entry.label })))
const level = computed(() => (levelOptions.value.some((option) => option.value === chosenLevel.value) ? chosenLevel.value : DEFAULT_LEVEL))

// The household's templates fit every room (as the per-room picker had them); a topic stands alone.
const templates = computed(() => setupStore.templates.filter((template) => {
	if (!(template.levels || {})[level.value]) {
		return false
	}
	if (group.value.startsWith(TOPIC_PREFIX)) {
		return template.topic === group.value.slice(TOPIC_PREFIX.length)
	}
	const types = template.roomTypes || []
	return types.includes(group.value) || types.includes('household')
}))

/**
 * The level this browser chose last, when it can say.
 * @return {?string}
 */
function rememberedLevel() {
	try {
		return window.localStorage.getItem(LEVEL_KEY)
	} catch {
		logger.warn('Could not read the remembered template level', { component: 'TaskTemplateFill', action: 'rememberedLevel' })
		return null
	}
}

/**
 * Takes a level and keeps it for the next task on this browser.
 * @param {string} value A level of the catalog.
 */
function chooseLevel(value) {
	chosenLevel.value = value
	try {
		window.localStorage.setItem(LEVEL_KEY, value)
	} catch {
		logger.warn('Could not remember the template level', { component: 'TaskTemplateFill', action: 'chooseLevel' })
	}
}

async function toggle() {
	open.value = !open.value
	if (open.value && !setupStore.hasCatalog) {
		// Opening again is the retry of a failed read.
		failed.value = false
		try {
			await setupStore.fetchCatalog()
		} catch (error) {
			failed.value = true
			logger.error('Template catalog load failed', error, { component: 'TaskTemplateFill', action: 'toggle' })
		}
	}
}

/**
 * The short line under a template: its rhythm and energy.
 * @param {object} template A catalog template.
 * @return {string}
 */
function preview(template) {
	const rule = template.levels[level.value]
	return t('chorestrike', '{rhythm} · {energy} energy', { rhythm: frequencyLabel(rule), energy: template.energyCost })
}

async function pick(template) {
	emit('fill', templateFill(template, level.value))
	open.value = false
	// The pressed row is gone: focus stays in the form, on the button that opened it.
	await nextTick()
	toggleButton.value?.focus()
}
</script>

<style scoped>
.template-toggle {
	display: inline-flex;
	align-items: center;
	gap: 0.4rem;
	min-height: 44px;
	padding: 0 0.75rem;
	border: 1px solid var(--color-border-dark);
	border-radius: 22px;
	background: var(--color-main-background);
	color: var(--color-main-text);
	cursor: pointer;
}

.template-panel {
	margin-top: 0.5rem;
	padding: 0.5rem;
	border: 1px solid var(--color-border);
	border-radius: 12px;
}

.field {
	display: flex;
	flex-direction: column;
	gap: 0.25rem;
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
}

.field select {
	min-height: 44px;
	color: var(--color-main-text);
}

.template-list {
	margin: 0.5rem 0 0;
	padding: 0;
	max-height: 16rem;
	overflow-y: auto;
	list-style: none;
}

.template-row {
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	width: 100%;
	min-height: 44px;
	padding: 0.4rem 0.5rem;
	border: none;
	border-bottom: 1px solid var(--color-border);
	background: transparent;
	color: var(--color-main-text);
	text-align: start;
	cursor: pointer;
}

.template-name {
	font-weight: 600;
}

.template-preview,
.hint {
	font-size: 0.85rem;
	color: var(--color-text-maxcontrast);
}
</style>
