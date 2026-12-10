<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCA\ChoreStrike\Db\CompletedTaskMapper;
use OCA\ChoreStrike\Db\CycleMapper;
use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\RoomTask;
use OCA\ChoreStrike\Db\RoomTaskMapper;
use OCA\ChoreStrike\Db\Task;
use OCA\ChoreStrike\Db\TaskMapper;
use OCA\ChoreStrike\Service\CalendarService;
use OCA\ChoreStrike\Service\CurrentCycle;
use OCA\ChoreStrike\Service\CycleHistory;
use OCA\ChoreStrike\Service\CycleMisses;
use OCA\ChoreStrike\Service\CycleProjection;
use OCA\ChoreStrike\Service\RecurrenceCalculator;
use OCA\ChoreStrike\Service\TaskResponsibility;
use OCA\ChoreStrike\Service\WindowService;
use PHPUnit\Framework\TestCase;

/**
 * The two corrections of a rhythm an undo leaves behind (BUG-UX-018,
 * ADR-021 decision 4): a reopened cycle takes back the postponement its
 * completion froze, and a fixed cycle reopened behind later valid work is
 * a miss once its frozen window has ended.
 */
class CycleCorrectionsTest extends TestCase {
	private const KEY = 'd2026-12-07';

	private function roomTask(?string $storedKey = null, int $count = 0, int $days = 0): RoomTask {
		$roomTask = new RoomTask();
		$roomTask->setIsActive(true);
		$roomTask->setCycleKey($storedKey);
		$roomTask->setPostponeCount($count);
		$roomTask->setPostponeDays($days);
		$roomTask->setCreatedAt(new \DateTime('2026-11-01 00:00:00 UTC'));
		return $roomTask;
	}

	/** The cycle as the rule derives it while another key holds the stored postponement. */
	private function derived(string $key = self::KEY, int $flexDays = 3): CurrentCycle {
		return new CurrentCycle($key, '2026-12-07', date('Y-m-d', strtotime("2026-12-07 -{$flexDays} days")), date('Y-m-d', strtotime("2026-12-07 +{$flexDays} days")));
	}

	public function testFrozenPostponement_TakesTheDaysAndThePressesFromTheFrozenWindow(): void {
		// Flex 3: two days per press. Two presses moved the window from 4..10 to 8..14.
		$this->assertSame(['days' => 4, 'count' => 2], WindowService::frozenPostponement($this->derived(), ['startOn' => '2026-12-08', 'endOn' => '2026-12-14']));
		$this->assertNull(WindowService::frozenPostponement($this->derived(), ['startOn' => '2026-12-04', 'endOn' => '2026-12-10']), 'the window was not moved');
		$this->assertNull(WindowService::frozenPostponement($this->derived(self::KEY, 0), ['startOn' => '2026-12-09', 'endOn' => '2026-12-09']), 'without flex days nothing was pressed');
	}

	public function testFrozenPostponement_OfARuleDay_NeverCountsMoreThanTheLimit_NorLessThanOnePress(): void {
		// The flex days were edited between two presses: the days are no multiple of the step.
		$this->assertSame(['days' => 14, 'count' => WindowService::MAX_POSTPONEMENTS], WindowService::frozenPostponement($this->derived(), ['startOn' => '2026-12-20', 'endOn' => '2026-12-22']));
		$this->assertSame(
			['days' => 1, 'count' => 1],
			WindowService::frozenPostponement($this->derived(), ['startOn' => '2026-12-02', 'endOn' => '2026-12-14']),
			'six flex days step by three; one day moved is still one press'
		);
	}

	public function testFrozenPostponement_AfterACompletion_OnlyCountsWhatPressesCanHaveMoved(): void {
		// The day of a `c` key is derived from the rule as it is now.
		$this->assertSame(['days' => 4, 'count' => 2], WindowService::frozenPostponement($this->derived('c5'), ['startOn' => '2026-12-08', 'endOn' => '2026-12-14']));
		$this->assertNull(
			WindowService::frozenPostponement($this->derived('c5'), ['startOn' => '2026-12-11', 'endOn' => '2026-12-17']),
			'the interval was halved since: seven days are no postponement'
		);
		$this->assertNull(WindowService::frozenPostponement($this->derived('c5'), ['startOn' => '2026-12-05', 'endOn' => '2026-12-11']), 'one day is no press of two');
	}

