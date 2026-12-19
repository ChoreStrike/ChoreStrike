<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Service;

use OCA\ChoreStrike\Controller\RegularityController;
use OCA\ChoreStrike\Db\CompletedTask;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Db\Task;
use OCA\ChoreStrike\Service\HouseService;
use OCA\ChoreStrike\Service\RegularityService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCA\ChoreStrike\Tests\Integration\Support\PinnedDay;
use OCA\ChoreStrike\Tests\Integration\Support\QueryCounter;
use OCP\DB\QueryBuilder\IQueryBuilder;

/**
 * The household statistics against the real database (FEAT-UX-058,
 * CS-PLAN-092 WP-D): the closed cycles of a period per task and category,
 * for the tasks a member may see, at a constant cost. The definitions
 * themselves are pinned by `RegularityServiceTest`.
 *
 * The fixture, in days from today (house zone UTC; a miss is recorded the
 * day after its window ended unless a test says otherwise):
 *  - Dishes (Kitchen, cleaning): by the due day (done -11), in the buffer
 *    (done -4), late (done -2 for a window that ended at -36), missed
 *    (-20); outside four weeks: missed (-30) and by the due day (-50).
 *  - Windows (Hall, maintenance): twice by the due day.
 *  - Diary (Kitchen, organizing), the owner's private task: once by the
 *    due day, once missed.
 *  - Old shelf (Kitchen): deleted, with a missed cycle that counts nowhere.
 */
class RegularityTest extends IntegrationTestCase {
	private const OWNER = 'reg_owner';
	private const HELPER = 'reg_helper';
	private const OUTSIDER = 'reg_outsider';
	private const CHILD = 'reg_child';

	private RegularityService $regularity;
	private string $today;

	protected function setUp(): void {
		parent::setUp();
		$this->regularity = \OC::$server->get(RegularityService::class);
		$this->today = PinnedDay::today();
	}

	protected function tearDown(): void {
		// The controller test joins the shared instance house.
		$qb = $this->db->getQueryBuilder();
		$qb->delete('chorestrike_house_users')
			->where($qb->expr()->in('nextcloud_user_id', $qb->createNamedParameter([self::HELPER, self::OUTSIDER], IQueryBuilder::PARAM_STR_ARRAY)))
			->executeStatement();
		parent::tearDown();
	}

	private function day(int $offset): string {
		return (new \DateTime($this->today))->modify(sprintf('%+d days', $offset))->format('Y-m-d');
	}

	/** A weekly task mounted in a room; `$columns` override the definition. */
	private function mount(int $houseId, int $roomId, string $name, array $columns = []): int {
		$taskId = $this->createTask($houseId, $name);
		foreach ($columns as $column => $value) {
			$qb = $this->db->getQueryBuilder();
			$qb->update('chorestrike_tasks')
				->set($column, $qb->createNamedParameter($value))
				->where($qb->expr()->eq('id', $qb->createNamedParameter($taskId, IQueryBuilder::PARAM_INT)))
				->executeStatement();
		}
		return $this->assignTaskToRoom($taskId, $roomId, null, $this->day(-60) . ' 00:00:00');
	}

	/** A cycle with a window of five days around its due day, done on a day (noon UTC). */
	private function done(int $houseId, int $roomTaskId, int $dueOffset, int $doneOffset, string $class = CompletedTask::CLASS_ON_TIME): void {
		$completionId = $this->insertCompletionRow($roomTaskId, null, $this->day($doneOffset) . ' 12:00:00');
		$this->insertClosedCycle($houseId, $roomTaskId, $this->day($dueOffset - 2), $this->day($dueOffset + 2), [], $completionId, $class);
	}

