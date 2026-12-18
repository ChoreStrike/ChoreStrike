<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Measure;

use OCA\ChoreStrike\Db\Cycle;
use OCA\ChoreStrike\Db\CycleMapper;
use OCA\ChoreStrike\Db\RoomDayMapper;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * A measurement, not a test (CS-PLAN-092 WP-S, D-092-58): how long the
 * reads that walk a household's history take after three years, on the
 * schema as shipped. It belongs to no suite; run it by path on a
 * disposable database of each provider:
 *
 *   vendor/bin/phpunit --configuration phpunit.integration.xml tests/measure/HistoryReadsMeasure.php
 *
 * It builds one household with 30 tasks that close a cycle every day for
 * 1095 days (every 20th cycle missed, every 50th completion undone) and ten
 * rooms with a stored day each, prints the median of seven runs per read to
 * standard error and removes its rows again. Times are reported, never
 * asserted. To weigh an index, create it by hand between two runs; the
 * figures that decided the indexes of `Version1039` are in
 * `docs/engineering/testing.md`.
 */
class HistoryReadsMeasure extends IntegrationTestCase {
	private const OWNER = 'hrm_owner';
	private const DAYS = 1095;
	private const ROOM_TASKS = 30;
	private const RUNS = 7;
	private const COMPLETIONS = 'chorestrike_completed_tasks';
	private const CYCLES = 'chorestrike_cycles';
	private const ROOMS = 10;

	/** @var list<int> */
	private array $roomTaskIds = [];
	private int $houseId = 0;

	protected function tearDown(): void {
		foreach ([self::CYCLES, self::COMPLETIONS] as $table) {
			foreach (array_chunk($this->roomTaskIds, 500) as $chunk) {
				$qb = $this->db->getQueryBuilder();
				$qb->delete($table)
					->where($qb->expr()->in('room_task_id', $qb->createNamedParameter($chunk, IQueryBuilder::PARAM_INT_ARRAY)))
					->executeStatement();
			}
		}
		parent::tearDown();
	}

	public function testMeasure(): void {
		$this->seed();
		$mapper = \OC::$server->get(CycleMapper::class);
		$today = (new \DateTimeImmutable('today', new \DateTimeZone('UTC')));
		$history = \OC::$server->get(RoomDayMapper::class);
		$this->report([
			'pass: reopened cycles without a closed row' => fn (): int => count($mapper->findReopenedUnclosed($this->roomTaskIds, $today->format('Y-m-d'))),
			'statistics, 4 weeks' => fn (): int => count($mapper->findClosedSince($this->houseId, $today->modify('-27 days')->format('Y-m-d'), $today->modify('-27 days'))),
			'statistics, 12 weeks' => fn (): int => count($mapper->findClosedSince($this->houseId, $today->modify('-83 days')->format('Y-m-d'), $today->modify('-83 days'))),
			'cleanliness history, the rows from a day on (the pass)' => fn (): int => count($history->findSince($this->houseId, $today->modify('-1 day')->format('Y-m-d'))),
			'cleanliness history, the first stored day' => fn (): int => $history->firstDayBefore($this->houseId, $today->format('Y-m-d')) === null ? 0 : 1,
			'cleanliness history, 12 weeks' => fn (): int => count($history->findSince($this->houseId, $today->modify('-83 days')->format('Y-m-d'))),
		]);

		self::assertNotSame(0, $this->houseId);
	}

	/** @param array<string, callable(): int> $reads */
	private function report(array $reads): void {
		fwrite(STDERR, sprintf("\n[%s] three years of history\n", $this->db->getDatabaseProvider()));
		foreach ($reads as $label => $read) {
			$times = [];
			$rows = 0;
			for ($run = 0; $run < self::RUNS; $run++) {
				$start = hrtime(true);
				$rows = $read();
				$times[] = (hrtime(true) - $start) / 1e6;
			}
			sort($times);
			fwrite(STDERR, sprintf("  %-46s %7.1f ms (min %.1f, max %.1f; %d rows)\n", $label, $times[intdiv(self::RUNS, 2)], $times[0], $times[self::RUNS - 1], $rows));
		}
	}

	private function seed(): void {
		$this->houseId = $this->createHouse(self::OWNER, 'Three Years');
		$floorId = $this->createFloor($this->houseId);
		$roomId = $this->createRoom($this->houseId, $floorId, 'Room');
		$roomIds = [$roomId];
		for ($index = 1; $index < self::ROOMS; $index++) {
			$roomIds[] = $this->createRoom($this->houseId, $floorId, 'Room ' . $index);
		}
		for ($index = 0; $index < self::ROOM_TASKS; $index++) {
			$this->roomTaskIds[] = $this->assignTaskToRoom($this->createTask($this->houseId, 'Task ' . $index), $roomId);
		}
		$today = new \DateTimeImmutable('today', new \DateTimeZone('UTC'));
		$this->db->beginTransaction();
		for ($offset = self::DAYS; $offset >= 1; $offset--) {
			$day = $today->modify(sprintf('-%d days', $offset));
			foreach ($roomIds as $index => $id) {
				$this->insertRoomDay($id, $day, ($offset * 37 + $index * 11) % 101 * 100);
			}
			foreach ($this->roomTaskIds as $index => $roomTaskId) {
				$serial = $offset * self::ROOM_TASKS + $index;
				if ($serial % 20 === 0) {
					$this->insertCycle($roomTaskId, $day, null);
					continue;
				}
				if ($serial % 50 === 1) {
					// Done and undone, then done again: the undone row stays without a cycle of its own.
					$this->insertCompletion($roomTaskId, $day, true);
				}
				$this->insertCycle($roomTaskId, $day, $this->insertCompletion($roomTaskId, $day, false));
			}
		}
		$this->db->commit();
		$this->analyze();
	}

