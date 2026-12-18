<?php

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCA\ChoreStrike\Db\Floor;
use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\Room;
use OCA\ChoreStrike\Db\RoomTask;
use OCA\ChoreStrike\Db\Task;
use OCA\ChoreStrike\Exception\ConflictException;
use OCA\ChoreStrike\Exception\ForbiddenException;
use OCA\ChoreStrike\Service\AppLogger;
use OCA\ChoreStrike\Service\AuthorizationService;
use OCA\ChoreStrike\Service\HouseSetupService;
use OCA\ChoreStrike\Service\TemplateService;
use OCP\IDBConnection;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for HouseSetupService (wizard apply).
 */
class HouseSetupServiceTest extends TestCase {
	private HouseSetupService $service;
	private AuthorizationService $authorization;
	private AppLogger $appLogger;
	private $floorMapper;
	private $houseMapper;
	private $roomMapper;
	private $taskMapper;
	private $roomTaskMapper;
	private $taskAssigneeMapper;
	private $houseUserMapper;
	private TemplateService $templateService;
	private $roomReplayService;
	private $db;
	private int $nextId = 1000;

	protected function setUp(): void {
		parent::setUp();

		$this->floorMapper = $this->createMock(\OCA\ChoreStrike\Db\FloorMapper::class);
		$this->houseMapper = $this->createMock(\OCA\ChoreStrike\Db\HouseMapper::class);
		$this->roomMapper = $this->createMock(\OCA\ChoreStrike\Db\RoomMapper::class);
		$this->taskMapper = $this->createMock(\OCA\ChoreStrike\Db\TaskMapper::class);
		$this->roomTaskMapper = $this->createMock(\OCA\ChoreStrike\Db\RoomTaskMapper::class);
		$this->taskAssigneeMapper = $this->createMock(\OCA\ChoreStrike\Db\TaskAssigneeMapper::class);
		$this->houseUserMapper = $this->createMock(\OCA\ChoreStrike\Db\HouseUserMapper::class);
		$this->db = $this->createMock(IDBConnection::class);
		$this->authorization = $this->createMock(AuthorizationService::class);
		$this->appLogger = $this->createMock(AppLogger::class);

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(fn ($t) => $t);
		$taskCategories = $this->createMock(\OCA\ChoreStrike\Service\TaskCategoryService::class);
		$taskCategories->method('isKnown')->willReturnCallback(static fn (string $key): bool => in_array($key, \OCA\ChoreStrike\Service\TaskCategoryService::DEFAULT_KEYS, true));
		$taskCategories->method('keyOrOther')->willReturnCallback(static fn (string $key): string => in_array($key, \OCA\ChoreStrike\Service\TaskCategoryService::DEFAULT_KEYS, true) ? $key : 'other');
		$taskCategories->method('getList')->willReturn(['revision' => 0, 'items' => array_map(static fn (string $key): array => ['key' => $key, 'label' => null], \OCA\ChoreStrike\Service\TaskCategoryService::DEFAULT_KEYS)]);
		$this->templateService = new TemplateService($l10n, $taskCategories);
		$this->injectTemplateFixtures();

		// CS-PLAN-071 WP0: applySetup ensures a wallet per member inside
		// the house-first transaction (shared WalletService helper).
		$walletService = $this->createMock(\OCA\ChoreStrike\Service\WalletService::class);
		$walletService->method('ensureBinding')->willReturnCallback(static fn (int $houseId, $member) => $member);
		$this->houseUserMapper->method('findByHouseId')->willReturn([]);

		// WP3 §3.5: every created room gets a creation BASELINE journal
		// event before any mutation (default mock = no-op; the baseline
		// test asserts the explicit call).
		$this->roomReplayService = $this->createMock(\OCA\ChoreStrike\Service\RoomReplayService::class);

		$this->service = new HouseSetupService(
			$this->floorMapper,
			$this->houseMapper,
			$this->roomMapper,
			$this->taskMapper,
			$this->roomTaskMapper,
			$this->taskAssigneeMapper,
			$this->houseUserMapper,
			$walletService,
			$this->templateService,
			$this->createMock(\OCA\ChoreStrike\Service\CycleService::class),
			new \OCA\ChoreStrike\Service\CalendarService(),
			$this->roomReplayService,
			new \OCA\ChoreStrike\Db\TransactionExecutor($this->db),
			$l10n,
			$this->appLogger,
			$this->authorization
		);
	}

