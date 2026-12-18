<?php

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Setup;

use OCA\ChoreStrike\Db\FloorMapper;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Exception\ConflictException;
use OCA\ChoreStrike\Service\HouseSetupService;
use OCA\ChoreStrike\Service\TemplateService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;

/**
 * Integration test for the first-run setup wizard (CS-PLAN-027).
 *
 * Exercises HouseSetupService against the real Docker DB: a fresh house (no
 * floors) is populated transactionally with floors, rooms (with room type),
 * tasks from the leveled catalog, and room-task links. CS-PLAN-062 extends
 * the aggregate with the house name and the in-transaction first-run gate.
 *
 * Requires the Docker test environment (bootstrap-integration.php).
 */
class HouseSetupIntegrationTest extends IntegrationTestCase {
	private HouseSetupService $setupService;
	private FloorMapper $floorMapper;
	private int $houseId;
	/** @var int[] Owned setup houses whose new task definitions must be registered. */
	private array $setupHouseIds = [];

	protected function setUp(): void {
		parent::setUp();

		$this->setupService = \OC::$server->get(HouseSetupService::class);
		$this->floorMapper = \OC::$server->get(FloorMapper::class);

		$owner = 'setup-owner-' . uniqid();
		$this->houseId = $this->createHouse($owner);
		$this->setupHouseIds[] = $this->houseId;
	}

	protected function tearDown(): void {
		foreach ($this->setupHouseIds as $houseId) {
			$this->registerSetupTasks($houseId);
		}
		parent::tearDown();
	}

	/**
	 * Setup creates new definitions; register them before the base discovers
	 * and clears their structure/timeline in dependency order.
	 */
	private function registerSetupTasks(int $houseId): void {
		$floorIds = $this->collectIds('chorestrike_floors', 'id', 'house_id', $houseId);
		if ($floorIds === []) {
			return;
		}

		$roomIds = $this->collectIdsIn('chorestrike_rooms', 'id', 'floor_id', $floorIds);
		if ($roomIds !== []) {
			$taskIds = $this->collectIdsIn('chorestrike_room_tasks', 'task_id', 'room_id', $roomIds);
			foreach ($taskIds as $taskId) {
				$this->registerCreatedTask($taskId);
			}
		}
	}

