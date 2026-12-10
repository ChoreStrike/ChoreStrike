<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\Room;
use OCA\ChoreStrike\Db\RoomTask;
use OCA\ChoreStrike\Db\RoomTaskMapper;
use OCA\ChoreStrike\Db\TaskMapper;

/**
 * The derived cleanliness as the payloads carry it (ADR-024 decisions 3
 * to 6): the one read of what the derivation needs, the one room
 * serialization and the figures of a floor and of the house.
 *
 * A read costs four statements whatever the number of rooms, for up to
 * 500 active room tasks: the room tasks, their definitions and two for
 * their last valid completions (two more per further 500). It costs three
 * while none of the tasks was ever done and one when no room task is
 * active. Nothing is written.
 */
class RoomCleanliness {
	public function __construct(
		private RoomTaskMapper $roomTaskMapper,
		private TaskMapper $taskMapper,
		private WindowService $windows,
		private CleanlinessService $cleanliness,
		private CalendarService $calendar,
	) {
	}

	/**
	 * The one read, today in the house's timezone: the unrounded value of
	 * every room that has counted tasks, and the rooms in which one of
	 * them is past its due day.
	 *
	 * @param int|null $roomId Only this room of the house (the answer of a command that changed one room); a room of another house has no value
	 * @return array{values: array<int, float>, pastDue: list<int>} Values by room id, rooms without counted tasks absent; ids of the rooms with a task past its due day
	 */
	public function readingsOf(House $house, ?int $roomId = null, ?\DateTimeInterface $now = null): array {
		$roomTasks = $this->roomTaskMapper->findByHouse((int)$house->getId(), true, $roomId);
		if ($roomTasks === []) {
			return ['values' => [], 'pastDue' => []];
		}
		$tasks = $this->taskMapper->findByIds(array_values(array_unique(array_map(
			static fn (RoomTask $roomTask): int => (int)$roomTask->getTaskId(),
			$roomTasks
		))));
		$histories = $this->windows->historiesFor(array_map(static fn (RoomTask $roomTask): int => (int)$roomTask->getId(), $roomTasks));
		return $this->cleanliness->roomReadings($roomTasks, $tasks, $histories, $this->calendar->getTimeZone($house), $now ?? new \DateTimeImmutable());
	}

	/**
	 * The values of {@see readingsOf()} alone.
	 *
	 * @return array<int, float> By room id; a room without counted tasks is absent
	 */
	public function valuesOf(House $house, ?int $roomId = null, ?\DateTimeInterface $now = null): array {
		return $this->readingsOf($house, $roomId, $now)['values'];
	}

	/**
	 * The one room payload (decision 5): the room with its derived
	 * `cleanliness` in whole percent, null for a room without a value.
	 *
	 * @param array<int, float> $values Of {@see valuesOf()}
	 * @return array<string, mixed>
	 */
	public static function payload(Room $room, array $values): array {
		return $room->jsonSerialize() + ['cleanliness' => CleanlinessService::percent($values[(int)$room->getId()] ?? null)];
	}

	/**
	 * The payload of one room after a command that changed it.
	 *
	 * @return array<string, mixed>
	 */
	public function payloadOf(House $house, Room $room): array {
		return self::payload($room, $this->valuesOf($house, (int)$room->getId()));
	}

	/**
	 * The figures of a set of rooms, a floor or the house (decisions 3
	 * and 4): the mean of the rooms that have a value, how many of them
	 * are clean and dirty, and how many rooms have a task past its due
	 * day, clean or not. A room without a value counts as none of these.
	 *
	 * @param Room[] $rooms
	 * @param array{values: array<int, float>, pastDue: list<int>} $readings Of {@see readingsOf()}
	 * @return array{average: ?int, clean: int, dirty: int, pastDue: int}
	 */
	public static function figures(array $rooms, array $readings): array {
		$own = [];
		$clean = 0;
		$dirty = 0;
		foreach ($rooms as $room) {
			$value = $readings['values'][(int)$room->getId()] ?? null;
			$own[(int)$room->getId()] = $value;
			$isClean = CleanlinessService::isClean($value);
			$clean += (int)($isClean === true);
			$dirty += (int)($isClean === false);
		}
		return [
			'average' => CleanlinessService::percent(CleanlinessService::mean($own)),
			'clean' => $clean,
			'dirty' => $dirty,
			'pastDue' => count(array_intersect($readings['pastDue'], array_keys($own))),
		];
	}
}
