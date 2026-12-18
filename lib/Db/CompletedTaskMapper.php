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
 * Mapper for CompletedTask entity
 */
class CompletedTaskMapper extends QBMapper {
	public function __construct(IDBConnection $db) {
		parent::__construct($db, 'chorestrike_completed_tasks', CompletedTask::class);
	}

	/**
	 * Find completed task by ID
	 *
	 * @param int $id The completed task ID
	 * @throws DoesNotExistException
	 */
	public function find(int $id): CompletedTask {
		$qb = $this->db->getQueryBuilder();

		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));

		return $this->findEntity($qb);
	}

	/**
	 * Anonymize the actor reference of the completions recorded by the
	 * given house membership (CS-PLAN-071 account erasure, decision D3):
	 * `user_id` is nulled; the anonymous shared work facts (time, energy,
	 * coins-earned totals, room effects — combo partner facts since the
	 * CS-PLAN-064 reshape live in the deltas JSON) are retained. No-op for
	 * rows already anonymous.
	 *
	 * @param int $houseUserId The erased membership's house-user ID
	 */
	public function anonymizeActor(int $houseUserId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('user_id', $qb->createNamedParameter(null, IQueryBuilder::PARAM_NULL))
			->where($qb->expr()->eq('user_id', $qb->createNamedParameter($houseUserId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	/**
	 * Find completions of one house in a period with task/room names
	 * projected flat.
	 *
	 * House scoping goes through the rooms → floors chain, so rows whose
	 * room task is gone are excluded here (unlike
	 * {@see findActivityBetweenByHouse}, which keeps them for null-safe
	 * enrichment).
	 *
	 * @param int $houseId The house ID
	 * @param \DateTimeInterface $start Inclusive range start
	 * @param \DateTimeInterface $end Exclusive range end
	 * @return array<int, array{roomTaskId: int, taskId: int, taskName: string, roomId: int, roomName: string, completedAt: string, completedByUserId: int}>
	 */
	public function findCompletionsBetweenByHouse(int $houseId, \DateTimeInterface $start, \DateTimeInterface $end): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('ct.room_task_id', 'rt.task_id', 't.name AS task_name', 'rt.room_id', 'r.name AS room_name', 'ct.completed_at', 'ct.user_id')
			->from($this->getTableName(), 'ct')
			->innerJoin('ct', 'chorestrike_room_tasks', 'rt', $qb->expr()->eq('ct.room_task_id', 'rt.id'))
			->innerJoin('rt', 'chorestrike_tasks', 't', $qb->expr()->eq('rt.task_id', 't.id'))
			->innerJoin('rt', 'chorestrike_rooms', 'r', $qb->expr()->eq('rt.room_id', 'r.id'))
			->innerJoin('r', 'chorestrike_floors', 'f', $qb->expr()->eq('r.floor_id', 'f.id'))
			->where($qb->expr()->eq('f.house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->gte('ct.completed_at', $qb->createNamedParameter($start, IQueryBuilder::PARAM_DATE)))
			->andWhere($qb->expr()->lt('ct.completed_at', $qb->createNamedParameter($end, IQueryBuilder::PARAM_DATE)))
			->orderBy('ct.completed_at', 'ASC');

		$result = $qb->executeQuery();
		$rows = [];
		while ($row = $result->fetch()) {
			$rows[] = [
				'roomTaskId' => (int)$row['room_task_id'],
				'taskId' => (int)$row['task_id'],
				'taskName' => $row['task_name'],
				'roomId' => (int)$row['room_id'],
				'roomName' => $row['room_name'],
				'completedAt' => $row['completed_at'],
				'completedByUserId' => (int)$row['user_id'],
			];
		}
		$result->closeCursor();
		return $rows;
	}

	/**
	 * Find activity-feed completions for a house, newest first (CS-PLAN-040).
	 *
	 * House scoping goes through the completer's house_users membership
	 * (ct.user_id = hu.id) rather than the rooms → floors chain, so rows
	 * whose room task was later deleted still appear — the ActivityService
	 * enrichment renders their missing task/room references as fallbacks.
	 *
	 * @param int $houseId The house ID
	 * @param \DateTimeInterface $start Inclusive range start
	 * @param \DateTimeInterface $end Exclusive range end
	 * @param int $limit Maximum number of rows
	 * @param int|null $houseUserId Optional house-user filter (internal id)
	 * @return CompletedTask[] Completions, completed_at DESC
	 */
	public function findActivityBetweenByHouse(
		int $houseId,
		\DateTimeInterface $start,
		\DateTimeInterface $end,
		int $limit,
		?int $houseUserId = null,
	): array {
		$qb = $this->buildActivityQuery($houseId, $start, $end, $houseUserId);
		$qb->orderBy('ct.completed_at', 'DESC')->addOrderBy('ct.id', 'DESC')->setMaxResults($limit);

		return $this->findEntities($qb);
	}

	/**
	 * Count activity-feed completions for a house in a period (CS-PLAN-040).
	 *
	 * Same filters as {@see findActivityBetweenByHouse} without the limit —
	 * the `total` of the /house/activity response.
	 *
	 * @param int $houseId The house ID
	 * @param \DateTimeInterface $start Inclusive range start
	 * @param \DateTimeInterface $end Exclusive range end
	 * @param int|null $houseUserId Optional house-user filter (internal id)
	 * @return int Number of completions in the period
	 */
	public function countActivityByHouse(
		int $houseId,
		\DateTimeInterface $start,
		\DateTimeInterface $end,
		?int $houseUserId = null,
	): int {
		$qb = $this->buildActivityQuery($houseId, $start, $end, $houseUserId);
		$qb->select($qb->func()->count('*', 'cnt'));

		$result = $qb->executeQuery();
		$row = $result->fetch();
		$result->closeCursor();

		return (int)($row['cnt'] ?? 0);
	}

	/**
	 * Find the newest still-revertible completion of a room task (WP5, D3).
	 *
	 * `undone_at IS NULL` + newest `completed_at`: the LIFO undo unit for
	 * the room task. `id DESC` closes same-second ties deterministically
	 * (the mapper-wide read-order convention, RF-058-13) — two
	 * revertible rows with identical `completed_at` resolve to the
	 * actually-newer insert. NULL when nothing is revertible — the undo
	 * aggregate treats a miss as the idempotent zero-write no-op.
	 *
	 * Callers re-check revertibility under the room-task lock; this lookup
	 * is a plain read and must not be the final gate for a mutating path.
	 */
	public function findNewestRevertibleByRoomTask(int $roomTaskId): ?CompletedTask {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($roomTaskId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->isNull('undone_at'))
			->orderBy('completed_at', 'DESC')
			->addOrderBy('id', 'DESC')
			->setMaxResults(1);

		try {
			return $this->findEntity($qb);
		} catch (DoesNotExistException $e) {
			return null;
		}
	}

	/**
	 * The latest valid completion of each room task: the one with the
	 * highest id, since a date correction never reorders entries (D-091-26).
	 *
	 * @param int[] $roomTaskIds
	 * @return array<int, int> Room task id => completion id; room tasks without a valid completion are absent
	 */
	public function findLatestValidIdsByRoomTasks(array $roomTaskIds): array {
		$latest = [];
		foreach (array_chunk(array_values(array_unique(array_map('intval', $roomTaskIds))), 500) as $chunk) {
			$qb = $this->db->getQueryBuilder();
			$qb->select('room_task_id')
				->selectAlias($qb->func()->max('id'), 'latest_id')
				->from($this->getTableName())
				->where($qb->expr()->in('room_task_id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)))
				->andWhere($qb->expr()->isNull('undone_at'))
				->groupBy('room_task_id');
			$result = $qb->executeQuery();
			foreach ($result->fetchAll() as $row) {
				$latest[(int)$row['room_task_id']] = (int)$row['latest_id'];
			}
			$result->closeCursor();
		}
		return $latest;
	}

	/**
	 * The valid completions of one room task, newest first (its history).
	 *
	 * @return CompletedTask[]
	 */
	public function findValidByRoomTask(int $roomTaskId, int $limit): array {
		$qb = $this->validOfRoomTask($roomTaskId);
		return $this->findEntities($qb->orderBy('id', 'DESC')->setMaxResults($limit));
	}

	/**
	 * The valid completions next to one entry of a room task, by id: a
	 * date correction has to stay between their days (D-091-26).
	 *
	 * @return array{previous: ?CompletedTask, next: ?CompletedTask}
	 */
	public function findValidNeighbours(int $roomTaskId, int $completionId): array {
		$before = $this->validOfRoomTask($roomTaskId);
		$before->andWhere($before->expr()->lt('id', $before->createNamedParameter($completionId, IQueryBuilder::PARAM_INT)))
			->orderBy('id', 'DESC')->setMaxResults(1);
		$after = $this->validOfRoomTask($roomTaskId);
		$after->andWhere($after->expr()->gt('id', $after->createNamedParameter($completionId, IQueryBuilder::PARAM_INT)))
			->orderBy('id', 'ASC')->setMaxResults(1);
		return [
			'previous' => $this->findEntities($before)[0] ?? null,
			'next' => $this->findEntities($after)[0] ?? null,
		];
	}

	/** The valid completion that fulfilled one cycle of a room task, if any. */
	public function findValidByCycleKey(int $roomTaskId, string $cycleKey): ?CompletedTask {
		$qb = $this->validOfRoomTask($roomTaskId);
		$qb->andWhere($qb->expr()->eq('cycle_key', $qb->createNamedParameter($cycleKey)))
			->orderBy('id', 'DESC')->setMaxResults(1);
		return $this->findEntities($qb)[0] ?? null;
	}

	private function validOfRoomTask(int $roomTaskId): IQueryBuilder {
		$qb = $this->db->getQueryBuilder();
		return $qb->select('*')
			->from($this->getTableName())
			->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($roomTaskId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->isNull('undone_at'));
	}

	/**
	 * The window the latest undone completion of each given cycle froze
	 * (highest id): what a cycle an undo reopens takes its postponement
	 * back from (BUG-UX-018).
	 *
	 * @param string[] $cycleKeys
	 * @return array<string, array{startOn: string, endOn: string}> By cycle key; a cycle without such a completion is absent
	 */
	public function findUndoneWindows(int $roomTaskId, array $cycleKeys): array {
		if ($cycleKeys === []) {
			return [];
		}
		$qb = $this->db->getQueryBuilder();
		$qb->select('cycle_key', 'window_start_on', 'window_end_on')
			->from($this->getTableName())
			->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($roomTaskId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->in('cycle_key', $qb->createNamedParameter(array_values($cycleKeys), IQueryBuilder::PARAM_STR_ARRAY)))
			->andWhere($qb->expr()->isNotNull('undone_at'))
			->andWhere($qb->expr()->isNotNull('window_start_on'))
			->andWhere($qb->expr()->isNotNull('window_end_on'))
			->orderBy('id', 'ASC');
		$result = $qb->executeQuery();
		$windows = [];
		foreach ($result->fetchAll() as $row) {
			// A later completion of the cycle replaces an earlier one.
			$windows[(string)$row['cycle_key']] = [
				'startOn' => substr((string)$row['window_start_on'], 0, 10),
				'endOn' => substr((string)$row['window_end_on'], 0, 10),
			];
		}
		$result->closeCursor();
		return $windows;
	}

	/**
	 * The completion inputs of derived windows (ADR-021 decision 1) for
	 * many room tasks in two queries: the latest valid completion of each
	 * (highest id; a date correction never reorders completions) and the
	 * latest rule day any valid completion fulfilled — the day of a
	 * `d<Y-m-d>` cycle key, or the planned day of a row from before the
	 * derived model.
	 *
	 * @param int[] $roomTaskIds
	 * @return array<int, array{id: int, workDay: ?string, cycleKey: ?string, fixedCentre: ?string}>
	 *                                                                                               Room tasks without a valid completion are absent
	 */
	public function findCycleAnchorsByRoomTasks(array $roomTaskIds): array {
		$roomTaskIds = array_values(array_unique(array_map('intval', $roomTaskIds)));
		if ($roomTaskIds === []) {
			return [];
		}

		$anchors = [];
		$latestIds = [];
		foreach (array_chunk($roomTaskIds, 500) as $chunk) {
			$qb = $this->db->getQueryBuilder();
			$qb->select('room_task_id')
				->selectAlias($qb->func()->max('id'), 'latest_id')
				->selectAlias($qb->func()->max('occurrence_due'), 'max_due')
				->selectAlias($qb->func()->max('cycle_key'), 'max_key')
				->from($this->getTableName())
				->where($qb->expr()->in('room_task_id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)))
				->andWhere($qb->expr()->isNull('undone_at'))
				->groupBy('room_task_id');
			$result = $qb->executeQuery();
			foreach ($result->fetchAll() as $row) {
				// `d…` sorts after `c…`, and ISO days sort by date.
				$keyDay = str_starts_with((string)$row['max_key'], 'd') ? substr((string)$row['max_key'], 1, 10) : null;
				$dueDay = $row['max_due'] !== null ? substr((string)$row['max_due'], 0, 10) : null;
				$anchors[(int)$row['room_task_id']] = [
					'id' => (int)$row['latest_id'],
					'workDay' => null,
					'cycleKey' => null,
					'fixedCentre' => max($keyDay, $dueDay),
				];
				$latestIds[(int)$row['latest_id']] = (int)$row['room_task_id'];
			}
			$result->closeCursor();
		}

		foreach (array_chunk(array_keys($latestIds), 500) as $chunk) {
			$qb = $this->db->getQueryBuilder();
			$qb->select('id', 'work_date', 'cycle_key')
				->from($this->getTableName())
				->where($qb->expr()->in('id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)));
			$result = $qb->executeQuery();
			foreach ($result->fetchAll() as $row) {
				$roomTaskId = $latestIds[(int)$row['id']];
				$anchors[$roomTaskId]['workDay'] = $row['work_date'] !== null ? substr((string)$row['work_date'], 0, 10) : null;
				$anchors[$roomTaskId]['cycleKey'] = $row['cycle_key'] !== null ? (string)$row['cycle_key'] : null;
			}
			$result->closeCursor();
		}
		return $anchors;
	}

	/**
	 * Account erasure: the wallet leaves the frozen coin factors of every
	 * completion of the house (ADR-021 decision 11). The completion stays
	 * as a shared fact; like an erased work share it no longer names the
	 * person. Shares and ledger rows keep what was paid.
	 */
	public function forgetCoinFactorWallet(int $houseId, int $walletId): void {
		$inHouse = static function (IQueryBuilder $qb) use ($houseId): void {
			$qb->innerJoin(JsonColumnRewriter::ALIAS, 'chorestrike_room_tasks', 'rt', $qb->expr()->eq(JsonColumnRewriter::ALIAS . '.room_task_id', 'rt.id'))
				->innerJoin('rt', 'chorestrike_rooms', 'r', $qb->expr()->eq('rt.room_id', 'r.id'))
				->innerJoin('r', 'chorestrike_floors', 'f', $qb->expr()->eq('r.floor_id', 'f.id'))
				->andWhere($qb->expr()->eq('f.house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)));
		};
		$withoutWallet = static function (array $factors) use ($walletId): ?array {
			if (!array_key_exists($walletId, $factors)) {
				return null;
			}
			unset($factors[$walletId]);
			return $factors;
		};
		// The map is keyed by wallet id, so its JSON names the wallet in quotes.
		JsonColumnRewriter::rewrite($this->db, $this->getTableName(), 'coin_factors', '"' . $walletId . '"', $inHouse, $withoutWallet);
	}

	/**
	 * Mark a ledger row undone (WP5): stamps `undone_at` so the occurrence
	 * stops being revertible and drops out of every D11-filtered read.
	 */
	public function markUndone(int $id, \DateTime $at): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('undone_at', $qb->createNamedParameter($at, IQueryBuilder::PARAM_DATE))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	/**
	 * The highest committed completion id, 0 for an empty table — the
	 * start point of an arcade reset (CS-PLAN-090 D-090-66). Ids only grow,
	 * so every later completion lies above it.
	 */
	public function maxId(): int {
		$qb = $this->db->getQueryBuilder();
		$qb->select($qb->func()->max('id'))
			->from($this->getTableName());

		$result = $qb->executeQuery();
		$max = (int)$result->fetchOne();
		$result->closeCursor();

		return $max;
	}

	/**
	 * Valid completion IDs for one room-event batch (at most 500 IDs).
	 *
	 * @param int[] $ids
	 * @return int[]
	 */
	public function findValidIds(array $ids): array {
		if ($ids === []) {
			return [];
		}

		$qb = $this->db->getQueryBuilder();
		$qb->select('id')
			->from($this->getTableName())
			->where($qb->expr()->in('id', $qb->createNamedParameter(array_values(array_unique($ids)), IQueryBuilder::PARAM_INT_ARRAY)))
			->andWhere($qb->expr()->isNull('undone_at'));

		$result = $qb->executeQuery();
		$validIds = array_map('intval', $result->fetchAll(\PDO::FETCH_COLUMN));
		$result->closeCursor();
		return $validIds;
	}

	/**
	 * Bump the optimistic completion version (WP3 §3.4): attribution
	 * increments the version and moves the selected allocation revision.
	 *
	 * @return int The new version
	 */
	public function advanceVersion(int $id, int $newVersion, int $newAllocationRevision): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($this->getTableName())
			->set('completion_version', $qb->createNamedParameter($newVersion, IQueryBuilder::PARAM_INT))
			->set('allocation_revision', $qb->createNamedParameter($newAllocationRevision, IQueryBuilder::PARAM_INT))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	/**
	 * Valid completion evidence of many stored occurrences: one query per
	 * 500 ids (D-092-89). Work time and class must be checked as well as
	 * undone_at before granting on-time credit.
	 *
	 * @param int[] $ids
	 * @return array<int, CompletedTask>
	 */
	public function findValidByIds(array $ids): array {
		$byId = [];
		foreach (array_chunk(array_values(array_unique(array_map('intval', $ids))), 500) as $chunk) {
			$qb = $this->db->getQueryBuilder();
			$qb->select('*')
				->from($this->getTableName())
				->where($qb->expr()->in('id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)))
				->andWhere($qb->expr()->isNull('undone_at'));
			foreach ($this->findEntities($qb) as $completion) {
				$byId[(int)$completion->getId()] = $completion;
			}
		}
		return $byId;
	}

	/**
	 * Shared FROM/WHERE of the two activity queries (list + count).
	 * Half-open window [start, end) (CS-PLAN-060 §3.6).
	 *
	 * CS-PLAN-071 (Q-070-02, decision D3): the house scope resolves through
	 * the room-task chain (room_task → room → floor), NOT through the
	 * actor's membership — erased completions (user_id NULL) and
	 * departed-member completions stay visible as anonymous shared facts;
	 * ActivityService renders their actors via the localized placeholder.
	 * Plain JOINs without active filters: names still resolve through
	 * tombstoned rows (Q-70-01).
	 */
	private function buildActivityQuery(
		int $houseId,
		\DateTimeInterface $start,
		\DateTimeInterface $end,
		?int $houseUserId,
	): IQueryBuilder {
		$qb = $this->db->getQueryBuilder();
		$qb->select('ct.*')
			->from($this->getTableName(), 'ct')
			->innerJoin('ct', 'chorestrike_room_tasks', 'rt', $qb->expr()->eq('ct.room_task_id', 'rt.id'))
			->innerJoin('rt', 'chorestrike_rooms', 'r', $qb->expr()->eq('rt.room_id', 'r.id'))
			->innerJoin('r', 'chorestrike_floors', 'f', $qb->expr()->eq('r.floor_id', 'f.id'))
			->where($qb->expr()->eq('f.house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->gte('ct.completed_at', $qb->createNamedParameter($start, IQueryBuilder::PARAM_DATE)))
			->andWhere($qb->expr()->lt('ct.completed_at', $qb->createNamedParameter($end, IQueryBuilder::PARAM_DATE)));

		if ($houseUserId !== null) {
			$qb->andWhere($qb->expr()->eq('ct.user_id', $qb->createNamedParameter($houseUserId, IQueryBuilder::PARAM_INT)));
		}

		return $qb;
	}
}