	/** @return int[] */
	private function collectIds(string $table, string $selectCol, string $whereCol, int $value): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select($selectCol)->from($table)
			->where($qb->expr()->eq($whereCol, $qb->createNamedParameter($value)));
		$res = $qb->executeQuery();
		$ids = [];
		while ($row = $res->fetch()) {
			$ids[] = (int)$row[$selectCol];
		}
		$res->closeCursor();
		return $ids;
	}

	/** @param int[] $values */
	private function collectIdsIn(string $table, string $selectCol, string $whereCol, array $values): array {
		$qb = $this->db->getQueryBuilder();
		$qb->select($selectCol)->from($table)
			->where($qb->expr()->in($whereCol, $qb->createNamedParameter($values, \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT_ARRAY)));
		$res = $qb->executeQuery();
		$ids = [];
		while ($row = $res->fetch()) {
			$ids[] = (int)$row[$selectCol];
		}
		$res->closeCursor();
		return $ids;
	}

	public function testApplySetupCreatesFloorsRoomsTasksAndRoomTasks(): void {
		$payload = [
			'intensityLevel' => TemplateService::LEVEL_PUTZTEUFEL,
			'options' => ['createHouseholdRoom' => true, 'createHallways' => true],
			'floors' => [
				[
					'name' => 'Ground Floor',
					'rooms' => [
						['name' => 'Kitchen', 'roomType' => 'kitchen'],
						['name' => 'Bathroom', 'roomType' => 'bathroom'],
					],
				],
			],
		];

		$result = $this->setupService->applySetup($this->houseId, $payload);

		$this->assertSame(1, $result['floors']);
		// 2 user rooms + 1 hallway (auto) + 1 household (auto) = 4
		$this->assertSame(4, $result['rooms']);
		$this->assertGreaterThan(0, $result['tasks']);
		$this->assertGreaterThan(0, $result['roomTasks']);
		$this->assertSame([], $result['skipped']);

		// The house is now "set up": it has floors.
		$this->assertGreaterThan(0, $this->floorMapper->countByHouseId($this->houseId));

		// Rooms carry the room_type column.
		$qb = $this->db->getQueryBuilder();
		$qb->select('room_type')
			->from('chorestrike_rooms', 'r')
			->innerJoin('r', 'chorestrike_floors', 'f', $qb->expr()->eq('r.floor_id', 'f.id'))
			->where($qb->expr()->eq('f.house_id', $qb->createNamedParameter($this->houseId)));
		$types = [];
		$res = $qb->executeQuery();
		while ($row = $res->fetch()) {
			$types[] = $row['room_type'];
		}
		$res->closeCursor();

		$this->assertContains('kitchen', $types);
		$this->assertContains('bathroom', $types);
		$this->assertContains('hallway', $types);
		$this->assertContains('household', $types);
	}

	/**
	 * FEAT-UX-055: the setup stores the icons and colours it was given. A
	 * room without an icon of its own gets its room type's, and what was
	 * not chosen is stored as no value (automatic).
	 */
	public function testApplySetup_StoresTheChosenIconsAndColours(): void {
		$this->setupService->applySetup($this->houseId, [
			'intensityLevel' => TemplateService::LEVEL_PUTZMUFFEL,
			'options' => ['createHouseholdRoom' => false, 'createHallways' => false],
			'floors' => [
				['name' => 'Ground Floor', 'icon' => 'Townhouse', 'color' => 'teal', 'rooms' => [
					['name' => 'Kitchen', 'roomType' => 'kitchen', 'icon' => 'Coffee', 'color' => 'pink'],
					['name' => 'Bathroom', 'roomType' => 'bathroom'],
				]],
			],
		]);

		$qb = $this->db->getQueryBuilder();
		$qb->select('r.name', 'r.icon', 'r.color')->selectAlias('f.icon', 'floor_icon')->selectAlias('f.color', 'floor_color')
			->from('chorestrike_rooms', 'r')
			->innerJoin('r', 'chorestrike_floors', 'f', $qb->expr()->eq('r.floor_id', 'f.id'))
			->where($qb->expr()->eq('f.house_id', $qb->createNamedParameter($this->houseId)));
		$rows = array_column($qb->executeQuery()->fetchAll(), null, 'name');

		$this->assertSame(['Townhouse', 'teal'], [$rows['Kitchen']['floor_icon'], $rows['Kitchen']['floor_color']]);
		$this->assertSame(['Coffee', 'pink'], [$rows['Kitchen']['icon'], $rows['Kitchen']['color']]);
		$this->assertSame(['Bath', null], [$rows['Bathroom']['icon'], $rows['Bathroom']['color']]);
	}

	/**
	 * FEAT-UX-043 (catalog part): a topic (pets, laundry, …) is no room type.
	 * A house with a room of every type gets one task per room-type template
	 * and none of the templates that only a topic holds.
	 */
	public function testSetupOfEveryRoomType_CreatesNothingForTheTopics(): void {
		$catalog = \OCP\Server::get(TemplateService::class)->getCatalog();
		$topicOnly = array_filter($catalog['templates'], static fn (array $template): bool => $template['roomTypes'] === []);
		$this->assertNotSame([], $topicOnly);
		$this->assertNotSame([], $catalog['topics']);
		$pairs = array_sum(array_map(static fn (array $template): int => count($template['roomTypes']), $catalog['templates']));

		$result = $this->setupService->applySetup($this->houseId, [
			'intensityLevel' => TemplateService::LEVEL_PUTZTEUFEL,
			'options' => ['createHouseholdRoom' => false, 'createHallways' => false],
			'floors' => [[
				'name' => 'Everything',
				'rooms' => array_map(static fn (array $roomType): array => ['name' => 'Room ' . $roomType['id'], 'roomType' => $roomType['id']], $catalog['roomTypes']),
			]],
		]);

		$this->assertSame([], $result['skipped']);
		$this->assertSame($pairs, $result['tasks']);
		$roomIds = $this->collectIdsIn('chorestrike_rooms', 'id', 'floor_id', $this->collectIds('chorestrike_floors', 'id', 'house_id', $this->houseId));
		$taskIds = $this->collectIdsIn('chorestrike_room_tasks', 'task_id', 'room_id', $roomIds);
		$qb = $this->db->getQueryBuilder();
		$qb->select('name')->from('chorestrike_tasks')
			->where($qb->expr()->in('id', $qb->createNamedParameter($taskIds, \OCP\DB\QueryBuilder\IQueryBuilder::PARAM_INT_ARRAY)));
		$names = [];
		$res = $qb->executeQuery();
		while ($row = $res->fetch()) {
			$names[] = $row['name'];
		}
		$res->closeCursor();
		$this->assertCount($pairs, $names);
		$this->assertSame([], array_values(array_intersect(array_column($topicOnly, 'name'), $names)));
	}

	/**
	 * D-091-88 (FEAT-UX-043): two rooms of one type get a definition each,
	 * so an edit in one room never changes the other room's task.
	 */
	public function testTwoRoomsOfOneType_GetADefinitionEach(): void {
		$result = $this->setupService->applySetup($this->houseId, [
			'intensityLevel' => TemplateService::LEVEL_PUTZTEUFEL,
			'options' => ['createHouseholdRoom' => false, 'createHallways' => false],
			'floors' => [
				['name' => 'Upstairs', 'rooms' => [
					['name' => 'Bedroom Kim', 'roomType' => 'bedroom'],
					['name' => 'Bedroom Mia', 'roomType' => 'bedroom'],
				]],
			],
		]);

		$roomIds = $this->collectIdsIn('chorestrike_rooms', 'id', 'floor_id', $this->collectIds('chorestrike_floors', 'id', 'house_id', $this->houseId));
		$taskIds = $this->collectIdsIn('chorestrike_room_tasks', 'task_id', 'room_id', $roomIds);
		$this->assertGreaterThan(0, $result['roomTasks']);
		$this->assertSame($result['roomTasks'], $result['tasks'], 'one definition per room task');
		$this->assertCount($result['roomTasks'], $taskIds);
		$this->assertSame($taskIds, array_values(array_unique($taskIds)), 'no definition is shared by two rooms');
	}

	public function testPutzmuffelProducesFewerTasksThanPutzteufel(): void {
		$payload = [
			'intensityLevel' => TemplateService::LEVEL_PUTZTEUFEL,
			'options' => ['createHouseholdRoom' => false, 'createHallways' => false],
			'floors' => [
				['name' => 'Floor', 'rooms' => [['name' => 'Kitchen', 'roomType' => 'kitchen']]],
			],
		];
		$putzteufel = $this->setupService->applySetup($this->houseId, $payload);

		// A second house for the putzmuffel comparison (the first now has floors).
		$secondHouseId = $this->createHouse('setup-owner-' . uniqid());
		$this->setupHouseIds[] = $secondHouseId;
		$payload['intensityLevel'] = TemplateService::LEVEL_PUTZMUFFEL;
		$putzmuffel = $this->setupService->applySetup($secondHouseId, $payload);

		$this->assertGreaterThan($putzmuffel['tasks'], $putzteufel['tasks']);
	}

	public function testApplySetupRejectsInvalidRoomType(): void {
		$payload = [
			'intensityLevel' => TemplateService::LEVEL_PUTZTEUFEL,
			'options' => ['createHouseholdRoom' => false, 'createHallways' => false],
			'floors' => [
				['name' => 'Floor', 'rooms' => [['name' => 'X', 'roomType' => 'dungeon']]],
			],
		];

		$this->expectException(\InvalidArgumentException::class);
		$this->setupService->applySetup($this->houseId, $payload);
	}

	// --- CS-PLAN-062 §3.2: house name in the setup command ---

	public function testApplySetupWithHouseNamePersistsNameAndStructureAtomically(): void {
		$payload = [
			'houseName' => '  Family Home  ',
			'intensityLevel' => TemplateService::LEVEL_PUTZTEUFEL,
			'options' => ['createHouseholdRoom' => false, 'createHallways' => false],
			'floors' => [
				['name' => 'Floor', 'rooms' => [['name' => 'Kitchen', 'roomType' => 'kitchen']]],
			],
		];

		$result = $this->setupService->applySetup($this->houseId, $payload);

		// The response echoes the effective (trimmed) name...
		$this->assertSame('Family Home', $result['houseName']);
		// ...and the house row carries it, committed with the structure.
		$house = \OC::$server->get(HouseMapper::class)->find($this->houseId);
		$this->assertSame('Family Home', $house->getName());
		$this->assertCount(1, $this->collectIds('chorestrike_floors', 'id', 'house_id', $this->houseId));
	}

	public function testApplySetupWithoutHouseNameKeepsCurrentNameAndEchoesIt(): void {
		$payload = [
			'intensityLevel' => TemplateService::LEVEL_PUTZTEUFEL,
			'options' => ['createHouseholdRoom' => false, 'createHallways' => false],
			'floors' => [
				['name' => 'Floor', 'rooms' => [['name' => 'Kitchen', 'roomType' => 'kitchen']]],
			],
		];

		$result = $this->setupService->applySetup($this->houseId, $payload);

		$this->assertSame('Test House', $result['houseName']);
	}

	// --- CS-PLAN-062 §3.1: the first-run gate inside the transaction ---

	public function testSecondApplyIsRejectedWithConflictAndZeroAdditionalRows(): void {
		$payload = [
			'intensityLevel' => TemplateService::LEVEL_PUTZTEUFEL,
			'options' => ['createHouseholdRoom' => false, 'createHallways' => false],
			'floors' => [
				['name' => 'Floor', 'rooms' => [['name' => 'Kitchen', 'roomType' => 'kitchen']]],
			],
		];
		$first = $this->setupService->applySetup($this->houseId, $payload);

		$floorCountBefore = count($this->collectIds('chorestrike_floors', 'id', 'house_id', $this->houseId));
		$taskCountBefore = count($this->collectIdsIn(
			'chorestrike_room_tasks',
			'task_id',
			'room_id',
			$this->collectIdsIn('chorestrike_rooms', 'id', 'floor_id', $this->collectIds('chorestrike_floors', 'id', 'house_id', $this->houseId))
		));

		try {
			$this->setupService->applySetup($this->houseId, $payload);
			$this->fail('The second apply must be rejected with a conflict');
		} catch (ConflictException $e) {
			$this->assertStringContainsString('already set up', $e->getMessage());
		}

		$this->assertSame($floorCountBefore, count($this->collectIds('chorestrike_floors', 'id', 'house_id', $this->houseId)), 'no additional floor may be created by the losing apply');
		$taskCountAfter = count($this->collectIdsIn(
			'chorestrike_room_tasks',
			'task_id',
			'room_id',
			$this->collectIdsIn('chorestrike_rooms', 'id', 'floor_id', $this->collectIds('chorestrike_floors', 'id', 'house_id', $this->houseId))
		));
		$this->assertSame($first['roomTasks'], $taskCountBefore, 'sanity: the first apply created the room tasks');
		$this->assertSame($taskCountBefore, $taskCountAfter, 'the losing apply must not add room tasks');
	}

	public function testApplySetupWithInvalidHouseNamePersistsNothing(): void {
		$payload = [
			'houseName' => str_repeat('x', HouseSetupService::MAX_NAME_LENGTH + 1),
			'intensityLevel' => TemplateService::LEVEL_PUTZTEUFEL,
			'options' => ['createHouseholdRoom' => false, 'createHallways' => false],
			'floors' => [
				['name' => 'Floor', 'rooms' => [['name' => 'Kitchen', 'roomType' => 'kitchen']]],
			],
		];

		try {
			$this->setupService->applySetup($this->houseId, $payload);
			$this->fail('An over-length house name must be rejected');
		} catch (\InvalidArgumentException $e) {
			$this->assertStringContainsString('house name must not exceed', $e->getMessage());
		}

		// Validation fails before the transaction — zero structure persisted.
		$this->assertSame(0, $this->floorMapper->countByHouseId($this->houseId));
	}
}
