import { beforeEach, describe, expect, it, jest } from '@jest/globals'
import { showError, showSuccess } from '@nextcloud/dialogs'
import { flushPromises, mount } from '@vue/test-utils'
import PlaceEditDialog from '../../../src/components/Common/PlaceEditDialog.vue'

const mockRoomsStore = {
	updateRoom: jest.fn(),
	updateFloor: jest.fn(),
	roomTile: jest.fn(),
	floorTile: jest.fn(),
	getFloorById: jest.fn(),
}

jest.mock('@nextcloud/l10n', () => ({
	translate: jest.fn((app, text, params) => Object.entries(params ?? {})
		.reduce((result, [key, value]) => result.split(`{${key}}`).join(String(value)), text)),
}))
jest.mock('@nextcloud/dialogs', () => ({
	showError: jest.fn(),
	showSuccess: jest.fn(),
}))
jest.mock('../../../src/utils/logger.js', () => ({
	logger: { error: jest.fn() },
}))
jest.mock('../../../src/store/rooms.js', () => ({
	useRoomsStore: () => mockRoomsStore,
}))
jest.mock('../../../src/components/Common/Modal.vue', () => ({
	name: 'Modal',
	props: ['ariaLabel'],
	template: '<div class="modal-stub" :data-label="ariaLabel"><slot /></div>',
}))

const ROOM = { id: 7, floorId: 3, name: 'Kitchen', icon: 'Utensils', roomType: 'kitchen', color: null }
const FLOOR = { id: 3, name: 'Ground floor', sortOrder: 0, icon: null, color: 'green' }

const mountDialog = (kind = 'room', place = ROOM) => mount(PlaceEditDialog, { props: { kind, place } })
const input = (wrapper, kind = 'room') => wrapper.get(`[data-testid="${kind}-rename-input"]`)
const save = (wrapper, kind = 'room') => wrapper.get(`[data-testid="${kind}-rename-save"]`)
const pick = (wrapper, testid) => wrapper.get(`[data-testid="${testid}"]`).trigger('change')
const preview = (wrapper) => wrapper.get('[data-testid="place-edit-preview"]')