	private function injectTemplateFixtures(): void {
		$templates = [
			[
				'id' => 'kitchen_counters',
				'name' => 'Wipe kitchen counters',
				'description' => 'desc',
				'instructions' => 'ins',
				'category' => 'cleaning',
				'energyCost' => 1,
				'priority' => 3,
				'roomTypes' => ['kitchen'],
				'levels' => [
					'putzteufel' => ['frequencyType' => 'daily', 'frequencyValue' => 1, 'estimatedMinutes' => 10],
					'putzmuffel' => null,
				],
				'tags' => ['daily'],
			],
			[
				'id' => 'kitchen_floor',
				'name' => 'Mop kitchen floor',
				'description' => 'desc',
				'instructions' => 'ins',
				'category' => 'cleaning',
				'energyCost' => 3,
				'priority' => 2,
				'roomTypes' => ['kitchen'],
				'levels' => [
					'putzteufel' => ['frequencyType' => 'weekly', 'frequencyValue' => 1, 'estimatedMinutes' => 25],
					'putzmuffel' => ['frequencyType' => 'weekly', 'frequencyValue' => 2, 'estimatedMinutes' => 20],
				],
				'tags' => ['weekly'],
			],
			[
				'id' => 'household_trash',
				'name' => 'Take out all trash',
				'description' => 'desc',
				'instructions' => 'ins',
				'category' => 'cleaning',
				'energyCost' => 2,
				'priority' => 3,
				'roomTypes' => ['household'],
				'levels' => [
					'putzteufel' => ['frequencyType' => 'weekly', 'frequencyValue' => 1, 'estimatedMinutes' => 15],
					'putzmuffel' => ['frequencyType' => 'weekly', 'frequencyValue' => 1, 'estimatedMinutes' => 15],
				],
				'tags' => ['weekly'],
			],
			[
				'id' => 'hallway_vacuum',
				'name' => 'Vacuum hallway',
				'description' => 'desc',
				'instructions' => 'ins',
				'category' => 'cleaning',
				'energyCost' => 3,
				'priority' => 2,
				'roomTypes' => ['hallway'],
				'levels' => [
					'putzteufel' => ['frequencyType' => 'weekly', 'frequencyValue' => 1, 'estimatedMinutes' => 20],
					'putzmuffel' => ['frequencyType' => 'weekly', 'frequencyValue' => 2, 'estimatedMinutes' => 15],
				],
				'tags' => ['weekly'],
			],
		];

		$roomTypes = [
			['id' => 'kitchen', 'defaultName' => 'Kitchen', 'icon' => 'Utensils', 'templateIds' => ['kitchen_counters', 'kitchen_floor']],
			['id' => 'household', 'defaultName' => 'Household & Co.', 'icon' => 'WashingMachine', 'templateIds' => ['household_trash']],
			['id' => 'hallway', 'defaultName' => 'Hallway & Stairs', 'icon' => 'DoorOpen', 'templateIds' => ['hallway_vacuum']],
		];

		foreach (['templatesCache' => $templates, 'roomTypesCache' => $roomTypes] as $name => $value) {
			$ref = new \ReflectionProperty(TemplateService::class, $name);
			$ref->setAccessible(true);
			$ref->setValue($this->templateService, $value);
		}
	}

	private function stubPersistence(): void {
		$idRef = new \ReflectionMethod($this, 'freshId');
		$this->floorMapper->method('create')->willReturnCallback(function () {
			$floor = new Floor();
			$this->setEntityId($floor, $this->freshId());
			$floor->setName('Ground Floor');
			return $floor;
		});
		$this->roomMapper->method('create')->willReturnCallback(function () {
			$room = new Room();
			$this->setEntityId($room, $this->freshId());
			return $room;
		});
		$this->taskMapper->method('create')->willReturnCallback(function () {
			$task = new Task();
			$this->setEntityId($task, $this->freshId());
			return $task;
		});
		$this->roomTaskMapper->method('create')->willReturnCallback(function () {
			return $this->createMock(RoomTask::class);
		});
		// Fresh house: the transactional first-run gate passes and the house
		// row is lockable (CS-PLAN-062 §3.1).
		$this->floorMapper->method('countByHouseId')->willReturn(0);
		$this->houseMapper->method('findForUpdate')->willReturnCallback(function () {
			$house = new House();
			$this->setEntityId($house, 1);
			$house->setName('My House');
			return $house;
		});
		$this->houseMapper->method('update')->willReturnArgument(0);
	}