	/** A missed cycle whose window ended on a day, recorded at an instant (default: the next morning). */
	private function missed(int $houseId, int $roomTaskId, int $endOffset, ?string $recordedAt = null): void {
		$id = $this->insertClosedCycle($houseId, $roomTaskId, $this->day($endOffset - 4), $this->day($endOffset));
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_cycles')
			->set('created_at', $qb->createNamedParameter($recordedAt ?? $this->day($endOffset + 1) . ' 06:00:00'))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($id, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	private function now(): \DateTimeImmutable {
		return new \DateTimeImmutable($this->today . ' 12:00:00', new \DateTimeZone('UTC'));
	}

	/** @return array{houseId: int, kitchen: int, dishes: int, windows: int, diary: int} */
	private function household(): array {
		$houseId = $this->createHouse(self::OWNER, 'Regularity House');
		$this->addHouseMember($houseId, self::HELPER, 'Helper', 'member');
		$floorId = $this->createFloor($houseId, 'Ground', 1);
		$kitchen = $this->createRoom($houseId, $floorId, 'Kitchen');
		$hall = $this->createRoom($houseId, $floorId, 'Hall');

		$dishes = $this->mount($houseId, $kitchen, 'Dishes');
		$this->done($houseId, $dishes, -10, -11);
		$this->done($houseId, $dishes, -5, -4);
		$this->done($houseId, $dishes, -38, -2, CompletedTask::CLASS_LATE);
		$this->missed($houseId, $dishes, -20);
		$this->missed($houseId, $dishes, -30);
		$this->done($houseId, $dishes, -50, -50);

		$windows = $this->mount($houseId, $hall, 'Windows', ['category' => 'maintenance']);
		$this->done($houseId, $windows, -14, -15);
		$this->done($houseId, $windows, -7, -7);

		$diary = $this->mount($houseId, $kitchen, 'Diary', ['category' => 'organizing', 'visibility_type' => Task::VISIBILITY_PRIVATE, 'owner_user_id' => self::OWNER]);
		$this->done($houseId, $diary, -6, -8);
		$this->missed($houseId, $diary, -3);

		$shelf = $this->mount($houseId, $kitchen, 'Old shelf');
		$this->missed($houseId, $shelf, -5);
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_room_tasks')
			->set('deleted_at', $qb->createNamedParameter(date('Y-m-d H:i:s')))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($shelf, IQueryBuilder::PARAM_INT)))
			->executeStatement();

		return ['houseId' => $houseId, 'kitchen' => $kitchen, 'dishes' => $dishes, 'windows' => $windows, 'diary' => $diary];
	}

	private function view(int $houseId, string $userId, int $weeks): array {
		return $this->regularity->forViewer(
			\OC::$server->get(HouseMapper::class)->find($houseId),
			\OC::$server->get(HouseUserMapper::class)->findByNextcloudUserId($houseId, $userId),
			$weeks,
			$this->now()
		);
	}

	private static function counts(array $row): array {
		return array_intersect_key($row, ['closed' => 0, 'byDueDay' => 0, 'inBuffer' => 0, 'late' => 0, 'missed' => 0]);
	}

	public function testFourWeeks_CountEveryCycleOnTheDayItClosed(): void {
		$ids = $this->household();

		$view = $this->view($ids['houseId'], self::OWNER, 4);

		$this->assertSame([4, $this->day(-27), $this->today], [$view['weeks'], $view['from'], $view['to']]);
		$tasks = array_column($view['tasks'], null, 'roomTaskId');
		$this->assertSame(['closed' => 4, 'byDueDay' => 1, 'inBuffer' => 1, 'late' => 1, 'missed' => 1], self::counts($tasks[$ids['dishes']]));
		$this->assertSame(['closed' => 2, 'byDueDay' => 2, 'inBuffer' => 0, 'late' => 0, 'missed' => 0], self::counts($tasks[$ids['windows']]));
		$this->assertSame(['closed' => 2, 'byDueDay' => 1, 'inBuffer' => 0, 'late' => 0, 'missed' => 1], self::counts($tasks[$ids['diary']]));
		$this->assertSame(['name' => 'Windows', 'roomName' => 'Hall', 'category' => 'maintenance'], array_intersect_key($tasks[$ids['windows']], ['name' => 0, 'roomName' => 0, 'category' => 0]));
		// The least regular first; the deleted task is in no row.
		$this->assertSame([$ids['dishes'], $ids['diary'], $ids['windows']], array_column($view['tasks'], 'roomTaskId'));
		$this->assertSame(['cleaning', 'organizing', 'maintenance'], array_column($view['categories'], 'key'));
	}

	public function testTwelveWeeks_ReachFurtherBack(): void {
		$ids = $this->household();

		$view = $this->view($ids['houseId'], self::OWNER, 12);

		$this->assertSame($this->day(-83), $view['from']);
		$dishes = array_column($view['tasks'], null, 'roomTaskId')[$ids['dishes']];
		$this->assertSame(['closed' => 6, 'byDueDay' => 2, 'inBuffer' => 1, 'late' => 1, 'missed' => 2], self::counts($dishes));
	}

