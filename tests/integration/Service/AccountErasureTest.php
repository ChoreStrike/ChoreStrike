<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Service;

use OCA\ChoreStrike\Db\CommandReceipt;
use OCA\ChoreStrike\Db\HouseUser;
use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Db\WalletMapper;
use OCA\ChoreStrike\Service\AccountErasureService;
use OCA\ChoreStrike\Service\ActivityService;
use OCA\ChoreStrike\Service\CommandService;
use OCA\ChoreStrike\Service\CompletionService;
use OCA\ChoreStrike\Service\HouseService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCA\ChoreStrike\Tests\Integration\Support\StoredTimelineFixtures;
use OCP\DB\QueryBuilder\IQueryBuilder;

/**
 * CS-PLAN-071 WP0 T0: the account-erasure gate (Q-070-02 / RF-070-17 WP0
 * portion) on the real DB.
 *
 * Matrix (parent §4.3 "Q-070-02 erasure matrix full pass"):
 *  - for every membership of the deleted UID: house_users, task_assignees,
 *    medals and minigame_scores rows are gone, the wallet with its
 *    wallet_entries is gone, commands receipts lose the actor but survive,
 *    completed_tasks actor references are nulled while the anonymous shared
 *    work facts survive;
 *  - already-departed accounts (wallet without membership) are swept;
 *  - ordinary departure preserves the wallet; re-invitation reattaches it;
 *  - a recreated same-UID account gets FRESH membership/wallet ids and
 *    cannot rebind prior data (no personal read leakage);
 *  - activity reads render anonymized actors through the localized
 *    placeholder.
 */
class AccountErasureTest extends IntegrationTestCase {
	use StoredTimelineFixtures;

	/** @var int[] */
	private array $cleanupWalletIds = [];
	/** @var int[] */
	private array $cleanupCompletionIds = [];
	/** @var string[] */
	private array $cleanupScoreUserIds = [];
	/** @var int[] Houses whose WP2 pause/agreement facts this test created. */
	private array $cleanupPauseHouseIds = [];

	protected function tearDown(): void {
		foreach ($this->cleanupPauseHouseIds as $houseId) {
			$this->db->executeStatement(
				'DELETE FROM *PREFIX*chorestrike_pauses WHERE house_id = ?',
				[$houseId]
			);
			$this->db->executeStatement(
				'DELETE FROM *PREFIX*chorestrike_agreements WHERE occurrence_id IN'
				. ' (SELECT id FROM *PREFIX*chorestrike_occurrences WHERE house_id = ?)',
				[$houseId]
			);
			$this->db->executeStatement(
				'DELETE FROM *PREFIX*chorestrike_occ_members WHERE occurrence_id IN'
				. ' (SELECT id FROM *PREFIX*chorestrike_occurrences WHERE house_id = ?)',
				[$houseId]
			);
		}
		$this->cleanupPauseHouseIds = [];
		foreach ($this->cleanupWalletIds as $id) {
			$this->db->executeStatement(
				'DELETE FROM *PREFIX*chorestrike_wallet_entries WHERE wallet_id = ?',
				[$id]
			);
			$this->deleteById('chorestrike_wallets', $id);
		}
		foreach ($this->cleanupCompletionIds as $id) {
			$this->db->executeStatement(
				'DELETE FROM *PREFIX*chorestrike_work_shares WHERE completion_id = ?',
				[$id]
			);
			$this->db->executeStatement(
				'DELETE FROM *PREFIX*chorestrike_completion_revs WHERE completion_id = ?',
				[$id]
			);
			$this->deleteById('chorestrike_completed_tasks', $id);
		}
		foreach ($this->cleanupScoreUserIds as $uid) {
			$qb = $this->db->getQueryBuilder();
			$qb->delete('chorestrike_minigame_scores')
				->where($qb->expr()->eq('user_id', $qb->createNamedParameter($uid)))
				->executeStatement();
		}
		parent::tearDown();
	}

	private function deleteById(string $table, int $id): void {
		$qb = $this->db->getQueryBuilder();
		$qb->delete($table)
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	// ========== Fixture ==========

	/**
	 * Seed a fully connected house: owner + erased member with wallet,
	 * assignment, medal, score, receipt and completions.
	 *
	 * @return array<string, int>
	 */
	private function seedHouseWithTarget(): array {
		$houseId = $this->createHouse('ae_owner', 'AE House');
		$this->addHouseMember($houseId, 'ae_target', 'AE Target', 'member');

		$floorId = $this->createFloor($houseId, 'Ground Floor', 1);
		$roomId = $this->createRoom($houseId, $floorId, 'Kitchen');
		$taskId = $this->createTask($houseId, 'AE task');
		$roomTaskId = $this->assignTaskToRoom($taskId, $roomId, 'ae_target');

		$targetHouseUserId = $this->findHouseUserId($houseId, 'ae_target');
		$ownerHouseUserId = $this->findHouseUserId($houseId, 'ae_owner');

		// Wallet + binding + one ledger entry.
		$walletId = $this->createWallet($houseId, 'ae_target');
		$this->bindWallet($targetHouseUserId, $walletId);
		$this->createWalletEntry($walletId, $ownerHouseUserId, $this->houseUserFor($houseId, 'ae_owner')->getWalletId());

		// Medal row.
		$qb = $this->db->getQueryBuilder();
		$qb->insert('chorestrike_medals')
			->values([
				'user_id' => $qb->createNamedParameter($targetHouseUserId, IQueryBuilder::PARAM_INT),
				'medal_type' => $qb->createNamedParameter('weekly_top'),
				'week_start' => $qb->createNamedParameter('2026-09-14'),
				'awarded_at' => $qb->createNamedParameter(date('Y-m-d H:i:s')),
			])
			->executeStatement();

		// Minigame score row (raw UID).
		$qb = $this->db->getQueryBuilder();
		$qb->insert('chorestrike_minigame_scores')
			->values([
				'house_id' => $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT),
				'user_id' => $qb->createNamedParameter('ae_target'),
				'game_id' => $qb->createNamedParameter('snake'),
				'score' => $qb->createNamedParameter(42, IQueryBuilder::PARAM_INT),
				'created_at' => $qb->createNamedParameter(date('Y-m-d H:i:s')),
			])
			->executeStatement();

		// A command receipt recorded by the target.
		$qb = $this->db->getQueryBuilder();
		$qb->insert('chorestrike_commands')
			->values([
				'house_id' => $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT),
				'actor_house_user_id' => $qb->createNamedParameter($targetHouseUserId, IQueryBuilder::PARAM_INT),
				'command_uuid' => $qb->createNamedParameter('22222222-2222-4222-8222-222222222222'),
				'action' => $qb->createNamedParameter('test.erasure'),
				'payload_hash' => $qb->createNamedParameter(str_repeat('c', 64)),
				'result_refs' => $qb->createNamedParameter('{"ok":true}'),
				'status' => $qb->createNamedParameter('committed'),
				'created_at' => $qb->createNamedParameter(date('Y-m-d H:i:s')),
			])
			->executeStatement();
		$receiptId = (int)$this->db->lastInsertId('chorestrike_commands');

		// Completions: one BY the target, one by the owner (combo partner
		// facts live in the deltas JSON since the CS-PLAN-064 reshape —
		// there is no combo_with_user_id column in the WP0 schema).
		$completionByTarget = $this->createCompletion($roomTaskId, $targetHouseUserId);
		$ownerCompletion = $this->createCompletion($roomTaskId, $ownerHouseUserId);

