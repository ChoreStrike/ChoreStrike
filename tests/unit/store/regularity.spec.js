/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { beforeEach, describe, expect, it, jest } from '@jest/globals'
import { createPinia, setActivePinia } from 'pinia'
import { api } from '../../../src/services/api.js'
import { useRegularityStore } from '../../../src/store/regularity.js'
import { logger } from '../../../src/utils/logger.js'

jest.mock('../../../src/services/api.js', () => ({ api: { get: jest.fn() } }))
jest.mock('@/utils/logger', () => ({ logger: { error: jest.fn(), warn: jest.fn(), info: jest.fn(), debug: jest.fn() } }))

const view = (weeks) => ({ weeks, from: '2026-11-24', to: '2026-12-17', tasks: [], categories: [] })

/** A promise the test settles itself. */
function deferred() {
	let resolve, reject
	const promise = new Promise((res, rej) => {
		resolve = res
		reject = rej
	})
	return { promise, resolve, reject }
}

/** Household statistics store (FEAT-UX-058): the latest answer wins. */
describe('Regularity store', () => {
	let store

	beforeEach(() => {
		setActivePinia(createPinia())
		store = useRegularityStore()
		jest.clearAllMocks()
	})

	it('reads the evaluation of a period', async () => {
		api.get.mockResolvedValue(view(12))

		await store.fetch(12)

		expect(api.get).toHaveBeenCalledWith('/api/v1/house/regularity', { params: { weeks: 12 } })
		expect(store.view).toEqual(view(12))
		expect(store.loading).toBe(false)
		expect(store.failed).toBe(false)
	})

	it('keeps the last answer and says so when a read fails; the next read clears it', async () => {
		api.get.mockResolvedValueOnce(view(4))
		await store.fetch(4)
		api.get.mockRejectedValueOnce(new Error('offline'))

		await store.fetch(12)

		expect(store.failed).toBe(true)
		expect(store.view).toEqual(view(4))
		expect(logger.error).toHaveBeenCalledWith('Failed to fetch the task regularity', expect.any(Error), expect.objectContaining({ store: 'regularity' }))

		api.get.mockResolvedValueOnce(view(12))
		await store.fetch(12)
		expect(store.failed).toBe(false)
		expect(store.view.weeks).toBe(12)
	})

	it('drops an answer that a newer read overtook', async () => {
		const slow = deferred()
		api.get.mockReturnValueOnce(slow.promise).mockResolvedValueOnce(view(12))

		const first = store.fetch(4)
		await store.fetch(12)
		slow.resolve(view(4))
		await first

		expect(store.view.weeks).toBe(12)
		expect(store.loading).toBe(false)
	})

	it('drops the answer and the failure of a read from before a reset', async () => {
		const answer = deferred()
		const failure = deferred()
		api.get.mockReturnValueOnce(answer.promise).mockReturnValueOnce(failure.promise)

		const first = store.fetch(4)
		store.reset()
		answer.resolve(view(4))
		await first
		expect(store.view).toBeNull()

		const second = store.fetch(4)
		store.reset()
		failure.reject(new Error('offline'))
		await second
		expect(store.failed).toBe(false)
		expect(store.loading).toBe(false)
	})
})
