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

	/** The value of one task: a room that holds it alone reads exactly that value, null when it does not count. */
	private function value(RoomTask $roomTask, Task $task, ?CycleHistory $history, string $day): ?float {
		$readings = $this->cleanliness->roomReadings(
			[$roomTask],
			[(int)$task->getId() => $task],
			$history === null ? [] : [(int)$roomTask->getId() => $history],
			new \DateTimeZone(self::ZONE),
			new \DateTime($day . ' 10:00', new \DateTimeZone(self::ZONE))
		);
		return $readings['values'][(int)$roomTask->getRoomId()] ?? null;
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

	public function testBoundedRule_AfterCompletion_TheDueDayAfterTheLastCycleIsOneStepOn(): void {
		// Weekly after completion until 10 December, done on the 1st: the 8th is the
		// last cycle, and X2 is the 15th as if the rule went on (Q-092-08).
		$roomTask = $this->roomTask('2026-11-20');
		$task = $this->task(['activeUntil' => '2026-12-10']);
		$history = new CycleHistory(5, '2026-12-01', 'c4');

		self::assertSame(50.0, $this->value($roomTask, $task, $history, '2026-12-08'));
		self::assertEqualsWithDelta(50 - 50 * 3 / 7, $this->value($roomTask, $task, $history, '2026-12-11'), 1e-9);
		self::assertSame(0.0, $this->value($roomTask, $task, $history, '2026-12-15'));
	}

	public function testAfterCompletion_AWakeDateAfterTheLastCompletionAnchorsTheCurve(): void {
		// Done on 2 November, asleep since, awake from 5 December: the cycle hangs
		// on that day, c is one week before it and X2 one week after.
		$roomTask = $this->roomTask('2026-12-05');
		$task = $this->task();
		$history = new CycleHistory(5, '2026-11-02', 'c4');

		self::assertSame(100.0, $this->value($roomTask, $task, $history, '2026-11-28'));
		self::assertEqualsWithDelta(100 - 50 * 2 / 7, $this->value($roomTask, $task, $history, '2026-11-30'), 1e-9);
		self::assertSame(50.0, $this->value($roomTask, $task, $history, '2026-12-05'));
		self::assertSame(0.0, $this->value($roomTask, $task, $history, '2026-12-12'));
	}

	public function testFixed_DoneAfterItsRuleDay_TheCurveStartsOnTheDayOfTheWork(): void {
		// Mondays and Thursdays with a buffer day; Monday the 7th was done on
		// Tuesday: c is the 8th, X1 Thursday the 10th, X2 Monday the 14th.
		$roomTask = $this->roomTask('2026-11-30');
		$task = $this->task(['mode' => Task::SCHEDULING_STATIC, 'weekdays' => ['monday', 'thursday'], 'flex' => 1]);
		$history = new CycleHistory(5, '2026-12-08', 'd2026-12-07', '2026-12-07');

		self::assertSame(100.0, $this->value($roomTask, $task, $history, '2026-12-08'));
		self::assertSame(75.0, $this->value($roomTask, $task, $history, '2026-12-09'));
		self::assertSame(50.0, $this->value($roomTask, $task, $history, '2026-12-10'));
		self::assertSame(37.5, $this->value($roomTask, $task, $history, '2026-12-11'));
		self::assertSame(0.0, $this->value($roomTask, $task, $history, '2026-12-14'));
	}

	public function testFixedDaily_DoneOnTheNextRuleDay_TheStepFromTheWorkToTheDueDayIsEmpty(): void {
		// Every day with a buffer day; Monday the 7th was done on Tuesday, which
		// is the next due day itself (c = X1): Tuesday's own cycle is still
		// open, and Wednesday is the due day after it. Nothing divides by zero.
		$roomTask = $this->roomTask('2026-11-30');
		$everyDay = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];
		$task = $this->task(['mode' => Task::SCHEDULING_STATIC, 'weekdays' => $everyDay, 'flex' => 1]);
		$history = new CycleHistory(5, '2026-12-08', 'd2026-12-07', '2026-12-07');

		self::assertSame(100.0, $this->value($roomTask, $task, $history, '2026-12-08'));
		self::assertSame(0.0, $this->value($roomTask, $task, $history, '2026-12-09'));
	}

	public function testFixed_AnAnchorOnTheDayAfterTheFulfilledRuleDay_LeavesTheCompletionAsTheStart(): void {
		// Mondays and Thursdays; Monday the 7th was done on its day.
		$task = $this->task(['mode' => Task::SCHEDULING_STATIC, 'weekdays' => ['monday', 'thursday']]);
		$history = new CycleHistory(5, '2026-12-07', 'd2026-12-07', '2026-12-07');

		// An anchor on the 8th does not lie after the day the walk starts from
		// anyway: the completion anchors the curve (c the 7th, X1 the 10th).
		self::assertEqualsWithDelta(100 - 50 / 3, $this->value($this->roomTask('2026-12-08'), $task, $history, '2026-12-08'), 1e-9);
		// An anchor on the 9th was set after it: c is one step before Thursday the 10th, the 6th.
		self::assertSame(62.5, $this->value($this->roomTask('2026-12-09'), $task, $history, '2026-12-09'));
	}

	// ------------------------------------------------------------------
	// Which tasks count (decision 2)
	// ------------------------------------------------------------------

	public function testTasksThatDoNotCount_HaveNoValue(): void {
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

	public function testRoomReadings_MeanWeightedByPriority_RoomsWithoutCountedTasksAreAbsent(): void {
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

		$readings = $this->cleanliness->roomReadings($roomTasks, $tasks, $histories, new \DateTimeZone(self::ZONE), new \DateTime('2026-12-15 10:00', new \DateTimeZone(self::ZONE)));

		self::assertSame(
			['values' => [3 => 75.0], 'pastDue' => [3], 'lastDone' => [3 => '2026-12-15']],
			$readings,
			'the private task of room 4 is neither a value nor past due, and its work is not when the room was last cleaned'
		);
	}

	/**
	 * Decision 7 (BUG-SEC-005): a room was last cleaned on the latest work
	 * day among its tasks that the whole household may see — whatever their
	 * kind, also when they have ended; private and owner-only work never
	 * moves that day.
	 */
	public function testRoomReadings_LastDone_FollowsOnlyTheWorkTheWholeHouseholdMaySee(): void {
		$tasks = [
			1 => $this->task(['id' => 1]),
			2 => $this->task(['id' => 2, 'visibility' => Task::VISIBILITY_PRIVATE]),
			3 => $this->task(['id' => 3, 'visibility' => Task::VISIBILITY_ADMIN_ONLY]),
			4 => $this->task(['id' => 4, 'recurrence' => Task::RECURRENCE_ONCE]),
			5 => $this->task(['id' => 5, 'bonus' => true]),
		];
		$roomTasks = [
			// Room 3: public work on the 2nd, private on the 9th, owner-only on the 10th.
			$this->roomTask('2026-11-20', ['id' => 21, 'taskId' => 1, 'roomId' => 3]),
			$this->roomTask('2026-11-20', ['id' => 22, 'taskId' => 2, 'roomId' => 3]),
			$this->roomTask('2026-11-20', ['id' => 23, 'taskId' => 3, 'roomId' => 3]),
			// Room 4: a one-time task that ended with its work on the 6th, a task asleep done on the 4th.
			$this->roomTask('2026-11-20', ['id' => 24, 'taskId' => 4, 'roomId' => 4, 'active' => false]),
			$this->roomTask('2026-11-20', ['id' => 25, 'taskId' => 1, 'roomId' => 4, 'sleepingSince' => '2026-12-05']),
			// Room 5: a bonus task done on the 7th. Room 6: private work only. Room 7: never done.
			$this->roomTask('2026-11-20', ['id' => 26, 'taskId' => 5, 'roomId' => 5]),
			$this->roomTask('2026-11-20', ['id' => 27, 'taskId' => 2, 'roomId' => 6]),
			$this->roomTask('2026-11-20', ['id' => 28, 'taskId' => 1, 'roomId' => 7]),
		];
		$histories = [
			21 => new CycleHistory(5, '2026-12-02', 'c4'),
			22 => new CycleHistory(6, '2026-12-09', 'c2'),
			23 => new CycleHistory(7, '2026-12-10', 'c2'),
			24 => new CycleHistory(8, '2026-12-06', 'c1'),
			25 => new CycleHistory(9, '2026-12-04', 'c3'),
			26 => new CycleHistory(10, '2026-12-07', null),
			27 => new CycleHistory(11, '2026-12-10', 'c2'),
		];

		$readings = $this->cleanliness->roomReadings($roomTasks, $tasks, $histories, new \DateTimeZone(self::ZONE), new \DateTime('2026-12-10 10:00', new \DateTimeZone(self::ZONE)));

		self::assertSame([3 => '2026-12-02', 4 => '2026-12-06', 5 => '2026-12-07'], $readings['lastDone']);
		self::assertSame([3, 7], array_keys($readings['values']), 'the cleanliness still counts only the awake recurring tasks');
	}

	/**
	 * A room needs cleaning from the day after a counted task's due day,
	 * whatever its value (decision 4, CS-PLAN-092 D-092-27).
	 */
	public function testRoomReadings_PastDue_FromTheDayAfterTheDueDay_AlsoInACleanRoom(): void {
		$tasks = [
			1 => $this->task(['id' => 1, 'priority' => 3]),
			2 => $this->task(['id' => 2, 'priority' => 1]),
		];
		$roomTasks = [
			// Room 3: a high task done today and a low one a day past its due day.
			$this->roomTask('2026-11-20', ['id' => 21, 'taskId' => 1, 'roomId' => 3]),
			$this->roomTask('2026-11-20', ['id' => 22, 'taskId' => 2, 'roomId' => 3]),
			// Room 4: its one task is due today.
			$this->roomTask('2026-11-20', ['id' => 23, 'taskId' => 1, 'roomId' => 4]),
		];
		$histories = [
			21 => new CycleHistory(5, '2026-12-15', 'c4'),
			22 => new CycleHistory(6, '2026-12-07', 'c3'),
			23 => new CycleHistory(7, '2026-12-08', 'c3'),
		];

		$readings = $this->cleanliness->roomReadings($roomTasks, $tasks, $histories, new \DateTimeZone(self::ZONE), new \DateTime('2026-12-15 10:00', new \DateTimeZone(self::ZONE)));

		self::assertEqualsWithDelta((100 * 3 + (50 - 50 / 7)) / 4, $readings['values'][3], 1e-9, 'clean at 86 %');
		self::assertSame(50.0, $readings['values'][4]);
		self::assertSame([3], $readings['pastDue'], 'on the due day itself a task is not past it');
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
