<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Service;

use OCA\ChoreStrike\Exception\CannotLeaveAsChildException;
use OCA\ChoreStrike\Exception\CannotLeaveLastOwnerException;
use OCA\ChoreStrike\Service\CompletionService;
use OCA\ChoreStrike\Service\HouseService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCA\ChoreStrike\Tests\Integration\Support\QueryBarrier;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IConfig;

/**
 * Leaving the household (FEAT-UX-015, CS-PLAN-092 D-092-81) on the real
 * database: the departure is the one of a removal, the wallet and the
 * recorded facts stay, a child and the only owner are refused, and two
 * owners leaving at once leave one owner behind.
 */
class HouseLeaveIntegrationTest extends IntegrationTestCase {
	private function houses(): HouseService {
		return \OC::$server->get(HouseService::class);
	}

	/**
	 * Leaving changes every app table by exactly what a removal changes, and
	 * nothing keyed to the membership is left behind.
	 */
	public function testLeave_CleansUpLikeARemoval_AndKeepsTheWalletAndTheFacts(): void {
		$removed = $this->departingHouse('rm');
		$left = $this->departingHouse('lv');
		$balance = $this->bookedMinor($left['walletId']);
		self::assertGreaterThan(0, $balance, 'the completion booked value');

		$before = $this->rowCounts();
		$this->actingAs('hl_owner_rm');
		$this->houses()->removeHouseMember($removed['memberId']);
		$afterRemoval = $this->rowCounts();
		$this->actingAs('hl_member_lv');
		$this->houses()->leaveHouse($left['houseId']);
		$afterLeave = $this->rowCounts();

		$removal = $this->delta($before, $afterRemoval);
		self::assertSame($removal, $this->delta($afterRemoval, $afterLeave), 'leaving cleans up what a removal cleans up');
		foreach (['house_users', 'task_assignees', 'member_prefs', 'digest_slots', 'digest_changes'] as $table) {
			self::assertSame(-1, $removal['chorestrike_' . $table] ?? 0, $table . ' loses the membership row');
		}
		foreach (['wallets', 'wallet_entries', 'completed_tasks', 'work_shares', 'cycles'] as $table) {
			self::assertArrayNotHasKey('chorestrike_' . $table, $removal, $table . ' keeps its facts');
		}

		foreach (['chorestrike_member_prefs', 'chorestrike_digest_slots', 'chorestrike_digest_changes'] as $table) {
			self::assertSame(0, $this->countWhere($table, 'house_user_id', $left['memberId']), $table . ' keeps no row of the left membership');
		}
		self::assertSame(0, $this->countWhere('chorestrike_house_users', 'id', $left['memberId']));
		self::assertSame(0, $this->countWhere('chorestrike_task_assignees', 'room_task_id', $left['roomTaskId']));
		self::assertSame($balance, $this->bookedMinor($left['walletId']), 'the wallet keeps its booked value');
		self::assertSame('cancelled', $this->latestPauseState($left['pauseGroupId']), 'the pending absence request ends');
	}

