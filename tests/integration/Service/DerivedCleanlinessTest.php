<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Service;

use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Db\RoomMapper;
use OCA\ChoreStrike\Db\RoomTaskMapper;
use OCA\ChoreStrike\Db\Task;
use OCA\ChoreStrike\Service\CompletionDateCommand;
use OCA\ChoreStrike\Service\CompletionService;
use OCA\ChoreStrike\Service\FloorService;
use OCA\ChoreStrike\Service\HouseService;
use OCA\ChoreStrike\Service\RoomCleanliness;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCA\ChoreStrike\Tests\Integration\Support\PinnedDay;
use OCA\ChoreStrike\Tests\Integration\Support\QueryCounter;
use OCP\DB\QueryBuilder\IQueryBuilder;

/**
 * Derived cleanliness against the real database (CS-PLAN-092 WP-B,
 * ADR-024): the room, floor and house figures every payload source
 * carries, the room of the completion aggregates after their own write,
 * and the constant cost of a read. The curve itself is pinned by
 * `CleanlinessServiceTest`.
 *
 * The fixture, today in the house's zone (UTC), weekly after completion:
 *  - Kitchen: one task a week past its first date and never done (0 %,
 *    priority 1) and one due today (50 %, priority 3): 37.5 %, dirty.
 *  - Bath: one task done today (100 %) and a private one that is long
 *    overdue and does not count: 100 %, clean.
 *  - Attic, alone on the upper floor: no task, no value.
 * The Kitchen needs cleaning: one of its tasks is past its due day.
 */
class DerivedCleanlinessTest extends IntegrationTestCase {
	private const OWNER = 'dcl_owner';
	private const HELPER = 'dcl_helper';

	private CompletionService $completions;
	private string $today;

	protected function setUp(): void {
		parent::setUp();
		$this->completions = \OC::$server->get(CompletionService::class);
		// The fixture days and every read of the test fall on one day (TECH-TEST-017).
		$this->today = PinnedDay::today();
	}

	private function day(int $offset): string {
		return (new \DateTime($this->today))->modify(sprintf('%+d days', $offset))->format('Y-m-d');
	}

	/** A weekly task mounted in a room with its first date; `$columns` override the definition. */
	private function mount(int $houseId, int $roomId, string $name, int $firstDateOffset, array $columns = []): int {
		$taskId = $this->createTask($houseId, $name, '', 3, 2);
		foreach ($columns as $column => $value) {
			$qb = $this->db->getQueryBuilder();
			$qb->update('chorestrike_tasks')
				->set($column, $qb->createNamedParameter($value))
				->where($qb->expr()->eq('id', $qb->createNamedParameter($taskId, IQueryBuilder::PARAM_INT)))
				->executeStatement();
		}
		return $this->assignTaskToRoom($taskId, $roomId, self::OWNER, $this->day($firstDateOffset) . ' 00:00:00');
	}

	/**
	 * @return array{houseId: int, ground: int, upper: int, kitchen: int, bath: int, attic: int, overdue: int, dueToday: int, done: int}
	 */
	private function household(): array {
		$houseId = $this->createHouse(self::OWNER, 'Cleanliness House');
		$this->addHouseMember($houseId, self::HELPER, 'Helper', 'member');
		$ground = $this->createFloor($houseId, 'Ground', 1);
		$upper = $this->createFloor($houseId, 'Upper', 2);
		$kitchen = $this->createRoom($houseId, $ground, 'Kitchen');
		$bath = $this->createRoom($houseId, $ground, 'Bath');
		$attic = $this->createRoom($houseId, $upper, 'Attic');

		$overdue = $this->mount($houseId, $kitchen, 'Mop', -7, ['priority' => 1]);
		$dueToday = $this->mount($houseId, $kitchen, 'Counters', 0, ['priority' => 3]);
		$done = $this->mount($houseId, $bath, 'Sink', 0);
		$this->mount($houseId, $bath, 'Private drawer', -30, ['visibility_type' => 'private']);
		$this->completeOccurrence($this->completions, $houseId, self::OWNER, $done);

		return compact('houseId', 'ground', 'upper', 'kitchen', 'bath', 'attic', 'overdue', 'dueToday', 'done');
	}

	private function house(int $houseId): \OCA\ChoreStrike\Db\House {
		return \OC::$server->get(HouseMapper::class)->find($houseId);
	}

