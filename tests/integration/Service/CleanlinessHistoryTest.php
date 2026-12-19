<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Service;

use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Db\RoomDayMapper;
use OCA\ChoreStrike\Service\CleanlinessHistoryService;
use OCA\ChoreStrike\Service\CompletionDateCommand;
use OCA\ChoreStrike\Service\CompletionService;
use OCA\ChoreStrike\Service\FloorService;
use OCA\ChoreStrike\Service\RoomService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCA\ChoreStrike\Tests\Integration\Support\PinnedDay;
use OCA\ChoreStrike\Tests\Integration\Support\QueryCounter;
use OCP\DB\QueryBuilder\IQueryBuilder;

/**
 * The cleanliness history against the real database (CS-PLAN-092 WP-S,
 * ADR-025): what the timeline pass stores for a day, that a past day
 * never changes, and what the chart reads, at a constant cost.
 *
 * The fixture, today in the house's zone (UTC), weekly after completion:
 *  - Kitchen: one task a week past its first date and never done (0 %,
 *    priority 1) and one due today (50 %, priority 3): 37.5 %.
 *  - Bath: one task done today: 100 %.
 *  - Attic, alone on the upper floor: no task, no value.
 */
class CleanlinessHistoryTest extends IntegrationTestCase {
	private const OWNER = 'clh_owner';

	private CleanlinessHistoryService $history;
	private RoomDayMapper $days;
	private CompletionService $completions;
	private string $today;

	protected function setUp(): void {
		parent::setUp();
		$this->history = \OC::$server->get(CleanlinessHistoryService::class);
		$this->days = \OC::$server->get(RoomDayMapper::class);
		$this->completions = \OC::$server->get(CompletionService::class);
		$this->today = PinnedDay::today();
	}

	private function day(int $offset): string {
		return (new \DateTime($this->today))->modify(sprintf('%+d days', $offset))->format('Y-m-d');
	}

	private function noon(int $offset): \DateTimeImmutable {
		return new \DateTimeImmutable($this->day($offset) . ' 12:00:00', new \DateTimeZone('UTC'));
	}

	private function mount(int $houseId, int $roomId, string $name, int $firstDateOffset, int $priority = 2): int {
		$taskId = $this->createTask($houseId, $name, '', 3, 2);
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_tasks')
			->set('priority', $qb->createNamedParameter($priority, IQueryBuilder::PARAM_INT))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($taskId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
		return $this->assignTaskToRoom($taskId, $roomId, self::OWNER, $this->day($firstDateOffset) . ' 00:00:00');
	}

	/** @return array{houseId: int, house: House, ground: int, upper: int, kitchen: int, bath: int, attic: int, overdue: int, done: int} */
	private function household(): array {
		$houseId = $this->createHouse(self::OWNER, 'History House');
		$ground = $this->createFloor($houseId, 'Ground', 1);
		$upper = $this->createFloor($houseId, 'Upper', 2);
		$kitchen = $this->createRoom($houseId, $ground, 'Kitchen');
		$bath = $this->createRoom($houseId, $ground, 'Bath');
		$attic = $this->createRoom($houseId, $upper, 'Attic');
		$overdue = $this->mount($houseId, $kitchen, 'Mop', -7, 1);
		$this->mount($houseId, $kitchen, 'Counters', 0, 3);
		$done = $this->mount($houseId, $bath, 'Sink', 0);
		$this->completeOccurrence($this->completions, $houseId, self::OWNER, $done);
		$house = \OC::$server->get(HouseMapper::class)->find($houseId);
		return compact('houseId', 'house', 'ground', 'upper', 'kitchen', 'bath', 'attic', 'overdue', 'done');
	}

	/** @return array<int, int> What is stored for today, by room. */
	private function storedToday(array $fixture): array {
		$stored = array_column($this->days->findSince($fixture['houseId'], $this->today), 'cleanliness', 'roomId');
		ksort($stored);
		return $stored;
	}

	/** @return list<array<string, mixed>> The stored rows of a day, by room. */
	private function rowsOf(int $houseId, string $dayKey): array {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select('room_id', 'day_key', 'cleanliness', 'recorded_at')->from('chorestrike_room_days')
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('day_key', $qb->createNamedParameter($dayKey)))
			->orderBy('room_id', 'ASC')
			->executeQuery();
		$rows = $result->fetchAll();
		$result->closeCursor();
		return $rows;
	}

