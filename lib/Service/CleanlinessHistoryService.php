<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\RoomDayMapper;
use OCA\ChoreStrike\Db\RoomMapper;

/**
 * The cleanliness history (ADR-025, FEAT-UX-058): what a day stores and
 * what the chart reads.
 *
 * The timeline pass keeps the rows of the current house-local day in
 * line with the live reading of {@see RoomCleanliness}: the first pass of
 * a day inserts, a later one writes only the rooms whose value differs,
 * and a room that lost its value loses today's row. The curve moves by
 * the day, so a pass without an event writes nothing. A past day is
 * never written: it stays as its last pass left it, whatever is
 * corrected, edited or deleted afterwards. A day without a pass has no
 * rows.
 *
 * A day's value counts what the live value counts, the tasks the whole
 * household may see, so every member reads the same history.
 */
class CleanlinessHistoryService {
	/** The periods the chart offers, in weeks. */
	public const PERIODS = EvaluationPeriods::WEEKS;

	public function __construct(
		private RoomDayMapper $days,
		private RoomCleanliness $cleanliness,
		private CalendarService $calendar,
		private HouseMapper $houseMapper,
		private RoomMapper $roomMapper,
	) {
	}

	/**
	 * The timeline job's pass for the instance's household.
	 *
	 * @return int Rows written or removed
	 */
	public function recordForJobs(\DateTimeInterface $now): int {
		$house = $this->houseMapper->findOneForJobs();
		return $house === null ? 0 : $this->record($house, $now);
	}

	/**
	 * Bring the rows of today in line with the live reading. It costs one
	 * read of the rows from today on and the read of the figures, and
	 * writes only where the two differ: one statement per changed room.
	 *
	 * A row of a later day means that today has already ended: the owner
	 * moved the house's time zone westwards since that row was written.
	 * Then the pass writes nothing until the house reaches that day, so a
	 * finished day is never written again.
	 *
	 * @return int Rows written or removed
	 */
	public function record(House $house, \DateTimeInterface $now): int {
		$houseId = (int)$house->getId();
		$today = $this->calendar->dayKey($now, $this->calendar->getTimeZone($house));
		$stored = [];
		foreach ($this->days->findSince($houseId, $today) as $row) {
			if ($row['dayKey'] !== $today) {
				return 0;
			}
			$stored[$row['roomId']] = $row['cleanliness'];
		}
		$live = array_map(self::toStored(...), $this->cleanliness->readingsOf($house, null, $now, false)['values']);

		$changed = 0;
		foreach ($live as $roomId => $value) {
			$known = array_key_exists($roomId, $stored);
			if ($known && $stored[$roomId] === $value) {
				continue;
			}
			if ($known) {
				$this->days->replace($roomId, $today, $value, $now);
			} else {
				$this->days->store($houseId, $roomId, $today, $value, $now);
			}
			$changed++;
		}
		$gone = array_keys(array_diff_key($stored, $live));
		return $changed + ($gone === [] ? 0 : $this->days->deleteRooms($houseId, $today, $gone));
	}

	/**
	 * The history of the last weeks: per day the value of the house, of
	 * every floor and of every room that exists, in whole percent, null
	 * where a day has none. Today is the live value. The house of a past
	 * day is the mean of every room that had a value then, also of one
	 * deleted since; a floor follows the rooms it has now. `firstDay` is
	 * the first day the house has a stored value for, also before the
	 * period, so the chart can say where the history begins; null while
	 * no day before today is stored.
	 *
	 * @param int $weeks One of {@see PERIODS}
	 * @return array{weeks: int, from: string, to: string, firstDay: ?string, days: list<string>, house: list<?int>, floors: list<array{id: int, values: list<?int>}>, rooms: list<array{id: int, floorId: int, values: list<?int>}>}
	 * @throws \InvalidArgumentException for another period: the controller refuses it first
	 */
	public function forHouse(House $house, int $weeks, ?\DateTimeInterface $now = null): array {
		if (!in_array($weeks, self::PERIODS, true)) {
			throw new \InvalidArgumentException('Unknown period');
		}
		$now ??= new \DateTimeImmutable();
		$today = $this->calendar->dayKey($now, $this->calendar->getTimeZone($house));
		$from = RecurrenceCalculator::offsetDays($today, 1 - 7 * $weeks);

		$byDay = [];
		foreach ($this->days->findSince((int)$house->getId(), $from) as $row) {
			if ($row['dayKey'] < $today) {
				$byDay[$row['dayKey']][$row['roomId']] = $row['cleanliness'] / 100;
			}
		}
		$firstDay = $this->days->firstDayBefore((int)$house->getId(), $today);
		$byDay[$today] = $this->cleanliness->readingsOf($house, null, $now, false)['values'];

		$floorOf = [];
		foreach ($this->roomMapper->findByHouseId((int)$house->getId()) as $room) {
			$floorOf[(int)$room->getId()] = (int)$room->getFloorId();
		}
		$days = [];
		for ($day = $from; $day <= $today; $day = RecurrenceCalculator::dayAfter($day)) {
			$days[] = $day;
		}
		return ['weeks' => $weeks, 'from' => $from, 'to' => $today, 'firstDay' => $firstDay, 'days' => $days] + self::series($days, $byDay, $floorOf);
	}

	/**
	 * @param list<string> $days
	 * @param array<string, array<int, float>> $byDay Values by day and room id
	 * @param array<int, int> $floorOf Floor id by the id of every room that exists
	 * @return array{house: list<?int>, floors: list<array{id: int, values: list<?int>}>, rooms: list<array{id: int, floorId: int, values: list<?int>}>}
	 */
	private static function series(array $days, array $byDay, array $floorOf): array {
		$roomIds = array_keys($floorOf);
		$roomsOf = [];
		foreach ($floorOf as $roomId => $floorId) {
			$roomsOf[$floorId][$roomId] = true;
		}
		$house = [];
		$floors = [];
		$rooms = [];
		foreach ($days as $day) {
			$values = $byDay[$day] ?? [];
			$house[] = CleanlinessService::percent(CleanlinessService::mean($values));
			foreach ($roomsOf as $floorId => $own) {
				$floors[$floorId][] = CleanlinessService::percent(CleanlinessService::mean(array_intersect_key($values, $own)));
			}
			foreach ($roomIds as $roomId) {
				$rooms[$roomId][] = CleanlinessService::percent($values[$roomId] ?? null);
			}
		}
		return [
			'house' => $house,
			'floors' => array_map(static fn (int $id): array => ['id' => $id, 'values' => $floors[$id]], array_keys($floors)),
			'rooms' => array_map(static fn (int $id): array => ['id' => $id, 'floorId' => $floorOf[$id], 'values' => $rooms[$id]], array_keys($rooms)),
		];
	}

	/** A value as a day stores it: hundredths of a percent. */
	public static function toStored(float $value): int {
		return (int)round($value * 100);
	}
}
