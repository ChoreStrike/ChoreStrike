<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCA\ChoreStrike\Db\Pause;
use OCA\ChoreStrike\Service\PauseHistory;
use OCA\ChoreStrike\Service\PauseProjectionService;
use OCA\ChoreStrike\Service\RecurrenceCalculator;
use PHPUnit\Framework\TestCase;

/**
 * CR-SVC-66: a read groups the pause history and computes each decision
 * boundary once, and shares that for every date it asks about.
 *
 * @covers \OCA\ChoreStrike\Service\PauseHistory
 */
class PauseHistoryTest extends TestCase {
	private const GROUPS = 40;
	private const REVISIONS = 5;
	private const DAYS = 60;

	/** How often a decision boundary was computed. */
	public static int $decisionReads = 0;

	protected function setUp(): void {
		parent::setUp();
		self::$decisionReads = 0;
	}

	public function testALongHistory_ComputesEachBoundaryOncePerRead(): void {
		$history = PauseHistory::of($this->longHistory());
		$wallets = [];
		for ($wallet = 1; $wallet <= self::GROUPS; $wallet++) {
			$wallets[$wallet] = true;
		}

		$day = '2026-10-01';
		for ($i = 0; $i < self::DAYS; $i++, $day = RecurrenceCalculator::dayAfter($day)) {
			PauseProjectionService::walletsAbsentThroughout($history, $day, $day, $wallets);
		}
		PauseProjectionService::walletsAbsentThroughout($history, '2026-10-01', '2026-11-29', $wallets);

		self::assertSame(self::GROUPS * self::REVISIONS, self::$decisionReads, 'one boundary per revision, not per revision and day');
	}

	public function testAPreparedHistory_GovernsLikeTheRevisionsItWasBuiltFrom(): void {
		$revisions = $this->longHistory();
		$history = PauseHistory::of($revisions);

		$day = '2026-09-28';
		for ($i = 0; $i < self::DAYS; $i++, $day = RecurrenceCalculator::dayAfter($day)) {
			self::assertSame(
				PauseProjectionService::governingRevisionsOn($revisions, $day),
				PauseProjectionService::governingRevisionsOn($history, $day),
				$day
			);
		}
		self::assertSame($history, PauseHistory::of($history), 'a prepared history is not prepared again');
	}

	public function testRequestedAndRejectedRevisions_NeverGovern(): void {
		$requested = $this->revision(1, 1, Pause::STATE_REQUESTED, '2026-10-01');
		$rejected = $this->revision(2, 1, Pause::STATE_REJECTED, '2026-10-01');

		self::assertTrue(PauseHistory::of([$requested, $rejected])->isEmpty());
		self::assertFalse(PauseHistory::of([$requested, $this->revision(3, 1, Pause::STATE_CANCELLED, '2026-10-01')])->isEmpty());
	}

	/**
	 * Forty members, each with an absence that was entered, shortened,
	 * lengthened, deleted and entered again on later days.
	 *
	 * @return Pause[]
	 */
	private function longHistory(): array {
		$states = [Pause::STATE_ACKNOWLEDGED, Pause::STATE_ACKNOWLEDGED, Pause::STATE_ACKNOWLEDGED, Pause::STATE_CANCELLED, Pause::STATE_ACKNOWLEDGED];
		$revisions = [];
		// Newest revision first, so the grouping has to sort.
		for ($revision = self::REVISIONS; $revision >= 1; $revision--) {
			for ($group = 1; $group <= self::GROUPS; $group++) {
				$decided = RecurrenceCalculator::offsetDays('2026-09-20', $group % 7 + 6 * $revision);
				$revisions[] = $this->revision($group, $revision, $states[$revision - 1], $decided);
			}
		}
		return $revisions;
	}

	private function revision(int $group, int $revision, string $state, string $decidedOn): Pause {
		// A revision that counts how often its decision boundary is computed.
		$pause = new class extends Pause {
			public function decisionTime(): ?\DateTime {
				PauseHistoryTest::$decisionReads++;
				return parent::decisionTime();
			}
		};
		$pause->setHouseId(7);
		$pause->setPauseGroupId($group);
		$pause->setRevision($revision);
		$pause->setScope(Pause::SCOPE_PERSONAL);
		$pause->setSubjectWalletId($group);
		$pause->setState($state);
		$pause->setReasonCode(Pause::REASON_TRAVEL);
		$pause->setIsRetrospectiveIllness(false);
		$pause->setStartDate(new \DateTime(RecurrenceCalculator::offsetDays($decidedOn, $revision)));
		$pause->setEndDate(new \DateTime(RecurrenceCalculator::offsetDays($decidedOn, 4 + 3 * $revision)));
		$pause->setTimezone('Europe/Berlin');
		$pause->setCreatedAt(new \DateTime($decidedOn . ' 09:00:00'));
		$pause->setUpdatedAt(new \DateTime($decidedOn . ' 09:00:00'));
		return $pause;
	}
}
