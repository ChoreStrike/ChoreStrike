<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Db;

use OCA\ChoreStrike\Db\CompletedTask;
use OCA\ChoreStrike\Service\WeeklyGoalService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCP\DB\QueryBuilder\IQueryBuilder;

/**
 * The weekly goal follows the week a cycle's window ends
 * in and counts only work classified on time (ADR-021 decision 5).
 */
class WeekWindowBoundaryTest extends IntegrationTestCase {
	/**
	 * WeeklyGoalProgress_PlannedWeekCountsOnTimeButNotLateWork
	 */
	public function testWeeklyGoalProgress_PlannedWeekCountsOnTimeButNotLateWork(): void {
		$houseId = $this->createHouse('week_owner2', 'Window House 2');
		$this->addHouseMember($houseId, 'week_member2', 'Member 2', 'member');
		$floorId = $this->createFloor($houseId, 'Ground Floor', 1);
		$roomId = $this->createRoom($houseId, $floorId, 'Kitchen');
		$house = \OC::$server->get(\OCA\ChoreStrike\Db\HouseMapper::class)->find($houseId);
		$calendar = \OC::$server->get(\OCA\ChoreStrike\Service\CalendarService::class);
		$weekStart = $calendar->weekStart(new \DateTime(), $calendar->getTimeZone($house));
		$midWeek = (clone $weekStart)->modify('+2 days');
		$previousMidWeek = (clone $midWeek)->modify('-7 days');
		$onTimeTaskId = $this->createTask($houseId, 'This week chore');
		$onTimeRoomTaskId = $this->assignTaskToRoom($onTimeTaskId, $roomId, 'week_member2', $midWeek->format('Y-m-d H:i:s'));
		$lateTaskId = $this->createTask($houseId, 'Past week chore');
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_tasks')
			->set('recurrence_mode', $qb->createNamedParameter('once'))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($lateTaskId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
		$lateRoomTaskId = $this->assignTaskToRoom($lateTaskId, $roomId, 'week_member2', $previousMidWeek->format('Y-m-d H:i:s'));
		$member = \OC::$server->get(\OCA\ChoreStrike\Db\HouseUserMapper::class)
			->findByNextcloudUserId($houseId, 'week_member2');
		$wallets = [(int)$member->getWalletId()];
		$midKey = $midWeek->format('Y-m-d');
		$previousKey = $previousMidWeek->format('Y-m-d');
		$workAt = $midWeek->format('Y-m-d 12:00:00');

		$this->insertClosedCycle($houseId, $onTimeRoomTaskId, $midKey, $midKey, $wallets, $this->insertCompletionRow($onTimeRoomTaskId, $member->getId(), $workAt));
		$this->insertClosedCycle($houseId, $lateRoomTaskId, $previousKey, $previousKey, $wallets, $this->insertCompletionRow($lateRoomTaskId, $member->getId(), $workAt), CompletedTask::CLASS_LATE);

		$goal = \OC::$server->get(WeeklyGoalService::class);
		$reference = (clone $midWeek)->modify('+1 day');
		$current = $goal->progressForWeek($house, $reference);
		$previous = $goal->progressForPlannedWeek($house, (clone $weekStart)->modify('-7 days')->format('Y-m-d'), $reference);
		self::assertSame(1, $current['dueCount'], 'only the cycle whose window ends this week is due this week');
		self::assertSame(1, $current['completedCount'], 'its off-boundary, on-time work counts once');
		self::assertSame(1, $previous['dueCount'], 'the older cycle stays in the week its window ended');
		self::assertSame(0, $previous['completedCount'], 'late work does not repair last week or move to this week');
		self::assertTrue($current['provisional']);
		self::assertFalse($current['achieved'], 'the current week has not finalized');
	}
}
