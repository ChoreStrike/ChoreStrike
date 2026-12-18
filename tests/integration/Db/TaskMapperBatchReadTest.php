<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Db;

use OCA\ChoreStrike\Db\TaskMapper;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCA\ChoreStrike\Tests\Integration\Support\QueryCounter;

/**
 * CR-SVC-71: `TaskMapper::findByIds()` sends its ids in chunks of 500, like
 * the batch reads next to it, so no list reaches the 1000 entries Nextcloud
 * logs an error for.
 */
class TaskMapperBatchReadTest extends IntegrationTestCase {
	public function testMoreIdsThanOneChunk_AreReadInTwoStatementsAndAllFound(): void {
		$houseId = $this->createHouse('tmb_owner', 'Batch House');
		$ids = [];
		for ($i = 0; $i < 501; $i++) {
			$ids[] = $this->createTask($houseId, 'Task ' . $i);
		}
		$missing = max($ids) + 1000;
		$mapper = \OC::$server->get(TaskMapper::class);

		$counter = QueryCounter::attach($this->db);
		try {
			$counter->mark();
			$tasks = $mapper->findByIds([...$ids, $ids[0], $missing]);
			$statements = $counter->count();
		} finally {
			$counter->detach();
		}

		self::assertCount(501, $tasks, 'every id once; a duplicate and a missing id add nothing');
		self::assertEqualsCanonicalizing($ids, array_keys($tasks));
		self::assertSame('Task 500', $tasks[$ids[500]]->getName(), 'the id of the second chunk is found');
		self::assertSame(2, $statements, 'one statement per chunk of 500');
	}

	public function testNoIds_ReadNothing(): void {
		$counter = QueryCounter::attach($this->db);
		try {
			$counter->mark();
			self::assertSame([], \OC::$server->get(TaskMapper::class)->findByIds([]));
			self::assertSame(0, $counter->count());
		} finally {
			$counter->detach();
		}
	}
}
