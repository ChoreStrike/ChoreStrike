<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCA\ChoreStrike\Db\CompletedTaskMapper;
use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\Room;
use OCA\ChoreStrike\Db\RoomTask;
use OCA\ChoreStrike\Db\RoomTaskMapper;
use OCA\ChoreStrike\Db\Task;
use OCA\ChoreStrike\Db\TaskMapper;
use OCA\ChoreStrike\Service\CalendarService;
use OCA\ChoreStrike\Service\CleanlinessService;
use OCA\ChoreStrike\Service\RecurrenceCalculator;
use OCA\ChoreStrike\Service\RoomCleanliness;
use OCA\ChoreStrike\Service\WindowService;
use PHPUnit\Framework\TestCase;

/**
 * The derived cleanliness as the payloads carry it (CS-PLAN-092 WP-B,
 * ADR-024 decisions 3 to 6): one read per house or per room, the one room
 * payload and the figures of a floor and of the house. The curve itself is
 * pinned by {@see CleanlinessServiceTest}.
 */
class RoomCleanlinessTest extends TestCase {
	private const ZONE = 'Europe/Berlin';

	private RoomTaskMapper $roomTaskMapper;
	private TaskMapper $taskMapper;
	private CompletedTaskMapper $completedTaskMapper;
	private RoomCleanliness $roomCleanliness;
	private House $house;

	protected function setUp(): void {
		$this->roomTaskMapper = $this->createMock(RoomTaskMapper::class);
		$this->taskMapper = $this->createMock(TaskMapper::class);
		$this->completedTaskMapper = $this->createMock(CompletedTaskMapper::class);
		$calculator = new RecurrenceCalculator();
		$windows = new WindowService($calculator, $this->completedTaskMapper);
		$this->roomCleanliness = new RoomCleanliness(
			$this->roomTaskMapper,
			$this->taskMapper,
			$windows,
			new CleanlinessService($windows, $calculator),
			new CalendarService()
		);
		$this->house = new House();
		$this->house->setId(1);
		$this->house->setTimezone(self::ZONE);
	}

	private function task(int $id, string $visibility = Task::VISIBILITY_PUBLIC): Task {
		$task = new Task();
		$task->setId($id);
		$task->setSchedulingMode(Task::SCHEDULING_DYNAMIC);
		$task->setFrequencyType('weekly');
		$task->setFrequencyValue(1);
		$task->setRecurrenceMode(Task::RECURRENCE_RECURRING);
		$task->setFlexDays(0);
		$task->setIsVoluntary(false);
		$task->setVisibilityType($visibility);
		$task->setPriority(2);
		return $task;
	}

	private function roomTask(int $id, int $taskId, int $roomId): RoomTask {
		$roomTask = new RoomTask();
		$roomTask->setId($id);
		$roomTask->setTaskId($taskId);
		$roomTask->setRoomId($roomId);
		$roomTask->setIsActive(true);
		$roomTask->setCreatedAt(new \DateTime('2026-10-01 08:00:00 UTC'));
		$roomTask->setAnchorOn(new \DateTime('2026-11-20'));
		return $roomTask;
	}

	private function room(int $id): Room {
		$room = new Room();
		$room->setId($id);
		$room->setFloorId(1);
		$room->setName('Room ' . $id);
		// The stored caches of the room journal: no payload carries them.
		$room->setCleanliness(100);
		$room->setMonsterCount(4);
		$room->setLastCleaned(new \DateTime('2026-12-09 18:00:00 UTC'));
		return $room;
	}

	private function onDay(string $day): \DateTimeImmutable {
		return new \DateTimeImmutable($day . ' 10:00', new \DateTimeZone(self::ZONE));
	}

	/** Weekly after completion, done on 1 December: 100 − 50·3/7 three days later. */
	private function doneOnTheFirst(int $roomTaskId): array {
		return [$roomTaskId => ['id' => 5, 'workDay' => '2026-12-01', 'cycleKey' => 'c4', 'fixedCentre' => null]];
	}

	public function testReadingsOf_House_ReadsTheHouseOnceAndLeavesOutRoomsWithoutCountedTasks(): void {
		// Ended tasks are read too: their work is when a room was last cleaned.
		$this->roomTaskMapper->expects($this->once())->method('findByHouse')->with(1, false, null)
			->willReturn([$this->roomTask(11, 7, 3), $this->roomTask(12, 8, 4)]);
		$this->roomTaskMapper->expects($this->never())->method('findByRoomId');
		$this->taskMapper->expects($this->once())->method('findByIds')->with([7, 8])
			->willReturn([7 => $this->task(7), 8 => $this->task(8, Task::VISIBILITY_PRIVATE)]);
		$this->completedTaskMapper->expects($this->once())->method('findCycleAnchorsByRoomTasks')->with([11, 12])
			->willReturn($this->doneOnTheFirst(11));

		$readings = $this->roomCleanliness->readingsOf($this->house, null, $this->onDay('2026-12-04'));

		self::assertSame([3], array_keys($readings['values']), 'the room whose only task is private has no value');
		self::assertEqualsWithDelta(100 - 50 * 3 / 7, $readings['values'][3], 1e-9);
		self::assertSame([3 => '2026-12-01'], $readings['lastDone']);
	}

