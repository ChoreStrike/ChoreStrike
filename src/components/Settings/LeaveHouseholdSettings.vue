<!--
  @copyright Copyright (c) 2026 ChoreStrike Contributors
  @license MIT
-->

<template>
	<div class="leave-household cs-settings-form" data-testid="leave-household-settings">
		<div class="setting-card leave-card">
			<p class="setting-hint">
				{{ t('chorestrike', 'You can leave this household. An owner can invite you again later.') }}
			</p>
			<p v-if="userStore.isHouseOwner" class="setting-hint">
				{{ t('chorestrike', 'If you are the only owner, make someone else an owner first.') }}
			</p>
			<button type="button"
				class="save-button danger"
				data-testid="leave-household"
				:disabled="leaving"
				@click="confirming = true">
				{{ t('chorestrike', 'Leave household') }}
			</button>
			<p v-if="error"
				class="leave-error"
				role="alert"
				data-testid="leave-household-error">
				{{ error }}
			</p>
		</div>
		<ConfirmDialog v-if="confirming"
			:title="t('chorestrike', 'Leave this household?')"
			:description="t('chorestrike', 'Your tasks lose you as their assignee, your open reward requests are cancelled, and your personal settings and digests end. Your completed work and your Coins stay in the records of the household.')"
			:confirmLabel="t('chorestrike', 'Leave')"
			:loading="leaving"
			@confirm="leave"
			@cancel="confirming = false" />
	</div>
</template>

<script>
import ConfirmDialog from '../Common/ConfirmDialog.vue'
import { resetIdentityStores } from '../../composables/useStoreReset.js'
import { useUserStore } from '../../store/user.js'
import { t } from '../../utils/l10n.js'

/**
 * Leaving the household (FEAT-UX-015, CS-PLAN-092 D-092-81), in the personal
 * settings of an adult or owner. After the leave every house-scoped store is
 * dropped and the identity is read again: the server answers that the
 * account has no membership, and the app shows the state it has for that.
 */
export default {
	name: 'LeaveHouseholdSettings',

	components: { ConfirmDialog },

	setup() {
		return { userStore: useUserStore() }
	},

	data() {
		return { confirming: false, leaving: false, error: null }
	},

	methods: {
		t,

		async leave() {
			this.leaving = true
			this.error = null
			try {
				await this.userStore.leaveHouse()
			} catch (error) {
				this.error = error.message || t('chorestrike', 'Failed to leave the household')
				this.confirming = false
				return
			} finally {
				this.leaving = false
			}
			resetIdentityStores()
			this.userStore.initializeCurrentUser().catch(() => {
				// The expected answer: no membership, shown by the app.
			})
		},
	},
}
</script>

<style scoped>
.leave-card {
	display: flex;
	flex-direction: column;
	align-items: flex-start;
	gap: 0.75rem;
}

.leave-error {
	margin: 0;
	color: var(--color-error-text);
	font-weight: 600;
}
</style>