	private function freshId(): int {
		return $this->nextId++;
	}

	private function setEntityId($entity, int $id): void {
		$ref = new \ReflectionProperty($entity, 'id');
		$ref->setAccessible(true);
		$ref->setValue($entity, $id);
	}

	private function basePayload(): array {
		return [
			'intensityLevel' => TemplateService::LEVEL_PUTZTEUFEL,
			'options' => ['createHouseholdRoom' => false, 'createHallways' => false],
			'floors' => [
				[
					'name' => 'Ground Floor',
					'rooms' => [
						['name' => 'Kitchen', 'roomType' => 'kitchen'],
					],
				],
			],
		];
	}

	public function testApplySetup_DemotedBeforeHouseLock_DeniesWithoutWrites(): void {
		$this->stubPersistence();
		$checks = 0;
		$this->authorization->expects($this->exactly(2))->method('requireHouseOwner')->willReturnCallback(
			static function () use (&$checks): \OCA\ChoreStrike\Db\HouseUser {
				if (++$checks === 2) {
					throw new ForbiddenException('Owner role required');
				}
				return new \OCA\ChoreStrike\Db\HouseUser();
			}
		);
		$this->floorMapper->expects($this->never())->method('create');
		$this->roomMapper->expects($this->never())->method('create');
		$this->appLogger->expects($this->never())->method('audit');
		$this->db->expects($this->once())->method('rollBack');
		$this->expectException(ForbiddenException::class);
		$this->service->applySetup(1, $this->basePayload());
	}

	public function testApplySetup_Putzteufel_CreatesAllApplicableTasks(): void {
		$this->stubPersistence();
		$this->db->expects($this->once())->method('beginTransaction');
		$committed = false;
		$this->db->expects($this->once())->method('commit')->willReturnCallback(static function () use (&$committed): void {
			$committed = true;
		});
		$this->appLogger->expects($this->once())->method('audit')->with('Setup applied',
			$this->callback(static function (array $context) use (&$committed): bool {
				return $committed && $context['event'] === 'house.setup.applied'
					&& is_int($context['actorId']) && !isset($context['houseName'], $context['payload']);
			})
		);

		$result = $this->service->applySetup(1, $this->basePayload());

		// Kitchen has 2 templates, both available at putzteufel.
		$this->assertSame(1, $result['floors']);
		$this->assertSame(1, $result['rooms']);
		$this->assertSame(2, $result['tasks']);
		$this->assertSame(2, $result['roomTasks']);
		$this->assertSame([], $result['skipped']);
	}

	public function testApplySetup_Putmuffel_FewerTasksThanPutzteufel(): void {
		$this->stubPersistence();

		$putzteufel = $this->service->applySetup(1, $this->basePayload());
		$this->nextId = 1000; // reset id counter for the second run
		$this->stubPersistence();
		$payload = $this->basePayload();
		$payload['intensityLevel'] = TemplateService::LEVEL_PUTZMUFFEL;
		$putzmuffel = $this->service->applySetup(1, $payload);

		// kitchen_counters is putzmuffel-exclusive (null), so putzmuffel skips it.
		$this->assertGreaterThan($putzmuffel['tasks'], $putzteufel['tasks']);
		$this->assertSame(1, $putzmuffel['tasks']);
		$this->assertSame(['kitchen_counters'], $putzmuffel['skipped']);
	}

