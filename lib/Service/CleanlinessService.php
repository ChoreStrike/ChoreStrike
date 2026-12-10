<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Db\RoomTask;
use OCA\ChoreStrike\Db\Task;

/**
 * Derived cleanliness (ADR-024). A task is 100 % on the day it is done,
 * 50 % on its next due day and 0 % on the due day after that. A room is
 * the mean of its counted tasks weighted by priority; a floor and the
 * house are the mean of their rooms. A room needs cleaning while one of
 * its counted tasks is past its due day. Every value is derived on read from
 * the rule, the anchor and the last valid completion that the window
 * reads already hold. Flex days, postponements and absences do not enter
 * the curve, and nothing is stored.
 */
class CleanlinessService {
	/** A room counts as clean at this rounded value or more (decision 4). */
	public const CLEAN_THRESHOLD = 50;

	public function __construct(
		private WindowService $windows,
		private RecurrenceCalculator $calculator,
	) {
	}

	/**
	 * What one read of the rooms yields: the unrounded value of every
	 * room with counted tasks, their mean weighted by priority 1 to 3
	 * (decision 3), the rooms that need cleaning, those with a counted
	 * task past its due day *X1* (decision 4), and the day a room was last
	 * cleaned (decision 8): the latest work day among its tasks that the
	 * whole household may see, whatever their kind and also when they have
	 * ended. Pure: it reads nothing. A caller hands in one read of the
	 * room tasks, their definitions and their histories
	 * ({@see WindowService::historiesFor()}) for the whole house, never one
	 * per room or task.
	 *
	 * @param list<RoomTask> $roomTasks
	 * @param array<int, Task> $tasks By task id
	 * @param array<int, CycleHistory> $histories By room task id
	 * @return array{values: array<int, float>, pastDue: list<int>, lastDone: array<int, string>} Values by room id, rooms without counted tasks absent; ids of the rooms with a task past its due day; house-local days (`Y-m-d`) by room id, rooms without visible work absent
	 */
	public function roomReadings(array $roomTasks, array $tasks, array $histories, \DateTimeZone $timeZone, \DateTimeInterface $now): array {
		$day = WindowService::todayKey($now, $timeZone);
		$sums = [];
		$weights = [];
		$pastDue = [];
		$lastDone = [];
		foreach ($roomTasks as $roomTask) {
			$task = $tasks[(int)$roomTask->getTaskId()] ?? null;
			if ($task === null) {
				continue;
			}
			$roomId = (int)$roomTask->getRoomId();
			$history = $histories[(int)$roomTask->getId()] ?? null;
			if ($history?->latestWorkDay !== null && $task->getVisibilityType() === Task::VISIBILITY_PUBLIC) {
				$lastDone[$roomId] = max($lastDone[$roomId] ?? '', $history->latestWorkDay);
			}
			$points = $this->points($roomTask, $task, $history, $timeZone, $now);
			if ($points === null) {
				continue;
			}
			$weight = max(1, min(3, (int)$task->getPriority()));
			$sums[$roomId] = ($sums[$roomId] ?? 0.0) + self::curve($day, ...$points) * $weight;
			$weights[$roomId] = ($weights[$roomId] ?? 0) + $weight;
			// After the due day the task is below 50 on the curve.
			$pastDue[$roomId] = ($pastDue[$roomId] ?? false) || $day > $points[1];
		}
		$values = [];
		foreach ($sums as $roomId => $sum) {
			$values[$roomId] = $sum / $weights[$roomId];
		}
		return ['values' => $values, 'pastDue' => array_keys(array_filter($pastDue)), 'lastDone' => $lastDone];
	}

	/**
	 * The curve of decision 1 on a house-local day: 100 down to 50 from
	 * the day the task was done to its next due day, 50 down to 0 from
	 * there to the due day after it, then 0.
	 *
	 * @param string $day The house-local day the value is read for
	 * @param string $doneOn *c*: the work day of the last valid completion, or one rule step before `$x1`
	 * @param string $x1 The unpostponed due day that follows `$doneOn`
	 * @param string $x2 The due day after `$x1`
	 */
	public static function curve(string $day, string $doneOn, string $x1, string $x2): float {
		if ($day <= $doneOn) {
			return 100.0;
		}
		if ($day <= $x1) {
			return 100.0 - 50.0 * RecurrenceCalculator::daysBetween($doneOn, $day) / RecurrenceCalculator::daysBetween($doneOn, $x1);
		}
		if ($day < $x2) {
			return 50.0 - 50.0 * RecurrenceCalculator::daysBetween($x1, $day) / RecurrenceCalculator::daysBetween($x1, $x2);
		}
		return 0.0;
	}

