<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Migration;

use Closure;
use OCP\DB\ISchemaWrapper;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * CS-PLAN-092 (final review, D-092-95): a wallet keeps
 * the ids of the memberships that ended.
 *
 * The rows a member caused, such as a recorded completion, a receipt or a
 * medal, name the membership by its id. When a member left and the account
 * was deleted later, nothing led from the account to that id any more, so
 * the erasure left it on those rows. Since `0.8.0-alpha.6` a departure
 * stores the id on the wallet, which outlives the membership.
 *
 * For members who left before the update, the step reads the id from the
 * rows that name a person by wallet and by membership: the ledger and the
 * rewards. Somebody who left and never caused such a row stays without an
 * id. Only the new column is written.
 *
 * A fresh install applies the schema part only; it has no departed member.
 */
class Version1041Date20261219000000 extends SimpleMigrationStep {
	/** Rows that name a person twice: table => [wallet column, membership column]. */
	private const PAIRS = [
		'chorestrike_wallet_entries' => ['actor_wallet_id', 'actor_house_user_id'],
		'chorestrike_request_events' => ['actor_wallet_id', 'actor_house_user_id'],
		'chorestrike_reward_requests' => ['approved_by_wallet_id', 'approved_by_house_user_id'],
		'chorestrike_reward_items' => ['created_by_wallet_id', 'created_by_house_user_id'],
	];

	public function __construct(
		private IDBConnection $db,
	) {
	}

	/**
	 * @param IOutput $output
	 * @param Closure $schemaClosure The `\Closure` returns a `ISchemaWrapper`
	 * @param array $options
	 * @return null|ISchemaWrapper
	 */
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		$wallets = $schema->getTable('chorestrike_wallets');
		if (!$wallets->hasColumn('former_member_ids')) {
			// A JSON list in a text column: SQLite drops the type of a JSON
			// column that is added to an existing table, and Nextcloud's
			// schema check would name the table after every update.
			$wallets->addColumn('former_member_ids', 'text', ['notnull' => false]);
		}
		return $schema;
	}

	/**
	 * @param IOutput $output
	 * @param Closure $schemaClosure The `\Closure` returns a `ISchemaWrapper`
	 * @param array $options
	 */
	public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		$endedByWallet = [];
		foreach (self::PAIRS as $table => [$walletColumn, $memberColumn]) {
			foreach ($this->endedMemberships($table, $walletColumn, $memberColumn) as [$walletId, $memberId]) {
				$endedByWallet[$walletId][$memberId] = $memberId;
			}
		}

		$filled = 0;
		foreach ($endedByWallet as $walletId => $memberIds) {
			sort($memberIds);
			$qb = $this->db->getQueryBuilder();
			$filled += $qb->update('chorestrike_wallets')
				->set('former_member_ids', $qb->createNamedParameter($memberIds, IQueryBuilder::PARAM_JSON))
				->where($qb->expr()->eq('id', $qb->createNamedParameter($walletId, IQueryBuilder::PARAM_INT)))
				->executeStatement();
		}
		$output->info('Ended memberships stored on ' . $filled . ' wallets');
	}

	/** @return list<array{0: int, 1: int}> Wallet id and membership id of every pair whose membership is gone */
	private function endedMemberships(string $table, string $walletColumn, string $memberColumn): array {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->selectDistinct(['r.' . $walletColumn, 'r.' . $memberColumn])
			->from($table, 'r')
			->leftJoin('r', 'chorestrike_house_users', 'm', $qb->expr()->eq('m.id', 'r.' . $memberColumn))
			->where($qb->expr()->isNotNull('r.' . $walletColumn))
			->andWhere($qb->expr()->isNotNull('r.' . $memberColumn))
			->andWhere($qb->expr()->isNull('m.id'))
			->executeQuery();
		$pairs = array_map(static fn (array $row): array => [(int)$row[$walletColumn], (int)$row[$memberColumn]], $result->fetchAll());
		$result->closeCursor();
		return $pairs;
	}
}