	public function testApplySetup_AutoHouseholdAndHallwayRoomsCreated(): void {
		$this->stubPersistence();
		$payload = $this->basePayload();
		$payload['options'] = ['createHouseholdRoom' => true, 'createHallways' => true];

		$createdRooms = [];
		$this->roomMapper = $this->createMock(\OCA\ChoreStrike\Db\RoomMapper::class);
		$this->roomMapper->method('create')->willReturnCallback(function ($floorId, $name, $icon, $roomType) use (&$createdRooms) {
			$createdRooms[] = ['name' => $name, 'icon' => $icon, 'roomType' => $roomType];
			$room = new Room();
			$this->setEntityId($room, $this->freshId());
			return $room;
		});
		// Re-bind service with the spying room mapper.
		$this->rebuildService();

		$this->service->applySetup(1, $payload);

		$createdRoomTypes = array_column($createdRooms, 'roomType');
		$this->assertContains('kitchen', $createdRoomTypes);
		$this->assertContains('hallway', $createdRoomTypes);
		$this->assertContains('household', $createdRoomTypes);

		// Auto rooms carry the localized room-type default name and the
		// room-type icon from the registry (not the generic 'Home' fallback).
		$byType = [];
		foreach ($createdRooms as $created) {
			$byType[$created['roomType']] = $created;
		}
		$this->assertSame('Hallway & Stairs', $byType['hallway']['name']);
		$this->assertSame('DoorOpen', $byType['hallway']['icon']);
		$this->assertSame('Household & Co.', $byType['household']['name']);
		$this->assertSame('WashingMachine', $byType['household']['icon']);
	}

	/**
	 * FEAT-UX-044: duplicate names within the plan — including the per-floor
	 * hallways — are numbered as they are created.
	 */
	public function testApplySetup_DuplicateRoomNames_AreNumbered(): void {
		$this->stubPersistence();
		$payload = $this->basePayload();
		$payload['options']['createHallways'] = true;
		$payload['floors'][0]['rooms'][] = ['name' => 'kitchen', 'roomType' => 'kitchen'];
		$payload['floors'][] = ['name' => 'Upstairs', 'rooms' => [['name' => 'Kitchen', 'roomType' => 'kitchen']]];

		$names = [];
		$this->roomMapper = $this->createMock(\OCA\ChoreStrike\Db\RoomMapper::class);
		$this->roomMapper->method('create')->willReturnCallback(function ($floorId, $name) use (&$names) {
			$names[] = $name;
			$room = new Room();
			$this->setEntityId($room, $this->freshId());
			return $room;
		});
		$this->rebuildService();

		$this->service->applySetup(1, $payload);

		$this->assertSame(['Kitchen', 'kitchen 2', 'Hallway & Stairs', 'Kitchen 3', 'Hallway & Stairs 2'], $names);
	}

	public function testApplySetup_FloorWithoutRooms_Throws(): void {
		$this->stubPersistence();
		$payload = $this->basePayload();
		$payload['floors'][] = ['name' => 'Empty Floor', 'rooms' => []];

		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage('At least one room is required per floor');
		$this->service->applySetup(1, $payload);
	}

	public function testApplySetup_InvalidLevel_Throws(): void {
		$this->stubPersistence();
		$payload = $this->basePayload();
		$payload['intensityLevel'] = 'gammypuss';

		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage('intensity level');
		$this->service->applySetup(1, $payload);
	}

	public function testApplySetup_TooManyFloors_Throws(): void {
		$this->stubPersistence();
		$payload = $this->basePayload();
		for ($i = 0; $i < HouseSetupService::MAX_FLOORS + 1; $i++) {
			$payload['floors'][] = ['name' => "F$i", 'rooms' => []];
		}

		$this->expectException(\InvalidArgumentException::class);
		$this->service->applySetup(1, $payload);
	}

	public function testApplySetup_InvalidRoomType_Throws(): void {
		$this->stubPersistence();
		$payload = $this->basePayload();
		$payload['floors'][0]['rooms'][0]['roomType'] = 'dungeon';

		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage('Invalid room type');
		$this->service->applySetup(1, $payload);
	}

	public function testApplySetup_NonMemberAssignee_Throws(): void {
		$this->stubPersistence();
		$this->houseUserMapper->method('findByHouseAndUser')->willReturn(null);

		$payload = $this->basePayload();
		$payload['floors'][0]['rooms'][0]['assigneeUserId'] = 'stranger';

		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage('Assignee is not a member');
		$this->service->applySetup(1, $payload);
	}

