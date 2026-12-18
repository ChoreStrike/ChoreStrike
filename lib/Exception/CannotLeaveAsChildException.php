<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Exception;

/**
 * A child may not leave the household on their own (CS-PLAN-092 Q-092-13);
 * an owner removes them.
 *
 * Distinct from the generic ForbiddenException so the API layer can map the
 * endpoint-specific CANNOT_LEAVE_AS_CHILD 403.
 */
class CannotLeaveAsChildException extends ForbiddenException {
}
