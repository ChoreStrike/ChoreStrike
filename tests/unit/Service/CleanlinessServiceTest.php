<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCA\ChoreStrike\Db\CompletedTaskMapper;
use OCA\ChoreStrike\Db\RoomTask;
use OCA\ChoreStrike\Db\Task;
use OCA\ChoreStrike\Service\CleanlinessService;
use OCA\ChoreStrike\Service\CycleHistory;
use OCA\ChoreStrike\Service\RecurrenceCalculator;
use OCA\ChoreStrike\Service\WindowService;
use PHPUnit\Framework\TestCase;

/**
 * Derived cleanliness (CS-PLAN-092 WP-B, ADR-024): the curve of a task in
 * house-local days, which tasks count, and the means of a room, a floor
 * and the house. The expected values are frozen regression data.
 */
class CleanlinessServiceTest extends TestCase {
	private const ZONE = 'Europe/Berlin';

	private CleanlinessService $cleanliness;

	protected function setUp(): void {
		$calculator = new RecurrenceCalculator();
		$this->cleanliness = new CleanlinessService(new WindowService($calculator, $this->createMock(CompletedTaskMapper::class)), $calculator);
	}

	private function task(array $overrides = []): Task {
		$task = new Task();
		$task->setId($overrides['id'] ?? 7);
		$task->setSchedulingMode($overrides['mode'] ?? Task::SCHEDULING_DYNAMIC);
		$task->setFrequencyType($overrides['type'] ?? 'weekly');
		$task->setFrequencyValue($overrides['value'] ?? 1);
		$task->setRecurrenceMode($overrides['recurrence'] ?? Task::RECURRENCE_RECURRING);
		$task->setFlexDays($overrides['flex'] ?? 0);
		$task->setIsVoluntary($overrides['bonus'] ?? false);
		$task->setVisibilityType($overrides['visibility'] ?? Task::VISIBILITY_PUBLIC);
		$task->setPriority($overrides['priority'] ?? 2);
		if (isset($overrides['weekdays'])) {
			$task->setFixedScheduleDays(json_encode($overrides['weekdays']));
		}
		if (isset($overrides['monthDay'])) {
			$task->setFixedMonthDay($overrides['monthDay']);
		}
		if (isset($overrides['activeUntil'])) {
			$task->setActiveUntil(new \DateTime($overrides['activeUntil'] . ' 12:00:00', new \DateTimeZone(self::ZONE)));
		}
		return $task;
	}

	private function roomTask(string $anchor, array $overrides = []): RoomTask {
		$roomTask = new RoomTask();
		$roomTask->setId($overrides['id'] ?? 11);
		$roomTask->setTaskId($overrides['taskId'] ?? 7);
		$roomTask->setRoomId($overrides['roomId'] ?? 3);
		$roomTask->setIsActive($overrides['active'] ?? true);
		$roomTask->setCreatedAt(new \DateTime('2026-10-01 08:00:00 UTC'));
		$roomTask->setAnchorOn(new \DateTime($anchor));
		if (isset($overrides['sleepingSince'])) {
			$roomTask->setSleepingSince(new \DateTime($overrides['sleepingSince']));
		}
		if (isset($overrides['cycleKey'])) {
			$roomTask->setCycleKey($overrides['cycleKey']);
			$roomTask->setPostponeCount(1);
			$roomTask->setPostponeDays($overrides['postponeDays'] ?? 1);
		}
		return $roomTask;
	}

	private function value(RoomTask $roomTask, Task $task, ?CycleHistory $history, string $day): ?float {
		return $this->cleanliness->taskValue($roomTask, $task, $history, new \DateTimeZone(self::ZONE), new \DateTime($day . ' 10:00', new \DateTimeZone(self::ZONE)));
	}

	// ------------------------------------------------------------------
	// The curve of a task (decision 1)
	// ------------------------------------------------------------------

	public function testAfterCompletion_FallsToHalfOnTheDueDayAndToZeroOnTheNext(): void {
		// Weekly after completion, done on 1 December: due on the 8th, then on the 15th.
		$roomTask = $this->roomTask('2026-11-20');
		$history = new CycleHistory(5, '2026-12-01', 'c4');
		$task = $this->task();

		self::assertSame(100.0, $this->value($roomTask, $task, $history, '2026-12-01'));
		self::assertEqualsWithDelta(100 - 50 * 3 / 7, $this->value($roomTask, $task, $history, '2026-12-04'), 1e-9);
		self::assertSame(50.0, $this->value($roomTask, $task, $history, '2026-12-08'));
		self::assertEqualsWithDelta(50 - 50 * 3 / 7, $this->value($roomTask, $task, $history, '2026-12-11'), 1e-9);
		self::assertSame(0.0, $this->value($roomTask, $task, $history, '2026-12-15'));
		self::assertSame(0.0, $this->value($roomTask, $task, $history, '2026-12-28'), 'an overdue task stays at 0');
	}