	/**
	 * A weekly rule on Mondays with three flex days. The cycle of 7
	 * December was moved twice (8..14) and done; the one after it holds
	 * the stored postponement.
	 *
	 * @param array<string, array{startOn: string, endOn: string}> $frozen By cycle key
	 * @return array{0: ?string, 1: int, 2: int} What the room task stores after the undo
	 */
	private function restoredOn(string $day, RoomTask $roomTask, array $frozen, ?array $expectedKeys = null): array {
		$completions = $this->createMock(CompletedTaskMapper::class);
		$lookup = $completions->expects($expectedKeys === null ? $this->never() : $this->once())->method('findUndoneWindows');
		if ($expectedKeys !== null) {
			$lookup->with(11, $expectedKeys)->willReturn($frozen);
		}
		$projection = new CycleProjection(
			new WindowService(new RecurrenceCalculator(), $this->createMock(CompletedTaskMapper::class)),
			$this->createMock(RoomTaskMapper::class),
			$this->createMock(TaskMapper::class),
			$this->createMock(CalendarService::class),
			$completions,
		);
		$task = $this->fixedTask(Task::SCHEDULING_STATIC, 3);
		$task->setFixedScheduleDays(json_encode(['monday']));
		$roomTask->setId(11);
		$roomTask->setAnchorOn(new \DateTime('2026-12-07 00:00:00 UTC'));

		$projection->restorePostponementUnderLock($roomTask, $task, null, new \DateTimeZone('UTC'), new \DateTime($day . ' 12:00:00 UTC'));

		return [$roomTask->getCycleKey(), $roomTask->getPostponeDays(), $roomTask->getPostponeCount()];
	}

	public function testRestore_WhileTheUnmovedWindowIsOpen(): void {
		$frozen = [self::KEY => ['startOn' => '2026-12-08', 'endOn' => '2026-12-14']];

		$this->assertSame([self::KEY, 4, 2], $this->restoredOn('2026-12-09', $this->roomTask('d2026-12-14', 1, 2), $frozen, [self::KEY]));
	}

	public function testRestore_AfterTheUnmovedWindowEnded_TheCycleIsCurrentWithItsOwnPostponement(): void {
		// 12 December: the unmoved window (4..10) is over and the next one (11..17) has opened.
		$frozen = [self::KEY => ['startOn' => '2026-12-08', 'endOn' => '2026-12-14']];

		$this->assertSame([self::KEY, 4, 2], $this->restoredOn('2026-12-12', $this->roomTask('d2026-12-14', 1, 2), $frozen, [self::KEY]));
		$this->assertSame(
			['d2026-12-14', 2, 1],
			$this->restoredOn('2026-12-15', $this->roomTask('d2026-12-14', 1, 2), $frozen, [self::KEY]),
			'its own window is over as well: the next cycle is current and keeps its postponement'
		);
	}

	public function testRestore_NothingToTakeBack(): void {
		$moved = [self::KEY => ['startOn' => '2026-12-08', 'endOn' => '2026-12-14']];

		$this->assertSame([null, 0, 0], $this->restoredOn('2026-12-09', $this->roomTask(null), $moved), 'nothing stored: never moved, or cleared by a sleep (D-091-82)');
		$this->assertSame([self::KEY, 2, 1], $this->restoredOn('2026-12-09', $this->roomTask(self::KEY, 1, 2), $moved), 'the stored postponement is the cycle\'s own (D-091-62)');
		$this->assertSame(
			['d2026-12-14', 2, 1],
			$this->restoredOn('2026-12-09', $this->roomTask('d2026-12-14', 1, 2), [self::KEY => ['startOn' => '2026-12-04', 'endOn' => '2026-12-10']], [self::KEY]),
			'the cycle was not moved: the later one keeps its own'
		);
		$this->assertSame(['d2026-12-14', 2, 1], $this->restoredOn('2026-12-09', $this->roomTask('d2026-12-14', 1, 2), [], [self::KEY]), 'no undone completion froze a window');
	}