	private function storedCleanliness(int $roomId): int {
		return (int)\OC::$server->get(RoomMapper::class)->find($roomId)->getCleanliness();
	}

	public function testRooms_CarryThePriorityWeightedMeanOfTheirCountedTasks(): void {
		$f = $this->household();

		$values = \OC::$server->get(RoomCleanliness::class)->readingsOf($this->house($f['houseId']))['values'];

		self::assertEqualsWithDelta(37.5, $values[$f['kitchen']], 1e-9, '(0 x 1 + 50 x 3) / 4');
		self::assertSame(100.0, $values[$f['bath']], 'the private task does not count');
		self::assertArrayNotHasKey($f['attic'], $values, 'a room without counted tasks has no value');
	}

	public function testFloorsWithRooms_CarryTheDerivedRoomValuesAndFloorFigures(): void {
		$f = $this->household();

		$floors = \OC::$server->get(FloorService::class)->getFloorsWithRooms($this->house($f['houseId']));

		self::assertSame([$f['ground'], $f['upper']], array_map(static fn (array $floor): int => $floor['floor']->getId(), $floors));
		$rooms = array_column($floors[0]['rooms'], 'cleanliness', 'id');
		self::assertSame([$f['kitchen'] => 38, $f['bath'] => 100], $rooms, 'rounded half up in the payload');
		self::assertSame(['totalRooms' => 2, 'averageCleanliness' => 69, 'roomsNeedingCleaning' => 1], $floors[0]['stats'], 'the mean of the unrounded 37.5 and 100');
		self::assertSame([$f['attic'] => null], array_column($floors[1]['rooms'], 'cleanliness', 'id'));
		self::assertSame(['totalRooms' => 1, 'averageCleanliness' => null, 'roomsNeedingCleaning' => 0], $floors[1]['stats']);
		foreach (array_merge($floors[0]['rooms'], $floors[1]['rooms']) as $room) {
			self::assertArrayNotHasKey('monsterCount', $room);
		}
		self::assertNotSame(38, $this->storedCleanliness($f['kitchen']), 'the stored cache is not what the payload shows');
	}

	public function testHouseStats_AreTheMeanOfTheRoomsWithAValue(): void {
		$f = $this->household();
		$this->actingAs(self::HELPER);

		$stats = \OC::$server->get(HouseService::class)->getHouseStats($this->house($f['houseId']));

		self::assertSame(
			['totalRooms' => 3, 'cleanRooms' => 1, 'dirtyRooms' => 1, 'roomsNeedingCleaning' => 1, 'houseHealth' => 69],
			$stats,
			'every member reads the same figures: the Attic counts as neither clean nor dirty'
		);
	}

	/**
	 * A room needs cleaning while a counted task is past its due day, also
	 * when its mean is clean (ADR-024 decision 4, D-092-27).
	 */
	public function testNeedingCleaning_CountsACleanRoomWithATaskPastItsDueDay(): void {
		$f = $this->household();
		// A day past its first date, priority 1: the Bath stays clean at (100 x 2 + 42.86) / 3 = 81 %.
		$this->mount($f['houseId'], $f['bath'], 'Mirror', -1, ['priority' => 1]);

		$stats = \OC::$server->get(HouseService::class)->getHouseStats($this->house($f['houseId']));
		$floors = \OC::$server->get(FloorService::class)->getFloorsWithRooms($this->house($f['houseId']));

		self::assertSame(
			['totalRooms' => 3, 'cleanRooms' => 1, 'dirtyRooms' => 1, 'roomsNeedingCleaning' => 2, 'houseHealth' => 59],
			$stats,
			'the dirty Kitchen and the clean Bath both have a task past its due day'
		);
		self::assertSame([$f['kitchen'] => 38, $f['bath'] => 81], array_column($floors[0]['rooms'], 'cleanliness', 'id'));
		self::assertSame(['totalRooms' => 2, 'averageCleanliness' => 59, 'roomsNeedingCleaning' => 2], $floors[0]['stats']);
		self::assertSame(['totalRooms' => 1, 'averageCleanliness' => null, 'roomsNeedingCleaning' => 0], $floors[1]['stats']);
	}