	/** A private task is in no row and in no category figure of another member. */
	public function testAnotherMember_SeesNeitherThePrivateTaskNorItsCategory(): void {
		$ids = $this->household();

		$owner = $this->view($ids['houseId'], self::OWNER, 4);
		$helper = $this->view($ids['houseId'], self::HELPER, 4);

		$this->assertContains($ids['diary'], array_column($owner['tasks'], 'roomTaskId'));
		$this->assertSame([$ids['dishes'], $ids['windows']], array_column($helper['tasks'], 'roomTaskId'));
		$this->assertSame(['cleaning', 'maintenance'], array_column($helper['categories'], 'key'));
		$this->assertSame(6, array_sum(array_column($helper['categories'], 'closed')));
		$this->assertSame(8, array_sum(array_column($owner['categories'], 'closed')));
	}

	/**
	 * A miss closes when the next window opens: a monthly task missed long
	 * ago counts in the period in which the miss was recorded (review of
	 * WP-D: by its window end it never reached the four-week view).
	 */
	public function testAMiss_CountsOnTheDayItWasRecorded(): void {
		$ids = $this->household();
		$this->missed($ids['houseId'], $ids['windows'], -29, $this->today . ' 03:00:00');
		$this->missed($ids['houseId'], $ids['windows'], -40, $this->day(-27) . ' 00:00:00');
		$this->missed($ids['houseId'], $ids['windows'], -45, $this->day(-28) . ' 23:59:59');

		$four = array_column($this->view($ids['houseId'], self::OWNER, 4)['tasks'], null, 'roomTaskId')[$ids['windows']];
		$twelve = array_column($this->view($ids['houseId'], self::OWNER, 12)['tasks'], null, 'roomTaskId')[$ids['windows']];

		$this->assertSame(['closed' => 4, 'byDueDay' => 2, 'inBuffer' => 0, 'late' => 0, 'missed' => 2], self::counts($four));
		$this->assertSame(3, $twelve['missed']);
	}