	private function insertCompletion(int $roomTaskId, \DateTimeImmutable $day, bool $undone): int {
		$key = $day->format('Y-m-d');
		$qb = $this->db->getQueryBuilder();
		$qb->insert(self::COMPLETIONS)->values([
			'room_task_id' => $qb->createNamedParameter($roomTaskId, IQueryBuilder::PARAM_INT),
			'completed_at' => $qb->createNamedParameter($key . ' 12:00:00'),
			'total_energy' => $qb->createNamedParameter(3, IQueryBuilder::PARAM_INT),
			'rate_minor' => $qb->createNamedParameter(1000, IQueryBuilder::PARAM_INT),
			'completion_version' => $qb->createNamedParameter(0, IQueryBuilder::PARAM_INT),
			'allocation_revision' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
			'occurrence_due' => $qb->createNamedParameter($key),
			'work_date' => $qb->createNamedParameter($key),
			'work_zone' => $qb->createNamedParameter('UTC'),
			'completion_class' => $qb->createNamedParameter('on_time'),
			'cycle_key' => $qb->createNamedParameter('d' . $key),
			'window_start_on' => $qb->createNamedParameter($key),
			'window_end_on' => $qb->createNamedParameter($key),
			'undone_at' => $qb->createNamedParameter($undone ? $key . ' 12:05:00' : null),
		])->executeStatement();
		return (int)$this->db->lastInsertId(self::COMPLETIONS);
	}

	private function insertRoomDay(int $roomId, \DateTimeImmutable $day, int $cleanliness): void {
		$qb = $this->db->getQueryBuilder();
		$qb->insert('chorestrike_room_days')->values([
			'house_id' => $qb->createNamedParameter($this->houseId, IQueryBuilder::PARAM_INT),
			'room_id' => $qb->createNamedParameter($roomId, IQueryBuilder::PARAM_INT),
			'day_key' => $qb->createNamedParameter($day->format('Y-m-d')),
			'cleanliness' => $qb->createNamedParameter($cleanliness, IQueryBuilder::PARAM_INT),
			'recorded_at' => $qb->createNamedParameter($day->format('Y-m-d') . ' 23:00:00'),
		])->executeStatement();
	}

	private function insertCycle(int $roomTaskId, \DateTimeImmutable $day, ?int $completionId): void {
		$key = $day->format('Y-m-d');
		$qb = $this->db->getQueryBuilder();
		$qb->insert(self::CYCLES)->values([
			'house_id' => $qb->createNamedParameter($this->houseId, IQueryBuilder::PARAM_INT),
			'room_task_id' => $qb->createNamedParameter($roomTaskId, IQueryBuilder::PARAM_INT),
			'cycle_key' => $qb->createNamedParameter('d' . $key),
			'window_start_on' => $qb->createNamedParameter($key),
			'window_end_on' => $qb->createNamedParameter($key),
			'week_start' => $qb->createNamedParameter($day->modify('monday this week')->format('Y-m-d')),
			'timezone' => $qb->createNamedParameter('UTC'),
			'outcome' => $qb->createNamedParameter($completionId === null ? Cycle::OUTCOME_MISSED : Cycle::OUTCOME_DONE),
			'completion_id' => $qb->createNamedParameter($completionId, IQueryBuilder::PARAM_INT),
			'completion_class' => $qb->createNamedParameter($completionId === null ? null : 'on_time'),
			'energy' => $qb->createNamedParameter(3, IQueryBuilder::PARAM_INT),
			'created_at' => $qb->createNamedParameter($day->modify('+1 day')->format('Y-m-d') . ' 00:05:00'),
		])->executeStatement();
	}

	/**
	 * The planner statistics a production install has. PostgreSQL's
	 * autovacuum and InnoDB gather them on their own, so they are asked for
	 * after the bulk load. SQLite gathers none unless asked, and Nextcloud
	 * never asks: there the statistics an earlier run left are removed, so
	 * the planner decides as it does on a real install.
	 */
	private function analyze(): void {
		$provider = $this->db->getDatabaseProvider();
		if ($provider === IDBConnection::PLATFORM_SQLITE) {
			$this->db->executeStatement('DROP TABLE IF EXISTS sqlite_stat1');
			return;
		}
		$mysql = $provider === IDBConnection::PLATFORM_MYSQL;
		foreach ([self::COMPLETIONS, self::CYCLES, 'chorestrike_room_days'] as $table) {
			// MariaDB answers with a result set.
			$this->db->executeQuery(($mysql ? 'ANALYZE TABLE ' : 'ANALYZE ') . '`*PREFIX*' . $table . '`')->closeCursor();
		}
	}
}
