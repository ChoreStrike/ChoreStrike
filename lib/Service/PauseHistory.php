<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Db\Pause;

/**
 * The pause revisions of a house that can govern coverage, grouped by pause
 * group, sorted by revision and with each decision boundary computed once
 * (CR-SVC-66). One read builds it once and asks it for every date, instead
 * of regrouping the whole history per date. It holds the precedence of
 * the revisions ({@see governingOn()}); {@see PauseProjectionService}
 * reads coverage through it.
 */
final class PauseHistory {
	/**
	 * @param list<list<array{0: Pause, 1: ?string}>> $groups Per group its revisions with their boundary keys, by revision
	 */
	private function __construct(
		private readonly array $groups,
	) {
	}

	/**
	 * @param Pause[]|self $revisions A revision history, or one already prepared
	 */
	public static function of(array|self $revisions): self {
		if ($revisions instanceof self) {
			return $revisions;
		}
		$byGroup = [];
		foreach ($revisions as $pause) {
			if (self::canGovern($pause)) {
				$byGroup[$pause->getPauseGroupId()][] = $pause;
			}
		}
		$groups = [];
		foreach ($byGroup as $group) {
			usort($group, static fn (Pause $a, Pause $b): int => $a->getRevision() <=> $b->getRevision());
			$groups[] = array_map(static fn (Pause $pause): array => [$pause, self::effectiveBoundaryKey($pause)], $group);
		}
		return new self($groups);
	}

	/**
	 * The first civil date a revision's own decision governs: the day
	 * AFTER the decision day in the pause's SAVED zone (plan §3.4 — a
	 * shortening/revocation is effective no earlier than the next local
	 * day; today's and earlier recognized excuses are preserved).
	 * Derived from persisted facts only (decision timestamp + saved
	 * zone), so it stays reproducible after later revisions, house-zone
	 * changes and job replays — never from evaluation wall time. Noon-based
	 * civil arithmetic keeps a DST transition from shifting the label.
	 */
	public static function effectiveBoundaryKey(Pause $pause): ?string {
		$decision = $pause->decisionTime();
		if ($decision === null) {
			return null;
		}
		$zone = new \DateTimeZone($pause->getTimezone() ?: 'UTC');
		$decisionDay = (clone $decision)->setTimezone($zone)->format('Y-m-d');
		return (new \DateTime($decisionDay . ' 12:00:00', $zone))->modify('+1 day')->format('Y-m-d');
	}

	/** Acknowledged and cancelled revisions carry a decision that governs dates. */
	private static function canGovern(Pause $pause): bool {
		return $pause->isRecognized() || $pause->getState() === Pause::STATE_CANCELLED;
	}

	public function isEmpty(): bool {
		return $this->groups === [];
	}

	/**
	 * The per-group revision precedence of R2 (plan §3.4): within one
	 * pause group, the acknowledged or cancelled revision whose next-day
	 * effective boundary ({@see effectiveBoundaryKey()}) is the latest one
	 * at or before the candidate date GOVERNS that date — an acknowledged
	 * shortening actually removes its superseded future coverage, while
	 * dates before the boundary stay governed by the revision that was
	 * authoritative when the decision was made. A date before EVERY
	 * decision boundary (e.g. a mid-range approval) stays governed by the
	 * group's first acknowledged revision. Different groups stay
	 * independent — the caller unions their governed coverage.
	 *
	 * ADR-020: a CANCELLED revision takes part with the same boundary and
	 * means no coverage — a deleted absence frees the days from the next
	 * local day and keeps what it already excused. Every cancelled
	 * revision reads alike, also a pending request that a departure
	 * cancelled in place (D-090-21).
	 *
	 * @return Pause[] At most one governing revision per pause group; a cancelled one covers nothing
	 */
	public function governingOn(string $dateKey): array {
		$governing = [];
		foreach ($this->groups as $group) {
			$chosen = null;
			$firstRecognized = null;
			foreach ($group as [$pause, $boundary]) {
				if ($firstRecognized === null && $pause->isRecognized()) {
					$firstRecognized = $pause;
				}
				if ($boundary === null || $boundary <= $dateKey) {
					$chosen = $pause;
				}
			}
			$chosen ??= $firstRecognized;
			if ($chosen !== null) {
				$governing[] = $chosen;
			}
		}
		return $governing;
	}
}
