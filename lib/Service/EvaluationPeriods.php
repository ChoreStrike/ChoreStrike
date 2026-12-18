<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

/**
 * The periods the evaluations of Insights offer, in weeks: the one source
 * of the statistics, the cleanliness history and the ranking
 * (CS-PLAN-092 RF-092-05). Each period ends today, or for the ranking
 * with the current house week.
 */
final class EvaluationPeriods {
	/** The last 4 or 12 weeks. */
	public const WEEKS = [4, 12];
}
