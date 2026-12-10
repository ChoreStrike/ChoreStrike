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
 * to 7): the one read of what the derivation needs, the one room
 * serialization and the figures of a floor and of the house.
 *
 * A read costs four statements whatever the number of rooms, for up to
 * 500 room tasks that are not deleted: the room tasks, their definitions
 * and two for their last valid completions (two more per further 500).
 * It costs three while none of the tasks was ever done and one when the
 * house has no room task. A read that serializes rooms takes the ended
 * tasks too: they no longer count for the cleanliness, but their work is
 * when a room was last cleaned. They stay, so that read grows with the
 * one-time tasks a household has done; the figures alone read the active
 * tasks. Nothing is written.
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
	 * every room that has counted tasks, the rooms in which one of them is
	 * past its due day, and the day each room was last cleaned.
	 *
	 * @param int|null $roomId Only this room of the house (the answer of a command that changed one room); a room of another house has no value
	 * @param bool $lastCleaned Whether the caller serializes rooms: the day needs the ended tasks as well, which
	 *                          a caller of the figures alone leaves unread (`lastDone` is then incomplete)
	 * @return array{values: array<int, float>, pastDue: list<int>, lastDone: array<int, string>} {@see CleanlinessService::roomReadings()}
	 */
	public function readingsOf(House $house, ?int $roomId = null, ?\DateTimeInterface $now = null, bool $lastCleaned = true): array {
		$roomTasks = $this->roomTaskMapper->findByHouse((int)$house->getId(), !$lastCleaned, $roomId);
		if ($roomTasks === []) {
			return ['values' => [], 'pastDue' => [], 'lastDone' => []];
		}
		$tasks = $this->taskMapper->findByIds(array_values(array_unique(array_map(
			static fn (RoomTask $roomTask): int => (int)$roomTask->getTaskId(),
			$roomTasks
		))));
		$histories = $this->windows->historiesFor(array_map(static fn (RoomTask $roomTask): int => (int)$roomTask->getId(), $roomTasks));
		return $this->cleanliness->roomReadings($roomTasks, $tasks, $histories, $this->calendar->getTimeZone($house), $now ?? new \DateTimeImmutable());
	}

	/**
	 * The one room payload (decisions 5 and 8): the room with its derived
	 * `cleanliness` in whole percent, null for a room without a value, and
	 * `lastCleaned`, the house-local day (`Y-m-d`) of the latest work the
	 * whole household may see, null without any.
	 *
	 * @param array{values: array<int, float>, pastDue: list<int>, lastDone: array<int, string>} $readings Of {@see readingsOf()}
	 * @return array<string, mixed>
	 */
	public static function payload(Room $room, array $readings): array {
		$roomId = (int)$room->getId();
		return $room->jsonSerialize() + [
			'cleanliness' => CleanlinessService::percent($readings['values'][$roomId] ?? null),
			'lastCleaned' => $readings['lastDone'][$roomId] ?? null,
		];
	}

	/**
	 * The payload of one room after a command that changed it.
	 *
	 * @return array<string, mixed>
	 */
	public function payloadOf(House $house, Room $room): array {
		return self::payload($room, $this->readingsOf($house, (int)$room->getId()));
	}

	/**
	 * The figures of a set of rooms, a floor or the house (decisions 3
	 * and 4): the mean of the rooms that have a value, how many of them
	 * are clean and dirty, and how many rooms have a task past its due
	 * day, clean or not. A room without a value counts as none of these.
	 *
	 * @param Room[] $rooms
	 * @param array{values: array<int, float>, pastDue: list<int>, lastDone: array<int, string>} $readings Of {@see readingsOf()}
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