	/**
	 * The mean of the values that exist; null without one (decision 3).
	 *
	 * @param array<array-key, float|null> $values
	 */
	public static function mean(array $values): ?float {
		$known = array_filter($values, static fn (?float $value): bool => $value !== null);
		return $known === [] ? null : array_sum($known) / count($known);
	}

	/** A whole percent, rounded half up; only a payload rounds (decision 3). */
	public static function percent(?float $value): ?int {
		return $value === null ? null : (int)floor($value + 0.5);
	}

	/** Whether a room is clean, by its rounded value; null for a room without a value (decision 4). */
	public static function isClean(?float $value): ?bool {
		$percent = self::percent($value);
		return $percent === null ? null : $percent >= self::CLEAN_THRESHOLD;
	}

	/**
	 * The points of a room task's curve, or null when the task does not
	 * count (decision 2): inactive, asleep, bonus, one-time, not visible
	 * to the whole household, or without a next cycle.
	 *
	 * @return array{string, string, string}|null *c*, *X1* and *X2*
	 */
	private function points(RoomTask $roomTask, Task $task, ?CycleHistory $history, \DateTimeZone $timeZone, \DateTimeInterface $now): ?array {
		$rule = CycleRule::fromTask($task);
		if (!$roomTask->getIsActive() || $roomTask->getSleepingSince() !== null || $rule->bonus || $rule->once
			|| $task->getVisibilityType() !== Task::VISIBILITY_PUBLIC) {
			return null;
		}
		$history ??= new CycleHistory();
		return $rule->fixed
			? $this->fixedPoints($roomTask, $rule, $history, $timeZone)
			: $this->afterCompletionPoints($roomTask, $task, $rule, $history, $timeZone, $now);
	}

	/**
	 * After completion: the current cycle is the one that follows the
	 * last valid completion, or it hangs on a first date or a wake date.
	 *
	 * @return array{string, string, string}|null *c*, *X1* and *X2*; null without a next cycle
	 */
	private function afterCompletionPoints(RoomTask $roomTask, Task $task, CycleRule $rule, CycleHistory $history, \DateTimeZone $timeZone, \DateTimeInterface $now): ?array {
		$cycle = $this->windows->currentCycle($roomTask, $task, $history, $timeZone, $now);
		if ($cycle === null) {
			return null;
		}
		$x1 = $cycle->centreOn;
		$x2 = $this->calculator->nextIntervalDate($x1, $rule->unit, $rule->interval);
		$onADay = CurrentCycle::dayOfKey($cycle->key) !== null;
		return [$onADay ? self::stepBefore($x1, $x2) : (string)$history->latestWorkDay, $x1, $x2];
	}

	/**
	 * Fixed days: *X1* is the first rule day after the one the last valid
	 * completion fulfilled, or the first rule day from the anchor on for a
	 * task never done since, whether or not later rule days were missed:
	 * a task that is left undone stays at 0 instead of starting the curve
	 * again with every missed cycle.
	 *
	 * @return array{string, string, string}|null *c*, *X1* and *X2*; null without a next cycle
	 */
	private function fixedPoints(RoomTask $roomTask, CycleRule $rule, CycleHistory $history, \DateTimeZone $timeZone): ?array {
		$anchor = $this->windows->anchorKey($roomTask, $timeZone);
		$x1 = $this->windows->firstOpenFixedDay($rule, $history, $anchor);
		// The last cycle of a bounded rule: the due day after it as if the rule went on (Q-092-08).
		$x2 = $x1 === null ? null : $this->calculator->firstFixedDayOnOrAfter($rule->withoutEnd(), $anchor, RecurrenceCalculator::dayAfter($x1));
		if ($x1 === null || $x2 === null) {
			return null;
		}
		// A completion anchors the curve unless the anchor was set after the rule day it fulfilled.
		$onADay = !$history->hasCompletion() || $history->fixedCentre === null || RecurrenceCalculator::dayAfter($history->fixedCentre) < $anchor;
		return [$onADay ? self::stepBefore($x1, $x2) : (string)$history->latestWorkDay, $x1, $x2];
	}

	/**
	 * *c* of a cycle that no completion anchors: one rule step before its
	 * due day, the step being the distance to the due day after it.
	 */
	private static function stepBefore(string $x1, string $x2): string {
		return RecurrenceCalculator::offsetDays($x1, -RecurrenceCalculator::daysBetween($x1, $x2));
	}
}
