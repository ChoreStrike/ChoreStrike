<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Migration;

use Closure;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;

/**
 * CS-PLAN-092 WP-S (BUG-SEC-004, operator decision Q-092-11): command
 * receipts from before `0.8.0-alpha.6` lose their payload hash.
 *
 * Those receipts store an unkeyed SHA-256 of their payload, and a payload
 * may name a member by the Nextcloud user ID, so someone with the database
 * alone could tie a receipt to a guessed ID, also after that account was
 * erased. One statement replaces every hash without the keyed marker
 * `k1:` by `k1:-`, which no payload produces. A retry of a command from
 * before the update then answers with a conflict instead of replaying;
 * nothing is carried out twice. Keyed hashes stay as they are.
 *
 * Data only: it changes no table definition and one column of one table.
 * Both values are written out here because an applied step never changes,
 * whatever the classes of a later release say.
 *
 * A fresh install applies the schema steps only, so this step does not
 * run there; it has no receipts.
 */
class Version1040Date20261217000000 extends SimpleMigrationStep {
	public function __construct(
		private IDBConnection $db,
	) {
	}

	/**
	 * @param IOutput $output
	 * @param Closure $schemaClosure The `\Closure` returns a `ISchemaWrapper`
	 * @param array $options
	 */
	public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		$qb = $this->db->getQueryBuilder();
		$rows = $qb->update('chorestrike_commands')
			->set('payload_hash', $qb->createNamedParameter('k1:-'))
			->where($qb->expr()->notLike('payload_hash', $qb->createNamedParameter('k1:%')))
			->executeStatement();
		$output->info('Payload hash forgotten in ' . $rows . ' command receipts');
	}
}
