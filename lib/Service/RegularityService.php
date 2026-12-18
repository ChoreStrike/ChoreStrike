<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Db\CompletedTask;
use OCA\ChoreStrike\Db\Cycle;
use OCA\ChoreStrike\Db\CycleMapper;
use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\HouseUser;

/**
 * Which tasks get done regularly (FEAT-UX-058, CS-PLAN-092 WP-D): the closed
 * cycles of a period, counted per task and per category by how they ended.
 * The definitions live in `docs/concepts/household-statistics.md`.
 *
 * Tasks are compared, not people: nothing here names or sums a member. A
 * viewer gets the tasks they may see, and every category figure is the sum
 * of those tasks only, so a category never reveals a hidden task. Pure
 * reads: five statements whatever the period. The read of the cycles has no
 * index for its bound yet and walks the closed cycles of the house
 * (RF-092-04, CS-PLAN-092 WP-S).
 */
class RegularityService {
	/** The periods the evaluation offers, in weeks. */
	public const PERIODS = EvaluationPeriods::WEEKS;

	/** How a closed cycle ended: the keys of the counts in every row. */
	public const BY_DUE_DAY = 'byDueDay';
	public const IN_BUFFER = 'inBuffer';
	public const LATE = 'late';
	public const MISSED = 'missed';

	private const NO_COUNTS = [self::BY_DUE_DAY => 0, self::IN_BUFFER => 0, self::LATE => 0, self::MISSED => 0];

	public function __construct(
		private CycleMapper $cycleMapper,
		private RoomTaskReadService $roomTaskReads,
		private TaskCategoryService $categories,
		private CalendarService $calendar,
	) {
	}

	/**
	 * The evaluation of the last weeks for one member.
	 *
	 * @param int $weeks One of {@see PERIODS}
	 * @return array{weeks: int, from: string, to: string, tasks: list<array<string, mixed>>, categories: list<array<string, mixed>>}
	 * @throws \InvalidArgumentException for another period: the controller refuses it first
	 */
	public function forViewer(House $house, HouseUser $viewer, int $weeks, ?\DateTimeInterface $now = null): array {
		if (!in_array($weeks, self::PERIODS, true)) {
			throw new \InvalidArgumentException('Unknown period');
		}
		$timeZone = $this->calendar->getTimeZone($house);
		$today = CalendarService::dayKeyOf($now ?? new \DateTimeImmutable(), $timeZone);
		$from = max(RecurrenceCalculator::offsetDays($today, 1 - 7 * $weeks), $house->getCyclesFrom()?->format('Y-m-d') ?? '');
		$houseId = (int)$house->getId();

		$counts = [];
		foreach ($this->cycleMapper->findClosedSince($houseId, $from, new \DateTimeImmutable($from . ' 00:00:00', $timeZone)) as $cycle) {
			$counts[$cycle['roomTaskId']] ??= self::NO_COUNTS;
			$counts[$cycle['roomTaskId']][self::outcomeOf($cycle)]++;
		}
		$tasks = $counts === [] ? [] : $this->taskRows($houseId, $viewer, $counts);

		return ['weeks' => $weeks, 'from' => $from, 'to' => $today, 'tasks' => $tasks, 'categories' => $this->categoryRows($tasks)];
	}

	/**
	 * How one closed cycle ended. The work day of the completion decides,
	 * the same day its class was decided from.
	 *
	 * @param array{startOn: string, endOn: string, outcome: string, completionClass: ?string, doneOn: ?string} $cycle
	 */
	public static function outcomeOf(array $cycle): string {
		if ($cycle['outcome'] === Cycle::OUTCOME_MISSED) {
			return self::MISSED;
		}
		if ($cycle['completionClass'] === CompletedTask::CLASS_LATE) {
			return self::LATE;
		}
		$dueDay = RecurrenceCalculator::offsetDays($cycle['startOn'], intdiv(RecurrenceCalculator::daysBetween($cycle['startOn'], $cycle['endOn']), 2));
		return $cycle['doneOn'] <= $dueDay ? self::BY_DUE_DAY : self::IN_BUFFER;
	}

	/**
	 * The rows of the tasks the viewer may see, the least regular first.
	 *
	 * @param array<int, array<string, int>> $counts Outcome counts by room task id
	 * @return list<array<string, mixed>>
	 */
	private function taskRows(int $houseId, HouseUser $viewer, array $counts): array {
		$rows = [];
		// Also a task that is paused or asleep now: its closed cycles of the period stay facts.
		foreach ($this->roomTaskReads->rowsOf($this->roomTaskReads->getHouseRoomTasks($houseId, $viewer, false)) as $row) {
			$roomTaskId = (int)$row['roomTask']->getId();
			if (!isset($counts[$roomTaskId])) {
				continue;
			}
			$rows[] = [
				'roomTaskId' => $roomTaskId,
				'name' => $row['task']->getName(),
				'roomId' => (int)$row['room']->getId(),
				'roomName' => $row['room']->getName(),
				'category' => $this->categories->keyOrOther((string)$row['task']->getCategory()),
				'closed' => array_sum($counts[$roomTaskId]),
				...$counts[$roomTaskId],
			];
		}
		usort($rows, static fn (array $a, array $b): int
			=> [$a[self::BY_DUE_DAY] * $b['closed'], $b['closed']] <=> [$b[self::BY_DUE_DAY] * $a['closed'], $a['closed']]
				?: strnatcasecmp($a['name'], $b['name'])
				?: $a['roomTaskId'] <=> $b['roomTaskId']);
		return $rows;
	}

	/**
	 * The task rows summed per category, in the order of the household's list.
	 *
	 * @param list<array<string, mixed>> $tasks
	 * @return list<array<string, mixed>>
	 */
	private function categoryRows(array $tasks): array {
		$sums = [];
		foreach ($tasks as $task) {
			$sums[$task['category']] ??= ['closed' => 0, ...self::NO_COUNTS];
			foreach (array_keys($sums[$task['category']]) as $field) {
				$sums[$task['category']][$field] += $task[$field];
			}
		}
		$rows = [];
		foreach (array_column($this->categories->getList()['items'], 'key') as $key) {
			if (isset($sums[$key])) {
				$rows[] = ['key' => $key, ...$sums[$key]];
			}
		}
		return $rows;
	}
}