	/** The single-room read is scoped to the house it is asked for (defense in depth). */
	public function testRoomOfAnotherHouse_HasNoValueInThisHouse(): void {
		$f = $this->household();
		$otherHouseId = $this->createHouse(self::OWNER, 'Other Cleanliness House');
		$cleanliness = \OC::$server->get(RoomCleanliness::class);
		$kitchen = \OC::$server->get(RoomMapper::class)->find($f['kitchen']);

		self::assertSame(38, $cleanliness->payloadOf($this->house($f['houseId']), $kitchen)['cleanliness']);
		self::assertNull($cleanliness->payloadOf($this->house($otherHouseId), $kitchen)['cleanliness']);
		self::assertSame(['values' => [], 'pastDue' => [], 'lastDone' => []], $cleanliness->readingsOf($this->house($otherHouseId), $f['kitchen']));
	}

	/**
	 * BUG-SEC-005 (ADR-024 decision 8): the day a room was last cleaned
	 * follows only the work the whole household may see. A private and an
	 * owner-only completion stamp the room journal's cache, and no payload;
	 * a one-time task that ended with its work still names its day.
	 */
	public function testLastCleaned_FollowsOnlyTheWorkTheWholeHouseholdMaySee(): void {
		$f = $this->household();
		$private = $this->mount($f['houseId'], $f['kitchen'], 'Private shelf', 0, ['visibility_type' => Task::VISIBILITY_PRIVATE]);
		$ownerOnly = $this->mount($f['houseId'], $f['kitchen'], 'Fuse box', 0, ['visibility_type' => Task::VISIBILITY_ADMIN_ONLY]);
		$once = $this->mount($f['houseId'], $f['attic'], 'Clear out', 0, ['recurrence_mode' => Task::RECURRENCE_ONCE]);
		$done = [];
		foreach ([$private, $ownerOnly, $once] as $roomTaskId) {
			$done[$roomTaskId] = (int)$this->completeOccurrence($this->completions, $f['houseId'], self::OWNER, $roomTaskId)['completionId'];
		}
		// The day the work was stamped with, should the clock pass midnight meanwhile.
		$clearedOn = \OC::$server->get(\OCA\ChoreStrike\Db\CompletedTaskMapper::class)->find($done[$once])->getWorkDate()->format('Y-m-d');
		$rooms = \OC::$server->get(RoomMapper::class);
		self::assertNotNull($rooms->find($f['kitchen'])->getLastCleaned(), 'the journal stamps every completion');
		self::assertFalse((bool)\OC::$server->get(RoomTaskMapper::class)->find($once)->getIsActive(), 'the one-time task ended with its work');

		$this->actingAs(self::HELPER);
		$house = $this->house($f['houseId']);
		$floors = \OC::$server->get(FloorService::class)->getFloorsWithRooms($house);

		self::assertSame(
			[$f['kitchen'] => null, $f['bath'] => $this->today, $f['attic'] => $clearedOn],
			array_column(array_merge($floors[0]['rooms'], $floors[1]['rooms']), 'lastCleaned', 'id'),
			'the Kitchen saw private and owner-only work only; the Attic an ended one-time task'
		);
		$cleanliness = \OC::$server->get(RoomCleanliness::class);
		self::assertNull($cleanliness->payloadOf($house, $rooms->find($f['kitchen']))['lastCleaned'], 'the room of a command\'s answer carries the same day');
		self::assertSame($clearedOn, $cleanliness->payloadOf($house, $rooms->find($f['attic']))['lastCleaned']);
		self::assertNull($cleanliness->payloadOf($house, $rooms->find($f['attic']))['cleanliness'], 'an ended task counts for no cleanliness');
	}

	public function testHouseStats_HouseWithoutCountedTasks_HasNoHealth(): void {
		$houseId = $this->createHouse(self::OWNER, 'Empty Cleanliness House');
		$this->createRoom($houseId, $this->createFloor($houseId, 'Ground', 1), 'Kitchen');

		$stats = \OC::$server->get(HouseService::class)->getHouseStats($this->house($houseId));

		self::assertSame(['totalRooms' => 1, 'cleanRooms' => 0, 'dirtyRooms' => 0, 'roomsNeedingCleaning' => 0, 'houseHealth' => null], $stats);
	}

