<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Db\CompletedTaskMapper;
use OCA\ChoreStrike\Db\RoomTask;
use OCA\ChoreStrike\Db\RoomTaskMapper;
use OCA\ChoreStrike\Db\Task;
use OCA\ChoreStrike\Db\TaskMapper;

/**
 * The current cycle of a room task and what the room-task row keeps of it
 * (CS-PLAN-091 WP-B1, ADR-021 decision 3): the cycle version every change
 * of the current cycle bumps, and the `next_due` projection the list
 * queries filter by. Split off {@see CycleService} (RF-091-10); the cycle
 * writers, {@see CycleMisses} and {@see CycleSleep} build on it.
 *
 * Methods suffixed `UnderLock` run inside the caller's house-first
 * transaction with the room task row locked, and never begin one.
 */
class CycleProjection {
	public function __construct(
		private WindowService $windows,
		private RoomTaskMapper $roomTaskMapper,
		private TaskMapper $taskMapper,
		private CalendarService $calendar,
		private CompletedTaskMapper $completedTaskMapper,
	) {
	}

	/** Whether the room task has cycles at all: neither a bonus task (decision 8) nor asleep (decision 7). */
	public static function hasCycles(RoomTask $roomTask, Task $task): bool {
		return !$task->getIsVoluntary() && $roomTask->getSleepingSince() === null;
	}

	/** An awake bonus task: no cycle, so its completions never move its version (D-091-84). */
	public static function isAwakeBonus(RoomTask $roomTask, Task $task): bool {
		return (bool)$task->getIsVoluntary() && $roomTask->getSleepingSince() === null;
	}

	/**
	 * The current cycle of one room task, read with its completions. A
	 * task without cycles (asleep, a bonus task) or one that ended needs no
	 * completion read (RF-091-10).
	 *
	 * @param array<int, CycleHistory>|null $histories Completion inputs a caller read for several room tasks at once
	 */
	public function currentFor(RoomTask $roomTask, Task $task, \DateTimeZone $timeZone, \DateTimeInterface $now, ?array $histories = null): ?CurrentCycle {
		if (!$roomTask->getIsActive() || !self::hasCycles($roomTask, $task)) {
			return null;
		}
		$histories ??= $this->windows->historiesFor([(int)$roomTask->getId()]);
		return $this->windows->currentCycle($roomTask, $task, $histories[(int)$roomTask->getId()] ?? null, $timeZone, $now);
	}

	/**
	 * A cycle an undo makes current again takes back UNDER LOCK the
	 * postponement its completion froze (BUG-UX-018). The room task stores
	 * one postponement (D-091-62); while it holds a later cycle's, the
	 * reopened one would start over with an unmoved window and three new
	 * presses. A fixed cycle whose unmoved window has ended is current
	 * again only with its own postponement, so every open cycle is tried,
	 * oldest first, with the window its latest undone completion froze.
	 * The later cycle's postponement is then lost. Where nothing is stored
	 * the cycle was never moved, or a sleep cleared it (D-091-82): nothing
	 * is taken back. The caller persists the room task.
	 */
	public function restorePostponementUnderLock(RoomTask $roomTask, Task $task, ?CycleHistory $history, \DateTimeZone $timeZone, \DateTimeInterface $now): void {
		$stored = $roomTask->getCycleKey();
		$open = $stored === null ? [] : array_values(array_filter(
			$this->windows->openCycles($roomTask, $task, $history, $timeZone, $now),
			static fn (CurrentCycle $cycle): bool => $cycle->key !== $stored
		));
		if ($open === []) {
			return;
		}
		$frozen = $this->completedTaskMapper->findUndoneWindows((int)$roomTask->getId(), array_map(static fn (CurrentCycle $cycle): string => $cycle->key, $open));
		foreach ($open as $cycle) {
			$restore = isset($frozen[$cycle->key]) ? WindowService::frozenPostponement($cycle, $frozen[$cycle->key]) : null;
			if ($restore === null) {
				continue;
			}
			$probe = clone $roomTask;
			self::storePostponement($probe, $cycle->key, $restore);
			if ($this->windows->currentCycle($probe, $task, $history, $timeZone, $now)?->key === $cycle->key) {
				self::storePostponement($roomTask, $cycle->key, $restore);
				return;
			}
		}
	}

