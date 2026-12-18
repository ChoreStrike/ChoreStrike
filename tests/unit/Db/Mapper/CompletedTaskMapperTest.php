<?php

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Db\Mapper;

use OCA\ChoreStrike\Db\CompletedTaskMapper;
use OCP\DB\IResult;
use OCP\DB\QueryBuilder\IExpressionBuilder;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for CompletedTaskMapper
 */
class CompletedTaskMapperTest extends TestCase {
	private CompletedTaskMapper $mapper;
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

		$this->mapper = new CompletedTaskMapper($this->db);
	}

	/**
	 * AnonymizeActor_NullsTheActorReference (CS-PLAN-071, D3)
	 *
	 * The evidence-retaining successor of the former deleteByRoomTaskIds
	 * cascade: erasure nulls `user_id` — the rows survive as anonymous
	 * shared work facts (combo partner facts since the CS-PLAN-064 reshape
	 * live in the deltas JSON, not in a column).
	 */
	public function testAnonymizeActor_NullsTheActorReference(): void {
		$updates = [];
		$setCalls = 0;
		$this->qb->method('createNamedParameter')->willReturnCallback(
			function ($value, $type) {
				return 'param_' . ($value === null ? 'null' : 'v');
			}
		);
		$this->qb->method('update')->willReturn($this->qb);
		$this->qb->method('set')->willReturnCallback(
			function ($column, $value) use (&$updates, &$setCalls) {
				$updates[] = [$column, $value];
				$setCalls++;
				return $this->qb;
			}
		);
		$this->qb->method('where')->willReturn($this->qb);
		$this->qb->method('executeStatement')->willReturn(1);

		$this->mapper->anonymizeActor(42);

		$this->assertSame(1, $setCalls);
		$this->assertSame('user_id', $updates[0][0]);
		$this->assertSame('param_null', $updates[0][1], 'user_id must be set to NULL');
	}

	/**
	 * findNewestRevertibleByRoomTask: no revertible row → NULL (the undo
	 * aggregate's idempotent no-op trigger), not an exception.
	 */
	public function testFindNewestRevertibleByRoomTask_NoRow_ReturnsNull(): void {
		$this->expr->method('eq')->willReturn('EQ');
		$this->expr->method('isNull')->willReturn('NULL');
		$this->qb->method('select')->willReturn($this->qb);
		$this->qb->method('from')->willReturn($this->qb);
		$this->qb->method('where')->willReturn($this->qb);
		$this->qb->method('andWhere')->willReturn($this->qb);
		$this->qb->method('orderBy')->willReturn($this->qb);
		$this->qb->method('addOrderBy')->willReturn($this->qb);
		$this->qb->method('setMaxResults')->willReturn($this->qb);

		$mockResult = $this->createMock(IResult::class);
		$mockResult->method('fetch')->willReturn(false);
		$this->qb->method('executeQuery')->willReturn($mockResult);

		$this->assertNull($this->mapper->findNewestRevertibleByRoomTask(1));
	}

	/**
	 * markUndone stamps `undone_at` (PARAM_DATE) on the given ledger row.
	 */
	public function testMarkUndone_SetsUndoneAtOnRow(): void {
		$capturedSets = [];
		$this->qb->method('update')->willReturn($this->qb);
		$this->qb->method('set')->willReturnCallback(
			function ($column, $value) use (&$capturedSets) {
				$capturedSets[$column] = $value;
				return $this->qb;
			}
		);
		$this->qb->method('where')->willReturn($this->qb);
		$this->qb->expects($this->once())->method('executeStatement');

		$at = new \DateTime('2026-09-06T12:00:00');
		$this->mapper->markUndone(42, $at);

		$this->assertArrayHasKey('undone_at', $capturedSets, 'markUndone must write the undone_at column');
	}
}
