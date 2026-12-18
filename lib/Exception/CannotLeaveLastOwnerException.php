<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Exception;

/**
 * The house's only owner may not leave it (CS-PLAN-092 D-092-81): ownership
 * goes to someone else first.
 *
 * Distinct from other conflicts so the API layer can map the
 * endpoint-specific CANNOT_LEAVE_LAST_OWNER 409.
 */
class CannotLeaveLastOwnerException extends ConflictException {
}
