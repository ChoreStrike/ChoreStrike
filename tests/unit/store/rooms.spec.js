import { describe, it, expect, jest, beforeEach } from '@jest/globals'
import { setActivePinia, createPinia } from 'pinia'
import { useRoomsStore } from '../../../src/store/rooms.js'

jest.mock('../../../src/services/api.js', () => ({
	api: {
		get: jest.fn(),
		post: jest.fn(),
		put: jest.fn(),
		delete: jest.fn(),
	},
}))

jest.mock('@/utils/logger', () => ({
	logger: {
		error: jest.fn(),
		warn: jest.fn(),
		info: jest.fn(),
		debug: jest.fn(),
	},
}))

import { api } from '../../../src/services/api.js'
import { flushPromises } from '@vue/test-utils'

describe('Rooms Store', () => {
	let store

	beforeEach(() => {
		setActivePinia(createPinia())
		store = useRoomsStore()
		jest.resetAllMocks()
		let uuidSequence = 0
		Object.defineProperty(globalThis.crypto, 'randomUUID', {
			configurable: true,
			value: jest.fn(() => `12345678-1234-4234-8234-${String(++uuidSequence).padStart(12, '0')}`),
		})
	})

	describe('State', () => {
		it('has correct initial state', () => {
			expect(store.floors).toEqual([])
			expect(store.rooms).toEqual([])
			expect(store.loading).toBe(false)
			expect(store.error).toBeNull()
		})
	})

	describe('Getters', () => {
		beforeEach(() => {
			store.floors = [
				{ id: 1, name: 'Ground Floor' },
				{ id: 2, name: 'First Floor' },
			]
			store.rooms = [
				{ id: 1, floorId: 1, name: 'Kitchen', cleanliness: 80 },
				{ id: 2, floorId: 1, name: 'Living Room', cleanliness: 90 },
				{ id: 3, floorId: 2, name: 'Bedroom', cleanliness: 50 },
			]
		})

		it('roomsByFloor groups rooms correctly', () => {
			const roomsByFloor = store.roomsByFloor
			expect(roomsByFloor[1]).toHaveLength(2)
			expect(roomsByFloor[2]).toHaveLength(1)
			expect(roomsByFloor[1][0].name).toBe('Kitchen')
		})

		it('getRoomById finds room correctly', () => {
			const room = store.getRoomById(2)
			expect(room.name).toBe('Living Room')
		})

		it('getRoomById returns undefined for non-existent', () => {
			const room = store.getRoomById(999)
			expect(room).toBeUndefined()
		})

		it('getFloorById finds floor correctly', () => {
			const floor = store.getFloorById(1)
			expect(floor.name).toBe('Ground Floor')
		})

		// Interim Full review of CS-PLAN-092 WP-S: one order for every list,
		// because the automatic colour of a floor follows its place in it.
		it('orderedFloors orders by position, then by id, without touching the state', () => {
			store.floors = [
				{ id: 7, name: 'Attic', sortOrder: 2 },
				{ id: 3, name: 'Upper', sortOrder: 2 },
				{ id: 9, name: 'Ground', sortOrder: 1 },
			]

			expect(store.orderedFloors.map((floor) => floor.id)).toEqual([9, 3, 7])
			expect(store.floors.map((floor) => floor.id)).toEqual([7, 3, 9])
		})

		// ADR-024 decision 4: the rooms are counted by the backend with its
		// one threshold (GET /house/stats); the store keeps no second count.
		it('counts no rooms of its own', () => {
			expect(store.totalRooms).toBeUndefined()
			expect(store.cleanRooms).toBeUndefined()
			expect(store.dirtyRooms).toBeUndefined()
		})
	})

	describe('Actions', () => {
		describe('hydration and reset ownership', () => {
			it.each(['cold', 'partial'])('keeps a %s-cache caller waiting for a fresh full snapshot after reconciliation', async cache => {
				if (cache === 'partial') store.rooms = [{ id: 1, floorId: 1, cleanliness: 20 }]
				let resolveOld, resolveFresh
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveOld = resolve }))
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveFresh = resolve }))
				let settled = false
				const pending = store.fetchFloorsWithRooms().then(data => { settled = true; return data })
				store.reconcileRoom({ id: 1, floorId: 1, cleanliness: 100 })
				resolveOld([{ floor: { id: 1 }, rooms: [{ id: 1, floorId: 1, cleanliness: 20 }] }])
				await flushPromises()
				expect(settled).toBe(false)
				expect(store.loading).toBe(true)
				expect(api.get).toHaveBeenCalledTimes(2)
				const fresh = [{ floor: { id: 1, name: 'Home' }, rooms: [{ id: 1, floorId: 1, cleanliness: 100 }] }]
				resolveFresh(fresh)
				expect(await pending).toEqual(fresh)
				expect(store.floors).toEqual([fresh[0].floor])
				expect(store.rooms).toEqual(fresh[0].rooms)
				expect(store.loading).toBe(false)
			})

			it('propagates a failed replacement read without retrying the error or completing empty hydration', async () => {
				let resolveOld
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveOld = resolve }))
				api.get.mockRejectedValueOnce(new Error('Refresh failed'))
				const pending = store.fetchFloorsWithRooms()
				const rejected = expect(pending).rejects.toThrow('Refresh failed')
				store.reconcileRoom({ id: 1 })
				resolveOld([])
				await rejected
				expect(api.get).toHaveBeenCalledTimes(2)
				expect(store.error).toBe('Refresh failed')
				expect(store.loading).toBe(false)
			})

			it('joins a newer completed read rather than making another request', async () => {
				let resolveOld
				const fresh = [{ floor: { id: 1 }, rooms: [] }]
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveOld = resolve }))
				api.get.mockResolvedValueOnce(fresh)
				const old = store.fetchFloorsWithRooms()
				await store.fetchFloorsWithRooms()
				resolveOld([])
				expect(await old).toEqual(fresh)
				expect(api.get).toHaveBeenCalledTimes(2)
			})

			it('does not retry or clear an error from a newer failed read', async () => {
				let resolveOld
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveOld = resolve }))
				api.get.mockRejectedValueOnce(new Error('Latest failed'))
				const old = store.fetchFloorsWithRooms()
				await expect(store.fetchFloorsWithRooms()).rejects.toThrow('Latest failed')
				const rejected = expect(old).rejects.toThrow('Latest failed')
				resolveOld([])
				await rejected
				expect(api.get).toHaveBeenCalledTimes(2)
				expect(store.error).toBe('Latest failed')
			})

			it.each([
				['createFloor', ['Old'], 'post'],
				['createRoom', [1, 'Old'], 'post'],
				['updateFloor', [1, { name: 'Old' }], 'put'],
				['updateRoom', [1, { name: 'Old' }], 'put'],
				['deleteFloor', [1], 'delete'],
				['deleteRoom', [1], 'delete'],
				['reorderFloors', [[1]], 'post'],
			])('%s cannot invalidate or modify the post-reset read', async (action, args, method) => {
				let resolveWrite, resolveRead
				api[method].mockImplementationOnce(() => new Promise(resolve => { resolveWrite = resolve }))
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveRead = resolve }))
				const old = store[action](...args)
				store.reset()
				const current = store.fetchFloorsWithRooms()
				const seq = store.requestSeq
				resolveWrite(action === 'reorderFloors' ? [{ id: 1, name: 'Old' }] : { id: 1, name: 'Old' })
				await old
				expect(store.floors).toEqual([])
				expect(store.rooms).toEqual([])
				expect(store.requestSeq).toBe(seq)
				expect(store.loading).toBe(true)
				const fresh = [{ floor: { id: 2, name: 'Current' }, rooms: [] }]
				resolveRead(fresh)
				await current
				expect(store.floors).toEqual([fresh[0].floor])
				expect(store.loading).toBe(false)
			})

			it('does not expose old write failures or clear new loading after reset', async () => {
				let rejectWrite, resolveRead
				api.post.mockImplementationOnce(() => new Promise((resolve, reject) => { rejectWrite = reject }))
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveRead = resolve }))
				const old = store.createFloor('Old')
				store.reset()
				const current = store.fetchFloorsWithRooms()
				const rejected = expect(old).rejects.toThrow('Old failure')
				rejectWrite(new Error('Old failure'))
				await rejected
				expect(store.error).toBeNull()
				expect(store.loading).toBe(true)
				resolveRead([])
				await current
			})

			it('does not refresh or clear new loading when a pre-reset read finishes', async () => {
				let resolveOld, resolveNew
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveOld = resolve }))
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveNew = resolve }))
				const old = store.fetchFloorsWithRooms()
				store.reset()
				const current = store.fetchFloorsWithRooms()
				resolveOld([{ floor: { id: 1 }, rooms: [] }])
				await old
				expect(store.floors).toEqual([])
				expect(store.loading).toBe(true)
				expect(api.get).toHaveBeenCalledTimes(2)
				resolveNew([{ floor: { id: 2 }, rooms: [] }])
				await current
				expect(store.floors[0].id).toBe(2)
			})
		})

		describe('accepted mutation invalidation', () => {
			it.each([
				['createFloor', ['New'], 'floors'],
				['createRoom', [1, 'New'], 'rooms'],
			])('%s does not duplicate a created row already returned by a concurrent read', async (action, args, collection) => {
				const created = { id: 2, floorId: 1, name: 'New' }
				let resolveMutation, resolveRead
				api.post.mockImplementationOnce(() => new Promise(resolve => { resolveMutation = resolve }))
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveRead = resolve }))
				const mutation = store[action](...args)
				const read = store.fetchFloorsWithRooms()
				resolveRead([{ floor: collection === 'floors' ? created : { id: 1 }, rooms: collection === 'rooms' ? [created] : [] }])
				await read
				resolveMutation(created)
				await mutation
				expect(store[collection].filter(row => row.id === created.id)).toHaveLength(1)
			})

			it.each([
				['createFloor', ['New floor'], 'post', { id: 3, name: 'New floor' }],
				['createRoom', [1, 'New room'], 'post', { id: 2, floorId: 1, name: 'New room' }],
				['updateFloor', [1, { name: 'Renamed' }], 'put', { id: 1, name: 'Renamed' }],
				['updateRoom', [1, { name: 'Renamed' }], 'put', { id: 1, floorId: 1, name: 'Renamed' }],
				['deleteFloor', [1], 'delete', undefined],
				['deleteRoom', [1], 'delete', undefined],
				['reorderFloors', [[2, 1]], 'post', [{ id: 2, name: 'Upper' }, { id: 1, name: 'Ground' }]],
			])('%s keeps its authoritative result when an overlapping read started after the write request', async (action, args, method, response) => {
				store.floors = [{ id: 1, name: 'Ground' }, { id: 2, name: 'Upper' }]
				store.rooms = [{ id: 1, floorId: 1, name: 'Room', cleanliness: 80 }]
				const stale = store.floors.map(floor => ({ floor: { ...floor }, rooms: store.rooms.filter(room => room.floorId === floor.id).map(room => ({ ...room })) }))
				let resolveMutation, resolveRead
				api[method].mockImplementationOnce(() => new Promise(resolve => { resolveMutation = resolve }))
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveRead = resolve }))
				const mutation = store[action](...args)
				const read = store.fetchFloorsWithRooms()
				resolveMutation(response)
				await mutation
				const accepted = JSON.parse(JSON.stringify({ floors: store.floors, rooms: store.rooms }))
				api.get.mockResolvedValueOnce(accepted.floors.map(floor => ({ floor, rooms: accepted.rooms.filter(room => room.floorId === floor.id) })))
				resolveRead(stale)
				await read
				expect({ floors: store.floors, rooms: store.rooms }).toEqual(accepted)
				expect(api.get).toHaveBeenCalledTimes(2)
			})

			it('does not overwrite completion-owned room state with an older read', async () => {
				store.rooms = [{ id: 1, floorId: 1, cleanliness: 20 }]
				let resolveRead
				api.get.mockImplementationOnce(() => new Promise(resolve => { resolveRead = resolve }))
				const pending = store.fetchFloorsWithRooms()
				store.reconcileRoom({ id: 1, floorId: 1, cleanliness: 100 })
				api.get.mockResolvedValueOnce([{ floor: { id: 1 }, rooms: [{ id: 1, floorId: 1, cleanliness: 100 }] }])
				resolveRead([{ floor: { id: 1 }, rooms: [{ id: 1, floorId: 1, cleanliness: 20 }] }])
				await pending
				expect(store.rooms[0].cleanliness).toBe(100)
			})
		})

		describe('fetchFloorsWithRooms', () => {
			it('fetches floors with rooms successfully', async () => {
				const mockData = [
					{
						floor: { id: 1, name: 'Ground Floor' },
						rooms: [{ id: 1, name: 'Kitchen', floorId: 1 }]
					}
				]
				api.get.mockResolvedValue(mockData)

				await store.fetchFloorsWithRooms()

				expect(store.floors).toHaveLength(1)
				expect(store.rooms).toHaveLength(1)
				expect(store.floors[0].name).toBe('Ground Floor')
			})

			it('handles error response', async () => {
				api.get.mockRejectedValue(new Error('Failed'))

				await expect(store.fetchFloorsWithRooms()).rejects.toThrow('Failed')
			})
		})

		describe('createFloor', () => {
			it('creates floor successfully', async () => {
				const newFloor = { id: 3, name: 'Basement' }
				api.post.mockResolvedValue(newFloor)

				store.floors = [{ id: 1, name: 'Floor 1' }]

				const result = await store.createFloor('Basement')

				expect(result).toEqual(newFloor)
				expect(store.floors).toHaveLength(2)
			})
		})

		describe('createRoom', () => {
			it('creates room successfully', async () => {
				const newRoom = { id: 4, name: 'Bathroom', floorId: 1, icon: 'Bath' }
				api.post.mockResolvedValue(newRoom)

				store.rooms = []

				const result = await store.createRoom(1, 'Bathroom', 'Bath')

				expect(result).toEqual(newRoom)
				expect(store.rooms).toHaveLength(1)
				expect(api.post).toHaveBeenCalledWith('/api/v1/rooms', {
					floorId: 1,
					name: 'Bathroom',
					icon: 'Bath',
				})
			})
		})

		// FEAT-UX-044: the caller needs the server's final (numbered) name.
		describe('updateRoom', () => {
			it('adopts and returns the renamed room', async () => {
				const renamed = { id: 1, floorId: 1, name: 'Bath 2' }
				api.put.mockResolvedValue(renamed)
				store.rooms = [{ id: 1, floorId: 1, name: 'Office' }]

				const result = await store.updateRoom(1, { name: 'Bath' })

				expect(result).toEqual(renamed)
				expect(store.rooms[0].name).toBe('Bath 2')
			})

			// FEAT-UX-055: only what changed is sent; the empty colour is automatic.
			it('sends the icon and the colour it was given', async () => {
				api.put.mockResolvedValue({ id: 1, floorId: 1, name: 'Office', icon: 'Desktop', color: null })
				store.rooms = [{ id: 1, floorId: 1, name: 'Office', icon: 'Home', color: 'pink' }]

				await store.updateRoom(1, { name: 'Office', icon: 'Desktop', color: '' })

				expect(api.put).toHaveBeenCalledWith('/api/v1/rooms/1', { name: 'Office', icon: 'Desktop', color: '' })
				expect(store.rooms[0]).toMatchObject({ icon: 'Desktop', color: null })
			})

			it('refuses a missing name before any request', async () => {
				await expect(store.updateRoom(1, { icon: 'Desktop' })).rejects.toThrow('Room name is required')
				expect(api.put).not.toHaveBeenCalled()
			})
		})

		describe('updateFloor', () => {
			it('adopts and returns the saved floor', async () => {
				const saved = { id: 1, name: 'Ground', sortOrder: 0, icon: 'Home', color: 'green' }
				api.put.mockResolvedValue(saved)
				store.floors = [{ id: 1, name: 'Ground', sortOrder: 0, icon: null, color: null }]

				const result = await store.updateFloor(1, { name: 'Ground', icon: 'Home', color: 'green' })

				expect(api.put).toHaveBeenCalledWith('/api/v1/floors/1', { name: 'Ground', icon: 'Home', color: 'green' })
				expect(result).toEqual(saved)
				expect(store.floors[0]).toEqual(saved)
			})
		})

		describe('tiles (FEAT-UX-055)', () => {
			beforeEach(() => {
				store.floors = [
					{ id: 4, name: 'Upper', sortOrder: 1, icon: null, color: null },
					{ id: 9, name: 'Ground', sortOrder: 0, icon: 'Home', color: null },
					{ id: 2, name: 'Garden', sortOrder: 2, icon: 'Trees', color: 'lime' },
				]
				store.rooms = [
					{ id: 1, floorId: 9, name: 'Kitchen', icon: 'Utensils', roomType: 'kitchen', color: null },
					{ id: 2, floorId: 4, name: 'Kids', icon: 'Baby', roomType: 'kids', color: 'pink' },
					{ id: 3, floorId: 2, name: 'Shed', icon: 'Wrench', roomType: 'basement', color: 'neon' },
				]
			})

			it('gives a floor its icon and a colour by its position unless one is chosen', () => {
				expect(store.floorTile(9)).toEqual({ icon: 'Home', color: 'blue', automatic: 'blue' })
				expect(store.floorTile(4)).toEqual({ icon: 'Building', color: 'orange', automatic: 'orange' })
				expect(store.floorTile(2)).toEqual({ icon: 'Trees', color: 'lime', automatic: 'green' })
			})

			it('gives a room the colour of its floor unless it has its own', () => {
				expect(store.roomTile(1)).toEqual({ icon: 'Utensils', color: 'blue', automatic: 'blue' })
				expect(store.roomTile(2)).toEqual({ icon: 'Baby', color: 'pink', automatic: 'orange' })
			})

			it('shows the icon of the room type for a stored value outside the catalog', () => {
				expect(store.roomTile(3)).toEqual({ icon: 'Package', color: 'lime', automatic: 'lime' })
			})

			it('knows no tile for an unknown floor or room', () => {
				expect(store.floorTile(77)).toBeNull()
				expect(store.roomTile(undefined)).toBeNull()
			})
		})

		describe('deleteFloor', () => {
			it('deletes floor successfully', async () => {
				api.delete.mockResolvedValue(undefined)

				store.floors = [{ id: 1, name: 'Floor 1' }, { id: 2, name: 'Floor 2' }]

				await store.deleteFloor(1)

				expect(store.floors).toHaveLength(1)
				expect(store.floors[0].id).toBe(2)
			})
		})

		describe('reorderFloors (CS-PLAN-042, UX-004)', () => {
			it('posts the new floor order and adopts the server payload', async () => {
				const reordered = [
					{ id: 2, name: 'First Floor', sortOrder: 0 },
					{ id: 1, name: 'Ground Floor', sortOrder: 1 },
				]
				api.post.mockResolvedValue(reordered)

				await store.reorderFloors([2, 1])

				expect(api.post).toHaveBeenCalledWith('/api/v1/floors/reorder', { floorOrder: [2, 1] })
				expect(store.floors).toEqual(reordered)
			})

			it('propagates API errors', async () => {
				api.post.mockRejectedValue(new Error('boom'))

				await expect(store.reorderFloors([2, 1])).rejects.toThrow('boom')
				expect(store.error).toBe('boom')
			})
		})

		describe('clearError', () => {
			it('clears error', () => {
				store.error = 'Some error'
				store.clearError()
				expect(store.error).toBeNull()
			})
		})

		describe('reset', () => {
			it('resets all state', () => {
				store.floors = [{ id: 1 }]
				store.rooms = [{ id: 1 }]
				store.loading = true
				store.error = 'Error'

				store.reset()

				expect(store.floors).toEqual([])
				expect(store.rooms).toEqual([])
				expect(store.loading).toBe(false)
				expect(store.error).toBeNull()
			})
		})
	})
})
