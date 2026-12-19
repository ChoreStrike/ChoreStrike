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
use OCA\ChoreStrike\Db\WalletMapper;
use OCA\ChoreStrike\Migration\Version1041Date20261219000000;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\Migration\IOutput;

/**
 * The step Version1041 on the real database of every supported provider
 * (CS-PLAN-092, D-092-95): the wallet of a member who left before the
 * update gets the membership ids that the ledger and the rewards still
 * name beside it; a current member's wallet and one without such a row
 * stay empty, and no other column changes.
 *
 * The data part reads every wallet of the installation, so it runs inside
 * a transaction that is rolled back. The real app upgrade from
 * `0.8.0-alpha.5` is the P4 proof of the preservation runner.
 */
class FormerMemberStepTest extends IntegrationTestCase {
	private const STEP = '1041Date20261219000000';

	private function step(): Version1041Date20261219000000 {
		return \OC::$server->get(Version1041Date20261219000000::class);
	}

	private function insert(string $table, array $values): void {
		$qb = $this->db->getQueryBuilder();
		$qb->insert($table)
			->values(array_map(static fn (int|string $value) => $qb->createNamedParameter($value, is_int($value) ? IQueryBuilder::PARAM_INT : IQueryBuilder::PARAM_STR), $values))
			->executeStatement();
	}

	/** @return array<int, array<string, mixed>> The raw wallets of the house by id. */
	private function wallets(int $houseId): array {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select('*')->from('chorestrike_wallets')
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->orderBy('id')->executeQuery();
		$rows = array_column($result->fetchAll(), null, 'id');
		$result->closeCursor();
		return $rows;
	}

	public function testStep_StoresTheEndedMembershipsTheRowsStillName_AndNothingElse(): void {
		$houseId = $this->createHouse('fms_owner', 'Former House');
		$wallets = \OC::$server->get(WalletMapper::class);
		$ownerWallet = (int)$wallets->createOrGet($houseId, 'fms_owner')->getId();
		$gone = (int)$wallets->createOrGet($houseId, 'fms_gone')->getId();
		$silent = (int)$wallets->createOrGet($houseId, 'fms_silent')->getId();
		$qb = $this->db->getQueryBuilder();
		$ownerId = (int)$qb->select('id')->from('chorestrike_house_users')
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->executeQuery()->fetchOne();
		// Ids no membership has: the account was a member three times.
		[$first, $second, $third] = [900000001, 900000002, 900000003];
		$at = '2026-11-20 10:00:00';

		$this->db->beginTransaction();
		try {
			$entry = ['wallet_id' => $ownerWallet, 'source_kind' => 'completion', 'source_id' => 900000001, 'delta_minor' => 1, 'reason_code' => 'test', 'created_at' => $at];
			$this->insert('chorestrike_wallet_entries', $entry + ['source_revision' => 1, 'actor_wallet_id' => $gone, 'actor_house_user_id' => $second]);
			$this->insert('chorestrike_wallet_entries', $entry + ['source_revision' => 2, 'actor_wallet_id' => $gone, 'actor_house_user_id' => $second]);
			$this->insert('chorestrike_wallet_entries', $entry + ['source_revision' => 3, 'actor_wallet_id' => $ownerWallet, 'actor_house_user_id' => $ownerId]);
			$this->insert('chorestrike_request_events', ['request_id' => 900000001, 'revision' => 1, 'action' => 'create', 'new_state' => 'pending', 'actor_wallet_id' => $gone, 'actor_house_user_id' => $first, 'created_at' => $at]);
			$this->insert('chorestrike_reward_items', ['house_id' => $houseId, 'title' => 'Cinema', 'price_minor' => 1, 'created_by_wallet_id' => $gone, 'created_by_house_user_id' => $third, 'created_at' => $at, 'updated_at' => $at]);
			$before = $this->wallets($houseId);

			$this->step()->postSchemaChange($this->createMock(IOutput::class), static fn () => null, []);
			$after = $this->wallets($houseId);
			$stored = array_map(static fn (int $id): ?array => $wallets->find($id)->getFormerMemberIds(), [$gone, $silent, $ownerWallet]);
			$this->step()->postSchemaChange($this->createMock(IOutput::class), static fn () => null, []);
			$again = $this->wallets($houseId);
		} finally {
			$this->db->rollBack();
		}

		self::assertSame([[$first, $second, $third], null, null], $stored, 'every ended membership once; the silent and the current member have none');
		self::assertEquals($after, $again, 'a second run changes nothing');
		$withoutTheColumn = static fn (array $row): array => array_diff_key($row, ['former_member_ids' => true]);
		self::assertSame(array_map($withoutTheColumn, $before), array_map($withoutTheColumn, $after), 'every other column is untouched');
	}

	public function testSchemaPart_OnTheInstalledSchema_AddsTheColumnOnce_AndTheRunnerRecordsTheStep(): void {
		self::assertInstanceOf(ConnectionAdapter::class, $this->db);
		$schema = new SchemaWrapper($this->db->getInner());
		$columns = static fn (ISchemaWrapper $schema): array => array_map(static fn ($column): string => $column->getName(), array_values($schema->getTable('chorestrike_wallets')->getColumns()));
		$installed = $columns($schema);

		$result = $this->step()->changeSchema($this->createMock(IOutput::class), static fn (): ISchemaWrapper => $schema, []);

		self::assertContains('former_member_ids', $installed);
		self::assertSame($installed, $columns($result));

		(new MigrationService('chorestrike', \OC::$server->get(Connection::class)))->migrate();
		$qb = $this->db->getQueryBuilder();
		$recorded = $qb->select($qb->func()->count('*'))->from('migrations')
			->where($qb->expr()->eq('app', $qb->createNamedParameter('chorestrike')))
			->andWhere($qb->expr()->eq('version', $qb->createNamedParameter(self::STEP)))
			->executeQuery()->fetchOne();
		self::assertSame(1, (int)$recorded, 'the installation records the step exactly once');
	}
}