		return [
			'houseId' => $houseId,
			'roomTaskId' => $roomTaskId,
			'targetHouseUserId' => $targetHouseUserId,
			'walletId' => $walletId,
			'receiptId' => $receiptId,
			'completionByTarget' => $completionByTarget,
			'ownerCompletion' => $ownerCompletion,
		];
	}

	private function createWallet(int $houseId, string $uid): int {
		$walletMapper = \OC::$server->get(WalletMapper::class);
		$wallet = $walletMapper->createOrGet($houseId, $uid);
		$this->cleanupWalletIds[] = $wallet->getId();
		return $wallet->getId();
	}

	private function bindWallet(int $houseUserId, int $walletId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_house_users')
			->set('wallet_id', $qb->createNamedParameter($walletId, IQueryBuilder::PARAM_INT))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($houseUserId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	private function createWalletEntry(int $walletId, int $actorHouseUserId, ?int $actorWalletId): void {
		$qb = $this->db->getQueryBuilder();
		$qb->insert('chorestrike_wallet_entries')
			->values([
				'wallet_id' => $qb->createNamedParameter($walletId, IQueryBuilder::PARAM_INT),
				'source_kind' => $qb->createNamedParameter('completion'),
				'source_id' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
				'source_revision' => $qb->createNamedParameter(0, IQueryBuilder::PARAM_INT),
				'delta_minor' => $qb->createNamedParameter(250, IQueryBuilder::PARAM_INT),
				'reason_code' => $qb->createNamedParameter('test.reason'),
				'actor_house_user_id' => $qb->createNamedParameter($actorHouseUserId, IQueryBuilder::PARAM_INT),
				'actor_wallet_id' => $qb->createNamedParameter($actorWalletId, IQueryBuilder::PARAM_INT),
				'created_at' => $qb->createNamedParameter(date('Y-m-d H:i:s')),
			])
			->executeStatement();
	}

	private function createCompletion(int $roomTaskId, ?int $userId): int {
		// One hour back: the activity window is half-open [start, end) — a
		// same-second insert would fall outside the exclusive end.
		$completedAt = date('Y-m-d H:i:s', time() - 3600);
		$id = $this->insertCompletionRow($roomTaskId, $userId, $completedAt);
		$this->cleanupCompletionIds[] = $id;
		return $id;
	}

	private function findHouseUserId(int $houseId, string $ncUserId): int {
		$qb = $this->db->getQueryBuilder();
		$qb->select('id')
			->from('chorestrike_house_users')
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('nextcloud_user_id', $qb->createNamedParameter($ncUserId)));
		$result = $qb->executeQuery();
		$id = (int)$result->fetchOne();
		$result->closeCursor();
		self::assertGreaterThan(0, $id, "house user row for {$ncUserId} must exist");
		return $id;
	}

	// ========== Query helpers ==========

	private function countBy(string $table, string $column, string $value): int {
		$qb = $this->db->getQueryBuilder();
		$qb->select($qb->func()->count('id'))
			->from($table)
			->where($qb->expr()->eq($column, $qb->createNamedParameter($value)));
		$result = $qb->executeQuery();
		$count = (int)$result->fetchOne();
		$result->closeCursor();
		return $count;
	}

	private function countIntBy(string $table, string $column, int $value): int {
		$qb = $this->db->getQueryBuilder();
		$qb->select($qb->func()->count('id'))
			->from($table)
			->where($qb->expr()->eq($column, $qb->createNamedParameter($value, IQueryBuilder::PARAM_INT)));
		$result = $qb->executeQuery();
		$count = (int)$result->fetchOne();
		$result->closeCursor();
		return $count;
	}

	private function fetchCompletionRow(int $id): ?array {
		$result = $this->db->executeQuery(
			'SELECT user_id, total_energy, undone_at FROM *PREFIX*chorestrike_completed_tasks WHERE id = ?',
			[$id]
		);
		$row = $result->fetch();
		$result->closeCursor();
		return $row === false ? null : $row;
	}

	private function houseUserFor(int $houseId, string $uid): HouseUser {
		$houseUserMapper = \OC::$server->get(HouseUserMapper::class);
		$member = $houseUserMapper->findByHouseAndUser($houseId, $uid);
		self::assertNotNull($member, "member {$uid} must exist");
		return $member;
	}

	private function ensureUserWithEmail(string $userId, string $email): void {
		$this->actingAs($userId);
		$userManager = \OC::$server->get(\OCP\IUserManager::class);
		$user = $userManager->get($userId);
		if ($user === null) {
			$user = $userManager->createUser($userId, 'test-password-' . $userId);
		}
		$user->setEMailAddress($email);
	}

	// ========== Tests ==========

	/**
	 * Erasure_RemovesEveryWP0StageReference_AndRetainsAnonymousFacts
	 */
	public function testErasure_RemovesEveryWP0StageReference_AndRetainsAnonymousFacts(): void {
		$f = $this->seedHouseWithTarget();

		$erasureService = \OC::$server->get(AccountErasureService::class);
		$erasureService->eraseAccount('ae_target');

		// Membership row gone.
		self::assertSame(0, $this->countBy('chorestrike_house_users', 'nextcloud_user_id', 'ae_target'), 'the membership row must be deleted');

		// Assignees gone.
		self::assertSame(0, $this->countBy('chorestrike_task_assignees', 'user_id', 'ae_target'), 'task_assignees rows must be deleted');

		// Medals gone.
		self::assertSame(0, $this->countIntBy('chorestrike_medals', 'user_id', $f['targetHouseUserId']), 'medal rows must be deleted');

		// Scores gone.
		self::assertSame(0, $this->countBy('chorestrike_minigame_scores', 'user_id', 'ae_target'), 'minigame score rows must be deleted');

		// Wallet + entries gone.
		self::assertSame(0, $this->countIntBy('chorestrike_wallets', 'id', $f['walletId']), 'the wallet row must be deleted');
		self::assertSame(0, $this->countIntBy('chorestrike_wallet_entries', 'wallet_id', $f['walletId']), 'wallet_entries must be deleted with the wallet');

		// Receipt survives, actor nulled.
		$result = $this->db->executeQuery(
			'SELECT actor_house_user_id, status FROM *PREFIX*chorestrike_commands WHERE id = ?',
			[$f['receiptId']]
		);
		$receipt = $result->fetch();
		$result->closeCursor();
		self::assertIsArray($receipt, 'the receipt row must survive erasure');
		self::assertNull($receipt['actor_house_user_id'], 'the receipt actor must be nulled');
		self::assertSame('committed', $receipt['status']);

		// Completions survive with NULL actors, facts retained.
		$byTarget = $this->fetchCompletionRow($f['completionByTarget']);
		self::assertIsArray($byTarget, 'the completion row must survive erasure');
		self::assertNull($byTarget['user_id'], 'the actor reference must be nulled');
		self::assertSame(3, (int)$byTarget['total_energy'], 'the anonymous shared work fact survives');

		$ownerRow = $this->fetchCompletionRow($f['ownerCompletion']);
		self::assertIsArray($ownerRow);
		self::assertNotNull($ownerRow['user_id'], 'the other actor keeps their reference');

		// WP5 (CS-PLAN-076 §3.7): the membership-keyed digest rows are
		// purged with the membership — never rebound, never surviving.
		self::assertSame(0, $this->countIntBy('chorestrike_digest_slots', 'house_user_id', $f['targetHouseUserId']), 'digest slot history is purged with the membership');
		self::assertSame(0, $this->countIntBy('chorestrike_digest_changes', 'house_user_id', $f['targetHouseUserId']), 'queued digest changes are purged with the membership');
	}

	/**
	 * BUG-SEC-004: after an erasure no receipt of the house carries a hash
	 * that the erased user id leads to. A receipt of another member that
	 * names the account is keyed with the instance secret and stays; one
	 * from before 0.8.0-alpha.6 lost its hash at the update
	 * ({@see \OCA\ChoreStrike\Tests\Integration\Db\ReceiptHashStepTest}),
	 * also when its account had been erased before.
	 */
	public function testErasure_NoReceiptOfTheHouseIsDerivedFromTheErasedUserId(): void {
		$f = $this->seedHouseWithTarget();
		$ownerId = $this->findHouseUserId($f['houseId'], 'ae_owner');
		$payload = ['userId' => 'ae_target', 'factor' => 2];
		$canonical = '{"action":"house.coin_factor","payload":{"factor":2,"userId":"ae_target"}}';
		// As the update leaves a receipt from before it.
		$this->updateRow('chorestrike_commands', $f['receiptId'], ['payload_hash' => CommandReceipt::FORGOTTEN_HASH]);
		$commands = \OC::$server->get(CommandService::class);
		$keyed = $commands->runCommand($f['houseId'], $ownerId, '22222222-2222-4222-8222-222222222224', 'house.coin_factor', $payload, static fn (): array => ['ok' => true]);

		\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');

		$result = $this->db->executeQuery('SELECT payload_hash FROM *PREFIX*chorestrike_commands WHERE house_id = ? ORDER BY id', [$f['houseId']]);
		$hashes = array_column($result->fetchAll(), 'payload_hash');
		$result->closeCursor();
		self::assertSame([CommandReceipt::FORGOTTEN_HASH, $keyed['receipt']->getPayloadHash()], $hashes, 'the erasure changes no hash');
		self::assertNotContains(hash('sha256', $canonical), $hashes);
		self::assertStringStartsWith(CommandReceipt::KEYED_HASH_PREFIX, $hashes[1]);
		self::assertTrue(
			$commands->runCommand($f['houseId'], $ownerId, '22222222-2222-4222-8222-222222222224', 'house.coin_factor', $payload, static fn (): array => ['ok' => false])['replay'],
			'the owner\'s keyed receipt keeps replaying'
		);
	}

	/**
	 * Erasure_DeletesTheArcadeStartPoint (CS-PLAN-090 D-090-64): the
	 * per-user setting goes with the account; another member's stays.
	 */
	public function testErasure_DeletesTheArcadeStartPoint(): void {
		$this->seedHouseWithTarget();
		$startPoints = \OC::$server->get(\OCA\ChoreStrike\Service\ArcadeStartPointStore::class);
		$startPoints->set('ae_target', 7, 1700000000);
		$startPoints->set('ae_owner', 9, 1700000000);

		try {
			\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');

			self::assertSame(['ae_owner' => ['after' => 9, 'at' => 1700000000]], $startPoints->forUsers(['ae_target', 'ae_owner']));
		} finally {
			$startPoints->forget('ae_owner');
		}
	}

	/**
	 * Erasure_DeletesTheColorScheme (CS-PLAN-090 WP-K, D-090-64): the
	 * per-user setting goes with the account; another member's stays.
	 */
	public function testErasure_DeletesTheColorScheme(): void {
		$this->seedHouseWithTarget();
		$userConfig = \OC::$server->get(\OCP\Config\IUserConfig::class);
		$userConfig->setValueString('ae_target', 'chorestrike', 'color_scheme', 'forest');
		$userConfig->setValueString('ae_owner', 'chorestrike', 'color_scheme', 'berry');
		$schemes = \OC::$server->get(\OCA\ChoreStrike\Service\ColorSchemeService::class);

		try {
			\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');

			$userConfig->clearCache('ae_target');
			self::assertFalse($userConfig->hasKey('ae_target', 'chorestrike', 'color_scheme'));
			self::assertSame('berry', $schemes->get('ae_owner'));
		} finally {
			$schemes->forget('ae_owner');
		}
	}

	/**
	 * Erasure_PurgesDigestRows_QueuedHistoryNeverSurvives
	 * (CS-PLAN-070 WP5 §3.7, Q-075-01 A): seeded digest rows die with the
	 * account's membership, including rows for OTHER houses of the same
	 * account.
	 */
	public function testErasure_PurgesDigestRows_QueuedHistoryNeverSurvives(): void {
		$f = $this->seedHouseWithTarget();

		$slotMapper = \OC::$server->get(\OCA\ChoreStrike\Db\DigestSlotMapper::class);
		$slot = new \OCA\ChoreStrike\Db\DigestSlot();
		$slot->setHouseId($f['houseId']);
		$slot->setHouseUserId($f['targetHouseUserId']);
		$slot->setLocalDay('2026-09-29');
		$slot->setZone('UTC');
		$slot->setPrefRevision(1);
		$slot->setScheduledUtc(new \DateTime('2026-09-29 18:00:00 UTC'));
		$slot->setWindowEndUtc(new \DateTime('2026-09-29 19:00:00 UTC'));
		$slot->setStatus(\OCA\ChoreStrike\Db\DigestSlot::STATUS_SENT);
		$slot->setCreatedAt(new \DateTime());
		$slot->setUpdatedAt(new \DateTime());
		$slotMapper->insertOrGet($slot);

		$changeMapper = \OC::$server->get(\OCA\ChoreStrike\Db\DigestChangeMapper::class);
		$change = new \OCA\ChoreStrike\Db\DigestChange();
		$change->setHouseId($f['houseId']);
		$change->setHouseUserId($f['targetHouseUserId']);
		$change->setObjectType('takeover');
		$change->setObjectId('9');
		$change->setCategory(\OCA\ChoreStrike\Db\DigestChange::CATEGORY_ORG);
		$change->setChangeTime(new \DateTime());
		$change->setTargetSlot('2026-09-29');
		$change->setDisposition(\OCA\ChoreStrike\Db\DigestChange::DISPOSITION_QUEUED);
		$change->setCreatedAt(new \DateTime());
		$change->setUpdatedAt(new \DateTime());
		$changeMapper->queueOrCoalesce($change);

		self::assertNotNull($slotMapper->findByHouseUserAndDay($f['houseId'], $f['targetHouseUserId'], '2026-09-29'));
		self::assertCount(1, $changeMapper->findBySlot($f['targetHouseUserId'], '2026-09-29'));

		\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');

		self::assertNull($slotMapper->findByHouseUserAndDay($f['houseId'], $f['targetHouseUserId'], '2026-09-29'), 'the slot history is swept');
		self::assertSame([], $changeMapper->findBySlot($f['targetHouseUserId'], '2026-09-29'), 'the queued history is swept');
	}

	/**
	 * Erasure_AnonymizesActorInOtherWallets_WhileKeepingLedgerFacts
	 */
	public function testErasure_AnonymizesActorInOtherWallets_WhileKeepingLedgerFacts(): void {
		$f = $this->seedHouseWithTarget();
		$ownerWalletId = $this->createWallet($f['houseId'], 'ae_owner');
		$this->createWalletEntry($ownerWalletId, $f['targetHouseUserId'], $f['walletId']);
		self::assertSame(1, $this->countIntBy('chorestrike_wallet_entries', 'wallet_id', $ownerWalletId));

		\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');

		$result = $this->db->executeQuery(
			'SELECT actor_house_user_id, actor_wallet_id, delta_minor FROM *PREFIX*chorestrike_wallet_entries WHERE wallet_id = ?',
			[$ownerWalletId]
		);
		$rows = $result->fetchAll();
		$result->closeCursor();
		self::assertCount(1, $rows, 'the other member keeps their immutable ledger movement');
		self::assertNull($rows[0]['actor_house_user_id'], 'the erased actor is detached from the surviving entry');
		self::assertNull($rows[0]['actor_wallet_id'], 'the wallet-keyed provenance is detached too');
		self::assertSame(250, (int)$rows[0]['delta_minor']);
		self::assertSame(0, $this->countIntBy('chorestrike_wallet_entries', 'wallet_id', $f['walletId']));
	}

	/**
	 * Erasure_ScrubsUserIdsFromAgreementMemberSnapshots (CS-PLAN-072 WP1,
	 * RF-072-WP1-04): agreement evidence rows survive as anonymous facts,
	 * but the member snapshots inside old_state/new_state must lose the
	 * erased account's userId binding — exactly like the schedule_revs
	 * rule-default snapshots. Nothing writes agreements any more (ADR-021
	 * decision 12); the rows a retained deployment carries are still
	 * scrubbed.
	 */
	public function testErasure_ScrubsUserIdsFromAgreementMemberSnapshots(): void {
		$f = $this->seedHouseWithTarget();

		// Stored evidence of a participant amendment: member snapshots
		// carrying plain Nextcloud userIds.
		$ownerWalletId = (int)$this->houseUserFor($f['houseId'], 'ae_owner')->getWalletId();
		$occurrenceId = $this->insertStoredOccurrence($f['houseId'], $f['roomTaskId'], '2026-09-21');
		$this->insertStoredAgreement(
			$occurrenceId,
			'share',
			['members' => [['userId' => 'ae_target', 'walletId' => $f['walletId'], 'sharePct' => 100]]],
			['members' => [
				['userId' => 'ae_target', 'walletId' => $f['walletId'], 'sharePct' => 50],
				['userId' => 'ae_owner', 'walletId' => $ownerWalletId, 'sharePct' => 50],
			]]
		);

		$statesBefore = $this->fetchAgreementStates($f['roomTaskId']);
		self::assertNotSame([], $statesBefore, 'the participant amendment recorded agreement evidence');
		$sawTargetBinding = false;
		foreach ($statesBefore as $state) {
			foreach ($state['members'] ?? [] as $member) {
				if (($member['userId'] ?? null) === 'ae_target') {
					$sawTargetBinding = true;
				}
			}
		}
		self::assertTrue($sawTargetBinding, 'the pre-erasure snapshot binds the target userId');

		$erasureService = \OC::$server->get(AccountErasureService::class);
		$erasureService->eraseAccount('ae_target');

		$scrubbedWalletFact = false;
		foreach ($this->fetchAgreementStates($f['roomTaskId']) as $state) {
			foreach ($state['members'] ?? [] as $member) {
				self::assertNotSame('ae_target', $member['userId'] ?? null, 'the erased userId must not survive in agreement evidence');
				if ((int)($member['walletId'] ?? 0) === $f['walletId']) {
					self::assertNull($member['userId'] ?? null, 'the account binding is stripped, the wallet fact stays');
					$scrubbedWalletFact = true;
				}
			}
		}
		self::assertTrue($scrubbedWalletFact, "the erased wallet's member snapshot survived as an anonymous fact");
	}

	/**
	 * Erasure_ForgetsTheWalletInClosedCycles (ADR-021 decision 3): a closed
	 * cycle is a shared fact of the household and stays; it only stops
	 * naming the erased wallet among the members it counted for.
	 */
	public function testErasure_ForgetsTheWalletInClosedCycles(): void {
		$f = $this->seedHouseWithTarget();
		$ownerWalletId = (int)$this->houseUserFor($f['houseId'], 'ae_owner')->getWalletId();
		$shared = $this->insertClosedCycle($f['houseId'], $f['roomTaskId'], '2026-09-21', '2026-09-21', [$f['walletId'], $ownerWalletId]);
		$own = $this->insertClosedCycle($f['houseId'], $f['roomTaskId'], '2026-09-22', '2026-09-22', [$f['walletId']]);

		\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');

		$cycles = \OC::$server->get(\OCA\ChoreStrike\Db\CycleMapper::class);
		$rows = [];
		foreach ($cycles->findByHouseEndingBetween($f['houseId'], '2026-09-21', '2026-09-22') as $row) {
			$rows[(int)$row->getId()] = [$row->getOutcome(), $row->responsibleWalletIds()];
		}
		self::assertSame([
			$shared => [\OCA\ChoreStrike\Db\Cycle::OUTCOME_MISSED, [$ownerWalletId]],
			$own => [\OCA\ChoreStrike\Db\Cycle::OUTCOME_MISSED, []],
		], $rows, 'both cycles stay, neither names the erased wallet');
	}

	/**
	 * CR-SVC-69: the two rewrites run under the house lock, so a long
	 * history must not cost a statement per row. Two pages of candidates
	 * with one result each are two reads and two writes per table. The
	 * reads filter in the statement: a frozen factor map that never named
	 * the wallet is not read at all; a closed cycle is read when another
	 * wallet's id holds the same digits, and left as it is.
	 */
	public function testErasure_ALongHistory_RewritesInAFewStatements(): void {
		$f = $this->seedHouseWithTarget();
		$owner = $this->createWallet($f['houseId'], 'ae_owner');
		$target = $f['walletId'];
		$ownerHouseUserId = $this->findHouseUserId($f['houseId'], 'ae_owner');
		$history = [[500, [$target, $owner]], [20, [$target]], [15, [$owner]]];

		$completions = [];
		$cycles = [];
		$day = 0;
		foreach ($history as $group => [$count, $walletIds]) {
			$completions[$group] = [];
			$cycles[$group] = [];
			for ($i = 0; $i < $count; $i++) {
				$key = date('Y-m-d', strtotime('2024-01-01 +' . $day++ . ' days'));
				$completions[$group][] = $this->insertCompletionRow($f['roomTaskId'], $ownerHouseUserId, $key . ' 10:00:00');
				$cycles[$group][] = $this->insertClosedCycle($f['houseId'], $f['roomTaskId'], $key, $key, $walletIds);
			}
			$qb = $this->db->getQueryBuilder();
			$qb->update('chorestrike_completed_tasks')
				->set('coin_factors', $qb->createNamedParameter(json_encode(array_fill_keys($walletIds, 2))))
				->where($qb->expr()->in('id', $qb->createNamedParameter($completions[$group], IQueryBuilder::PARAM_INT_ARRAY)))
				->executeStatement();
		}

		$counter = \OCA\ChoreStrike\Tests\Integration\Support\QueryCounter::attach($this->db);
		try {
			\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');
			$statements = $counter->sqlStatements();
		} finally {
			$counter->detach();
		}

		$touching = static fn (string ...$words): int => count(array_filter(
			$statements,
			static fn (string $sql): bool => array_all($words, static fn (string $word): bool => str_contains($sql, $word))
		));
		self::assertSame(4, $touching('chorestrike_completed_tasks', 'coin_factors'), 'two pages of frozen factors: two reads, two writes');
		self::assertSame(4, $touching('chorestrike_cycles', 'responsible'), 'two pages of closed cycles: two reads, two writes');
		self::assertSame(2, $touching('SELECT', 'chorestrike_completed_tasks', 'coin_factors', ' LIKE '), 'the reads take only rows that name the wallet');
		self::assertSame(2, $touching('SELECT', 'chorestrike_cycles', 'responsible', ' LIKE '));
		self::assertLessThan(520, count($statements), 'the whole erasure runs fewer statements than the wallet has rows');

		$factorsOf = fn (int $id): array => json_decode((string)$this->fetchColumn('chorestrike_completed_tasks', $id, 'coin_factors'), true);
		$responsibleOf = fn (int $id): array => json_decode((string)$this->fetchColumn('chorestrike_cycles', $id, 'responsible'), true);
		foreach ([0, 499] as $i) {
			self::assertSame([$owner => 2], $factorsOf($completions[0][$i]), 'the other member keeps the frozen factor');
			self::assertSame([$owner], $responsibleOf($cycles[0][$i]));
		}
		foreach ([0, 19] as $i) {
			self::assertSame([], $factorsOf($completions[1][$i]));
			self::assertSame([], $responsibleOf($cycles[1][$i]));
		}
		self::assertSame([$owner => 2], $factorsOf($completions[2][14]), 'a row that never named the wallet is untouched');
		self::assertSame([$owner], $responsibleOf($cycles[2][14]));
	}

	/**
	 * Review regression (CS-PLAN-091 WP-B1 interim Full review): sub-task
	 * ticks stay as shared facts but stop naming the erased member, in the
	 * per-cycle table and in the retained per-occurrence one.
	 */
	public function testErasure_AnonymizesTheMemberWhoTickedSubTasks(): void {
		$f = $this->seedHouseWithTarget();
		$targetId = $this->houseUserFor($f['houseId'], 'ae_target')->getId();
		$cycleTick = $this->insertTickRow('chorestrike_cycle_progress', ['cycle_key' => 'd2026-09-21'], $f['roomTaskId'], (int)$targetId);
		$storedTick = $this->insertTickRow('chorestrike_chk_progress', ['schedule_rev_id' => 1, 'ordinal' => 1], $f['roomTaskId'], (int)$targetId);

		\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');

		foreach (['chorestrike_cycle_progress' => $cycleTick, 'chorestrike_chk_progress' => $storedTick] as $table => $id) {
			$qb = $this->db->getQueryBuilder();
			$row = $qb->select('is_checked', 'checked_by_user_id')->from($table)
				->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
				->executeQuery()->fetch();
			self::assertNotFalse($row, $table . ': the tick stays');
			self::assertNull($row['checked_by_user_id'], $table . ': the member who ticked is gone');
		}
	}

	/** A ticked sub-task row of the given progress table. */
	private function insertTickRow(string $table, array $key, int $roomTaskId, int $houseUserId): int {
		$qb = $this->db->getQueryBuilder();
		$values = ['room_task_id' => $roomTaskId, 'checklist_item_id' => 1, 'is_checked' => true, 'checked_at' => '2026-09-21 10:00:00', 'checked_by_user_id' => $houseUserId] + $key;
		$qb->insert($table)->values(array_map(static fn ($value) => $qb->createNamedParameter($value, is_int($value) ? IQueryBuilder::PARAM_INT : (is_bool($value) ? IQueryBuilder::PARAM_BOOL : IQueryBuilder::PARAM_STR)), $values))->executeStatement();
		return $qb->getLastInsertId();
	}

	/**
	 * Decoded old_state/new_state member snapshots of a room task's
	 * agreement evidence rows.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function fetchAgreementStates(int $roomTaskId): array {
		$result = $this->db->executeQuery(
			'SELECT old_state, new_state FROM *PREFIX*chorestrike_agreements'
			. ' WHERE occurrence_id IN (SELECT id FROM *PREFIX*chorestrike_occurrences WHERE room_task_id = ?)',
			[$roomTaskId]
		);
		$rows = $result->fetchAll();
		$result->closeCursor();

		$states = [];
		foreach ($rows as $row) {
			foreach (['old_state', 'new_state'] as $column) {
				$decoded = json_decode((string)$row[$column], true);
				if (is_array($decoded)) {
					$states[] = $decoded;
				}
			}
		}
		return $states;
	}

	/**
	 * Erasure_PauseReferences_PersonalRowsRemovedAndSharedFactsAnonymized
	 * (CS-PLAN-073 WP2 §3.6, RF-073-WP2-10): the erased account's PERSONAL
	 * pause rows are removed with the wallet, no pause row keeps the
	 * account as requester/decider, the shared house-pause facts survive
	 * intact, and the recorded consent evidence loses its userId binding
	 * while the anonymous wallet fact stays.
	 */
	public function testErasure_PauseReferences_PersonalRowsRemovedAndSharedFactsAnonymized(): void {
		$f = $this->seedHouseWithTarget();
		$this->cleanupPauseHouseIds[] = $f['houseId'];
		$pauseService = \OC::$server->get(\OCA\ChoreStrike\Service\PauseService::class);
		$todayKey = (new \DateTime('now', new \DateTimeZone('UTC')))->format('Y-m-d');
		$uuid = static fn (): string => sprintf('%08x-%04x-4%03x-8%03x-%012x', mt_rand(), mt_rand(0, 0xffff), mt_rand(0, 0xfff), mt_rand(0, 0xfff), mt_rand());

		// Stored evidence of an owner-recorded handover onto the target —
		// the consent binds the target's userId + wallet (written by the
		// agreement commands that ADR-021 retired).
		$occurrenceId = $this->insertStoredOccurrence($f['houseId'], $f['roomTaskId'], '2026-09-21');
		$this->insertStoredAgreement(
			$occurrenceId,
			'handover',
			null,
			null,
			['attestedBy' => $this->findHouseUserId($f['houseId'], 'ae_owner'), 'subjects' => [['userId' => 'ae_target', 'walletId' => $f['walletId']]]]
		);
		$consentBefore = $this->fetchConsents($f['roomTaskId']);
		self::assertStringContainsString('ae_target', json_encode($consentBefore), 'the pre-erasure consent binds the target userId');

		// Two personal pauses of the target (self-requested, acknowledged)
		// and one shared house pause created by the owner.
		$pauseService->requestForSelf($f['houseId'], 'ae_target', [
			'commandId' => $uuid(),
			'startDate' => $todayKey,
			'endDate' => (new \DateTime($todayKey))->modify('+3 days')->format('Y-m-d'),
			'reasonCode' => \OCA\ChoreStrike\Db\Pause::REASON_TRAVEL,
		]);
		$pauseService->requestForSelf($f['houseId'], 'ae_target', [
			'commandId' => $uuid(),
			'startDate' => (new \DateTime($todayKey))->modify('+5 days')->format('Y-m-d'),
			'endDate' => (new \DateTime($todayKey))->modify('+8 days')->format('Y-m-d'),
			'reasonCode' => \OCA\ChoreStrike\Db\Pause::REASON_ILLNESS,
		]);
		$housePause = $pauseService->createHousePause($f['houseId'], 'ae_owner', [
			'commandId' => $uuid(),
			'startDate' => $todayKey,
			'endDate' => (new \DateTime($todayKey))->modify('+3 days')->format('Y-m-d'),
			'reasonCode' => \OCA\ChoreStrike\Db\Pause::REASON_OTHER,
		]);

		\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');

		// The target's personal pause rows are gone with the wallet.
		self::assertSame(0, $this->countIntBy('chorestrike_pauses', 'subject_wallet_id', $f['walletId']), 'personal pause rows are removed with the erased wallet');
		$result = $this->db->executeQuery(
			'SELECT COUNT(*) FROM *PREFIX*chorestrike_pauses WHERE requester_house_user_id = ? OR decider_house_user_id = ?',
			[$f['targetHouseUserId'], $f['targetHouseUserId']]
		);
		self::assertSame(0, (int)$result->fetchOne(), 'no pause row keeps the erased account as requester/decider');
		$result->closeCursor();

		// The shared house-pause facts survive intact.
		$result = $this->db->executeQuery(
			'SELECT scope, state, start_date, end_date FROM *PREFIX*chorestrike_pauses WHERE pause_group_id = ?',
			[$housePause['pauseGroupId']]
		);
		$houseRow = $result->fetch();
		$result->closeCursor();
		self::assertIsArray($houseRow, 'the house pause survives as a shared anonymous fact');
		self::assertSame('house', $houseRow['scope']);
		self::assertSame(\OCA\ChoreStrike\Db\Pause::STATE_ACKNOWLEDGED, $houseRow['state']);
		self::assertSame($todayKey, substr((string)$houseRow['start_date'], 0, 10));

		// The consent evidence lost the userId binding, kept the wallet fact.
		$consents = json_encode($this->fetchConsents($f['roomTaskId']));
		self::assertStringNotContainsString('ae_target', (string)$consents, 'the erased userId must not survive in consent evidence');
		self::assertStringContainsString((string)$f['walletId'], (string)$consents, 'the anonymous wallet fact stays');
	}

	/**
	 * Decoded consent payloads of a room task's agreement evidence rows.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function fetchConsents(int $roomTaskId): array {
		$result = $this->db->executeQuery(
			'SELECT consent FROM *PREFIX*chorestrike_agreements'
			. ' WHERE occurrence_id IN (SELECT id FROM *PREFIX*chorestrike_occurrences WHERE room_task_id = ?)',
			[$roomTaskId]
		);
		$consents = [];
		foreach ($result->fetchAll() as $row) {
			$decoded = json_decode((string)$row['consent'], true);
			if (is_array($decoded)) {
				$consents[] = $decoded;
			}
		}
		$result->closeCursor();
		return $consents;
	}

	/**
	 * DepartedAccount_WalletPreserved_ReinvitationReattaches_ErasureSweepsIt
	 */
	public function testDepartedAccount_WalletPreserved_ReinvitationReattaches_ErasureSweepsIt(): void {
		$houseService = \OC::$server->get(HouseService::class);
		$houseId = $this->createHouse('ae_dep_owner', 'AE Departure House');
		$this->actingAs('ae_dep_owner');
		$this->ensureUserWithEmail('ae_dep_member', 'ae_dep_member@example.com');
		// CS-PLAN-081 H3: ensureUserWithEmail leaves the invited account in
		// the session — the owner session must be explicit again.
		$this->actingAs('ae_dep_owner');

		// Invite (creates membership + wallet).
		$houseService->inviteMember($houseId, 'ae_dep_member@example.com', 'member');
		$memberHouseUserId = $this->findHouseUserId($houseId, 'ae_dep_member');
		$qb = $this->db->getQueryBuilder();
		$qb->select('wallet_id')
			->from('chorestrike_house_users')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($memberHouseUserId, IQueryBuilder::PARAM_INT)));
		$result = $qb->executeQuery();
		$firstWalletId = $result->fetchOne();
		$result->closeCursor();
		self::assertNotNull($firstWalletId, 'the invite must create and bind the wallet');
		$this->cleanupWalletIds[] = (int)$firstWalletId;

		// Ordinary departure: the wallet is PRESERVED (financial identity).
		$houseService->removeHouseMember($memberHouseUserId);
		self::assertSame(1, $this->countIntBy('chorestrike_wallets', 'id', (int)$firstWalletId), 'departure must preserve the wallet row');
		self::assertSame(0, $this->countIntBy('chorestrike_house_users', 'id', $memberHouseUserId), 'the membership row must be gone');

		// Re-invitation reattaches the SAME wallet id.
		$reattached = $houseService->inviteMember($houseId, 'ae_dep_member@example.com', 'member');
		self::assertSame((int)$firstWalletId, $reattached->getWalletId(), 'the re-invitation must reattach the preserved wallet');

		// Erasure of the (now member) account removes everything.
		$erasureService = \OC::$server->get(AccountErasureService::class);
		$erasureService->eraseAccount('ae_dep_member');
		self::assertSame(0, $this->countIntBy('chorestrike_wallets', 'id', (int)$firstWalletId), 'erasure removes the wallet');

		// Erasure of an ALREADY-DEPARTED account sweeps the orphan wallet too,
		// and closed cycles stop naming it (review regression, ADR-021).
		$orphanWalletId = $this->createWallet($houseId, 'ae_orphan');
		$roomTaskId = $this->assignTaskToRoom(
			$this->createTask($houseId, 'AE swept task'),
			$this->createRoom($houseId, $this->createFloor($houseId, 'AE Floor', 1), 'AE Room'),
			'ae_dep_owner'
		);
		$this->insertClosedCycle($houseId, $roomTaskId, '2026-09-21', '2026-09-21', [$orphanWalletId]);
		$erasureService->eraseAccount('ae_orphan');
		self::assertSame(0, $this->countIntBy('chorestrike_wallets', 'id', $orphanWalletId), 'erasure of a departed account sweeps the preserved wallet');
		$swept = \OC::$server->get(\OCA\ChoreStrike\Db\CycleMapper::class)->findByHouseEndingBetween($houseId, '2026-09-21', '2026-09-21');
		self::assertSame([[]], array_map(static fn ($row): array => $row->responsibleWalletIds(), $swept), 'the closed cycle stays and no longer names the swept wallet');
	}

	/**
	 * DepartedOnlyAccount_MinigameScoresAndWalletAreSwept
	 *
	 * A departed member has NO house_users row when their account is
	 * deleted — the membership loop never runs for them. The raw-UID
	 * minigame scores and the preserved wallet must still be erased
	 * (review finding: UID-keyed purge gap).
	 */
	public function testDepartedOnlyAccount_MinigameScoresAndWalletAreSwept(): void {
		$houseService = \OC::$server->get(HouseService::class);
		$houseId = $this->createHouse('ae_dp2_owner', 'AE Departed-Only House');
		$this->actingAs('ae_dp2_owner');
		$this->ensureUserWithEmail('ae_dp2_member', 'ae_dp2_member@example.com');
		// CS-PLAN-081 H3: restore the owner session after provisioning the
		// invited account (ensureUserWithEmail switches the session).
		$this->actingAs('ae_dp2_owner');

		$houseService->inviteMember($houseId, 'ae_dp2_member@example.com', 'member');
		$memberHouseUserId = $this->findHouseUserId($houseId, 'ae_dp2_member');
		$walletId = $this->createWallet($houseId, 'ae_dp2_member');
		$this->bindWallet($memberHouseUserId, $walletId);
		$ownerWalletId = $this->createWallet($houseId, 'ae_dp2_owner');
		$this->createWalletEntry($ownerWalletId, $memberHouseUserId, $walletId);
		$floorId = $this->createFloor($houseId, 'Departed Floor');
		$roomId = $this->createRoom($houseId, $floorId, 'Departed Room');
		$taskId = $this->createTask($houseId, 'Departed work');
		$roomTaskId = $this->assignTaskToRoom($taskId, $roomId);
		$ownerId = $this->findHouseUserId($houseId, 'ae_dp2_owner');
		$completionId = $this->createCompletion($roomTaskId, $ownerId);
		$qb = $this->db->getQueryBuilder();
		$qb->insert('chorestrike_work_shares')
			->values([
				'completion_id' => $qb->createNamedParameter($completionId, IQueryBuilder::PARAM_INT),
				'allocation_revision' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
				'wallet_id' => $qb->createNamedParameter($walletId, IQueryBuilder::PARAM_INT),
				'share_pct' => $qb->createNamedParameter(100, IQueryBuilder::PARAM_INT),
				'energy_minor' => $qb->createNamedParameter(300, IQueryBuilder::PARAM_INT),
				'coin_minor' => $qb->createNamedParameter(3000, IQueryBuilder::PARAM_INT),
				'created_at' => $qb->createNamedParameter(date('Y-m-d H:i:s')),
			])
			->executeStatement();

		$insertScore = function (string $uid) use ($houseId): void {
			$qb = $this->db->getQueryBuilder();
			$qb->insert('chorestrike_minigame_scores')
				->values([
					'house_id' => $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT),
					'user_id' => $qb->createNamedParameter($uid),
					'game_id' => $qb->createNamedParameter('snake'),
					'score' => $qb->createNamedParameter(10, IQueryBuilder::PARAM_INT),
					'created_at' => $qb->createNamedParameter(date('Y-m-d H:i:s')),
				])
				->executeStatement();
		};
		$insertScore('ae_dp2_member');
		$insertScore('ae_dp2_owner');
		$this->cleanupScoreUserIds[] = 'ae_dp2_member';
		$this->cleanupScoreUserIds[] = 'ae_dp2_owner';

		// Depart first — the wallet survives as dormant identity.
		$houseService->removeHouseMember($memberHouseUserId);
		self::assertSame(1, $this->countIntBy('chorestrike_work_shares', 'wallet_id', $walletId), 'departure keeps the wallet share');

		$erasureService = \OC::$server->get(AccountErasureService::class);
		$erasureService->eraseAccount('ae_dp2_member');

		self::assertSame(0, $this->countBy('chorestrike_minigame_scores', 'user_id', 'ae_dp2_member'), 'the departed-only account\'s raw-UID scores must be swept');
		self::assertSame(1, $this->countBy('chorestrike_minigame_scores', 'user_id', 'ae_dp2_owner'), 'other members keep their scores');
		self::assertSame(0, $this->countIntBy('chorestrike_wallets', 'id', $walletId), 'the preserved wallet must be swept');
		$result = $this->db->executeQuery(
			'SELECT wallet_id, share_pct, energy_minor FROM *PREFIX*chorestrike_work_shares WHERE completion_id = ?',
			[$completionId]
		);
		$share = $result->fetch();
		$result->closeCursor();
		self::assertIsArray($share, 'shared work evidence survives erasure');
		self::assertNull($share['wallet_id'], 'departed wallet identity must be detached');
		self::assertSame(100, (int)$share['share_pct']);
		self::assertSame(300, (int)$share['energy_minor']);
		$result = $this->db->executeQuery(
			'SELECT actor_house_user_id, actor_wallet_id, delta_minor FROM *PREFIX*chorestrike_wallet_entries WHERE wallet_id = ?',
			[$ownerWalletId]
		);
		$entry = $result->fetch();
		$result->closeCursor();
		self::assertIsArray($entry, 'another member\'s wallet entry survives the departed account erasure');
		self::assertNull($entry['actor_house_user_id'], 'the departed actor reference is removed');
		self::assertNull($entry['actor_wallet_id'], 'the departed wallet provenance is removed');
		self::assertSame(250, (int)$entry['delta_minor']);
	}

	/**
	 * Review regression (BUG-SEC-003): erasing an already-departed account
	 * removes the stored-appointment links a member's erasure removes — the
	 * appointment member rows, the raw UID in rule-default, agreement and
	 * consent snapshots, and the personal absences. The shared facts stay.
	 */
	public function testDepartedAccount_ErasureScrubsItsStoredAppointmentLinks(): void {
		$houseId = $this->createHouse('ae_ds_owner', 'AE Departed Links House');
		$this->cleanupPauseHouseIds[] = $houseId;
		$this->addHouseMember($houseId, 'ae_ds_member', 'AE Departed Member', 'member');
		$memberId = $this->findHouseUserId($houseId, 'ae_ds_member');
		$walletId = $this->createWallet($houseId, 'ae_ds_member');
		$this->bindWallet($memberId, $walletId);
		$roomTaskId = $this->assignTaskToRoom(
			$this->createTask($houseId, 'AE departed links task'),
			$this->createRoom($houseId, $this->createFloor($houseId, 'AE Floor', 1), 'AE Room'),
			'ae_ds_owner'
		);
		$member = ['userId' => 'ae_ds_member', 'walletId' => $walletId, 'sharePct' => 100];
		$this->insertStoredRevision($roomTaskId, '2026-09-21', ['default_members' => json_encode([$member])]);
		$occurrenceId = $this->insertStoredOccurrence($houseId, $roomTaskId, '2026-09-21');
		$this->insertStoredMember($occurrenceId, $walletId);
		$this->insertStoredAgreement($occurrenceId, 'share', ['members' => [$member]], ['members' => [$member]], ['subjects' => [$member]]);
		$refs = $this->seedUserIdReferences($houseId, 'ae_ds_member', 'ae_ds_owner');
		$todayKey = (new \DateTime('now', new \DateTimeZone('UTC')))->format('Y-m-d');
		\OC::$server->get(\OCA\ChoreStrike\Service\PauseService::class)->requestForSelf($houseId, 'ae_ds_member', [
			'commandId' => '33333333-3333-4333-8333-333333333333',
			'startDate' => $todayKey,
			'endDate' => (new \DateTime($todayKey))->modify('+3 days')->format('Y-m-d'),
			'reasonCode' => \OCA\ChoreStrike\Db\Pause::REASON_TRAVEL,
		]);

		// Depart first: the wallet and everything keyed by it stay.
		$this->actingAs('ae_ds_owner');
		\OC::$server->get(HouseService::class)->removeHouseMember($memberId);
		self::assertSame(1, $this->countIntBy('chorestrike_occ_members', 'wallet_id', $walletId), 'departure keeps the appointment link');
		self::assertGreaterThan(0, $this->countIntBy('chorestrike_pauses', 'subject_wallet_id', $walletId), 'departure keeps the personal absence');

		\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_ds_member');

		self::assertSame(0, $this->countIntBy('chorestrike_wallets', 'id', $walletId), 'the preserved wallet is swept');
		self::assertSame(1, $this->countIntBy('chorestrike_occurrences', 'id', $occurrenceId), 'the shared appointment stays');
		self::assertSame(0, $this->countIntBy('chorestrike_occ_members', 'wallet_id', $walletId), 'its member link goes');
		self::assertSame(0, $this->countIntBy('chorestrike_pauses', 'subject_wallet_id', $walletId), 'its personal absences go');
		$snapshots = (string)json_encode([$this->fetchAgreementStates($roomTaskId), $this->fetchConsents($roomTaskId), $this->fetchDefaultMembers($roomTaskId)]);
		self::assertStringNotContainsString('ae_ds_member', $snapshots, 'no snapshot keeps the erased UID');
		self::assertSame(4, substr_count($snapshots, '"walletId":' . $walletId), 'each snapshot keeps the anonymous wallet fact');
		$this->assertUserIdReferencesForgotten($refs, 'ae_ds_owner');
	}

	/**
	 * Review regression (D-092-95): the rows a member caused name the
	 * membership id, which ends with the departure. The wallet keeps it, so
	 * a later account deletion removes the same references as the deletion
	 * of a current member's account, after every departure of that account.
	 */
	public function testDepartedAccount_ErasureRemovesTheEndedMembershipsFromTheRowsTheyCaused(): void {
		$f = $this->seedHouseWithTarget();
		$this->cleanupPauseHouseIds[] = $f['houseId'];
		$ownerId = $this->findHouseUserId($f['houseId'], 'ae_owner');
		$ids = [];
		foreach (['removed', 'left'] as $departure) {
			$memberId = $this->findHouseUserId($f['houseId'], 'ae_target');
			$ids[] = $memberId;
			$this->insertMemberReferences($f, $memberId);
			if ($departure === 'removed') {
				$this->actingAs('ae_owner');
				\OC::$server->get(HouseService::class)->removeHouseMember($memberId);
				$this->addHouseMember($f['houseId'], 'ae_target', 'AE Target', 'member');
				$this->bindWallet($this->findHouseUserId($f['houseId'], 'ae_target'), $f['walletId']);
			} else {
				$this->actingAs('ae_target');
				\OC::$server->get(HouseService::class)->leaveHouse($f['houseId']);
			}
		}
		self::assertSame($ids, \OC::$server->get(WalletMapper::class)->find($f['walletId'])->getFormerMemberIds(), 'the wallet keeps both memberships');
		$this->insertMemberReferences($f, $ownerId);
		$ownerReferences = $this->memberReferences($ownerId);

		\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');

		foreach ($ids as $memberId) {
			self::assertSame([], array_filter($this->memberReferences($memberId)), 'no row names the ended membership');
		}
		self::assertSame($ownerReferences, $this->memberReferences($ownerId), 'the references of another member stay');
		$completion = $this->fetchCompletionRow($f['completionByTarget']);
		self::assertIsArray($completion, 'the completion stays');
		self::assertNull($completion['user_id'], 'without its member');
	}

	/** One row of every kind that names the member who caused it. */
	private function insertMemberReferences(array $f, int $memberId): void {
		$at = '2026-09-21 10:00:00';
		$this->insertTickRow('chorestrike_cycle_progress', ['cycle_key' => 'm' . $memberId], $f['roomTaskId'], $memberId);
		$this->insertTickRow('chorestrike_chk_progress', ['schedule_rev_id' => $memberId, 'ordinal' => 1], $f['roomTaskId'], $memberId);
		$rows = [
			'chorestrike_medals' => ['user_id' => $memberId, 'medal_type' => 'rhythm_3', 'week_start' => '2026-09-21', 'awarded_at' => $at],
			'chorestrike_commands' => ['house_id' => $f['houseId'], 'actor_house_user_id' => $memberId, 'command_uuid' => $this->newCommandId(), 'action' => 'test.departed', 'payload_hash' => 'k1:-', 'result_refs' => '{}', 'status' => 'committed', 'created_at' => $at],
			'chorestrike_completion_revs' => ['completion_id' => $f['completionByTarget'], 'revision' => $memberId, 'action' => 'completion', 'actor_house_user_id' => $memberId, 'command_uuid' => $this->newCommandId(), 'created_at' => $at],
			'chorestrike_agreements' => ['occurrence_id' => $this->insertStoredOccurrence($f['houseId'], $f['roomTaskId'], '2026-09-21'), 'revision' => 1, 'kind' => 'share', 'actor_house_user_id' => $memberId, 'created_at' => $at],
			'chorestrike_pauses' => ['house_id' => $f['houseId'], 'pause_group_id' => $memberId, 'revision' => 1, 'scope' => 'house', 'requester_house_user_id' => $memberId, 'decider_house_user_id' => $memberId, 'state' => 'acknowledged', 'reason_code' => 'travel', 'start_date' => '2026-09-21', 'end_date' => '2026-09-22', 'timezone' => 'UTC', 'created_at' => $at, 'updated_at' => $at],
		];
		foreach ($rows as $table => $values) {
			$qb = $this->db->getQueryBuilder();
			$qb->insert($table)->values(array_map(static fn (int|string $value) => $qb->createNamedParameter($value, is_int($value) ? IQueryBuilder::PARAM_INT : IQueryBuilder::PARAM_STR), $values))->executeStatement();
		}
	}

	/** @return array<string, int> How many rows name the membership, by table and column. */
	private function memberReferences(int $memberId): array {
		$counts = [];
		foreach ([
			'medals.user_id', 'commands.actor_house_user_id', 'completed_tasks.user_id', 'completion_revs.actor_house_user_id',
			'agreements.actor_house_user_id', 'pauses.requester_house_user_id', 'pauses.decider_house_user_id',
			'cycle_progress.checked_by_user_id', 'chk_progress.checked_by_user_id',
		] as $reference) {
			[$table, $column] = explode('.', $reference);
			$counts[$reference] = $this->countIntBy('chorestrike_' . $table, $column, $memberId);
		}
		return $counts;
	}

	/**
	 * Review regression (D-091-165, D-091-166): erasing a member removes its
	 * raw Nextcloud user id from the house's other rows — the creator of
	 * definitions, the takeover names of room tasks, the assigner of
	 * assignments — and a recreated account with the same user id no longer
	 * sees the private definition the erased member created.
	 */
	public function testErasure_ForgetsTheRawUserIdOnDefinitionsTakeoversAndAssignments(): void {
		$f = $this->seedHouseWithTarget();
		$this->cleanupPauseHouseIds[] = $f['houseId'];
		$refs = $this->seedUserIdReferences($f['houseId'], 'ae_target', 'ae_owner');

		\OC::$server->get(AccountErasureService::class)->eraseAccount('ae_target');

		$this->assertUserIdReferencesForgotten($refs, 'ae_owner');
		$this->addHouseMember($f['houseId'], 'ae_target', 'AE Target again', 'member');
		$visible = \OC::$server->get(\OCA\ChoreStrike\Db\TaskMapper::class)
			->findVisibleByHouse($f['houseId'], $this->houseUserFor($f['houseId'], 'ae_target'));
		$visibleIds = array_map(static fn ($task): int => (int)$task->getId(), $visible);
		self::assertNotContains($refs['ownTask'], $visibleIds, 'a recreated account never sees the erased member\'s private definition');
		self::assertContains($refs['ownTask'], array_map(
			static fn ($task): int => (int)$task->getId(),
			\OC::$server->get(\OCA\ChoreStrike\Db\TaskMapper::class)->findVisibleByHouse($f['houseId'], $this->houseUserFor($f['houseId'], 'ae_owner'))
		), 'its remaining assignee still sees it');
	}

	/**
	 * The raw-user-id references an account leaves in a house, next to the
	 * same references of another member, which stay: a private definition it
	 * created (in a room, assigned to the other member), one no room links, a
	 * room task it took over, one it had before someone took it over, an
	 * assignment it made and a weekly-planner consent naming it as a plain
	 * subject.
	 *
	 * @return array<string, int>
	 */
	private function seedUserIdReferences(int $houseId, string $uid, string $other): array {
		$roomId = $this->createRoom($houseId, $this->createFloor($houseId, 'AE Uid Floor', 9), 'AE Uid Room');
		$refs = [
			'ownTask' => $this->createTask($houseId, 'AE private of the erased'),
			'unlinkedTask' => $this->createTask($houseId, 'AE unlinked private'),
			'otherTask' => $this->createTask($houseId, 'AE private of the other'),
		];
		foreach (['ownTask' => $uid, 'unlinkedTask' => $uid, 'otherTask' => $other] as $key => $owner) {
			$this->updateRow('chorestrike_tasks', $refs[$key], ['visibility_type' => 'private', 'owner_user_id' => $owner]);
		}
		$refs['taken'] = $this->assignTaskToRoom($refs['ownTask'], $roomId, $other);
		$refs['lost'] = $this->assignTaskToRoom($refs['otherTask'], $roomId, $other);
		$this->updateRow('chorestrike_room_tasks', $refs['taken'], ['claimed_by_user' => $uid, 'original_assignee' => $other]);
		$this->updateRow('chorestrike_room_tasks', $refs['lost'], ['claimed_by_user' => $other, 'original_assignee' => $uid]);
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_task_assignees')
			->set('assigned_by', $qb->createNamedParameter($uid))
			->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($refs['taken'], IQueryBuilder::PARAM_INT)))
			->executeStatement();
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_task_assignees')
			->set('assigned_by', $qb->createNamedParameter($other))
			->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($refs['lost'], IQueryBuilder::PARAM_INT)))
			->executeStatement();
		$refs['consent'] = $this->insertStoredAgreement(
			$this->insertStoredOccurrence($houseId, $refs['taken'], '2026-09-21'),
			'share',
			null,
			null,
			['attestedBy' => 1, 'subjects' => [$uid, $other]]
		);
		return $refs;
	}

	/** @param array<string, int> $refs From {@see seedUserIdReferences()} */
	private function assertUserIdReferencesForgotten(array $refs, string $other): void {
		$owners = [];
		foreach (['ownTask', 'unlinkedTask', 'otherTask'] as $key) {
			$owners[$key] = $this->fetchColumn('chorestrike_tasks', $refs[$key], 'owner_user_id');
		}
		self::assertSame(['ownTask' => null, 'unlinkedTask' => null, 'otherTask' => $other], $owners, 'only the erased creator goes');
		self::assertNull($this->fetchColumn('chorestrike_room_tasks', $refs['taken'], 'claimed_by_user'));
		self::assertSame($other, $this->fetchColumn('chorestrike_room_tasks', $refs['taken'], 'original_assignee'));
		self::assertSame($other, $this->fetchColumn('chorestrike_room_tasks', $refs['lost'], 'claimed_by_user'));
		self::assertNull($this->fetchColumn('chorestrike_room_tasks', $refs['lost'], 'original_assignee'));
		$assigners = [];
		foreach (['taken', 'lost'] as $key) {
			$result = $this->db->executeQuery('SELECT assigned_by FROM *PREFIX*chorestrike_task_assignees WHERE room_task_id = ?', [$refs[$key]]);
			$assigners[$key] = $result->fetchOne();
			$result->closeCursor();
		}
		self::assertSame(['taken' => null, 'lost' => $other], $assigners, 'only the erased assigner goes');
		$result = $this->db->executeQuery('SELECT consent FROM *PREFIX*chorestrike_agreements WHERE id = ?', [$refs['consent']]);
		$consent = json_decode((string)$result->fetchOne(), true);
		$result->closeCursor();
		self::assertSame([null, $other], $consent['subjects'] ?? null, 'the planner consent keeps its other subject');
	}

	/** @param array<string, mixed> $values */
	private function updateRow(string $table, int $id, array $values): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update($table)->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)));
		foreach ($values as $column => $value) {
			$qb->set($column, $qb->createNamedParameter($value));
		}
		$qb->executeStatement();
	}

	private function fetchColumn(string $table, int $id, string $column): mixed {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select($column)->from($table)
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->executeQuery();
		$value = $result->fetchOne();
		$result->closeCursor();
		return $value;
	}

	/**
	 * Decoded rule-default member snapshots of a room task's schedule revisions.
	 *
	 * @return list<mixed>
	 */
	private function fetchDefaultMembers(int $roomTaskId): array {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select('default_members')->from('chorestrike_schedule_revs')
			->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($roomTaskId, IQueryBuilder::PARAM_INT)))
			->executeQuery();
		$snapshots = array_map(static fn (array $row): mixed => json_decode((string)$row['default_members'], true), $result->fetchAll());
		$result->closeCursor();
		return $snapshots;
	}

	/**
	 * UndoAfterErasure_OwnerCorrectionSucceeds_NeverATypeError500
	 *
	 * WP3 §3.4: an erased completer (NULL actor) leaves the OWNER route —
	 * the owner's targeted correction of the erased member's completion
	 * must complete cleanly (never a TypeError 500 from feeding the NULL
	 * actor into an int-typed mapper).
	 */
	public function testUndoAfterErasure_YieldsClean403_NeverATypeError500(): void {
		$f = $this->seedHouseWithTarget();
		$houseId = $f['houseId'];

		// Make the target's completion the newest revertible row: the
		// owner's completion (same second, higher id) must drop out of
		// the LIFO unit first.
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_completed_tasks')
			->set('undone_at', $qb->createNamedParameter(date('Y-m-d H:i:s')))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($f['ownerCompletion'], IQueryBuilder::PARAM_INT)))
			->executeStatement();

		$erasureService = \OC::$server->get(AccountErasureService::class);
		$erasureService->eraseAccount('ae_target');

		$this->actingAs('ae_owner');
		$result = \OC::$server->get(CompletionService::class)->undo(
			$houseId,
			$this->houseUserFor($houseId, 'ae_owner'),
			(int)$f['completionByTarget'],
			sprintf('c3d4e5f6-a7b8-4c9d-8e0f-%012d', random_int(0, 999999999999)),
			0,
			null
		);

		self::assertTrue($result['undone'], 'the owner corrects the erased completer\'s completion');
		$row = $this->fetchCompletionRow((int)$f['completionByTarget']);
		self::assertIsArray($row);
		self::assertNotNull($row['undone_at'], 'the correction marks the evidence row undone');
	}

	/**
	 * RecreatedSameUidAccount_GetsFreshIdentity_NoRebindingOfPriorData
	 */
	public function testRecreatedSameUidAccount_GetsFreshIdentity_NoRebindingOfPriorData(): void {
		$f = $this->seedHouseWithTarget();
		$houseId = $f['houseId'];
		$oldHouseUserId = $f['targetHouseUserId'];
		$oldWalletId = $f['walletId'];

		$erasureService = \OC::$server->get(AccountErasureService::class);
		$erasureService->eraseAccount('ae_target');

		// "Recreate" the account: a fresh membership + wallet binding.
		$this->addHouseMember($houseId, 'ae_target', 'AE Target Recreated', 'member');
		$recreatedHouseUserId = $this->findHouseUserId($houseId, 'ae_target');
		$recreatedWalletId = $this->createWallet($houseId, 'ae_target');
		$this->bindWallet($recreatedHouseUserId, $recreatedWalletId);

		self::assertNotSame($oldHouseUserId, $recreatedHouseUserId, 'the recreated membership gets a fresh id');
		self::assertNotSame($oldWalletId, $recreatedWalletId, 'the recreated account gets a fresh wallet id');

		// The old anonymous completions still point at NOBODY — the recreated
		// identity cannot claim them.
		$claimed = $this->fetchCompletionRow($f['completionByTarget']);
		self::assertIsArray($claimed);
		self::assertNull($claimed['user_id'], 'the recreated account must not rebind the erased completions');
	}

	/**
	 * ErasureActiveMembership_PurgesRewardRequestsEventsWishesAndQueuedRefs
	 * (CS-PLAN-070 WP7, CS-PLAN-078 §3.4, Q-070-02): holds released, the
	 * person's requests/events/wishes purged, queued reward references
	 * removed from ALL recipients and the actor anonymized on OTHER
	 * retained records. Repeated erasure is harmless.
	 */
	public function testErasureActiveMembership_PurgesRewardRequestsEventsWishesAndQueuedRefs(): void {
		$f = $this->seedRewardErasureHouse();

		$erasureService = \OC::$server->get(AccountErasureService::class);
		$erasureService->eraseAccount('ae_rw_owner');
		// Repeated erasure is harmless.
		$erasureService->eraseAccount('ae_rw_owner');

		// The erased owner's own requests/events are purged...
		self::assertSame(0, $this->countBy('chorestrike_reward_requests', 'id', (string)$f['ownerRequestId']), 'the erased owner\'s request row is purged');
		self::assertSame(0, $this->countBy('chorestrike_request_events', 'request_id', (string)$f['ownerRequestId']), 'the erased owner\'s audit events are purged');
		// ...their created wishes are purged (both items)...
		self::assertSame(0, $this->countBy('chorestrike_reward_items', 'id', (string)$f['ownerItemId']), 'the erased person\'s own wish is purged');
		// ...and every queued reference to the purged request is gone for ALL
		// recipients, while a pause with the same number keeps its own.
		$references = $this->db->executeQuery(
			'SELECT object_type FROM *PREFIX*chorestrike_digest_changes WHERE house_id = ? AND object_id = ?',
			[$f['houseId'], (string)$f['ownerRequestId']]
		)->fetchAll();
		self::assertSame([['object_type' => 'pause']], $references, 'queued references to the purged request die everywhere, and only those');
		// The CHILD's cancelled request survives (third party) with the
		// erased owner's actor reference detached.
		$childRequest = $this->fetchRewardRequest((int)$f['requestId']);
		self::assertIsArray($childRequest);
		self::assertSame('cancelled', $childRequest['state']);
		$events = $this->db->executeQuery(
			'SELECT action, actor_house_user_id, actor_wallet_id FROM *PREFIX*chorestrike_request_events WHERE request_id = ? ORDER BY revision',
			[$f['requestId']]
		)->fetchAll();
		self::assertCount(2, $events);
		// The child's own create event keeps the live actor; the erased
		// owner's cancel event is detached.
		self::assertSame('create', $events[0]['action']);
		self::assertNotNull($events[0]['actor_house_user_id']);
		self::assertSame('cancel', $events[1]['action']);
		self::assertNull($events[1]['actor_house_user_id'], 'the erased actor is detached from the retained event');
		self::assertNull($events[1]['actor_wallet_id']);
	}

	/**
	 * Seed a reward-erasure scenario: the OWNER created two items, their
	 * own adult request, and cancelled the CHILD's request (owner-actor
	 * event on a retained third-party record); a queued digest row for
	 * the child references the owner's request.
	 *
	 * @return array{houseId: int, requestId: int, ownerItemId: int, ownerRequestId: int}
	 */
	private function seedRewardErasureHouse(): array {
		$houseId = $this->createHouse('ae_rw_owner', 'AE Reward House');
		$this->addHouseMember($houseId, 'ae_rw_target', 'Target', 'child');

		$this->actingAs('ae_rw_owner');
		$houseService = \OC::$server->get(HouseService::class);
		$fixtureHouse = \OC::$server->get(\OCA\ChoreStrike\Db\HouseMapper::class)->find($houseId);
		$rewardService = \OC::$server->get(\OCA\ChoreStrike\Service\RewardService::class);
		$rewardService->setCatalogEnabled($houseId, true, $fixtureHouse->getStateVersion(), $this->uuidAe());
		$ownerItem = $rewardService->createItem($houseId, [
			'title' => 'Owner prize', 'priceMinor' => 500, 'commandId' => $this->uuidAe(),
		]);

		// The child requests the owner's item (pending).
		$target = \OC::$server->get(\OCA\ChoreStrike\Db\HouseUserMapper::class)->findByNextcloudUserId($houseId, 'ae_rw_target');
		$this->creditTestWallet($houseId, (int)$target->getWalletId(), 5000, null);
		$requests = \OC::$server->get(\OCA\ChoreStrike\Service\RewardRequestService::class);
		$created = $requests->create($houseId, 'ae_rw_target', [
			'itemId' => (int)$ownerItem['id'], 'itemVersion' => 0, 'priceMinor' => 500, 'commandId' => $this->uuidAe(),
		]);
		$requestId = (int)$created['id'];

		// The OWNER cancels the child's request — an owner-actor event on
		// a RETAINED third-party record.
		$requests->cancel($houseId, 'ae_rw_owner', $requestId, ['commandId' => $this->uuidAe(), 'expectedVersion' => 0]);

		// The owner's own adult request (approved at creation) plus a
		// queued digest reference to it for the CHILD, beside one to a
		// pause that happens to carry the same number.
		$this->actingAs('ae_rw_owner');
		$owner = \OC::$server->get(\OCA\ChoreStrike\Db\HouseUserMapper::class)->findByNextcloudUserId($houseId, 'ae_rw_owner');
		$this->creditTestWallet($houseId, (int)$owner->getWalletId(), 5000, null);
		$ownerRequest = $requests->create($houseId, 'ae_rw_owner', [
			'itemId' => (int)$ownerItem['id'], 'itemVersion' => 0, 'priceMinor' => 500, 'commandId' => $this->uuidAe(),
		]);
		$changeMapper = \OC::$server->get(\OCA\ChoreStrike\Db\DigestChangeMapper::class);
		foreach (['reward_request', 'pause'] as $objectType) {
			$change = new \OCA\ChoreStrike\Db\DigestChange();
			$change->setHouseId($houseId);
			$change->setHouseUserId((int)$target->getId());
			$change->setObjectType($objectType);
			$change->setObjectId((string)(int)$ownerRequest['id']);
			$change->setObjectRevision(0);
			$change->setCategory(\OCA\ChoreStrike\Db\DigestChange::CATEGORY_ORG);
			$change->setChangeTime(new \DateTime());
			$change->setTargetSlot('2099-01-01');
			$change->setDisposition(\OCA\ChoreStrike\Db\DigestChange::DISPOSITION_QUEUED);
			$change->setCreatedAt(new \DateTime());
			$change->setUpdatedAt(new \DateTime());
			$changeMapper->queueOrCoalesce($change);
		}

		return [
			'houseId' => $houseId,
			'requestId' => $requestId,
			'ownerItemId' => (int)$ownerItem['id'],
			'ownerRequestId' => (int)$ownerRequest['id'],
		];
	}

	private function fetchRewardRequest(int $requestId): ?array {
		$qb = $this->db->getQueryBuilder();
		$qb->select('*')
			->from('chorestrike_reward_requests')
			->where($qb->expr()->eq('id', $qb->createNamedParameter($requestId, IQueryBuilder::PARAM_INT)));
		$result = $qb->executeQuery();
		$row = $result->fetch();
		$result->closeCursor();
		return $row === false ? null : $row;
	}

	private function uuidAe(): string {
		return sprintf('%08x-%04x-4%03x-8%03x-%012x', mt_rand(), mt_rand(0, 0xffff), mt_rand(0, 0xfff), mt_rand(0, 0xfff), mt_rand());
	}

	/**
	 * ActivityReads_AnonymizedActors_RenderLocalizedPlaceholder
	 */
	public function testActivityReads_AnonymizedActors_RenderLocalizedPlaceholder(): void {
		$f = $this->seedHouseWithTarget();
		$houseId = $f['houseId'];

		$erasureService = \OC::$server->get(AccountErasureService::class);
		$erasureService->eraseAccount('ae_target');

		$this->actingAs('ae_owner');
		$activityService = \OC::$server->get(ActivityService::class);
		$activity = $activityService->getActivity(
			$houseId,
			ActivityService::DEFAULT_DAYS,
			ActivityService::DEFAULT_LIMIT,
			null,
			$this->houseUserFor($houseId, 'ae_owner')
		);

		$targetRows = array_values(array_filter(
			$activity['completions'],
			static fn (array $row): bool => (int)$row['id'] === $f['completionByTarget']
		));
		self::assertCount(1, $targetRows, 'the anonymized completion stays visible as an anonymous fact');
		self::assertNull($targetRows[0]['houseUserId'], 'no actor id leaks');
		self::assertSame('Former member', $targetRows[0]['displayName'], 'the anonymized actor renders through the localized placeholder');
	}
}
