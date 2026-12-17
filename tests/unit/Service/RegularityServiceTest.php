<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCA\ChoreStrike\Db\CycleMapper;
use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\HouseUser;
use OCA\ChoreStrike\Db\Room;
use OCA\ChoreStrike\Db\RoomTask;
use OCA\ChoreStrike\Db\Task;
use OCA\ChoreStrike\Service\CalendarService;
use OCA\ChoreStrike\Service\RegularityService;
use OCA\ChoreStrike\Service\RoomTaskList;
use OCA\ChoreStrike\Service\RoomTaskReadService;
use OCA\ChoreStrike\Service\TaskCategoryService;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The definitions of the household statistics (FEAT-UX-058, CS-PLAN-092
 * WP-D; `docs/concepts/household-statistics.md`): how a closed cycle
 * ended, which period is read, and that a viewer's task and category
 * figures hold the visible tasks only. Which cycles close in a period is
 * the mapper's read, pinned on the real database by `RegularityTest`.
 */
class RegularityServiceTest extends TestCase {
	private const NOW = '2026-12-17 10:00:00';

	private CycleMapper&MockObject $cycleMapper;
	private RoomTaskReadService&MockObject $roomTaskReads;
	private RegularityService $service;

	protected function setUp(): void {
		parent::setUp();
		$this->cycleMapper = $this->createMock(CycleMapper::class);
		$this->roomTaskReads = $this->createMock(RoomTaskReadService::class);
		$categories = $this->createMock(TaskCategoryService::class);
		$categories->method('getList')->willReturn(['revision' => 1, 'items' => [
			['key' => 'kitchen', 'label' => null], ['key' => 'cleaning', 'label' => null], ['key' => 'other', 'label' => null],
		]]);
		$categories->method('keyOrOther')->willReturnCallback(static fn (string $key): string => in_array($key, ['kitchen', 'cleaning'], true) ? $key : 'other');
		$calendar = $this->createMock(CalendarService::class);
		$calendar->method('getTimeZone')->willReturn(new \DateTimeZone('Europe/Berlin'));
		$this->service = new RegularityService($this->cycleMapper, $this->roomTaskReads, $categories, $calendar);
	}

	private static function house(?string $cyclesFrom = '2026-11-24'): House {
		$house = new House();
		$house->setId(7);
		$house->setCyclesFrom($cyclesFrom === null ? null : new \DateTime($cyclesFrom . ' 00:00:00 UTC'));
		return $house;
	}

	private static function now(): \DateTimeImmutable {
		return new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC'));
	}

	/** A done cycle with the window `[start, end]` and the work day of its completion. */
	private static function done(int $roomTaskId, string $start, string $end, string $doneOn, string $class = 'on_time'): array {
		return ['roomTaskId' => $roomTaskId, 'startOn' => $start, 'endOn' => $end, 'outcome' => 'done', 'completionClass' => $class, 'doneOn' => $doneOn];
	}

	private static function missed(int $roomTaskId, string $start, string $end): array {
		return ['roomTaskId' => $roomTaskId, 'startOn' => $start, 'endOn' => $end, 'outcome' => 'missed', 'completionClass' => null, 'doneOn' => null];
	}

	/** @return array{roomTask: RoomTask, task: Task, room: Room} */
	private static function row(int $roomTaskId, string $name, string $category, string $roomName = 'Kitchen'): array {
		$roomTask = new RoomTask();
		$roomTask->setId($roomTaskId);
		$task = new Task();
		$task->setId($roomTaskId + 100);
		$task->setName($name);
		$task->setCategory($category);
		$room = new Room();
		$room->setId(3);
		$room->setName($roomName);
		return ['roomTask' => $roomTask, 'task' => $task, 'room' => $room];
	}

	/** The viewer sees exactly these rows. */
	private function visible(array $rows): void {
		$this->roomTaskReads->method('getHouseRoomTasks')->willReturn(new RoomTaskList([], []));
		$this->roomTaskReads->method('rowsOf')->willReturn($rows);
	}

