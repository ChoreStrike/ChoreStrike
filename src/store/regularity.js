/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

import { definePeriodReadStore } from './periodRead.js'

/**
 * Household statistics store (FEAT-UX-058, CS-PLAN-092 WP-D): how the closed
 * cycles of the last weeks ended, per task and per category. Its `view` is
 * `{ weeks, from, to, tasks, categories }`.
 */
export const useRegularityStore = definePeriodReadStore('regularity', '/api/v1/house/regularity', 'Failed to fetch the task regularity')