	public function testAfterCompletion_FlexDaysAndPostponementDoNotEnterTheCurve(): void {
		$history = new CycleHistory(5, '2026-12-01', 'c4');
		$plain = $this->value($this->roomTask('2026-11-20'), $this->task(), $history, '2026-12-10');

		$flexible = $this->value($this->roomTask('2026-11-20'), $this->task(['flex' => 3]), $history, '2026-12-10');
		$postponed = $this->value($this->roomTask('2026-11-20', ['cycleKey' => 'c5', 'postponeDays' => 2]), $this->task(['flex' => 3]), $history, '2026-12-10');

		self::assertEqualsWithDelta(50 - 50 * 2 / 7, $plain, 1e-9);
		self::assertSame($plain, $flexible, 'the buffer lowers the value like any other day after the due day');
		self::assertSame($plain, $postponed, 'postponing moves the window, not the dirt');
	}

	public function testNeverDone_StartsOneRuleStepBeforeTheFirstDate(): void {
		// First date 10 December, weekly: c is the 3rd, X2 the 17th.
		$roomTask = $this->roomTask('2026-12-10');
		$task = $this->task();

		self::assertSame(100.0, $this->value($roomTask, $task, null, '2026-11-25'), 'capped at 100 before c');
		self::assertSame(100.0, $this->value($roomTask, $task, null, '2026-12-03'));
		self::assertSame(50.0, $this->value($roomTask, $task, null, '2026-12-10'));
		self::assertEqualsWithDelta(50 - 50 * 4 / 7, $this->value($roomTask, $task, null, '2026-12-14'), 1e-9);
		self::assertSame(0.0, $this->value($roomTask, $task, null, '2026-12-17'));
	}

	public function testFixedWeekdays_TheNextRuleDaysAreTheDueDays(): void {
		// Mondays and Thursdays; the Monday of 7 December was done on its day.
		$roomTask = $this->roomTask('2026-11-30');
		$task = $this->task(['mode' => Task::SCHEDULING_STATIC, 'weekdays' => ['monday', 'thursday']]);
		$history = new CycleHistory(5, '2026-12-07', 'd2026-12-07', '2026-12-07');

		self::assertSame(100.0, $this->value($roomTask, $task, $history, '2026-12-07'));
		self::assertEqualsWithDelta(100 - 50 / 3, $this->value($roomTask, $task, $history, '2026-12-08'), 1e-9);
		self::assertSame(50.0, $this->value($roomTask, $task, $history, '2026-12-10'));
		self::assertSame(25.0, $this->value($roomTask, $task, $history, '2026-12-12'));
		self::assertSame(0.0, $this->value($roomTask, $task, $history, '2026-12-14'));
		// The missed Thursday does not start the curve again.
		self::assertSame(0.0, $this->value($roomTask, $task, $history, '2026-12-18'));
	}

	public function testFixedNeverDone_TheFirstRuleDayIsTheDueDayAndMissedOnesDoNotRestartTheCurve(): void {
		// Mondays from Wednesday 18 November on, never done: X1 is Monday the 23rd, c the 16th, X2 the 30th.
		$roomTask = $this->roomTask('2026-11-18');
		$task = $this->task(['mode' => Task::SCHEDULING_STATIC, 'weekdays' => ['monday']]);

		self::assertEqualsWithDelta(100 - 50 * 2 / 7, $this->value($roomTask, $task, null, '2026-11-18'), 1e-9);
		self::assertSame(50.0, $this->value($roomTask, $task, null, '2026-11-23'));
		self::assertSame(0.0, $this->value($roomTask, $task, null, '2026-11-30'));
		// Three Mondays were missed by now: the task stays at 0.
		self::assertSame(0.0, $this->value($roomTask, $task, null, '2026-12-09'));
	}

	public function testFixedMonthDay_ClampedToTheMonthsLastDay(): void {
		// The 31st of every month; November's day is the 30th and was done on it.
		$roomTask = $this->roomTask('2026-10-01');
		$task = $this->task(['mode' => Task::SCHEDULING_STATIC, 'type' => 'monthly', 'monthDay' => 31]);
		$history = new CycleHistory(5, '2026-11-30', 'd2026-11-30', '2026-11-30');

		self::assertEqualsWithDelta(100 - 50 * 15 / 31, $this->value($roomTask, $task, $history, '2026-12-15'), 1e-9);
		self::assertSame(50.0, $this->value($roomTask, $task, $history, '2026-12-31'));
		self::assertSame(0.0, $this->value($roomTask, $task, $history, '2027-01-31'));
	}

	public function testFixed_AWakeDateAfterTheLastCompletionAnchorsTheCurve(): void {
		// Done in early November, asleep since, awake from 5 December: Monday the 7th is the first cycle.
		$roomTask = $this->roomTask('2026-12-05');
		$task = $this->task(['mode' => Task::SCHEDULING_STATIC, 'weekdays' => ['monday']]);
		$history = new CycleHistory(5, '2026-11-02', 'd2026-11-02', '2026-11-02');

		self::assertSame(100.0, $this->value($roomTask, $task, $history, '2026-11-30'));
		self::assertSame(50.0, $this->value($roomTask, $task, $history, '2026-12-07'));
	}