describe('PlaceEditDialog', () => {
	beforeEach(() => {
		jest.clearAllMocks()
		mockRoomsStore.updateRoom.mockResolvedValue({ id: 7, name: 'Pantry' })
		mockRoomsStore.updateFloor.mockResolvedValue({ id: 3, name: 'Ground floor' })
		mockRoomsStore.roomTile.mockReturnValue({ icon: 'Utensils', color: 'green', automatic: 'green' })
		mockRoomsStore.floorTile.mockReturnValue({ icon: 'Building', color: 'green', automatic: 'blue' })
		mockRoomsStore.getFloorById.mockReturnValue(FLOOR)
	})

	describe('a room', () => {
		it('starts with the name, the icon and the automatic colour, and nothing to save', () => {
			const wrapper = mountDialog()

			expect(wrapper.get('.modal-stub').attributes('data-label')).toBe('Edit Room')
			expect(input(wrapper).element.value).toBe('Kitchen')
			expect(wrapper.get('[data-testid="appearance-icon-Utensils"]').element.checked).toBe(true)
			expect(wrapper.get('[data-testid="appearance-color-automatic"]').element.checked).toBe(true)
			expect(wrapper.text()).toContain('Automatic: like Ground floor')
			expect(preview(wrapper).attributes()).toMatchObject({ 'data-icon': 'Utensils', 'data-color': 'green' })
			expect(save(wrapper).attributes('disabled')).toBeDefined()
		})

		it('saves the trimmed name alone when nothing else changed', async () => {
			const wrapper = mountDialog()
			await input(wrapper).setValue('  Pantry  ')
			await save(wrapper).trigger('click')
			await flushPromises()

			expect(mockRoomsStore.updateRoom).toHaveBeenCalledWith(7, { name: 'Pantry' })
			expect(showSuccess).toHaveBeenCalledWith('Room saved')
			expect(wrapper.emitted('close')).toHaveLength(1)
		})

		it('sends a chosen icon and colour with the unchanged name, and shows them at once', async () => {
			const wrapper = mountDialog()
			await pick(wrapper, 'appearance-icon-Coffee')
			await pick(wrapper, 'appearance-color-pink')

			expect(preview(wrapper).attributes()).toMatchObject({ 'data-icon': 'Coffee', 'data-color': 'pink' })
			await save(wrapper).trigger('click')
			await flushPromises()

			expect(mockRoomsStore.updateRoom).toHaveBeenCalledWith(7, { name: 'Kitchen', icon: 'Coffee', color: 'pink' })
		})

		it('sends the empty colour for automatic', async () => {
			const wrapper = mountDialog('room', { ...ROOM, color: 'pink' })
			expect(wrapper.get('[data-testid="appearance-color-pink"]').element.checked).toBe(true)

			await pick(wrapper, 'appearance-color-automatic')
			expect(preview(wrapper).attributes('data-color')).toBe('green')
			await save(wrapper).trigger('click')
			await flushPromises()

			expect(mockRoomsStore.updateRoom).toHaveBeenCalledWith(7, { name: 'Kitchen', color: '' })
		})

		it('has nothing to save after going back to what was stored', async () => {
			const wrapper = mountDialog()
			await pick(wrapper, 'appearance-icon-Coffee')
			expect(save(wrapper).attributes('disabled')).toBeUndefined()

			await pick(wrapper, 'appearance-icon-Utensils')
			expect(save(wrapper).attributes('disabled')).toBeDefined()
		})

		it('keeps a stored icon from outside the catalog while another field changes', async () => {
			mockRoomsStore.roomTile.mockReturnValue({ icon: 'Package', color: 'green', automatic: 'green' })
			const wrapper = mountDialog('room', { ...ROOM, icon: 'Wrench', roomType: 'basement' })
			await pick(wrapper, 'appearance-color-teal')
			await save(wrapper).trigger('click')
			await flushPromises()

			expect(mockRoomsStore.updateRoom).toHaveBeenCalledWith(7, { name: 'Kitchen', color: 'teal' })
		})

		it('names the numbered result when the name was taken', async () => {
			mockRoomsStore.updateRoom.mockResolvedValue({ id: 7, name: 'Pantry 2' })
			const wrapper = mountDialog()
			await input(wrapper).setValue('Pantry')
			await save(wrapper).trigger('click')
			await flushPromises()

			expect(showSuccess).toHaveBeenCalledWith('Name already taken — room renamed to "Pantry 2"')
		})

		it('keeps the draft open when the save fails', async () => {
			mockRoomsStore.updateRoom.mockRejectedValue(new Error('refused'))
			const wrapper = mountDialog()
			await input(wrapper).setValue('Pantry')
			await save(wrapper).trigger('click')
			await flushPromises()

			expect(showError).toHaveBeenCalledWith('Failed to update room')
			expect(wrapper.emitted('close')).toBeUndefined()
			expect(input(wrapper).element.value).toBe('Pantry')
		})

		it('saves on Enter and closes on Cancel', async () => {
			const wrapper = mountDialog()
			await input(wrapper).setValue('Pantry')
			await input(wrapper).trigger('keyup.enter')
			await flushPromises()

			expect(mockRoomsStore.updateRoom).toHaveBeenCalledTimes(1)

			await wrapper.get('.secondary-button').trigger('click')
			expect(wrapper.emitted('close')).toHaveLength(2)
		})

		it('never saves an empty name', async () => {
			const wrapper = mountDialog()
			await pick(wrapper, 'appearance-color-pink')
			await input(wrapper).setValue('   ')

			expect(save(wrapper).attributes('disabled')).toBeDefined()
			await input(wrapper).trigger('keyup.enter')
			expect(mockRoomsStore.updateRoom).not.toHaveBeenCalled()
		})
	})

	describe('a floor', () => {
		it('starts with the default icon, its chosen colour and the plain automatic choice', () => {
			const wrapper = mountDialog('floor', FLOOR)

			expect(wrapper.get('.modal-stub').attributes('data-label')).toBe('Edit Floor')
			expect(input(wrapper, 'floor').element.value).toBe('Ground floor')
			expect(wrapper.get('[data-testid="appearance-icon-Building"]').element.checked).toBe(true)
			expect(wrapper.get('[data-testid="appearance-color-green"]').element.checked).toBe(true)
			expect(wrapper.get('.automatic').text()).toMatch(/Automatic$/)
		})

		it('saves through the floor action and says so', async () => {
			const wrapper = mountDialog('floor', FLOOR)
			await pick(wrapper, 'appearance-icon-Home')
			await pick(wrapper, 'appearance-color-automatic')
			expect(preview(wrapper).attributes('data-color')).toBe('blue')
			await save(wrapper, 'floor').trigger('click')
			await flushPromises()

			expect(mockRoomsStore.updateFloor).toHaveBeenCalledWith(3, { name: 'Ground floor', icon: 'Home', color: '' })
			expect(mockRoomsStore.updateRoom).not.toHaveBeenCalled()
			expect(showSuccess).toHaveBeenCalledWith('Floor saved')
		})

		it('reports a refused save', async () => {
			mockRoomsStore.updateFloor.mockRejectedValue(new Error('refused'))
			const wrapper = mountDialog('floor', FLOOR)
			await input(wrapper, 'floor').setValue('Basement')
			await save(wrapper, 'floor').trigger('click')
			await flushPromises()

			expect(showError).toHaveBeenCalledWith('Failed to update floor')
			expect(wrapper.emitted('close')).toBeUndefined()
		})
	})
})