	public function testFirstPassOfADay_StoresEveryRoomWithAValue_AndALaterOneWritesNothing(): void {
		$f = $this->household();

		self::assertSame(2, $this->history->record($f['house'], $this->noon(0)));
		self::assertSame([$f['kitchen'] => 3750, $f['bath'] => 10000], $this->storedToday($f), 'unrounded, in hundredths; the Attic has no value and no row');

		$counter = QueryCounter::attach($this->db);
		try {
			$counter->mark();
			$written = $this->history->record($f['house'], $this->noon(0));
			$statements = $counter->count();
		} finally {
			$counter->detach();
		}
		self::assertSame(0, $written, 'the curve moves by the day: without an event nothing differs');
		// Room tasks, definitions, two for the last valid completions, today's rows.
		self::assertSame(5, $statements);
	}

	public function testACompletion_ChangesTheRowOfItsRoomOnly(): void {
		$f = $this->household();
		$this->history->record($f['house'], $this->noon(0));
		$before = $this->rowsOf($f['houseId'], $this->today);

		// The overdue task done today: (100 x 1 + 50 x 3) / 4.
		$this->completeOccurrence($this->completions, $f['houseId'], self::OWNER, $f['overdue']);
		$later = $this->noon(0)->modify('+2 hours');

		$counter = QueryCounter::attach($this->db);
		try {
			$counter->mark();
			self::assertSame(1, $this->history->record($f['house'], $later));
			$statements = $counter->count();
		} finally {
			$counter->detach();
		}
		// The five reads of a pass and one update: a room with a row of today is not inserted first.
		self::assertSame(6, $statements);
		$after = $this->rowsOf($f['houseId'], $this->today);
		self::assertSame([$f['kitchen'] => 6250, $f['bath'] => 10000], $this->storedToday($f));
		self::assertSame($before[1], $after[1], 'the Bath keeps its row as the first pass wrote it');
		self::assertNotSame($before[0]['recorded_at'], $after[0]['recorded_at']);
	}

