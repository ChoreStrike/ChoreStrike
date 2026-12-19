<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Service;

use OCA\ChoreStrike\Db\HouseUser;
use OCA\ChoreStrike\Exception\ForbiddenException;
use OCA\ChoreStrike\Service\ChecklistService;
use OCA\ChoreStrike\Service\HouseService;
use OCA\ChoreStrike\Service\PreferenceService;
use OCA\ChoreStrike\Service\RoomTaskService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCA\ChoreStrike\Tests\Integration\Support\CycleFixtures;
use OCA\ChoreStrike\Tests\Integration\Support\EditFixtures;

/**
 * Deleting a room task, saving the own preferences and ticking a sub-task
 * read the acting membership again under the house lock (CS-PLAN-092,
 * D-092-96).
 *
 * The services take the member as an argument. Each case changes the
 * membership after the caller resolved it, which is what a request sees
 * that waited for the lock while an owner removed or demoted its member.
 */
class LostAccessGuardsTest extends IntegrationTestCase {
	use CycleFixtures;
	use EditFixtures;

	protected const OWNER = 'lag_owner';
	protected const HELPER = 'lag_helper';

	protected function setUp(): void {
		parent::setUp();
		$this->initToday();
	}

	/** The helper as a request resolved them, removed from the house since. */
	private function removedHelper(array $f): HouseUser {
		$helper = $this->helper($f);
		$this->actingAs(self::OWNER);
		\OC::$server->get(HouseService::class)->removeHouseMember((int)$helper->getId());
		return $helper;
	}

	private function assertRefused(callable $mutation): void {
		try {
			$mutation();
			self::fail('the mutation must be refused');
		} catch (ForbiddenException) {
			self::addToAssertionCount(1);
		}
	}

	public function testDeleteRoomTask_ByAMemberWhoLeftOrBecameAChild_DeletesNothing(): void {
		$f = $this->fixture();
		$delete = fn (HouseUser $actor) => \OC::$server->get(RoomTaskService::class)->deleteRoomTask($f['roomTaskId'], $actor);

		$demoted = $this->helper($f);
		$this->setColumn('chorestrike_house_users', (int)$demoted->getId(), 'role', 'child');
		$this->assertRefused(fn () => $delete($demoted));
		$this->setColumn('chorestrike_house_users', (int)$demoted->getId(), 'role', 'member');
		$removed = $this->removedHelper($f);
		$this->assertRefused(fn () => $delete($removed));
		self::assertNull($this->roomTaskRow($f['roomTaskId'])['deleted_at']);

		$delete($this->owner($f));
		self::assertNotNull($this->roomTaskRow($f['roomTaskId'])['deleted_at'], 'a current member deletes it');
	}

	public function testUpdateOwnPreferences_ByAMemberWhoLeft_LeavesNoRowBehind(): void {
		$f = $this->fixture();
		$removed = $this->removedHelper($f);

		$this->assertRefused(fn () => \OC::$server->get(PreferenceService::class)->updateOwnPreferences(
			$f['houseId'], $removed, ['expectedVersion' => 0, 'soundEnabled' => true], $this->newCommandId(),
		));

		self::assertSame([], $this->rows('chorestrike_member_prefs', 'house_user_id', (int)$removed->getId()));
		self::assertSame([], $this->rows('chorestrike_commands', 'actor_house_user_id', (int)$removed->getId()));
	}

	public function testToggleItem_ByAMemberWhoLeft_TicksNothing(): void {
		$f = $this->fixture();
		$itemId = $this->createChecklistItem($f['taskId'], 'Rinse', 1);
		$removed = $this->removedHelper($f);

		$this->assertRefused(fn () => \OC::$server->get(ChecklistService::class)->toggleItem($f['roomTaskId'], null, $itemId, null, $f['houseId'], $removed));

		self::assertSame([], $this->rows('chorestrike_cycle_progress', 'room_task_id', $f['roomTaskId']));
	}
}
