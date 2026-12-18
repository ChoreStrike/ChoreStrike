<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Db;

use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * The cleanliness history (ADR-025): one row per room and house-local day.
 * Only the timeline pass writes, and only rows of the current day.
 *
 * @template-extends QBMapper<RoomDay>
 */
class RoomDayMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'chorestrike_room_days', RoomDay::class);
	}

	/**
	 * The stored values of one house-local day.
	 *
	 * @return array<int, int> Hundredths of a percent by room id
	 */
	public function findDay(int $houseId, string $dayKey): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('room_id', 'cleanliness')
			->from($this->getTableName())
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('day_key', $qb->createNamedParameter($dayKey)));
		$result = $qb->executeQuery();
		$values = [];
		foreach ($result->fetchAll() as $row) {
			$values[(int)$row['room_id']] = (int)$row['cleanliness'];
		}
		$result->closeCursor();
		return $values;
	}

	/**
	 * The stored values of a house from a day on, in no particular order.
	 *
	 * @return list<array{roomId: int, dayKey: string, cleanliness: int}>
	 */
	public function findSince(int $houseId, string $fromKey): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('room_id', 'day_key', 'cleanliness')
			->from($this->getTableName())
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->gte('day_key', $qb->createNamedParameter($fromKey)));
		$result = $qb->executeQuery();
		$rows = array_map(static fn (array $row): array => [
			'roomId' => (int)$row['room_id'],
			'dayKey' => (string)$row['day_key'],
			'cleanliness' => (int)$row['cleanliness'],
		], $result->fetchAll());
		$result->closeCursor();
		return $rows;
	}

	/**
	 * The first day a house has a stored value for, before a day.
	 *
	 * @return ?string The day key, null while none is stored
	 */
	public function firstDayBefore(int $houseId, string $dayKey): ?string {
		$qb = $this->db->getQueryBuilder();
		$qb->select($qb->func()->min('day_key'))
			->from($this->getTableName())
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->lt('day_key', $qb->createNamedParameter($dayKey)));
		$result = $qb->executeQuery();
		$first = $result->fetchOne();
		$result->closeCursor();
		return is_string($first) && $first !== '' ? $first : null;
	}

	/**
	 * Store the value of a room for a day that has none yet. The insert
	 * ignores the conflict on the unique key, so a pass that lost a race to
	 * another one replaces the value instead of failing.
	 */
	public function store(int $houseId, int $roomId, string $dayKey, int $cleanliness, \DateTimeInterface $now): void {
		$inserted = $this->db->insertIgnoreConflict($this->getTableName(), [
			'house_id' => $houseId,
			'room_id' => $roomId,
			'day_key' => $dayKey,
			'cleanliness' => $cleanliness,
			'recorded_at' => self::utc($now)->format('Y-m-d H:i:s'),
		]);
		if ($inserted === 0) {
			$this->replace($roomId, $dayKey, $cleanliness, $now);
		}
	}

	/** Replace the stored value of a room for a day: one statement. */
	public function replace(int $roomId, string $dayKey, int $cleanliness, \DateTimeInterface $now): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('cleanliness', $qb->createNamedParameter($cleanliness, IQueryBuilder::PARAM_INT))
			->set('recorded_at', $qb->createNamedParameter(self::utc($now), IQueryBuilder::PARAM_DATE))
			->where($qb->expr()->eq('room_id', $qb->createNamedParameter($roomId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('day_key', $qb->createNamedParameter($dayKey)))
			->executeStatement();
	}

	private static function utc(\DateTimeInterface $now): \DateTime {
		return \DateTime::createFromInterface($now)->setTimezone(new \DateTimeZone('UTC'));
	}

	/**
	 * Remove the rows of one day for rooms that lost their value.
	 *
	 * @param list<int> $roomIds
	 * @return int Deleted rows
	 */
	public function deleteRooms(int $houseId, string $dayKey, array $roomIds): int {
		$deleted = 0;
		foreach (array_chunk($roomIds, 500) as $chunk) {
			$qb = $this->db->getQueryBuilder();
			$deleted += $qb->delete($this->getTableName())
				->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
				->andWhere($qb->expr()->eq('day_key', $qb->createNamedParameter($dayKey)))
				->andWhere($qb->expr()->in('room_id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)))
				->executeStatement();
		}
		return $deleted;
	}
}
