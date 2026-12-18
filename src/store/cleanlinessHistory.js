/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { definePeriodReadStore } from './periodRead.js'

/**
 * Cleanliness history store (FEAT-UX-058, CS-PLAN-092 WP-S, ADR-025): the
 * value of the house, of every floor and of every room on each day of the
 * last weeks. The server keeps the days and computes today. Its `view` is
 * `{ weeks, from, to, firstDay, days, house, floors, rooms }`.
 */
export const useCleanlinessHistoryStore = definePeriodReadStore('cleanlinessHistory', '/api/v1/house/cleanliness-history', 'Failed to fetch the cleanliness history')