	/** The work day of a completion decides, also where a correction moved it. */
	public function testADoneCycle_CountsOnItsWorkDay(): void {
		$ids = $this->household();
		$this->done($ids['houseId'], $ids['windows'], -27, -27);
		$this->done($ids['houseId'], $ids['windows'], -28, -28);
		// Entered today for a day long ago: the stored instant is today, the work day is not.
		$backdated = $this->insertCompletionRow($ids['windows'], null, $this->today . ' 09:00:00');
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_completed_tasks')
			->set('work_date', $qb->createNamedParameter($this->day(-40)))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($backdated, IQueryBuilder::PARAM_INT)))
			->executeStatement();
		$this->insertClosedCycle($ids['houseId'], $ids['windows'], $this->day(-42), $this->day(-38), [], $backdated);

		$four = array_column($this->view($ids['houseId'], self::OWNER, 4)['tasks'], null, 'roomTaskId')[$ids['windows']];
		$twelve = array_column($this->view($ids['houseId'], self::OWNER, 12)['tasks'], null, 'roomTaskId')[$ids['windows']];

		// The fixture's two and the one on the first day of the period.
		$this->assertSame(3, $four['closed']);
		$this->assertSame(5, $twelve['closed']);
	}

	/** Owner-only and private tasks show to those who may see them, in rows and in category figures. */
	public function testHiddenTasks_ShowOnlyToThoseWhoMaySeeThem(): void {
		$ids = $this->household();
		$this->addHouseMember($ids['houseId'], self::CHILD, 'Child', 'child');
		$safe = $this->mount($ids['houseId'], $ids['kitchen'], 'Safe', ['category' => 'bathroom', 'visibility_type' => Task::VISIBILITY_ADMIN_ONLY]);
		$this->missed($ids['houseId'], $safe, -6);
		$taskId = $this->createTask($ids['houseId'], 'Homework');
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_tasks')
			->set('category', $qb->createNamedParameter('other'))
			->set('visibility_type', $qb->createNamedParameter(Task::VISIBILITY_PRIVATE))
			->set('owner_user_id', $qb->createNamedParameter(self::OWNER))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($taskId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
		$homework = $this->assignTaskToRoom($taskId, $ids['kitchen'], self::HELPER, $this->day(-60) . ' 00:00:00');
		$this->done($ids['houseId'], $homework, -9, -9);

		$seen = fn (string $userId): array => [
			array_values(array_intersect([$safe, $homework, $ids['diary']], array_column($this->view($ids['houseId'], $userId, 4)['tasks'], 'roomTaskId'))),
			array_column($this->view($ids['houseId'], $userId, 4)['categories'], 'closed', 'key'),
		];

		// The owner: the owner-only task, the own private tasks.
		$this->assertSame([[$safe, $homework, $ids['diary']], ['cleaning' => 4, 'bathroom' => 1, 'organizing' => 2, 'maintenance' => 2, 'other' => 1]], $seen(self::OWNER));
		// The member a private task is assigned to sees that one, and no owner-only task.
		$this->assertSame([[$homework], ['cleaning' => 4, 'maintenance' => 2, 'other' => 1]], $seen(self::HELPER));
		// A child sees neither.
		$this->assertSame([[], ['cleaning' => 4, 'maintenance' => 2]], $seen(self::CHILD));
	}

	/** A task that sleeps now keeps the cycles it closed in the period. */
	public function testASleepingTask_KeepsItsClosedCycles(): void {
		$ids = $this->household();
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_room_tasks')
			->set('sleeping_since', $qb->createNamedParameter($this->day(-1) . ' 08:00:00'))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($ids['windows'], IQueryBuilder::PARAM_INT)))
			->executeStatement();

		$this->assertContains($ids['windows'], array_column($this->view($ids['houseId'], self::OWNER, 4)['tasks'], 'roomTaskId'));
	}

	public function testThePeriod_StartsNoEarlierThanTheDerivedModel(): void {
		$ids = $this->household();
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_houses')
			->set('cycles_from', $qb->createNamedParameter($this->day(-10)))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($ids['houseId'], IQueryBuilder::PARAM_INT)))
			->executeStatement();

		$view = $this->view($ids['houseId'], self::OWNER, 12);

		$this->assertSame($this->day(-10), $view['from']);
		// Done at -11 and missed at -20 lie before it; the late work of two days ago counts.
		$dishes = array_column($view['tasks'], null, 'roomTaskId')[$ids['dishes']];
		$this->assertSame(['closed' => 2, 'byDueDay' => 0, 'inBuffer' => 1, 'late' => 1, 'missed' => 0], self::counts($dishes));
	}

	public function testARead_CostsTheSameForFourAndTwelveWeeks(): void {
		$ids = $this->household();
		$house = \OC::$server->get(HouseMapper::class)->find($ids['houseId']);
		$viewer = \OC::$server->get(HouseUserMapper::class)->findByNextcloudUserId($ids['houseId'], self::HELPER);
		// Warm what a request reads once whatever it asks for.
		$this->regularity->forViewer($house, $viewer, 4, $this->now());

		$counter = QueryCounter::attach($this->db);
		try {
			$counter->mark();
			$this->regularity->forViewer($house, $viewer, 4, $this->now());
			$four = $counter->count();
			$counter->mark();
			$this->regularity->forViewer($house, $viewer, 12, $this->now());
			$twelve = $counter->count();
		} finally {
			$counter->detach();
		}

		// Missed cycles, done cycles, room tasks, definitions, assignees, rooms.
		$this->assertSame(6, $four);
		$this->assertSame($four, $twelve);
	}

	public function testTheRoute_AnswersAMemberAndRefusesEveryoneElse(): void {
		$houseService = \OC::$server->get(HouseService::class);
		$houseId = (int)$houseService->getOrCreateHouse($houseService->getInstanceId())->getId();
		$qb = $this->db->getQueryBuilder();
		$qb->delete('chorestrike_house_users')
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->in('nextcloud_user_id', $qb->createNamedParameter([self::HELPER, self::OUTSIDER], IQueryBuilder::PARAM_STR_ARRAY)))
			->executeStatement();
		$this->addHouseMember($houseId, self::HELPER, 'Helper', 'member');

		$member = $this->getController(RegularityController::class, self::HELPER)->index(12);
		$this->assertSame(200, $member->getStatus());
		$this->assertSame(['weeks', 'from', 'to', 'tasks', 'categories'], array_keys($member->getData()['data']));
		$this->assertSame(12, $member->getData()['data']['weeks']);

		$invalid = $this->getController(RegularityController::class, self::HELPER)->index(5);
		$this->assertSame(400, $invalid->getStatus());
		$this->assertSame('VALIDATION_ERROR', $invalid->getData()['error']['code']);

		$outsider = $this->getController(RegularityController::class, self::OUTSIDER)->index(4);
		$this->assertSame(403, $outsider->getStatus());
		$this->assertSame('FORBIDDEN', $outsider->getData()['error']['code']);
	}
}