	/**
	 * The leaving member's unfulfilled reward request is cancelled and its
	 * reservation released, with the member as the actor.
	 */
	public function testLeave_CancelsUnfulfilledRequests_WithTheMemberAsActor(): void {
		$house = $this->departingHouse('rw');
		$rewards = \OC::$server->get(\OCA\ChoreStrike\Service\RewardService::class);
		$this->actingAs('hl_owner_rw');
		$stateVersion = \OC::$server->get(\OCA\ChoreStrike\Db\HouseMapper::class)->find($house['houseId'])->getStateVersion();
		$rewards->setCatalogEnabled($house['houseId'], true, $stateVersion, $this->newCommandId());
		$item = $rewards->createItem($house['houseId'], ['title' => 'Trip', 'priceMinor' => 100, 'commandId' => $this->newCommandId()]);
		$this->creditTestWallet($house['houseId'], $house['walletId'], 5000, null);
		$request = \OC::$server->get(\OCA\ChoreStrike\Service\RewardRequestService::class)->create($house['houseId'], 'hl_member_rw', [
			'itemId' => (int)$item['id'], 'itemVersion' => 0, 'priceMinor' => 100, 'commandId' => $this->newCommandId(),
		]);

		$this->actingAs('hl_member_rw');
		$this->houses()->leaveHouse($house['houseId']);

		self::assertSame('cancelled', $this->scalar('chorestrike_reward_requests', 'state', 'id', (int)$request['id']));
		self::assertSame(0, (int)$this->scalar('chorestrike_wallets', 'reserved_minor', 'id', $house['walletId']));
		$qb = $this->db->getQueryBuilder();
		$qb->select('actor_house_user_id')->from('chorestrike_request_events')
			->where($qb->expr()->eq('request_id', $qb->createNamedParameter((int)$request['id'], IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->eq('action', $qb->createNamedParameter('departure_cancel')));
		$result = $qb->executeQuery();
		self::assertSame($house['memberId'], (int)$result->fetchOne(), 'the leaving member is the actor');
		$result->closeCursor();
	}

	/**
	 * Q-092-13 and the last owner: both are refused and nothing is written.
	 */
	public function testLeave_ChildAndOnlyOwner_AreRefusedWithoutAWrite(): void {
		$house = $this->departingHouse('rf');
		$this->addHouseMember($house['houseId'], 'hl_child_rf', 'Child', 'child');
		$before = $this->rowCounts();

		foreach (['hl_child_rf' => CannotLeaveAsChildException::class, 'hl_owner_rf' => CannotLeaveLastOwnerException::class] as $userId => $refusal) {
			$this->actingAs($userId);
			try {
				$this->houses()->leaveHouse($house['houseId']);
				self::fail($userId . ' must not leave');
			} catch (\Exception $e) {
				self::assertInstanceOf($refusal, $e);
			}
		}

		self::assertSame($before, $this->rowCounts(), 'a refused leave writes nothing');
	}

	public function testLeave_OwnerBesideAnotherOwner_LeavesAndTheHouseKeepsAnOwner(): void {
		$house = $this->departingHouse('co');
		$this->addHouseMember($house['houseId'], 'hl_coowner_co', 'Co-owner', 'owner');

		$this->actingAs('hl_owner_co');
		$this->houses()->leaveHouse($house['houseId']);

		$owners = \OC::$server->get(\OCA\ChoreStrike\Db\HouseUserMapper::class)->countOwnersForHouse($house['houseId']);
		self::assertSame(1, $owners);
	}

	/**
	 * Two owners leave at once: the other's departure commits behind the
	 * house lock while this one waits for it, and the check on the locked
	 * rows refuses the second, so the house keeps an owner.
	 */
	public function testLeave_TwoOwnersAtOnce_LeaveOneOwnerBehind(): void {
		$house = $this->departingHouse('tw');
		$this->addHouseMember($house['houseId'], 'hl_coowner_tw', 'Co-owner', 'owner');
		$coOwnerId = (int)\OC::$server->get(\OCA\ChoreStrike\Db\HouseUserMapper::class)
			->findByHouseAndUser($house['houseId'], 'hl_coowner_tw')->getId();

		$signalFile = sys_get_temp_dir() . '/cs-leave-house-locked-' . uniqid();
		$helperScript = sys_get_temp_dir() . '/cs-leave-holder-' . uniqid() . '.php';
		file_put_contents($helperScript, $this->ownerDepartureHolderScript());
		$process = proc_open([PHP_BINARY, $helperScript, (string)$house['houseId'], (string)$coOwnerId, $signalFile],
			[1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
		self::assertIsResource($process, 'failed to start the departure holder');
		$barrier = QueryBarrier::attach($this->db, $signalFile, '/^(?:SELECT .*chorestrike_houses.*FOR UPDATE|UPDATE .*chorestrike_houses)/i');

		try {
			$deadline = microtime(true) + 30.0;
			while (!file_exists($signalFile)) {
				if (microtime(true) > $deadline) {
					self::fail('the departure holder did not take the house lock in time');
				}
				usleep(50000);
			}
			$this->actingAs('hl_owner_tw');
			try {
				$this->houses()->leaveHouse($house['houseId']);
				self::fail('the second owner to leave must be refused');
			} catch (CannotLeaveLastOwnerException) {
			}
			self::assertTrue($barrier->wasReached());
			QueryBarrier::finish($process, $pipes);
		} finally {
			$barrier->detach();
			$this->terminateHelper($process, $pipes);
			@unlink($signalFile);
			@unlink($helperScript);
		}

		$mapper = \OC::$server->get(\OCA\ChoreStrike\Db\HouseUserMapper::class);
		self::assertSame(1, $mapper->countOwnersForHouse($house['houseId']));
		self::assertTrue($mapper->findByHouseAndUser($house['houseId'], 'hl_owner_tw')->isOwner());
	}

	/**
	 * A house with an owner and a member who has an assignment, a completion,
	 * a preference row, digest rows and a pending absence request.
	 *
	 * @return array{houseId: int, memberId: int, walletId: int, roomTaskId: int, pauseGroupId: int}
	 */
	private function departingHouse(string $tag): array {
		$member = 'hl_member_' . $tag;
		$houseId = $this->createHouse('hl_owner_' . $tag, 'Leave House ' . $tag);
		$this->addHouseMember($houseId, $member, 'Member ' . $tag, 'member');
		$roomId = $this->createRoom($houseId, $this->createFloor($houseId));
		$roomTaskId = $this->assignTaskToRoom($this->createTask($houseId, 'Dishes ' . $tag), $roomId, $member);
		$this->completeOccurrence(\OC::$server->get(CompletionService::class), $houseId, $member, $roomTaskId);
		$membership = \OC::$server->get(\OCA\ChoreStrike\Db\HouseUserMapper::class)->findByHouseAndUser($houseId, $member);
		$memberId = (int)$membership->getId();
		$this->seedMembershipRows($houseId, $memberId);
		$today = (new \DateTime('now', new \DateTimeZone('UTC')))->format('Y-m-d');
		$pause = $this->seedPendingPauseRequest($houseId, $member, $today, (new \DateTime($today))->modify('+4 days')->format('Y-m-d'));

		return ['houseId' => $houseId, 'memberId' => $memberId, 'walletId' => (int)$membership->getWalletId(),
			'roomTaskId' => $roomTaskId, 'pauseGroupId' => $pause['pauseGroupId']];
	}

	/** The preference row and one digest slot and change of a membership. */
	private function seedMembershipRows(int $houseId, int $memberId): void {
		$pref = new \OCA\ChoreStrike\Db\MemberPreference();
		$pref->setHouseId($houseId);
		$pref->setHouseUserId($memberId);
		$pref->setVersion(1);
		$pref->setTaskDigestEnabled(true);
		$pref->setDigestTime('18:00');
		$pref->setCreatedAt(new \DateTime());
		$pref->setUpdatedAt(new \DateTime());
		\OC::$server->get(\OCA\ChoreStrike\Db\MemberPreferenceMapper::class)->insertOrGet($pref);

		$slot = new \OCA\ChoreStrike\Db\DigestSlot();
		$slot->setHouseId($houseId);
		$slot->setHouseUserId($memberId);
		$slot->setLocalDay('2026-09-29');
		$slot->setZone('UTC');
		$slot->setPrefRevision(1);
		$slot->setScheduledUtc(new \DateTime('2026-09-29 18:00:00 UTC'));
		$slot->setWindowEndUtc(new \DateTime('2026-09-29 19:00:00 UTC'));
		$slot->setStatus(\OCA\ChoreStrike\Db\DigestSlot::STATUS_SENT);
		$slot->setCreatedAt(new \DateTime());
		$slot->setUpdatedAt(new \DateTime());
		\OC::$server->get(\OCA\ChoreStrike\Db\DigestSlotMapper::class)->insertOrGet($slot);

		$change = new \OCA\ChoreStrike\Db\DigestChange();
		$change->setHouseId($houseId);
		$change->setHouseUserId($memberId);
		$change->setObjectType('takeover');
		$change->setObjectId('11');
		$change->setTargetSlot('2026-09-29');
		$change->setCategory(\OCA\ChoreStrike\Db\DigestChange::CATEGORY_ORG);
		$change->setChangeTime(new \DateTime());
		$change->setDisposition(\OCA\ChoreStrike\Db\DigestChange::DISPOSITION_QUEUED);
		$change->setCreatedAt(new \DateTime());
		$change->setUpdatedAt(new \DateTime());
		\OC::$server->get(\OCA\ChoreStrike\Db\DigestChangeMapper::class)->queueOrCoalesce($change);
	}

	/**
	 * Row count of every app table.
	 *
	 * @return array<string, int>
	 */
	private function rowCounts(): array {
		$prefix = \OC::$server->get(IConfig::class)->getSystemValue('dbtableprefix', 'oc_');
		$counts = [];
		foreach ($this->db->createSchema()->getTables() as $table) {
			if (!str_starts_with($table->getName(), $prefix . 'chorestrike_')) {
				continue;
			}
			$name = substr($table->getName(), strlen($prefix));
			$qb = $this->db->getQueryBuilder();
			$result = $qb->select($qb->func()->count('*'))->from($name)->executeQuery();
			$counts[$name] = (int)$result->fetchOne();
			$result->closeCursor();
		}
		ksort($counts);
		return $counts;
	}

	/**
	 * The tables whose row count changed, with the change.
	 *
	 * @return array<string, int>
	 */
	private function delta(array $before, array $after): array {
		$delta = [];
		foreach ($after as $table => $count) {
			if ($count !== ($before[$table] ?? 0)) {
				$delta[$table] = $count - ($before[$table] ?? 0);
			}
		}
		return $delta;
	}

	private function countWhere(string $table, string $column, int $value): int {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select($qb->func()->count('*'))->from($table)
			->where($qb->expr()->eq($column, $qb->createNamedParameter($value, IQueryBuilder::PARAM_INT)))
			->executeQuery();
		$count = (int)$result->fetchOne();
		$result->closeCursor();
		return $count;
	}

	private function scalar(string $table, string $column, string $keyColumn, int $key): mixed {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select($column)->from($table)
			->where($qb->expr()->eq($keyColumn, $qb->createNamedParameter($key, IQueryBuilder::PARAM_INT)))
			->executeQuery();
		$value = $result->fetchOne();
		$result->closeCursor();
		return $value;
	}

	private function bookedMinor(int $walletId): int {
		return (int)$this->scalar('chorestrike_wallets', 'booked_minor', 'id', $walletId);
	}

	private function latestPauseState(int $pauseGroupId): string {
		$qb = $this->db->getQueryBuilder();
		$result = $qb->select('state')->from('chorestrike_pauses')
			->where($qb->expr()->eq('pause_group_id', $qb->createNamedParameter($pauseGroupId, IQueryBuilder::PARAM_INT)))
			->orderBy('revision', 'DESC')->setMaxResults(1)
			->executeQuery();
		$state = (string)$result->fetchOne();
		$result->closeCursor();
		return $state;
	}

	private function terminateHelper($process, array $pipes): void {
		$status = proc_get_status($process);
		if ($status !== false && $status['running']) {
			proc_terminate($process);
		}
		foreach ([1, 2] as $pipe) {
			if (isset($pipes[$pipe]) && is_resource($pipes[$pipe])) {
				fclose($pipes[$pipe]);
			}
		}
		proc_close($process);
	}

	/** The other owner's departure, committed while it holds the house lock. */
	private function ownerDepartureHolderScript(): string {
		return <<<'PHP'
<?php
require '/var/www/html/lib/base.php';
require '/var/www/html/custom_apps/chorestrike/tests/integration/Support/QueryBarrier.php';

$houseId = (int)$argv[1];
$houseUserId = (int)$argv[2];
$signalFile = $argv[3];

$db = \OC::$server->get(\OCP\IDBConnection::class);
$db->beginTransaction();
\OC::$server->get(\OCA\ChoreStrike\Db\HouseMapper::class)->findForUpdate($houseId);

\OCA\ChoreStrike\Tests\Integration\Support\QueryBarrier::hold($signalFile);

$db->executeStatement(
    'DELETE FROM *PREFIX*chorestrike_house_users WHERE id = :id',
    ['id' => $houseUserId],
    ['id' => \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT]
);
$db->commit();
PHP;
	}
}