	public function testBoundedRule_TheLastCycleKeepsTheShapeAndCountsUntilItIsDone(): void {
		// Mondays until 8 December: the 7th is the last cycle (Q-092-08).
		$roomTask = $this->roomTask('2026-11-02');
		$task = $this->task(['mode' => Task::SCHEDULING_STATIC, 'weekdays' => ['monday'], 'activeUntil' => '2026-12-08']);
		$open = new CycleHistory(5, '2026-11-30', 'd2026-11-30', '2026-11-30');

		self::assertSame(50.0, $this->value($roomTask, $task, $open, '2026-12-07'));
		self::assertEqualsWithDelta(50 - 50 * 3 / 7, $this->value($roomTask, $task, $open, '2026-12-10'), 1e-9);

		$done = new CycleHistory(6, '2026-12-07', 'd2026-12-07', '2026-12-07');
		self::assertNull($this->value($roomTask, $task, $done, '2026-12-08'), 'no next cycle: the task does not count');

		$relative = $this->task(['activeUntil' => '2026-12-05']);
		self::assertNull($this->value($this->roomTask('2026-11-20'), $relative, new CycleHistory(5, '2026-12-01', 'c4'), '2026-12-02'));
	}

	// ------------------------------------------------------------------
	// Which tasks count (decision 2)
	// ------------------------------------------------------------------

	public function testTaskValue_TasksThatDoNotCount(): void {
		$history = new CycleHistory(5, '2026-12-01', 'c4');
		$day = '2026-12-04';

		self::assertNull($this->value($this->roomTask('2026-11-20', ['active' => false]), $this->task(), $history, $day));
		self::assertNull($this->value($this->roomTask('2026-11-20', ['sleepingSince' => '2026-12-02']), $this->task(), $history, $day));
		self::assertNull($this->value($this->roomTask('2026-11-20'), $this->task(['bonus' => true]), $history, $day));
		self::assertNull($this->value($this->roomTask('2026-11-20'), $this->task(['recurrence' => Task::RECURRENCE_ONCE]), null, $day));
		self::assertNull($this->value($this->roomTask('2026-11-20'), $this->task(['visibility' => Task::VISIBILITY_PRIVATE]), $history, $day));
		self::assertNull($this->value($this->roomTask('2026-11-20'), $this->task(['visibility' => Task::VISIBILITY_ADMIN_ONLY]), $history, $day));
	}

	// ------------------------------------------------------------------
	// Rooms, floors, the house (decisions 3 and 4)
	// ------------------------------------------------------------------

	public function testRoomValues_MeanWeightedByPriority_RoomsWithoutCountedTasksAreAbsent(): void {
		$tasks = [
			1 => $this->task(['id' => 1, 'priority' => 3]),
			2 => $this->task(['id' => 2, 'priority' => 1]),
			3 => $this->task(['id' => 3, 'visibility' => Task::VISIBILITY_PRIVATE]),
		];
		$roomTasks = [
			// Room 3: a high task done today (100) and a low one two weeks old (0).
			$this->roomTask('2026-11-20', ['id' => 21, 'taskId' => 1, 'roomId' => 3]),
			$this->roomTask('2026-11-20', ['id' => 22, 'taskId' => 2, 'roomId' => 3]),
			// Room 4 holds a private task only, room 5 a task whose definition is gone.
			$this->roomTask('2026-11-20', ['id' => 23, 'taskId' => 3, 'roomId' => 4]),
			$this->roomTask('2026-11-20', ['id' => 24, 'taskId' => 9, 'roomId' => 5]),
		];
		$histories = [
			21 => new CycleHistory(5, '2026-12-15', 'c4'),
			22 => new CycleHistory(6, '2026-12-01', 'c3'),
			23 => new CycleHistory(7, '2026-12-15', 'c2'),
		];

		$values = $this->cleanliness->roomValues($roomTasks, $tasks, $histories, new \DateTimeZone(self::ZONE), new \DateTime('2026-12-15 10:00', new \DateTimeZone(self::ZONE)));

		self::assertSame([3 => 75.0], $values);
	}

	public function testMean_LeavesOutWhatHasNoValue(): void {
		self::assertSame(60.0, CleanlinessService::mean([3 => 80.0, 4 => null, 5 => 40.0]));
		self::assertNull(CleanlinessService::mean([4 => null]));
		self::assertNull(CleanlinessService::mean([]));
	}

	public function testPercentAndThreshold_RoundHalfUp_CleanFromFiftyOnTheRoundedValue(): void {
		self::assertSame(50, CleanlinessService::percent(49.5));
		self::assertSame(49, CleanlinessService::percent(49.49));
		self::assertSame(100, CleanlinessService::percent(100.0));
		self::assertNull(CleanlinessService::percent(null));

		self::assertTrue(CleanlinessService::isClean(49.5), 'the shown 50 % is clean (Q-092-09)');
		self::assertFalse(CleanlinessService::isClean(49.49));
		self::assertNull(CleanlinessService::isClean(null), 'a room without a value is neither clean nor dirty');
	}
}