	public static function outcomes(): array {
		// The window 2026-12-08 to 2026-12-12 has its due day on the 10th.
		return [
			'done before the window' => [self::done(1, '2026-12-08', '2026-12-12', '2026-12-05'), 'byDueDay'],
			'done on the due day' => [self::done(1, '2026-12-08', '2026-12-12', '2026-12-10'), 'byDueDay'],
			'done the day after the due day' => [self::done(1, '2026-12-08', '2026-12-12', '2026-12-11'), 'inBuffer'],
			'done on the last day of the window' => [self::done(1, '2026-12-08', '2026-12-12', '2026-12-12'), 'inBuffer'],
			'done after the window ended' => [self::done(1, '2026-12-08', '2026-12-12', '2026-12-13', 'late'), 'late'],
			'late for a window from long ago' => [self::done(1, '2026-10-01', '2026-10-05', '2026-12-16', 'late'), 'late'],
			'a window of one day is its due day' => [self::done(1, '2026-12-10', '2026-12-10', '2026-12-10'), 'byDueDay'],
			'a postponed window keeps its middle' => [self::done(1, '2026-12-11', '2026-12-17', '2026-12-14'), 'byDueDay'],
			'a row from before the derived classes' => [self::done(1, '2026-12-08', '2026-12-12', '2026-12-09', 'agreed'), 'byDueDay'],
			'missed' => [self::missed(1, '2026-12-01', '2026-12-05'), 'missed'],
		];
	}

	/** @dataProvider outcomes */
	public function testOutcomeOf_FollowsTheDefinitions(array $cycle, string $expected): void {
		$this->assertSame($expected, RegularityService::outcomeOf($cycle));
	}

	public function testForViewer_RefusesAnotherPeriod(): void {
		$this->cycleMapper->expects($this->never())->method('findClosedSince');

		$this->expectException(\InvalidArgumentException::class);
		$this->service->forViewer(self::house(), new HouseUser(), 8, self::now());
	}

	public function testForViewer_CoversTheDaysThatEndToday(): void {
		$this->cycleMapper->expects($this->exactly(2))->method('findClosedSince')
			->willReturnCallback(function (int $houseId, string $fromKey, \DateTimeInterface $fromInstant): array {
				$this->assertSame(7, $houseId);
				// The first day begins in the zone of the house.
				$this->assertSame($fromKey . ' 00:00:00 Europe/Berlin', $fromInstant->format('Y-m-d H:i:s e'));
				return [];
			});

		$four = $this->service->forViewer(self::house('2026-01-01'), new HouseUser(), 4, self::now());
		$twelve = $this->service->forViewer(self::house('2026-01-01'), new HouseUser(), 12, self::now());

		$this->assertSame(['weeks' => 4, 'from' => '2026-11-20', 'to' => '2026-12-17', 'tasks' => [], 'categories' => []], $four);
		$this->assertSame('2026-09-25', $twelve['from']);
		$this->assertSame(12, $twelve['weeks']);
	}

	public function testForViewer_StartsNoEarlierThanTheDerivedModel(): void {
		$this->cycleMapper->method('findClosedSince')->willReturn([]);

		$this->assertSame('2026-11-24', $this->service->forViewer(self::house(), new HouseUser(), 12, self::now())['from']);
		$this->assertSame('2026-11-24', $this->service->forViewer(self::house(), new HouseUser(), 4, self::now())['from']);
		$this->assertSame('2026-11-20', $this->service->forViewer(self::house(null), new HouseUser(), 4, self::now())['from']);
	}

	public function testForViewer_WithoutClosedCycles_ReadsNoTask(): void {
		$this->cycleMapper->method('findClosedSince')->willReturn([]);
		$this->roomTaskReads->expects($this->never())->method('getHouseRoomTasks');

		$this->assertSame([], $this->service->forViewer(self::house(), new HouseUser(), 4, self::now())['tasks']);
	}

	public function testForViewer_CountsPerTask_TheLeastRegularFirst(): void {
		$this->cycleMapper->method('findClosedSince')->willReturn([
			self::done(1, '2026-12-08', '2026-12-12', '2026-12-09'),
			self::done(1, '2026-12-01', '2026-12-05', '2026-12-04'),
			self::done(1, '2026-11-24', '2026-11-28', '2026-12-02', 'late'),
			self::missed(1, '2026-11-24', '2026-11-28'),
			self::done(2, '2026-12-08', '2026-12-12', '2026-12-08'),
			self::done(2, '2026-12-01', '2026-12-05', '2026-12-03'),
			self::missed(3, '2026-12-01', '2026-12-05'),
			self::missed(3, '2026-12-08', '2026-12-12'),
			self::missed(4, '2026-12-08', '2026-12-12'),
		]);
		$this->visible([self::row(1, 'Dishes', 'kitchen'), self::row(2, 'Windows', 'cleaning', 'Hall'), self::row(3, 'Bins', 'cleaning'), self::row(4, 'Attic', 'cleaning'), self::row(5, 'Never closed', 'cleaning')]);

		$tasks = $this->service->forViewer(self::house(), new HouseUser(), 4, self::now())['tasks'];

		// Nothing by the due day first, the task with more closed cycles ahead; then by share.
		$this->assertSame(['Bins', 'Attic', 'Dishes', 'Windows'], array_column($tasks, 'name'));
		$this->assertSame([
			'roomTaskId' => 1, 'name' => 'Dishes', 'roomId' => 3, 'roomName' => 'Kitchen', 'category' => 'kitchen',
			'closed' => 4, 'byDueDay' => 1, 'inBuffer' => 1, 'late' => 1, 'missed' => 1,
		], $tasks[2]);
		$this->assertSame(['roomName' => 'Hall', 'closed' => 2, 'byDueDay' => 2], array_intersect_key($tasks[3], ['closed' => 0, 'byDueDay' => 0, 'roomName' => 0]));
	}