	private function misses(string $anchor): CycleMisses {
		$windows = $this->createMock(WindowService::class);
		$windows->method('anchorKey')->willReturn($anchor);
		return new CycleMisses($windows, $this->createMock(CycleMapper::class), $this->createMock(TaskResponsibility::class));
	}

	private function fixedTask(string $mode = Task::SCHEDULING_STATIC, int $flexDays = 0): Task {
		$task = new Task();
		$task->setIsVoluntary(false);
		$task->setSchedulingMode($mode);
		$task->setRecurrenceMode(Task::RECURRENCE_RECURRING);
		$task->setFrequencyType('weekly');
		$task->setFrequencyValue(1);
		$task->setFlexDays($flexDays);
		return $task;
	}

	/** @return list<string> The keys of the cycles left behind */
	private function leftBehind(array $reopened, ?CycleHistory $history, ?RoomTask $roomTask = null, ?Task $task = null, string $anchor = '2026-11-02', ?string $cyclesFrom = null): array {
		$house = new House();
		$house->setCyclesFrom($cyclesFrom === null ? null : new \DateTime($cyclesFrom . ' 00:00:00 UTC'));
		return array_map(
			static fn (CurrentCycle $cycle): string => $cycle->key . ' ' . $cycle->startOn . '..' . $cycle->endOn,
			$this->misses($anchor)->leftBehind($house, $roomTask ?? $this->roomTask(), $task ?? $this->fixedTask(), $history, $reopened, new \DateTimeZone('UTC'))
		);
	}

	public function testLeftBehind_OnlyCyclesBehindTheLatestFulfilledRuleDay(): void {
		$reopened = [
			'd2026-11-30' => ['startOn' => '2026-11-30', 'endOn' => '2026-12-01'],
			'd2026-12-07' => ['startOn' => '2026-12-07', 'endOn' => '2026-12-07'],
			// The walk of the rule reaches these: not behind valid work.
			'd2026-12-14' => ['startOn' => '2026-12-14', 'endOn' => '2026-12-14'],
			'd2026-12-21' => ['startOn' => '2026-12-21', 'endOn' => '2026-12-21'],
		];
		$history = new CycleHistory(9, '2026-12-05', 'd2026-12-14', '2026-12-14');

		$this->assertSame(['d2026-11-30 2026-11-30..2026-12-01', 'd2026-12-07 2026-12-07..2026-12-07'], $this->leftBehind($reopened, $history), 'with the window its completion froze');
		$this->assertSame([], $this->leftBehind($reopened, null), 'without valid work every reopened cycle is open again');
		$this->assertSame([], $this->leftBehind($reopened, new CycleHistory(9, '2026-12-05', 'c8', null)));
	}

	public function testLeftBehind_NoMissForAReplacedRuleASleepingTaskOrDaysBeforeTheModel(): void {
		$reopened = ['d2026-12-07' => ['startOn' => '2026-12-07', 'endOn' => '2026-12-07']];
		$history = new CycleHistory(9, '2026-12-05', 'd2026-12-14', '2026-12-14');
		$sleeping = $this->roomTask();
		$sleeping->setSleepingSince(new \DateTime('2026-12-06 00:00:00 UTC'));
		$ended = $this->roomTask();
		$ended->setIsActive(false);

		$this->assertSame([], $this->leftBehind($reopened, $history, null, null, '2026-12-08'), 'the rule was anchored anew after that day');
		$this->assertSame([], $this->leftBehind($reopened, $history, $sleeping));
		$this->assertSame([], $this->leftBehind($reopened, $history, $ended));
		$this->assertSame([], $this->leftBehind($reopened, $history, null, $this->fixedTask(Task::SCHEDULING_DYNAMIC)), 'only a fixed rule misses a cycle');
		$this->assertSame([], $this->leftBehind($reopened, $history, null, null, '2026-11-02', '2026-12-08'), 'stored occurrences own the days before the derived model');
	}
}