	/** @param array{days: int, count: int} $postponement */
	private static function storePostponement(RoomTask $roomTask, string $cycleKey, array $postponement): void {
		$roomTask->setCycleKey($cycleKey);
		$roomTask->setPostponeDays($postponement['days']);
		$roomTask->setPostponeCount($postponement['count']);
	}

	/**
	 * The current cycle changed UNDER LOCK (a completion, an undo, an edit
	 * of the rule, flex, energy, assignees or first date, sleep and wake):
	 * bump the cycle version, end a task that has no cycle left and refresh
	 * the `next_due` projection. Always persists the room task.
	 *
	 * @param array<int, CycleHistory>|null $histories {@see WindowService::historiesFor()}
	 */
	public function changedUnderLock(RoomTask $roomTask, Task $task, \DateTimeZone $timeZone, \DateTime $now, ?array $histories = null): ?CurrentCycle {
		$roomTask->bumpCycleVersion();
		$cycle = $this->currentFor($roomTask, $task, $timeZone, $now, $histories);
		if ($cycle === null && self::hasCycles($roomTask, $task) && $roomTask->getIsActive()) {
			// A one-time task that is done, or a bounded rule after its last cycle.
			$roomTask->setIsActive(false);
		}
		$this->project($roomTask, $cycle, $timeZone);
		$this->roomTaskMapper->update($roomTask);
		return $cycle;
	}

	/**
	 * The house time zone changed UNDER LOCK: windows are house-local
	 * days, so every `next_due` projection moves to the new zone's days.
	 */
	public function reprojectHouseUnderLock(int $houseId, \DateTimeZone $timeZone, \DateTime $now): void {
		$roomTasks = $this->roomTaskMapper->findByHouse($houseId, true);
		$tasks = $this->taskMapper->findByIds(array_map(static fn (RoomTask $roomTask): int => $roomTask->getTaskId(), $roomTasks));
		$histories = $this->windows->historiesFor(array_map(static fn (RoomTask $roomTask): int => (int)$roomTask->getId(), $roomTasks));
		foreach ($roomTasks as $roomTask) {
			$task = $tasks[$roomTask->getTaskId()] ?? null;
			if ($task === null) {
				continue;
			}
			$this->reprojectUnderLock($roomTask, $this->windows->currentCycle($roomTask, $task, $histories[(int)$roomTask->getId()] ?? null, $timeZone, $now), $timeZone);
		}
	}

	/** Whether the passing of time moved the current window away from the stored projection. */
	public function projectionDrifted(RoomTask $roomTask, ?CurrentCycle $cycle, \DateTimeZone $timeZone): bool {
		$projection = $this->projection($cycle, $timeZone);
		return $projection !== null && (
			$roomTask->getNextDue()?->getTimestamp() !== $projection[0]->getTimestamp()
			|| $roomTask->getIdealDueDate()?->getTimestamp() !== $projection[1]->getTimestamp()
		);
	}

	/** Repair a drifted projection UNDER LOCK without touching the cycle version. */
	public function reprojectUnderLock(RoomTask $roomTask, ?CurrentCycle $cycle, \DateTimeZone $timeZone): void {
		if ($this->projectionDrifted($roomTask, $cycle, $timeZone)) {
			$this->project($roomTask, $cycle, $timeZone);
			$this->roomTaskMapper->update($roomTask);
		}
	}

	/**
	 * `next_due` is the start instant of the current window's last day and
	 * `ideal_due_date` that of its (postponed) centre; a task without a
	 * cycle keeps what it had.
	 *
	 * @return array{0: \DateTime, 1: \DateTime}|null
	 */
	private function projection(?CurrentCycle $cycle, \DateTimeZone $timeZone): ?array {
		if ($cycle === null) {
			return null;
		}
		return [
			$this->calendar->dayStartInstant($cycle->endOn, $timeZone),
			$this->calendar->dayStartInstant($cycle->plannedOn(), $timeZone),
		];
	}

	private function project(RoomTask $roomTask, ?CurrentCycle $cycle, \DateTimeZone $timeZone): void {
		$projection = $this->projection($cycle, $timeZone);
		if ($projection !== null) {
			$roomTask->setNextDue($projection[0]);
			$roomTask->setIdealDueDate($projection[1]);
		}
	}
}