	public function testApplySetup_NonOwner_ThrowsForbiddenBeforeValidation(): void {
		$this->authorization->expects($this->once())
			->method('requireHouseOwner')
			->with(1)
			->willThrowException(new ForbiddenException('Owner role required'));

		$this->expectException(ForbiddenException::class);
		// Even an invalid payload must fail with the 403 first — the owner
		// gate runs before validateBasics (CS-PLAN-061 §3.4).
		$this->service->applySetup(1, ['intensityLevel' => 'gammypuss']);
	}

	public function testApplySetup_RollsBackOnPersistenceFailure(): void {
		$this->db->expects($this->once())->method('beginTransaction');
		$this->db->expects($this->once())->method('rollBack');
		$this->db->expects($this->never())->method('commit');

		$this->floorMapper->method('create')->willThrowException(new \RuntimeException('db down'));

		$this->expectException(\RuntimeException::class);
		$this->service->applySetup(1, $this->basePayload());
	}

	// --- CS-PLAN-062 §3.1: transactional first-run gate + house lock ---

	public function testApplySetup_LocksHouseBeforeFloorCount(): void {
		$this->stubPersistence();
		$calls = [];
		$this->houseMapper->method('findForUpdate')->willReturnCallback(function () use (&$calls) {
			$calls[] = 'lock';
			$house = new House();
			$this->setEntityId($house, 1);
			$house->setName('My House');
			return $house;
		});
		$this->floorMapper->method('countByHouseId')->willReturnCallback(function () use (&$calls) {
			$calls[] = 'count';
			return 0;
		});

		$this->service->applySetup(1, $this->basePayload());

		// The house row lock (first of the documented lock order) must be
		// acquired before the floor-existence recheck inside the transaction.
		$this->assertSame(['lock', 'count'], $calls);
	}

	public function testApplySetup_HouseHasFloors_ThrowsConflictAndRollsBack(): void {
		$this->stubPersistence();
		$this->db->expects($this->once())->method('rollBack');
		$this->db->expects($this->never())->method('commit');

		// Swap in a floor mapper whose in-transaction count sees floors —
		// a fresh mock so the gate stub is the only configuration (PHPUnit
		// applies the first matching stub).
		$this->floorMapper = $this->createMock(\OCA\ChoreStrike\Db\FloorMapper::class);
		$this->floorMapper->expects($this->never())->method('create');
		$this->floorMapper->method('countByHouseId')->willReturn(2);
		$this->rebuildService();

		$this->expectException(ConflictException::class);
		$this->expectExceptionMessage('already set up');
		$this->service->applySetup(1, $this->basePayload());
	}

	// --- CS-PLAN-062 §3.2: house name in the setup command ---

	public function testApplySetup_BlankHouseName_KeepsCurrentName(): void {
		$this->stubPersistence();
		$this->houseMapper->expects($this->never())->method('update');

		$payload = $this->basePayload();
		$payload['houseName'] = '   ';

		$result = $this->service->applySetup(1, $payload);

		$this->assertSame('My House', $result['houseName']);
	}

	public function testApplySetup_MissingHouseName_KeepsCurrentName(): void {
		$this->stubPersistence();
		$this->houseMapper->expects($this->never())->method('update');

		$result = $this->service->applySetup(1, $this->basePayload());

		$this->assertSame('My House', $result['houseName']);
	}

	public function testApplySetup_TooLongHouseName_ThrowsBeforeAnyWrite(): void {
		$this->stubPersistence();
		$this->db->expects($this->never())->method('beginTransaction');
		$this->houseMapper->expects($this->never())->method('update');

		$payload = $this->basePayload();
		$payload['houseName'] = str_repeat('x', HouseSetupService::MAX_NAME_LENGTH + 1);

		$this->expectException(\InvalidArgumentException::class);
		// The identity l10n mock keeps the raw placeholder string.
		$this->expectExceptionMessage('name must not exceed');
		$this->service->applySetup(1, $payload);
	}

