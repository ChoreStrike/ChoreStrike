<?php

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Db\Mapper;

use OCA\ChoreStrike\Db\Room;
use OCA\ChoreStrike\Db\RoomMapper;
use OCP\DB\IResult;
use OCP\DB\QueryBuilder\IExpressionBuilder;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for RoomMapper
 */
class RoomMapperTest extends TestCase {
	private RoomMapper $mapper;
	private IDBConnection $db;
	private IQueryBuilder $qb;
	private IExpressionBuilder $expr;

	protected function setUp(): void {
		$this->db = $this->createMock(IDBConnection::class);
		$this->qb = $this->createMock(IQueryBuilder::class);
		$this->expr = $this->createMock(IExpressionBuilder::class);

		$this->db->method('getQueryBuilder')
			->willReturn($this->qb);
		$this->qb->method('expr')
			->willReturn($this->expr);

		$this->mapper = new RoomMapper($this->db);
	}

	/**
	 * FindByFloorId_ReturnsRoomsForFloor
	 */
	public function testFindByFloorId_ReturnsRoomsForFloor(): void {
		$floorId = 1;

		$this->qb->expects($this->once())
			->method('select')
			->with('*')
			->willReturn($this->qb);
		$this->qb->expects($this->once())
			->method('from')
			->with('chorestrike_rooms')
			->willReturn($this->qb);
		$this->qb->expects($this->once())
			->method('where')
			->willReturn($this->qb);

		$mockResult = $this->createMock(IResult::class);
		$mockResult->method('fetch')
			->willReturnOnConsecutiveCalls([
				'id' => 1,
				'floor_id' => $floorId,
				'name' => 'Kitchen',
				'cleanliness' => 80,
				'monster_count' => 0
			], [
				'id' => 2,
				'floor_id' => $floorId,
				'name' => 'Living Room',
				'cleanliness' => 60,
				'monster_count' => 1
			], false);

		$this->qb->expects($this->once())
			->method('executeQuery')
			->willReturn($mockResult);

		$results = $this->mapper->findByFloorId($floorId);

		$this->assertCount(2, $results);
		$this->assertInstanceOf(Room::class, $results[0]);
		$this->assertEquals('Kitchen', $results[0]->getName());
		$this->assertEquals('Living Room', $results[1]->getName());
	}

	/**
	 * FindByIds_EmptyInput_ReturnsEmptyMapWithoutQuery
	 *
	 * CS-PLAN-036: the empty-array early return must not build an IN ().
	 */
	public function testFindByIds_EmptyInput_ReturnsEmptyMapWithoutQuery(): void {
		$this->qb->expects($this->never())->method('select');

		$this->assertSame([], $this->mapper->findByIds([]));
	}

	/**
	 * FindByIds_BuildsInQueryAndMapsById
	 */
	public function testFindByIds_BuildsInQueryAndMapsById(): void {
		$capturedTypes = [];
		$this->qb->method('createNamedParameter')->willReturnCallback(
			function ($value, $type) use (&$capturedTypes) {
				$capturedTypes[] = $type;
				return 'param_' . count($capturedTypes);
			}
		);
		$this->qb->method('select')->willReturn($this->qb);
		$this->qb->method('from')->willReturn($this->qb);
		$this->qb->method('where')->willReturn($this->qb);

		$mockResult = $this->createMock(IResult::class);
		$mockResult->method('fetch')->willReturnOnConsecutiveCalls(
			['id' => 4, 'floor_id' => 1, 'name' => 'Kitchen', 'cleanliness' => 80, 'monster_count' => 0],
			false
		);
		$this->qb->method('executeQuery')->willReturn($mockResult);

		$map = $this->mapper->findByIds([4, 99]);

		// id 99 is missing from the result → tolerated, absent from the map.
		$this->assertSame([4], array_keys($map));
		$this->assertInstanceOf(Room::class, $map[4]);
		$this->assertSame('Kitchen', $map[4]->getName());
		$this->assertContains(IQueryBuilder::PARAM_INT_ARRAY, $capturedTypes);
	}

	/**
	 * TombstoneByFloorId_BuildsFloorScopedTombstoneUpdate
	 *
	 * CS-PLAN-071 (Q-70-01): the former floor-scoped DELETE became a
	 * tombstone UPDATE (deleted_at set, live rows only).
	 */
	public function testTombstoneByFloorId_BuildsFloorScopedTombstoneStatement(): void {
		$capturedParams = [];
		$this->qb->method('createNamedParameter')->willReturnCallback(
			function ($value, $type) use (&$capturedParams) {
				$capturedParams[] = ['value' => $value, 'type' => $type];
				return 'param_' . count($capturedParams);
			}
		);
		$this->qb->method('update')->willReturn($this->qb);
		$this->qb->method('set')->willReturn($this->qb);
		$this->qb->method('where')->willReturn($this->qb);
		// CS-PLAN-071: the tombstone targets LIVE rows only (andWhere).
		$this->qb->method('andWhere')->willReturn($this->qb);
		$this->qb->expects($this->once())->method('executeStatement');

		$deletedAt = new \DateTime();
		$this->mapper->tombstoneByFloorId(7, $deletedAt);

		$this->assertSame($deletedAt, $capturedParams[0]['value']);
		$this->assertSame(7, $capturedParams[1]['value']);
		$this->assertSame(IQueryBuilder::PARAM_INT, $capturedParams[1]['type']);
	}
}
