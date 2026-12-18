<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Db;

use OCA\ChoreStrike\Db\CompletedTaskMapper;
use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Db\OccurrenceMemberMapper;
use OCA\ChoreStrike\Db\WorkShareMapper;
use OCA\ChoreStrike\Service\RecurrenceCalculator;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCA\ChoreStrike\Tests\Integration\Support\QueryCounter;
use OCA\ChoreStrike\Tests\Integration\Support\StoredTimelineFixtures;
use OCP\DB\QueryBuilder\IQueryBuilder;

/**
 * The batch reads of the recognition facts send their ids in chunks of
 * 500 (CS-PLAN-092 D-092-89): the weeks of a ranking period pass every
 * completion and occurrence of up to 12 weeks, and no list may reach the
 * 1000 entries Nextcloud logs an error for.
 */
class RecognitionBatchReadTest extends IntegrationTestCase {
	use StoredTimelineFixtures;

	private const DAYS = 501;

	public function testMoreIdsThanOneChunk_AreReadInTwoStatementsAndAllFound(): void {
		$houseId = $this->createHouse('rbr_owner', 'Batch Facts House');
		$owner = \OC::$server->get(HouseUserMapper::class)->findByNextcloudUserId($houseId, 'rbr_owner');
		$roomId = $this->createRoom($houseId, $this->createFloor($houseId, 'Ground', 1), 'Kitchen');
		$roomTaskId = $this->assignTaskToRoom($this->createTask($houseId, 'Chore'), $roomId, 'rbr_owner', '2025-01-01 00:00:00');
		$completionIds = [];
		$occurrenceIds = [];
		for ($i = 0; $i < self::DAYS; $i++) {
			$day = RecurrenceCalculator::offsetDays('2025-01-01', $i);
			$completionIds[] = $completionId = $this->insertCompletionRow($roomTaskId, (int)$owner->getId(), $day . ' 12:00:00');
			$this->insertShare($completionId, (int)$owner->getWalletId(), $day);
			$occurrenceIds[] = $occurrenceId = $this->insertStoredOccurrence($houseId, $roomTaskId, $day, ['completion_id' => $completionId]);
			$this->insertStoredMember($occurrenceId, (int)$owner->getWalletId());
		}

		[$completions, $completionReads] = $this->counted(fn (): array => \OC::$server->get(CompletedTaskMapper::class)->findValidByIds([...$completionIds, $completionIds[0]]));
		[$shares, $shareReads] = $this->counted(fn (): array => \OC::$server->get(WorkShareMapper::class)->findSelectedByCompletionIds($completionIds));
		[$members, $memberReads] = $this->counted(fn (): array => \OC::$server->get(OccurrenceMemberMapper::class)->findByOccurrenceIds($occurrenceIds));

		self::assertEqualsCanonicalizing($completionIds, array_keys($completions));
		self::assertEqualsCanonicalizing($completionIds, array_keys($shares));
		self::assertEqualsCanonicalizing($occurrenceIds, array_keys($members));
		self::assertSame([2, 2, 2], [$completionReads, $shareReads, $memberReads], 'one statement per chunk of 500');
	}

	public function testNoIds_ReadNothing(): void {
		[$completions, $completionReads] = $this->counted(fn (): array => \OC::$server->get(CompletedTaskMapper::class)->findValidByIds([]));
		[$shares, $shareReads] = $this->counted(fn (): array => \OC::$server->get(WorkShareMapper::class)->findSelectedByCompletionIds([]));
		[$members, $memberReads] = $this->counted(fn (): array => \OC::$server->get(OccurrenceMemberMapper::class)->findByOccurrenceIds([]));

		self::assertSame([[], [], []], [$completions, $shares, $members]);
		self::assertSame([0, 0, 0], [$completionReads, $shareReads, $memberReads]);
	}

	/** @return array{0: array, 1: int} The read's answer and its statements. */
	private function counted(callable $read): array {
		$counter = QueryCounter::attach($this->db);
		try {
			$counter->mark();
			$answer = $read();
			return [$answer, $counter->count()];
		} finally {
			$counter->detach();
		}
	}

	private function insertShare(int $completionId, int $walletId, string $day): void {
		$qb = $this->db->getQueryBuilder();
		$qb->insert('chorestrike_work_shares')
			->values([
				'completion_id' => $qb->createNamedParameter($completionId, IQueryBuilder::PARAM_INT),
				'allocation_revision' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
				'wallet_id' => $qb->createNamedParameter($walletId, IQueryBuilder::PARAM_INT),
				'share_pct' => $qb->createNamedParameter(100, IQueryBuilder::PARAM_INT),
				'energy_minor' => $qb->createNamedParameter(300, IQueryBuilder::PARAM_INT),
				'coin_minor' => $qb->createNamedParameter(3000, IQueryBuilder::PARAM_INT),
				'created_at' => $qb->createNamedParameter($day . ' 12:00:00'),
			])
			->executeStatement();
	}
}