	public function testForViewer_SumsTheCategoriesInTheOrderOfTheHouseholdList(): void {
		$this->cycleMapper->method('findClosedSince')->willReturn([
			self::done(1, '2026-12-08', '2026-12-12', '2026-12-09'),
			self::missed(1, '2026-12-01', '2026-12-05'),
			self::done(2, '2026-12-08', '2026-12-12', '2026-12-11'),
			self::done(3, '2026-12-08', '2026-12-12', '2026-12-14', 'late'),
			self::done(4, '2026-12-08', '2026-12-12', '2026-12-08'),
		]);
		$this->visible([self::row(1, 'Bins', 'cleaning'), self::row(2, 'Floor', 'cleaning'), self::row(3, 'Pets', 'retired'), self::row(4, 'Dishes', 'kitchen')]);

		$categories = $this->service->forViewer(self::house(), new HouseUser(), 4, self::now())['categories'];

		$this->assertSame([
			['key' => 'kitchen', 'closed' => 1, 'byDueDay' => 1, 'inBuffer' => 0, 'late' => 0, 'missed' => 0],
			['key' => 'cleaning', 'closed' => 3, 'byDueDay' => 1, 'inBuffer' => 1, 'late' => 0, 'missed' => 1],
			// A key the list no longer holds counts as Other.
			['key' => 'other', 'closed' => 1, 'byDueDay' => 0, 'inBuffer' => 0, 'late' => 1, 'missed' => 0],
		], $categories);
	}

	public function testForViewer_OrdersEqualTasksByNameWhateverTheCase(): void {
		$this->cycleMapper->method('findClosedSince')->willReturn([
			self::missed(1, '2026-12-01', '2026-12-05'),
			self::missed(2, '2026-12-01', '2026-12-05'),
			self::missed(3, '2026-12-01', '2026-12-05'),
		]);
		$this->visible([self::row(1, 'Zimmer lüften', 'cleaning'), self::row(2, 'bad putzen', 'cleaning'), self::row(3, 'Abfall', 'cleaning')]);

		$tasks = $this->service->forViewer(self::house(), new HouseUser(), 4, self::now())['tasks'];

		$this->assertSame(['Abfall', 'bad putzen', 'Zimmer lüften'], array_column($tasks, 'name'));
	}

	/** A hidden task is in no row and in no category figure. */
	public function testForViewer_LeavesOutWhatTheViewerMayNotSee(): void {
		$this->cycleMapper->method('findClosedSince')->willReturn([
			self::done(1, '2026-12-08', '2026-12-12', '2026-12-09'),
			self::missed(9, '2026-12-01', '2026-12-05'),
			self::missed(9, '2026-12-08', '2026-12-12'),
		]);
		$viewer = new HouseUser();
		$list = new RoomTaskList([new RoomTask()], []);
		// The read every task list uses, inactive tasks included.
		$this->roomTaskReads->expects($this->once())->method('getHouseRoomTasks')->with(7, $viewer, false)->willReturn($list);
		$this->roomTaskReads->expects($this->once())->method('rowsOf')->with($list)->willReturn([self::row(1, 'Bins', 'cleaning')]);

		$view = $this->service->forViewer(self::house(), $viewer, 4, self::now());

		$this->assertSame([1], array_column($view['tasks'], 'roomTaskId'));
		$this->assertSame([['key' => 'cleaning', 'closed' => 1, 'byDueDay' => 1, 'inBuffer' => 0, 'late' => 0, 'missed' => 0]], $view['categories']);
	}
}
