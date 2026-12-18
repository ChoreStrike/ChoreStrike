<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Db;

use OCP\AppFramework\Db\DoesNotExistException;
use OCP\AppFramework\Db\QBMapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * Closed cycles (ADR-021 decision 3). The unique `(room_task_id,
 * cycle_key)` key backs exactly-once: one closed row per cycle, whoever
 * writes first.
 *
 * @template-extends QBMapper<Cycle>
 */
class CycleMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'chorestrike_cycles', Cycle::class);
	}

	/** The closed row of one cycle of a room task; null while the cycle is open. */
	public function findByKey(int $roomTaskId, string $cycleKey): ?Cycle {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($roomTaskId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('cycle_key', $qb->createNamedParameter($cycleKey)));
		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException $e) {
			return null;
		}
	}

	/**
	 * Insert a closed cycle unless its key is already closed. The losing
	 * side of a race gets false and the transaction stays usable: the
	 * speculative insert runs inside a savepoint, because PostgreSQL
	 * aborts the whole transaction on a duplicate.
	 *
	 * @return bool Whether this call wrote the row
	 */
	public function insertIfAbsent(Cycle $cycle): bool {
		if ($this->findByKey($cycle->getRoomTaskId(), $cycle->getCycleKey()) !== null) {
			return false;
		}
		if (!$this->db->inTransaction()) {
			return $this->tryInsert($cycle);
		}
		$this->db->executeStatement('SAVEPOINT cs_cycle_insert');
		if ($this->tryInsert($cycle)) {
			$this->db->executeStatement('RELEASE SAVEPOINT cs_cycle_insert');
			return true;
		}
		$this->db->executeStatement('ROLLBACK TO SAVEPOINT cs_cycle_insert');
		$this->db->executeStatement('RELEASE SAVEPOINT cs_cycle_insert');
		return false;
	}

	private function tryInsert(Cycle $cycle): bool {
		try {
			$this->insert($cycle);
			return true;
		} catch (\OCP\DB\Exception $e) {
			if ($e->getReason() !== \OCP\DB\Exception::REASON_UNIQUE_CONSTRAINT_VIOLATION) {
				throw $e;
			}
			return false;
		}
	}

	/**
	 * The done row of a completion; null for a completion from before the
	 * derived model. Scoped by room task so the unique key's prefix serves it.
	 */
	public function findByCompletion(int $roomTaskId, int $completionId): ?Cycle {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($roomTaskId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('completion_id', $qb->createNamedParameter($completionId, IQueryBuilder::PARAM_INT)));
		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException $e) {
			return null;
		}
	}

	/**
	 * Delete the done row of a completion (undo: the cycle reopens), scoped
	 * by room task so the unique key's prefix serves the lookup.
	 */
	public function deleteByCompletionId(int $roomTaskId, int $completionId): int {
		$qb = $this->db->getQueryBuilder();
		return $qb->delete($this->getTableName())
			->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($roomTaskId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('completion_id', $qb->createNamedParameter($completionId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	/**
	 * Day-keyed cycles of the given room tasks that an undo reopened, that
	 * no closed row covers and whose frozen window has ended. A cycle that
	 * was done and undone more than once has the window its latest
	 * completion froze (highest id). Among them
	 * are the cycles an undo left behind later valid work, which no walk
	 * of the rule reaches again (BUG-UX-018). The read starts at the
	 * completions, but its answer is about cycles — those without a closed
	 * row —, so it lives with the mapper of that table.
	 *
	 * @param int[] $roomTaskIds
	 * @return array<int, array<string, array{startOn: string, endOn: string}>> Room task id to cycle key to frozen window
	 */
	public function findReopenedUnclosed(array $roomTaskIds, string $todayKey): array {
		$found = [];
		foreach (array_chunk(array_values(array_map('intval', $roomTaskIds)), 500) as $chunk) {
			$qb = $this->db->getQueryBuilder();
			$qb->select('ct.room_task_id', 'ct.cycle_key', 'ct.window_start_on', 'ct.window_end_on')
				->from('chorestrike_completed_tasks', 'ct')
				->leftJoin('ct', $this->getTableName(), 'c', $qb->expr()->andX(
					$qb->expr()->eq('c.room_task_id', 'ct.room_task_id'),
					$qb->expr()->eq('c.cycle_key', 'ct.cycle_key')
				))
				->where($qb->expr()->in('ct.room_task_id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)))
				->andWhere($qb->expr()->isNotNull('ct.undone_at'))
				->andWhere($qb->expr()->like('ct.cycle_key', $qb->createNamedParameter('d%')))
				->andWhere($qb->expr()->isNotNull('ct.window_end_on'))
				->andWhere($qb->expr()->isNull('c.id'))
				->orderBy('ct.id', 'ASC');
			$result = $qb->executeQuery();
			foreach ($result->fetchAll() as $row) {
				$found[(int)$row['room_task_id']][(string)$row['cycle_key']] = [
					'startOn' => substr((string)$row['window_start_on'], 0, 10),
					'endOn' => substr((string)$row['window_end_on'], 0, 10),
				];
			}
			$result->closeCursor();
		}
		foreach ($found as $roomTaskId => $cycles) {
			$found[$roomTaskId] = array_filter($cycles, static fn (array $window): bool => $window['endOn'] < $todayKey);
		}
		return array_filter($found);
	}

	/**
	 * Delete the missed row of one cycle: an undo made that cycle current
	 * again, so it is open work, not a miss (final review of CS-PLAN-091).
	 */
	public function deleteMissed(int $roomTaskId, string $cycleKey): int {
		$qb = $this->db->getQueryBuilder();
		return $qb->delete($this->getTableName())
			->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($roomTaskId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('cycle_key', $qb->createNamedParameter($cycleKey)))
			->andWhere($qb->expr()->eq('outcome', $qb->createNamedParameter(Cycle::OUTCOME_MISSED)))
			->executeStatement();
	}

	/**
	 * The latest rule day of each room task that already has a closed
	 * row, so the timeline job walks only what is new.
	 *
	 * @param int[] $roomTaskIds
	 * @return array<int, string> Room task id to `Y-m-d`
	 */
	public function latestDayKeyedCentres(array $roomTaskIds): array {
		$centres = [];
		foreach (array_chunk(array_values(array_map('intval', $roomTaskIds)), 500) as $chunk) {
			$qb = $this->db->getQueryBuilder();
			$qb->select('room_task_id')
				->selectAlias($qb->func()->max('cycle_key'), 'max_key')
				->from($this->getTableName())
				->where($qb->expr()->in('room_task_id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)))
				->groupBy('room_task_id');
			$result = $qb->executeQuery();
			foreach ($result->fetchAll() as $row) {
				if (str_starts_with((string)$row['max_key'], 'd')) {
					$centres[(int)$row['room_task_id']] = substr((string)$row['max_key'], 1, 10);
				}
			}
			$result->closeCursor();
		}
		return $centres;
	}

	/**
	 * Closed cycles of a house whose window ends inside the given
	 * house-local days (both inclusive), oldest first.
	 *
	 * @return Cycle[]
	 */
	public function findByHouseEndingBetween(int $houseId, string $fromKey, string $toKey): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->gte('window_end_on', $qb->createNamedParameter($fromKey)))
			->andWhere($qb->expr()->lt('window_end_on', $qb->createNamedParameter(DayKey::after($toKey))))
			->orderBy('window_end_on', 'ASC')
			->addOrderBy('id', 'ASC');
		return $this->findEntities($qb);
	}

	/**
	 * The closed cycles of a house that closed on or after a day, for the
	 * statistics (FEAT-UX-058). A done cycle closes on the work day of its
	 * completion, which a date correction moves with it; a missed one when
	 * it was recorded, the day its next window opened. Two statements, one
	 * per outcome, each bounded by a column an index serves (D-092-58); in
	 * no particular order.
	 *
	 * @param string $fromKey First house-local day of the period
	 * @param \DateTimeInterface $fromInstant The instant that day begins
	 * @return list<array{roomTaskId: int, startOn: string, endOn: string, outcome: string, completionClass: ?string, doneOn: ?string}>
	 */
	public function findClosedSince(int $houseId, string $fromKey, \DateTimeInterface $fromInstant): array {
		$rows = [];
		foreach ([$this->missedSince($houseId, $fromInstant), $this->doneSince($houseId, $fromKey)] as $qb) {
			$result = $qb->executeQuery();
			foreach ($result->fetchAll() as $row) {
				$rows[] = [
					'roomTaskId' => (int)$row['room_task_id'],
					'startOn' => substr((string)$row['window_start_on'], 0, 10),
					'endOn' => substr((string)$row['window_end_on'], 0, 10),
					'outcome' => (string)$row['outcome'],
					'completionClass' => $row['completion_class'] === null ? null : (string)$row['completion_class'],
					'doneOn' => isset($row['work_date']) ? substr((string)$row['work_date'], 0, 10) : null,
				];
			}
			$result->closeCursor();
		}
		return $rows;
	}

	/** The missed cycles of a house recorded from an instant on: bounded by `idx_cycle_house_outcome`. */
	private function missedSince(int $houseId, \DateTimeInterface $fromInstant): IQueryBuilder {
		$fromUtc = \DateTime::createFromInterface($fromInstant)->setTimezone(new \DateTimeZone('UTC'));
		$missed = $this->db->getQueryBuilder();
		return $missed->select('c.room_task_id', 'c.window_start_on', 'c.window_end_on', 'c.outcome', 'c.completion_class')
			->from($this->getTableName(), 'c')
			->where($missed->expr()->eq('c.house_id', $missed->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($missed->expr()->eq('c.outcome', $missed->createNamedParameter(Cycle::OUTCOME_MISSED)))
			->andWhere($missed->expr()->gte('c.created_at', $missed->createNamedParameter($fromUtc, IQueryBuilder::PARAM_DATE)));
	}

	/**
	 * The done cycles of a house whose completion has its work day from a
	 * day on: from the completions of the period to the cycle each one
	 * closed, bounded by `idx_ct_work_date`. The done row carries the key
	 * and the id of its completion.
	 */
	private function doneSince(int $houseId, string $fromKey): IQueryBuilder {
		$done = $this->db->getQueryBuilder();
		return $done->select('c.room_task_id', 'c.window_start_on', 'c.window_end_on', 'c.outcome', 'c.completion_class', 'ct.work_date')
			->from('chorestrike_completed_tasks', 'ct')
			->innerJoin('ct', $this->getTableName(), 'c', $done->expr()->andX(
				$done->expr()->eq('c.room_task_id', 'ct.room_task_id'),
				$done->expr()->eq('c.cycle_key', 'ct.cycle_key'),
				$done->expr()->eq('c.completion_id', 'ct.id')
			))
			->where($done->expr()->gte('ct.work_date', $done->createNamedParameter($fromKey)))
			->andWhere($done->expr()->eq('c.house_id', $done->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($done->expr()->eq('c.outcome', $done->createNamedParameter(Cycle::OUTCOME_DONE)));
	}

	/**
	 * Account erasure: the wallet leaves the responsibility of every closed
	 * cycle of the house. The cycle itself stays as a shared fact; like an
	 * erased work share it no longer names the person.
	 */
	public function forgetWallet(int $houseId, int $walletId): void {
		$inHouse = static function (IQueryBuilder $qb) use ($houseId): void {
			$qb->andWhere($qb->expr()->eq(JsonColumnRewriter::ALIAS . '.house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)));
		};
		$withoutWallet = static function (array $responsible) use ($walletId): ?array {
			$walletIds = array_values(array_map('intval', $responsible));
			$kept = array_values(array_diff($walletIds, [$walletId]));
			return count($kept) === count($walletIds) ? null : $kept;
		};
		// The digits also match longer wallet ids; the rewrite sorts those out.
		JsonColumnRewriter::rewrite($this->db, $this->getTableName(), 'responsible', (string)$walletId, $inHouse, $withoutWallet);
	}

	/**
	 * One page of a house's closed cycles from a day on, in
	 * `(window end, id)` order — the cursor of the rhythm's lifetime scan.
	 *
	 * @return Cycle[]
	 */
	public function findClosedPage(int $houseId, string $fromKey, ?string $afterDay, int $afterId, int $limit): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->gte('window_end_on', $qb->createNamedParameter($fromKey)))
			->orderBy('window_end_on', 'ASC')
			->addOrderBy('id', 'ASC')
			->setMaxResults(max(1, $limit));
		if ($afterDay !== null) {
			$dayAfter = DayKey::after($afterDay);
			$qb->andWhere($qb->expr()->orX(
				$qb->expr()->gte('window_end_on', $qb->createNamedParameter($dayAfter)),
				$qb->expr()->andX(
					$qb->expr()->gte('window_end_on', $qb->createNamedParameter($afterDay)),
					$qb->expr()->gt('id', $qb->createNamedParameter($afterId, IQueryBuilder::PARAM_INT))
				)
			));
		}
		return $this->findEntities($qb);
	}
}