	public function testARoomThatLosesItsValue_LosesTodaysRow(): void {
		$f = $this->household();
		$this->history->record($f['house'], $this->noon(0));
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_room_tasks')
			->set('is_active', $qb->createNamedParameter(false, IQueryBuilder::PARAM_BOOL))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($f['done'], IQueryBuilder::PARAM_INT)))
			->executeStatement();

		self::assertSame(1, $this->history->record($f['house'], $this->noon(0)));
		self::assertSame([$f['kitchen'] => 3750], $this->storedToday($f));
	}

	/**
	 * A past day stays as its last pass left it: work logged today, and a
	 * correction that moves it to yesterday, change today's row only.
	 */
	public function testAPastDay_IsNeverWrittenAgain(): void {
		$f = $this->household();
		$this->history->record($f['house'], $this->noon(-1));
		$yesterday = $this->rowsOf($f['houseId'], $this->day(-1));
		self::assertCount(2, $yesterday);

		$owner = \OC::$server->get(HouseUserMapper::class)->findByNextcloudUserId($f['houseId'], self::OWNER);
		$completed = $this->completeOccurrence($this->completions, $f['houseId'], self::OWNER, $f['overdue']);
		\OC::$server->get(CompletionDateCommand::class)->changeDate(
			$f['houseId'], $owner, (int)$completed['completionId'], $this->newCommandId(), (int)$completed['rewards']['completion']['version'], $this->day(-1)
		);

		self::assertSame(2, $this->history->record($f['house'], $this->noon(0)), 'the first pass of today');
		self::assertSame($yesterday, $this->rowsOf($f['houseId'], $this->day(-1)), 'yesterday is history');
		// The task done "yesterday": 100 - 50 / 7 for it today.
		self::assertSame(6071, $this->storedToday($f)[$f['kitchen']], '((100 - 50 / 7) x 1 + 50 x 3) / 4 = 60.71');
	}

	public function testHistory_ReadsTheStoredDaysAndTodayLive(): void {
		$f = $this->household();
		$shed = $this->createRoom($f['houseId'], $f['ground'], 'Shed');
		$then = $this->noon(-3);
		$this->days->store($f['houseId'], $f['kitchen'], $this->day(-3), 2000, $then);
		$this->days->store($f['houseId'], $f['bath'], $this->day(-3), 8000, $then);
		$this->days->store($f['houseId'], $shed, $this->day(-3), 2000, $then);
		$this->days->store($f['houseId'], $f['kitchen'], $this->day(-1), 4050, $this->noon(-1));
		// A stale row of today: the read takes the live value instead.
		$this->days->store($f['houseId'], $f['kitchen'], $this->today, 100, $this->noon(0));
		$this->days->store($f['houseId'], $f['kitchen'], $this->day(-40), 9900, $this->noon(-40));
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_rooms')
			->set('deleted_at', $qb->createNamedParameter(new \DateTime(), IQueryBuilder::PARAM_DATE))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($shed, IQueryBuilder::PARAM_INT)))
			->executeStatement();

		$counter = QueryCounter::attach($this->db);
		try {
			$counter->mark();
			$view = $this->history->forHouse($f['house'], 4, $this->noon(0));
			$four = $counter->count();
			$counter->mark();
			$long = $this->history->forHouse($f['house'], 12, $this->noon(0));
			$twelve = $counter->count();
		} finally {
			$counter->detach();
		}

		// The first stored day of the house, also before the period: the history began on it.
		self::assertSame([4, $this->day(-27), $this->today, $this->day(-40)], [$view['weeks'], $view['from'], $view['to'], $view['firstDay']]);
		self::assertCount(28, $view['days']);
		self::assertSame($this->today, $view['days'][27]);
		$at = static fn (array $values, int $offset): ?int => $values[27 + $offset];
		$floors = array_column($view['floors'], 'values', 'id');
		$rooms = array_column($view['rooms'], 'values', 'id');
		self::assertSame([$f['kitchen'], $f['bath'], $f['attic']], array_column($view['rooms'], 'id'), 'the rooms that exist; the deleted one has no line');
		self::assertSame([$f['ground'], $f['ground'], $f['upper']], array_column($view['rooms'], 'floorId'));

		self::assertSame(40, $at($view['house'], -3), 'the house of a past day keeps the room that was deleted since: (20 + 80 + 20) / 3');
		self::assertSame(50, $at($floors[$f['ground']], -3), 'a floor follows the rooms it has now');
		self::assertNull($at($floors[$f['upper']], -3));
		self::assertSame([20, 80, null], [$at($rooms[$f['kitchen']], -3), $at($rooms[$f['bath']], -3), $at($rooms[$f['attic']], -3)]);
		self::assertSame([null, null, null], [$at($view['house'], -2), $at($floors[$f['ground']], -2), $at($rooms[$f['kitchen']], -2)], 'a day without a pass is a gap');
		self::assertSame([41, 41, null], [$at($view['house'], -1), $at($rooms[$f['kitchen']], -1), $at($rooms[$f['bath']], -1)], '40.5 rounds half up, like the live figures');
		self::assertSame([69, 38, 100], [$at($view['house'], 0), $at($rooms[$f['kitchen']], 0), $at($rooms[$f['bath']], 0)], 'today is the live value: (37.5 + 100) / 2');

		self::assertCount(84, $long['days']);
		self::assertSame($this->day(-40), $long['firstDay']);
		// The stored rows, the first stored day, the rooms, and the live read: room tasks, definitions, two for the last valid completions.
		self::assertSame(7, $four);
		self::assertSame($four, $twelve);
	}

	public function testHistory_OfAHouseWithoutStoredDays_HasTodayOnly(): void {
		$f = $this->household();
		// Today's rows do not start the history: today is the live value.
		$this->history->record($f['house'], $this->noon(0));

		$view = $this->history->forHouse($f['house'], 4, $this->noon(0));

		self::assertNull($view['firstDay']);
		self::assertSame(69, $view['house'][27]);
		self::assertSame(array_fill(0, 27, null), array_slice($view['house'], 0, 27));
	}

	public function testDeletingARoomAndAFloor_KeepsTheirPastDays(): void {
		$f = $this->household();
		$this->history->record($f['house'], $this->noon(-1));
		$this->days->store($f['houseId'], $f['attic'], $this->day(-1), 3000, $this->noon(-1));
		$this->history->record($f['house'], $this->noon(0));
		$yesterday = $this->rowsOf($f['houseId'], $this->day(-1));
		$before = $this->history->forHouse($f['house'], 4, $this->noon(0));

		$this->actingAs(self::OWNER);
		\OC::$server->get(RoomService::class)->deleteRoom($f['kitchen']);
		\OC::$server->get(FloorService::class)->deleteFloor($f['upper']);

		self::assertSame($yesterday, $this->rowsOf($f['houseId'], $this->day(-1)), 'the deletions keep the stored days of their rooms');
		$after = $this->history->forHouse($f['house'], 4, $this->noon(0));
		self::assertCount(3, $yesterday);
		self::assertSame($before['house'][26], $after['house'][26], 'the house of a past day stays what it was');
		self::assertSame([$f['bath']], array_column($after['rooms'], 'id'), 'only the rooms that exist have a line');
		self::assertSame([$f['ground']], array_column($after['floors'], 'id'));
	}
}
