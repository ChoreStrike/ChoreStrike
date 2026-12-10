/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 *
 * Release E2E regression — Member management by an owner (CS-PLAN-038,
 * UX-003).
 *
 * Runs as `mom` (owner) against the `family` profile. Mutates member
 * state, so it lives in the serial DB pool like the other release-*
 * specs. Serial within the file: the role-change test restores teen's
 * role; the invite test needs the admin account to carry an email
 * (provisioned via occ below).
 *
 * Requires: Docker test environment with the `family` database profile.
 */

import type { Page } from '@playwright/test'

import { randomUUID } from 'node:crypto'
import { createUserContext } from './fixtures/auth-contexts.ts'
import { expect, test } from './fixtures/database-fixtures.ts'
import { runOcc } from './fixtures/occ-runner.ts'
import { openMemberPlanning } from './fixtures/planning.ts'
import { openSettingsCategory } from './fixtures/settings.ts'

const ADMIN_EMAIL = 'admin@chorestrike.test'
const API = '/apps/chorestrike/api/v1'

test.describe.configure({ mode: 'serial' })

async function openMembersSection(page: Page) {
	await page.goto('/apps/chorestrike/#/today')
	await page.getByTestId('today-view').waitFor({ state: 'visible' })
	await page.getByTestId('nav-settings').click()
	await page.getByTestId('settings-view').waitFor({ state: 'visible' })
	await openSettingsCategory(page, 'members')
	await page.getByTestId('members-section').waitFor({ state: 'visible' })
}

test.describe('Release: Members (owner)', () => {
	test.use({ databaseProfile: 'family' })

	test('invite by email adds an existing Nextcloud account to the house', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()

		// The invite lookup is email-based; give the (email-less) admin
		// account a known address first.
		runOcc(`user:setting admin settings email ${ADMIN_EMAIL}`)

		const { context, page } = await createUserContext(browser, 'mom')
		try {
			await openMembersSection(page)

			await page.getByTestId('show-invite-button').click()
			await page.getByTestId('invite-email-input').fill(ADMIN_EMAIL)
			await page.getByTestId('invite-role-select').selectOption('member')

			const inviteResponse = page.waitForResponse((response) => response.request().method() === 'POST'
				&& response.url().includes('/api/v1/users/invite'))
			await page.getByTestId('invite-submit-button').click()
			expect((await inviteResponse).ok()).toBe(true)

			await expect(page.getByTestId('member-row-admin')).toBeVisible()
		} finally {
			await context.close()
		}
	})

	// BUG-API-002: Nextcloud allows a space and an apostrophe in a user ID.
	// The three routes that carry a member in their path take such an ID:
	// the owner's edit of the member's planning through the UI, the coin
	// factor and the arcade reset through the API the settings call.
	test('a member whose user ID holds a space and an apostrophe can be edited', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()

		const suffix = randomUUID().slice(0, 8)
		const uid = `cs92 o'neil ${suffix}`
		const displayName = `O'Neil ${suffix}`
		const email = `cs92-${suffix}@example.invalid`
		runOcc(`user:add --password-from-env --display-name="${displayName}" "${uid}"`, { OC_PASS: 'Synthetic-CS92-test-only!' })
		try {
			runOcc(`user:setting "${uid}" settings email ${email}`)

			const { context, page } = await createUserContext(browser, 'mom')
			try {
				const invited = await page.request.post(`${API}/users/invite`, { data: { email, role: 'child' } })
				expect(invited.status(), await invited.text()).toBe(200)

				await openMemberPlanning(page)
				const card = page.locator('.member-card').filter({ hasText: displayName })
				await card.getByTestId('edit-availability-button').click()
				await expect(page.getByTestId('edit-availability-modal')).toBeVisible()
				// The toggle input is visually hidden — click its label.
				if (!(await page.getByTestId('limit-enabled-toggle').isChecked())) {
					await page.locator('label').filter({ has: page.getByTestId('limit-enabled-toggle') }).click()
				}
				await page.getByTestId('limit-value-input').fill('3')

				const put = page.waitForResponse((response) => response.request().method() === 'PUT'
					&& response.url().includes('/api/v1/scheduling/members/'))
				await page.getByTestId('save-availability-button').click()
				const response = await put
				expect(response.status(), await response.text()).toBe(200)
				expect(decodeURIComponent(new URL(response.url()).pathname)).toMatch(new RegExp(`/api/v1/scheduling/members/${uid}$`))
				await expect(page.getByTestId('edit-availability-modal')).toHaveCount(0)
				await expect(card.getByTestId('member-task-limit')).toContainText('3')

				const memberPath = `${API}/house/members/${encodeURIComponent(uid)}`
				const factor = await page.request.put(`${memberPath}/coin-factor`, { data: { commandId: randomUUID(), factor: 2 } })
				expect(factor.status(), await factor.text()).toBe(200)
				const reset = await page.request.post(`${memberPath}/arcade-reset`)
				expect(reset.status(), await reset.text()).toBe(200)
			} finally {
				await context.close()
			}
		} finally {
			runOcc(`user:delete "${uid}"`)
		}
	})

	test('role change updates the member row', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()

		const teen = seededData.data.users.find((user) => user.nextcloudUserId === 'teen')
		expect(teen).toBeDefined()

		const { context, page } = await createUserContext(browser, 'mom')
		try {
			await openMembersSection(page)

			const roleSelect = page.getByTestId('member-role-select-teen')
			await expect(roleSelect).toHaveValue('child')

			const putResponse = page.waitForResponse((response) => response.request().method() === 'PUT'
				&& response.url().includes(`/api/v1/users/${teen.id}/role`))

			// Restore in the same test (serial): flip to member, assert, flip back.
			await roleSelect.selectOption('member')
			expect((await putResponse).ok()).toBe(true)
			await expect(page.getByTestId('member-role-badge-teen')).toHaveText('Member')

			const restoreResponse = page.waitForResponse((response) => response.request().method() === 'PUT'
				&& response.url().includes(`/api/v1/users/${teen.id}/role`))
			await roleSelect.selectOption('child')
			expect((await restoreResponse).ok()).toBe(true)
			await expect(page.getByTestId('member-role-badge-teen')).toHaveText('Child')
		} finally {
			await context.close()
		}
	})

	test('removing a member requires the styled confirm dialog', async ({ browser, seededData }) => {
		expect(seededData).not.toBeNull()

		const { context, page } = await createUserContext(browser, 'mom')
		try {
			await openMembersSection(page)

			await expect(page.getByTestId('member-row-friend')).toBeVisible()
			await page.getByTestId('member-remove-friend').click()

			// Shared ConfirmDialog (CS-PLAN-041; no native confirm() in the UI)
			await expect(page.getByTestId('confirm-dialog')).toBeVisible()
			await page.getByTestId('confirm-dialog-confirm').click()

			await expect(page.getByTestId('confirm-dialog')).toHaveCount(0)
			await expect(page.getByTestId('member-row-friend')).toHaveCount(0)
		} finally {
			await context.close()
		}
	})
})