	public function testCompletionAggregates_AnswerTheRoomWithTheValueTheirWriteLeft(): void {
		$f = $this->household();
		$owner = \OC::$server->get(HouseUserMapper::class)->findByNextcloudUserId($f['houseId'], self::OWNER);

		// The overdue task done today: (100 x 1 + 50 x 3) / 4.
		$completed = $this->completeOccurrence($this->completions, $f['houseId'], self::OWNER, $f['overdue']);
		self::assertSame($f['kitchen'], $completed['room']['id']);
		self::assertSame(63, $completed['room']['cleanliness']);
		self::assertArrayNotHasKey('cleanlinessChange', $completed['rewards']);
		$completionId = (int)$completed['completionId'];
		$version = (int)$completed['rewards']['completion']['version'];

		// Moved two days back: 100 - 50 x 2 / 7 for that task.
		$moved = \OC::$server->get(CompletionDateCommand::class)
			->changeDate($f['houseId'], $owner, $completionId, $this->newCommandId(), $version, $this->day(-2));
		self::assertSame(59, $moved['room']['cleanliness'], '((100 - 100 / 7) x 1 + 50 x 3) / 4 = 58.9');
		$version = (int)$moved['rewards']['completion']['version'];

		// Who did it does not change the room.
		$attributed = $this->completions->attribute(
			$f['houseId'], $owner, $completionId, $this->newCommandId(), $version, [['userId' => self::HELPER, 'sharePct' => 100]], true, null
		);
		self::assertSame(59, $attributed['room']['cleanliness']);
		$version = (int)$attributed['rewards']['completion']['version'];

		// Undone: the task is a week past its first date again.
		$undone = $this->completions->undo($f['houseId'], $owner, $completionId, $this->newCommandId(), $version, 'not_done');
		self::assertSame(38, $undone['room']['cleanliness']);
		self::assertSame($f['kitchen'], $undone['room']['id']);
	}

	public function testRoomCommandPayload_NewRoomHasNoValueAndARoomWithTasksItsOwn(): void {
		$f = $this->household();
		$rooms = \OC::$server->get(RoomMapper::class);
		$cleanliness = \OC::$server->get(RoomCleanliness::class);
		$house = $this->house($f['houseId']);

		$kitchen = $cleanliness->payloadOf($house, $rooms->find($f['kitchen']));
		$attic = $cleanliness->payloadOf($house, $rooms->find($f['attic']));

		self::assertSame(38, $kitchen['cleanliness']);
		self::assertSame('Kitchen', $kitchen['name']);
		self::assertArrayHasKey('cleanliness', $attic);
		self::assertNull($attic['cleanliness']);
	}

	/**
	 * ADR-024 decision 6: a read costs the same for ten and for a hundred
	 * tasks: the room tasks that are not deleted, their definitions and two statements
	 * for their last valid completions. The floor read adds its floors and
	 * rooms, the statistics the house as well.
	 */
	public function testReads_CostTheSameForTenAndAHundredTasks(): void {
		$counts = [];
		foreach (['small' => 10, 'big' => 100] as $size => $tasks) {
			$houseId = $this->createHouse(self::OWNER, 'Budget House ' . $size);
			$floorId = $this->createFloor($houseId, 'Ground', 1);
			$roomIds = [$this->createRoom($houseId, $floorId, 'A'), $this->createRoom($houseId, $floorId, 'B')];
			$first = 0;
			for ($i = 0; $i < $tasks; $i++) {
				$roomTaskId = $this->mount($houseId, $roomIds[$i % 2], 'Task ' . $i, -($i % 5));
				$first = $first ?: $roomTaskId;
			}
			$this->completeOccurrence($this->completions, $houseId, self::OWNER, $first);
			$house = $this->house($houseId);

			$counter = QueryCounter::attach($this->db);
			try {
				$counter->mark();
				$values = \OC::$server->get(RoomCleanliness::class)->readingsOf($house)['values'];
				$counts[$size]['values'] = $counter->count();
				$counter->mark();
				\OC::$server->get(FloorService::class)->getFloorsWithRooms($house);
				$counts[$size]['floors'] = $counter->count();
				$counter->mark();
				\OC::$server->get(HouseService::class)->getHouseStats($house);
				$counts[$size]['stats'] = $counter->count();
			} finally {
				$counter->detach();
			}
			self::assertCount(2, $values, 'both rooms have a value');
		}

		self::assertSame($counts['small'], $counts['big'], 'the derivation is batched: Q(100) must equal Q(10)');
		self::assertSame(['values' => 4, 'floors' => 6, 'stats' => 5], $counts['big']);
	}
}