	/**
	 * CR-062-01 (CS-PLAN-063 §3.1): a present but non-string houseName is a
	 * hard 400 — never silently treated as absent (which answered 200 and
	 * kept the old name).
	 */
	public function testApplySetup_NonStringHouseName_ThrowsBeforeAnyWrite(): void {
		$this->stubPersistence();
		$this->db->expects($this->never())->method('beginTransaction');
		$this->houseMapper->expects($this->never())->method('update');

		$payload = $this->basePayload();
		$payload['houseName'] = ['Family Home'];

		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage('A house name must be a string');
		$this->service->applySetup(1, $payload);
	}

	public function testApplySetup_HouseName_TrimmedAndPersistedInsideTransaction(): void {
		$this->stubPersistence();
		$this->db->expects($this->once())->method('commit');

		$updated = null;
		$this->houseMapper->method('update')->willReturnCallback(function ($house) use (&$updated) {
			$updated = $house;
			return $house;
		});

		$payload = $this->basePayload();
		$payload['houseName'] = '  Family Home  ';

		$result = $this->service->applySetup(1, $payload);

		$this->assertNotNull($updated);
		$this->assertSame('Family Home', $updated->getName());
		$this->assertSame('Family Home', $result['houseName']);
	}

	// --- CS-PLAN-062 §3.3: membership revalidation under the transaction ---

	public function testApplySetup_AssigneeRemovedUnderTransaction_ThrowsAndRollsBack(): void {
		$this->stubPersistence();
		$this->db->expects($this->once())->method('rollBack');
		$this->db->expects($this->never())->method('commit');
		$this->floorMapper->expects($this->never())->method('create');

		// The pre-transaction fast-fail check finds the member; the one
		// membership check of every aggregate under its lock no longer does.
		$this->houseUserMapper->expects($this->once())
			->method('findByHouseAndUser')
			->willReturn($this->createMock(\OCA\ChoreStrike\Db\HouseUser::class));
		$this->authorization->expects($this->once())
			->method('assertMembersUnderLock')
			->with(1, ['u1'])
			->willThrowException(new \InvalidArgumentException('User is not a member of this house: u1'));

		$payload = $this->basePayload();
		$payload['floors'][0]['rooms'][0]['assigneeUserId'] = 'u1';

		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage('User is not a member of this house: u1');
		$this->service->applySetup(1, $payload);
	}

	// --- CS-PLAN-062 D7: forced mid-transaction failure proof ---

	public function testApplySetup_MidTransactionFailureAfterRoomCreate_RollsBackNeverCommits(): void {
		$this->stubPersistence();
		$this->db->expects($this->once())->method('beginTransaction');
		$this->db->expects($this->once())->method('rollBack');
		$this->db->expects($this->never())->method('commit');

		// Sabotage AFTER the floor and room creates: floor/room mappers run,
		// then the task materialization explodes — every write must roll back.
		$this->taskMapper->method('create')->willThrowException(new \RuntimeException('boom'));

		$this->expectException(\RuntimeException::class);
		$this->service->applySetup(1, $this->basePayload());
	}

	private function rebuildService(): void {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(fn ($t) => $t);

		// CS-PLAN-071 WP0: applySetup ensures a wallet per member inside
		// the house-first transaction (shared WalletService helper).
		$walletService = $this->createMock(\OCA\ChoreStrike\Service\WalletService::class);
		$walletService->method('ensureBinding')->willReturnCallback(static fn (int $houseId, $member) => $member);

		$this->service = new HouseSetupService(
			$this->floorMapper,
			$this->houseMapper,
			$this->roomMapper,
			$this->taskMapper,
			$this->roomTaskMapper,
			$this->taskAssigneeMapper,
			$this->houseUserMapper,
			$walletService,
			$this->templateService,
			$this->createMock(\OCA\ChoreStrike\Service\CycleService::class),
			new \OCA\ChoreStrike\Service\CalendarService(),
			$this->roomReplayService,
			new \OCA\ChoreStrike\Db\TransactionExecutor($this->db),
			$l10n,
			$this->createMock(AppLogger::class),
			$this->authorization
		);
	}

