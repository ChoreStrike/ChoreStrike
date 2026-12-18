<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Db;

use OC\DB\Connection;
use OC\DB\MigrationService;
use OCA\ChoreStrike\Db\CommandReceipt;
use OCA\ChoreStrike\Migration\Version1040Date20261217000000;
use OCA\ChoreStrike\Service\CommandService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\Migration\IOutput;

/**
 * The data-only step Version1040 on the real database of every supported
 * provider (CS-PLAN-092 WP-S, BUG-SEC-004, RF-092-02): every receipt from
 * before the keyed hash loses its payload hash, also the one of an
 * account that was erased before the update; a keyed hash and every other
 * column stay; the migration runner does not apply a recorded step again.
 *
 * The step updates the whole table, so each case runs it inside a
 * transaction that is rolled back: receipts of other fixtures stay as
 * they were. The real app upgrade from `0.8.0-alpha.5` is the P4 proof of
 * the preservation runner.
 */
class ReceiptHashStepTest extends IntegrationTestCase {
	private const STEP = '1040Date20261217000000';
	private const TABLE = 'chorestrike_commands';

	private int $houseId;
	private int $ownerId;

	protected function setUp(): void {
		parent::setUp();
		$this->houseId = $this->createHouse('rhs_owner', 'Receipt House');
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select('id')->from('chorestrike_house_users')
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($this->houseId, IQueryBuilder::PARAM_INT)))
			->executeQuery();
		$this->ownerId = (int)$result->fetchOne();
		$result->closeCursor();
	}

	protected function tearDown(): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete(self::TABLE)
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($this->houseId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
		parent::tearDown();
	}

	private function insertReceipt(string $uuid, string $hash, ?int $actorId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->insert(self::TABLE)->values([
			'house_id' => $qb->createNamedParameter($this->houseId, IQueryBuilder::PARAM_INT),
			'actor_house_user_id' => $qb->createNamedParameter($actorId, $actorId === null ? IQueryBuilder::PARAM_NULL : IQueryBuilder::PARAM_INT),
			'command_uuid' => $qb->createNamedParameter($uuid),
			'action' => $qb->createNamedParameter('house.coin_factor'),
			'payload_hash' => $qb->createNamedParameter($hash),
			'result_refs' => $qb->createNamedParameter('{"ok":true}'),
			'status' => $qb->createNamedParameter(CommandReceipt::STATUS_COMMITTED),
			'created_at' => $qb->createNamedParameter('2026-11-20 10:00:00'),
		])->executeStatement();
	}

	/**
	 * Receipts as the installed build left them: two unkeyed ones, one of
	 * them of an account erased since (no actor), one keyed and one that an
	 * erasure of the release candidate already marked.
	 *
	 * @return array{unkeyed: string, keyed: string}
	 */
	private function seedReceipts(): array {
		$unkeyed = hash('sha256', '{"action":"house.coin_factor","payload":{"factor":2,"userId":"rhs_gone"}}');
		$keyed = \OC::$server->get(CommandService::class)->hashPayload(['action' => 'house.coin_factor', 'payload' => ['userId' => 'rhs_gone', 'factor' => 2]]);
		$this->insertReceipt('88888888-8888-4888-8888-888888888881', $unkeyed, $this->ownerId);
		$this->insertReceipt('88888888-8888-4888-8888-888888888882', $unkeyed, null);
		$this->insertReceipt('88888888-8888-4888-8888-888888888883', $keyed, $this->ownerId);
		$this->insertReceipt('88888888-8888-4888-8888-888888888884', CommandReceipt::FORGOTTEN_HASH, $this->ownerId);
		return ['unkeyed' => $unkeyed, 'keyed' => $keyed];
	}

	/** @return array<string, array<string, mixed>> Raw receipts of the fixture house by command key. */
	private function rawRows(): array {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select('*')->from(self::TABLE)
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($this->houseId, IQueryBuilder::PARAM_INT)))
			->executeQuery();
		$rows = [];
		foreach ($result->fetchAll() as $row) {
			$rows[(string)$row['command_uuid']] = $row;
		}
		$result->closeCursor();
		ksort($rows);
		return $rows;
	}

	private function runStep(?IOutput $output = null): void {
		\OC::$server->get(Version1040Date20261217000000::class)
			->postSchemaChange($output ?? $this->createMock(IOutput::class), static fn () => null, []);
	}

	public function testStep_ForgetsEveryUnkeyedHash_AndNothingElse(): void {
		$hashes = $this->seedReceipts();
		$before = $this->rawRows();
		self::assertCount(4, $before);

		$this->db->beginTransaction();
		try {
			$this->runStep();
			$after = $this->rawRows();
			$this->runStep();
			$again = $this->rawRows();
		} finally {
			$this->db->rollBack();
		}

		self::assertSame(array_keys($before), array_keys($after), 'no receipt appears or disappears');
		$stored = array_column($after, 'payload_hash');
		self::assertSame(
			[CommandReceipt::FORGOTTEN_HASH, CommandReceipt::FORGOTTEN_HASH, $hashes['keyed'], CommandReceipt::FORGOTTEN_HASH],
			$stored,
			'both unkeyed hashes go, also without an actor; the keyed one and the marker stay'
		);
		self::assertNotContains($hashes['unkeyed'], $stored);
		foreach ($before as $uuid => $row) {
			unset($row['payload_hash'], $after[$uuid]['payload_hash']);
			self::assertSame($row, $after[$uuid], 'every other column is untouched');
		}
		self::assertSame($stored, array_column($again, 'payload_hash'), 'a second run changes nothing');
		self::assertSame($before, $this->rawRows(), 'the rollback left the fixture as seeded');
	}

	public function testStep_ReportsHowManyReceiptsItChanged(): void {
		$this->seedReceipts();
		$output = $this->createMock(IOutput::class);
		$output->expects(self::once())->method('info')->with(self::matchesRegularExpression('/^Payload hash forgotten in \d+ command receipts$/'));

		$this->db->beginTransaction();
		try {
			$this->runStep($output);
		} finally {
			$this->db->rollBack();
		}
	}

	public function testRunner_DoesNotApplyTheRecordedStepAgain(): void {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select('version')->from('migrations')
			->where($qb->expr()->eq('app', $qb->createNamedParameter('chorestrike')))
			->andWhere($qb->expr()->eq('version', $qb->createNamedParameter(self::STEP)))
			->executeQuery();
		$recorded = $result->fetchAll();
		$result->closeCursor();
		self::assertCount(1, $recorded, 'the installation records the step exactly once');

		$this->seedReceipts();
		$before = $this->rawRows();

		(new MigrationService('chorestrike', \OC::$server->get(Connection::class)))->migrate();

		self::assertSame($before, $this->rawRows(), 'a recorded step is not applied again');
	}
}