	/** Review of CS-PLAN-092 WP-E: the statistics read no day, so they leave the ended tasks unread. */
	public function testReadingsOf_ForTheFiguresAlone_ReadsOnlyTheActiveTasks(): void {
		$this->roomTaskMapper->expects($this->once())->method('findByHouse')->with(1, true, null)
			->willReturn([$this->roomTask(11, 7, 3)]);
		$this->taskMapper->method('findByIds')->willReturn([7 => $this->task(7)]);
		$this->completedTaskMapper->method('findCycleAnchorsByRoomTasks')->willReturn($this->doneOnTheFirst(11));

		$readings = $this->roomCleanliness->readingsOf($this->house, null, $this->onDay('2026-12-08'), false);

		self::assertSame([3 => 50.0], $readings['values']);
	}

	public function testReadingsOf_OneRoom_ReadsOnlyThatRoomOfTheHouse(): void {
		// Scoped to the house: a room of another house would have no room tasks here.
		$this->roomTaskMapper->expects($this->never())->method('findByRoomId');
		$this->roomTaskMapper->expects($this->once())->method('findByHouse')->with(1, false, 3)
			->willReturn([$this->roomTask(11, 7, 3)]);
		$this->taskMapper->method('findByIds')->willReturn([7 => $this->task(7)]);
		$this->completedTaskMapper->method('findCycleAnchorsByRoomTasks')->willReturn($this->doneOnTheFirst(11));

		$readings = $this->roomCleanliness->readingsOf($this->house, 3, $this->onDay('2026-12-08'));

		self::assertSame([3 => 50.0], $readings['values'], 'on the due day in the house timezone');
	}

	public function testReadingsOf_NamesTheRoomsWithATaskPastItsDueDay(): void {
		$this->roomTaskMapper->method('findByHouse')->willReturn([$this->roomTask(11, 7, 3), $this->roomTask(12, 8, 4)]);
		$this->taskMapper->method('findByIds')->willReturn([7 => $this->task(7), 8 => $this->task(8, Task::VISIBILITY_PRIVATE)]);
		$this->completedTaskMapper->method('findCycleAnchorsByRoomTasks')->willReturn($this->doneOnTheFirst(11));

		$onTheDueDay = $this->roomCleanliness->readingsOf($this->house, null, $this->onDay('2026-12-08'));
		$theDayAfter = $this->roomCleanliness->readingsOf($this->house, null, $this->onDay('2026-12-09'));

		self::assertSame(['values' => [3 => 50.0], 'pastDue' => [], 'lastDone' => [3 => '2026-12-01']], $onTheDueDay);
		self::assertSame([3], $theDayAfter['pastDue'], 'the private task of room 4, never done, does not count');
	}

	public function testReadingsOf_WithoutRoomTasks_StopsAfterTheFirstRead(): void {
		$this->roomTaskMapper->method('findByHouse')->willReturn([]);
		$this->taskMapper->expects($this->never())->method('findByIds');
		$this->completedTaskMapper->expects($this->never())->method('findCycleAnchorsByRoomTasks');

		self::assertSame(['values' => [], 'pastDue' => [], 'lastDone' => []], $this->roomCleanliness->readingsOf($this->house));
	}

	public function testPayload_CarriesTheRoundedDerivedValueInPlaceOfTheStoredCaches(): void {
		$payload = RoomCleanliness::payload($this->room(3), ['values' => [3 => 78.5, 4 => 12.0], 'pastDue' => [], 'lastDone' => [3 => '2026-12-02']]);

		self::assertSame(79, $payload['cleanliness'], 'rounded half up, not the stored 100');
		self::assertSame('2026-12-02', $payload['lastCleaned'], 'the derived day, not the stored instant of the journal');
		self::assertSame(3, $payload['id']);
		self::assertSame('Room 3', $payload['name']);
		self::assertArrayNotHasKey('monsterCount', $payload);
	}

	public function testPayload_RoomWithoutAValue_SendsNull(): void {
		$payload = RoomCleanliness::payload($this->room(9), ['values' => [3 => 78.5], 'pastDue' => [], 'lastDone' => [3 => '2026-12-02']]);

		self::assertArrayHasKey('cleanliness', $payload);
		self::assertNull($payload['cleanliness']);
		self::assertArrayHasKey('lastCleaned', $payload);
		self::assertNull($payload['lastCleaned'], 'the stored instant never reaches a payload');
	}

	public function testPayloadOf_ReadsTheRoomOfACommand(): void {
		$this->roomTaskMapper->expects($this->once())->method('findByHouse')->with(1, false, 3)->willReturn([]);

		$payload = $this->roomCleanliness->payloadOf($this->house, $this->room(3));

		self::assertNull($payload['cleanliness']);
		self::assertNull($payload['lastCleaned']);
	}

	public function testFigures_MeanOfTheRoomsWithAValueAndTheThresholdOnTheRoundedValue(): void {
		$rooms = [$this->room(1), $this->room(2), $this->room(3), $this->room(4)];

		// 49.5 rounds to 50 and is clean; 49.4 rounds to 49 and is dirty; room 4 has no value.
		// Rooms 1 and 3 have a task past its due day; room 9 is not among these rooms.
		$figures = RoomCleanliness::figures($rooms, ['values' => [1 => 90.0, 2 => 49.5, 3 => 49.4], 'pastDue' => [1, 3, 9]]);

		self::assertSame(['average' => 63, 'clean' => 2, 'dirty' => 1, 'pastDue' => 2], $figures);
	}

	public function testFigures_WithoutAnyValue_HasNoAverage(): void {
		$none = ['average' => null, 'clean' => 0, 'dirty' => 0, 'pastDue' => 0];

		self::assertSame($none, RoomCleanliness::figures([$this->room(1)], ['values' => [], 'pastDue' => []]));
		self::assertSame($none, RoomCleanliness::figures([], ['values' => [5 => 80.0], 'pastDue' => [5]]));
	}
}