	/**
	 * ApplySetup_JournalsCreationBaselinePerRoom (WP3 §3.5)
	 *
	 * Every created room gets a creation BASELINE journal event before any
	 * room mutation can occur — the room replay needs an absolute starting
	 * state, including for setup-created rooms.
	 */
	public function testApplySetup_JournalsCreationBaselinePerRoom(): void {
		$this->stubPersistence();
		$payload = $this->basePayload();
		$payload['options'] = ['createHouseholdRoom' => true, 'createHallways' => false];

		$baselinedRooms = [];
		$this->roomReplayService = $this->createMock(\OCA\ChoreStrike\Service\RoomReplayService::class);
		$this->roomReplayService->method('recordBaseline')->willReturnCallback(
			static function ($room) use (&$baselinedRooms) {
				$baselinedRooms[] = $room;
				return new \OCA\ChoreStrike\Db\RoomEvent();
			}
		);
		$this->rebuildService();

		$this->service->applySetup(1, $payload);

		// Kitchen (payload) + household (auto option) — one baseline each.
		$this->assertCount(2, $baselinedRooms);
		foreach ($baselinedRooms as $room) {
			$this->assertInstanceOf(\OCA\ChoreStrike\Db\Room::class, $room);
			$this->assertNotNull($room->getId());
		}
	}

	/**
	 * FEAT-UX-055: the setup takes an icon and a colour of the appearance
	 * catalog for a floor and for a room. A room without an icon of its own
	 * gets the icon of its room type; without a colour it stays automatic.
	 */
	public function testApplySetup_Appearance_ReachesTheFloorAndItsRooms(): void {
		$this->stubPersistence();
		$payload = $this->basePayload();
		$payload['floors'][0] += ['icon' => 'Townhouse', 'color' => 'teal'];
		$payload['floors'][0]['rooms'][0] += ['icon' => 'Coffee', 'color' => 'pink'];
		$payload['floors'][0]['rooms'][] = ['name' => 'Scullery', 'roomType' => 'kitchen', 'icon' => ' ', 'color' => ''];

		$created = [];
		$this->floorMapper = $this->createMock(\OCA\ChoreStrike\Db\FloorMapper::class);
		$this->floorMapper->method('create')->willReturnCallback(function ($houseId, $name, $sortOrder, $icon, $color) use (&$created) {
			$created[$name] = [$icon, $color];
			$floor = new Floor();
			$this->setEntityId($floor, $this->freshId());
			$floor->setName($name);
			return $floor;
		});
		$this->roomMapper = $this->createMock(\OCA\ChoreStrike\Db\RoomMapper::class);
		$this->roomMapper->method('create')->willReturnCallback(function ($floorId, $name, $icon, $roomType, $color) use (&$created) {
			$created[$name] = [$icon, $color];
			$room = new Room();
			$this->setEntityId($room, $this->freshId());
			return $room;
		});
		$this->rebuildService();

		$this->service->applySetup(1, $payload);

		$this->assertSame([
			'Ground Floor' => ['Townhouse', 'teal'],
			'Kitchen' => ['Coffee', 'pink'],
			'Scullery' => ['Utensils', null],
		], $created);
	}

	/**
	 * A value outside the catalog refuses the whole setup before any write.
	 *
	 * @dataProvider provideUnknownAppearance
	 */
	public function testApplySetup_UnknownIconOrColour_ThrowsBeforeAnyWrite(string $place, string $field, mixed $value): void {
		$this->stubPersistence();
		$payload = $this->basePayload();
		if ($place === 'floor') {
			$payload['floors'][0][$field] = $value;
		} else {
			$payload['floors'][0]['rooms'][0][$field] = $value;
		}
		$this->floorMapper->expects($this->never())->method('create');
		$this->houseMapper->expects($this->never())->method('update');

		$this->expectException(\InvalidArgumentException::class);
		$this->service->applySetup(1, $payload);
	}

	/** @return array<string, array{string, string, mixed}> */
	public static function provideUnknownAppearance(): array {
		return [
			'a floor icon outside the catalog' => ['floor', 'icon', 'Rocket'],
			'a floor colour value' => ['floor', 'color', '#ff0000'],
			'a room icon outside the catalog' => ['room', 'icon', 'Rocket'],
			'a room colour that is no text' => ['room', 'color', ['pink']],
		];
	}
}
