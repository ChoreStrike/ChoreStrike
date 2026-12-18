<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Db;

use OC\DB\Connection;
use OC\DB\ConnectionAdapter;
use OC\DB\MigrationService;
use OC\DB\SchemaWrapper;
use OCA\ChoreStrike\Migration\Version1039Date20261217000000;
use OCA\ChoreStrike\Service\CompletionService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCA\ChoreStrike\Tests\Integration\Support\CycleFixtures;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\Migration\IOutput;

/**
 * The schema step Version1039 on the real database of every supported
 * provider (CS-PLAN-092 WP-S, ADR-025): it adds the table of the
 * cleanliness history, the appearance columns of floors and rooms and the
 * two indexes of the statistics read. The step is recorded once, and the
 * runner does not apply it again to a populated household.
 *
 * Fresh/upgrade schema parity is {@see SupportedDatabaseSchemaTest}. That
 * the step leaves the stored rows of a populated household as they were,
 * a stored room icon included, and starts it with empty appearance columns
 * is proven by the real app upgrade from the retained baseline: the P4
 * proof of the preservation runner.
 */
class HistoryAndAppearanceStepTest extends IntegrationTestCase {
	use CycleFixtures;

	protected const OWNER = 'has_owner';
	protected const HELPER = 'has_helper';
	private const STEP = '1039Date20261217000000';
	private const TABLES = ['chorestrike_room_days', 'chorestrike_floors', 'chorestrike_rooms', 'chorestrike_cycles', 'chorestrike_completed_tasks'];

	protected function setUp(): void {
		parent::setUp();
		$this->initToday();
	}

	/** @return array<string, array{columns: list<string>, indexes: list<string>}> */
	private function shape(\Doctrine\DBAL\Schema\Schema|ISchemaWrapper $schema): array {
		$prefix = $schema instanceof ISchemaWrapper ? '' : \OC::$server->get(\OCP\IConfig::class)->getSystemValue('dbtableprefix', 'oc_');
		$shape = [];
		foreach (self::TABLES as $name) {
			$table = $schema->getTable($prefix . $name);
			$columns = array_map(static fn ($column): string => $column->getName(), array_values($table->getColumns()));
			$indexes = array_map(
				static fn ($index): string => ($index->isUnique() ? 'unique:' : '') . implode(',', $index->getUnquotedColumns()),
				array_values($table->getIndexes())
			);
			sort($columns);
			sort($indexes);
			$shape[$name] = ['columns' => $columns, 'indexes' => $indexes];
		}
		return $shape;
	}

	public function testStep_OnTheInstalledSchema_AddsNothingASecondTime(): void {
		self::assertInstanceOf(ConnectionAdapter::class, $this->db);
		$installed = $this->shape($this->db->createSchema());
		$schema = new SchemaWrapper($this->db->getInner());

		$result = (new Version1039Date20261217000000())->changeSchema($this->createMock(IOutput::class), static fn (): ISchemaWrapper => $schema, []);

		self::assertSame($installed, $this->shape($result), 'table, columns and indexes are guarded by what the schema already holds');
		self::assertSame(['cleanliness', 'day_key', 'house_id', 'id', 'recorded_at', 'room_id'], $installed['chorestrike_room_days']['columns']);
		self::assertContains('unique:room_id,day_key', $installed['chorestrike_room_days']['indexes'], 'one row per room and day');
		self::assertContains('house_id,day_key', $installed['chorestrike_room_days']['indexes'], 'the read of a period');
		self::assertContains('icon', $installed['chorestrike_floors']['columns']);
		self::assertContains('color', $installed['chorestrike_floors']['columns']);
		self::assertContains('color', $installed['chorestrike_rooms']['columns']);
		self::assertContains('house_id,outcome,created_at', $installed['chorestrike_cycles']['indexes'], 'the misses of a period');
		self::assertContains('work_date', $installed['chorestrike_completed_tasks']['indexes'], 'the completions of a period');
	}

	public function testRunner_DoesNotApplyTheRecordedStepAgain_AndLeavesAPopulatedHouseholdAsItIs(): void {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select('version')->from('migrations')
			->where($qb->expr()->eq('app', $qb->createNamedParameter('chorestrike')))
			->andWhere($qb->expr()->eq('version', $qb->createNamedParameter(self::STEP)))
			->executeQuery();
		$recorded = array_column($result->fetchAll(), 'version');
		$result->closeCursor();
		self::assertSame([self::STEP], $recorded, 'the installation records the step exactly once');

		// A populated household: a room with a stored icon, stored work and a closed cycle.
		$f = $this->fixture(['frequency_type' => 'weekly', 'flex_days' => 1]);
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_rooms')
			->set('icon', $qb->createNamedParameter('Utensils'))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($f['roomId'], IQueryBuilder::PARAM_INT)))
			->executeStatement();
		$this->completeOccurrence(\OC::$server->get(CompletionService::class), $f['houseId'], static::OWNER, $f['roomTaskId']);
		$read = fn (): array => [
			$this->rows('chorestrike_floors', 'house_id', $f['houseId']),
			$this->rows('chorestrike_rooms', 'id', $f['roomId']),
			$this->rows('chorestrike_completed_tasks', 'room_task_id', $f['roomTaskId']),
			$this->rows('chorestrike_cycles', 'house_id', $f['houseId']),
			$this->rows('chorestrike_room_days', 'house_id', $f['houseId']),
		];
		$before = $read();
		self::assertSame('Utensils', $before[1][0]['icon']);
		self::assertNull($before[1][0]['color'], 'no colour until somebody chooses one');
		self::assertNull($before[0][0]['icon']);
		self::assertNull($before[0][0]['color']);
		self::assertCount(1, $before[3], 'the completion closed its cycle');

		(new MigrationService('chorestrike', \OC::$server->get(Connection::class)))->migrate();

		self::assertSame($before, $read(), 'the runner does not apply the recorded step again');
	}
}
