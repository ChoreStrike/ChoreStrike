/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { describe, it, expect, beforeEach, jest } from '@jest/globals'
import { mount, flushPromises } from '@vue/test-utils'
import { reactive } from 'vue'
import LeaveHouseholdSettings from '../../../src/components/Settings/LeaveHouseholdSettings.vue'
import { resetIdentityStores } from '../../../src/composables/useStoreReset.js'

jest.mock('@nextcloud/l10n', () => ({ translate: (app, text) => text }))
jest.mock('@/utils/logger', () => ({ logger: { error: jest.fn(), warn: jest.fn(), info: jest.fn(), debug: jest.fn() } }))
jest.mock('../../../src/composables/useStoreReset.js', () => ({ resetIdentityStores: jest.fn() }))
jest.mock('../../../src/components/Common/ConfirmDialog.vue', () => ({
	name: 'ConfirmDialog',
	props: ['title', 'description', 'confirmLabel', 'loading'],
	emits: ['confirm', 'cancel'],
	template: `<div data-testid="confirm-dialog">
		<h4>{{ title }}</h4><p>{{ description }}</p>
		<button data-testid="confirm-dialog-confirm" :disabled="loading" @click="$emit('confirm')">{{ confirmLabel }}</button>
		<button data-testid="confirm-dialog-cancel" @click="$emit('cancel')">Cancel</button>
	</div>`,
}))

const mockUser = reactive({ isHouseOwner: false, leaveHouse: jest.fn(), initializeCurrentUser: jest.fn() })
jest.mock('../../../src/store/user.js', () => ({ useUserStore: () => mockUser }))

const get = (wrapper, id) => wrapper.get(`[data-testid="${id}"]`)

/** FEAT-UX-015 (CS-PLAN-092 D-092-81): leaving the household from Settings. */
describe('LeaveHouseholdSettings', () => {
	beforeEach(() => {
		mockUser.isHouseOwner = false
		mockUser.leaveHouse.mockReset().mockResolvedValue()
		mockUser.initializeCurrentUser.mockReset().mockRejectedValue(Object.assign(new Error('Not a member'), { status: 403 }))
		resetIdentityStores.mockClear()
	})

	it('asks first and names what ends and what stays', async () => {
		const wrapper = mount(LeaveHouseholdSettings)
		expect(wrapper.find('[data-testid="confirm-dialog"]').exists()).toBe(false)

		await get(wrapper, 'leave-household').trigger('click')

		const dialog = get(wrapper, 'confirm-dialog')
		expect(dialog.text()).toContain('Leave this household?')
		expect(dialog.text()).toContain('open reward requests are cancelled')
		expect(dialog.text()).toContain('Coins stay')
		expect(mockUser.leaveHouse).not.toHaveBeenCalled()
	})

	it('leaves on confirmation, drops the house stores and reads the identity again', async () => {
		const wrapper = mount(LeaveHouseholdSettings)
		await get(wrapper, 'leave-household').trigger('click')

		await get(wrapper, 'confirm-dialog-confirm').trigger('click')
		await flushPromises()

		expect(mockUser.leaveHouse).toHaveBeenCalledTimes(1)
		expect(resetIdentityStores).toHaveBeenCalledTimes(1)
		expect(mockUser.initializeCurrentUser).toHaveBeenCalledTimes(1)
		expect(resetIdentityStores.mock.invocationCallOrder[0]).toBeLessThan(mockUser.initializeCurrentUser.mock.invocationCallOrder[0])
	})

	it('cancels without leaving', async () => {
		const wrapper = mount(LeaveHouseholdSettings)
		await get(wrapper, 'leave-household').trigger('click')

		await get(wrapper, 'confirm-dialog-cancel').trigger('click')

		expect(wrapper.find('[data-testid="confirm-dialog"]').exists()).toBe(false)
		expect(mockUser.leaveHouse).not.toHaveBeenCalled()
	})

	it('shows the server\'s refusal as an alert and keeps the household', async () => {
		mockUser.leaveHouse.mockRejectedValue(Object.assign(new Error('You are the only owner. Make someone else an owner before you leave.'), { code: 'CANNOT_LEAVE_LAST_OWNER' }))
		const wrapper = mount(LeaveHouseholdSettings)
		await get(wrapper, 'leave-household').trigger('click')

		await get(wrapper, 'confirm-dialog-confirm').trigger('click')
		await flushPromises()

		const error = get(wrapper, 'leave-household-error')
		expect(error.attributes('role')).toBe('alert')
		expect(error.text()).toContain('only owner')
		expect(wrapper.find('[data-testid="confirm-dialog"]').exists()).toBe(false)
		expect(resetIdentityStores).not.toHaveBeenCalled()
		expect(mockUser.initializeCurrentUser).not.toHaveBeenCalled()
	})

	it('tells an owner to hand over ownership first', () => {
		expect(mount(LeaveHouseholdSettings).text()).not.toContain('only owner')

		mockUser.isHouseOwner = true
		expect(mount(LeaveHouseholdSettings).text()).toContain('If you are the only owner, make someone else an owner first.')
	})
})
