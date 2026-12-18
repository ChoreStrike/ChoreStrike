<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Db\Pause;
use OCA\ChoreStrike\Db\PauseMapper;

/**
 * Lower pause evaluator of the WP2 pause lifecycle (CS-PLAN-073 §3.1).
 *
 * Resolves the effective recognized revisions for the recognitions and
 * the live suggestion, whose budgets the daily summary counts with
 * (D-091-147). Deliberately LOW in the
 * dependency graph — mappers and pure date helpers only, never a command
 * service. Merely reading a projection writes nothing. Since ADR-021 a
 * pause writes nothing onto tasks: {@see walletsAbsentThroughout} decides
 * on read whether a window, or a single day, was neutral for a member.
 * It is the one absence derivation; the per-occurrence excuse with its
 * timeliness rule went with the stored occurrences (RF-091-14).
 *
 * Comparison rules that stay (Q-073-02, Standard A 2026-09-23): every
 * fact keeps its historical date labels — no device-zone or current-zone
 * re-bucketing — and a recognized pause covers a day iff the day lies
 * within the pause's inclusive saved date labels (civil comparison, no
 * zone translation).
 */
class PauseProjectionService {
	public function __construct(
		private PauseMapper $pauseMapper,
	) {
	}

	// ------------------------------------------------------------------
	// Query-backed resolution
	// ------------------------------------------------------------------

	/**
	 * The revisions of the house that can govern coverage: acknowledged
	 * ones and cancelled ones (ADR-020). Coverage is the UNION across pause
	 * GROUPS of each group's governing revision
	 * ({@see PauseHistory::governingOn()}): within one group the latest decision
	 * is authoritative for the dates it governs, so a shortening or a
	 * deletion actually removes the superseded future coverage
	 * (RF-073-WP2-23) while today's and earlier recognized excuses
	 * survive it; changing one group never removes another group's
	 * excuse. Prepared once per read and shared by every date it is
	 * asked for (CR-SVC-66).
	 */
	public function recognizedForHouse(int $houseId): PauseHistory {
		return PauseHistory::of($this->pauseMapper->findByHouseId($houseId));
	}

	// ------------------------------------------------------------------
	// Pure derivation (unit-testable without a database)
	// ------------------------------------------------------------------

	/**
	 * ADR-021 decision 5 (D-091-03): the wallets for which a window lies
	 * entirely inside an absence — covered on every day from its first to
	 * its last. Such a window is neutral for that member: neither kept nor
	 * missed. Decided on read from the governing revisions, so an absence
	 * entered or deleted later is honoured. Asked for the members
	 * responsible for the window, so a closed window keeps its neutrality
	 * when the member later leaves the house. One day is a window too: the
	 * live suggestion asks per day of its horizon.
	 *
	 * Different pause groups compose as a UNION: shortening or deleting one
	 * group removes only its own superseded coverage, never another
	 * group's.
	 *
	 * @param Pause[]|PauseHistory $recognized Revision history (governing revisions are selected per day)
	 * @param array<int, bool> $wallets The wallets asked about (walletId => true)
	 * @return array<int, true> walletId => true
	 */
	public static function walletsAbsentThroughout(array|PauseHistory $recognized, string $startOn, string $endOn, array $wallets): array {
		$history = PauseHistory::of($recognized);
		if ($history->isEmpty() || $wallets === [] || $startOn > $endOn) {
			return [];
		}
		$absent = null;
		for ($day = $startOn; $day <= $endOn; $day = RecurrenceCalculator::dayAfter($day)) {
			$covered = [];
			foreach ($history->governingOn($day) as $pause) {
				if (!$pause->isRecognized() || !$pause->coversDate($day)) {
					continue;
				}
				if ($pause->getScope() === Pause::SCOPE_HOUSE) {
					$covered += array_fill_keys(array_keys($wallets), true);
				} elseif ($pause->getSubjectWalletId() !== null && isset($wallets[(int)$pause->getSubjectWalletId()])) {
					$covered[(int)$pause->getSubjectWalletId()] = true;
				}
			}
			$absent = $absent === null ? $covered : array_intersect_key($absent, $covered);
			if ($absent === []) {
				return [];
			}
		}
		return $absent ?? [];
	}

	/**
	 * The governing revisions of one date; the precedence is
	 * {@see PauseHistory::governingOn()}. A caller that asks for several
	 * dates prepares the history once ({@see PauseHistory}, CR-SVC-66).
	 *
	 * @param Pause[]|PauseHistory $revisions
	 * @return Pause[] At most one governing revision per pause group; a cancelled one covers nothing
	 */
	public static function governingRevisionsOn(array|PauseHistory $revisions, string $dateKey): array {
		return PauseHistory::of($revisions)->governingOn($dateKey);
	}
}
