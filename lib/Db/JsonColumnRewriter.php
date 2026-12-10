<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Db;

use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;

/**
 * Rewrites one JSON column of many rows in few statements (CR-SVC-69).
 *
 * The database filters the candidates, only `id` and the column are read,
 * and rows that end with the same value share one UPDATE. The work of a
 * page is two statements plus one per further distinct result, however
 * many rows the page holds.
 */
final class JsonColumnRewriter {
	private const PAGE_SIZE = 500;

	/** Alias of the rewritten table in the candidate read. */
	public const ALIAS = 't';

	/**
	 * @param string $needle Text the stored JSON of every affected row
	 *                       contains. A superset is fine: `$rewrite` decides.
	 * @param callable(IQueryBuilder): void $scope Narrows the candidate read
	 *                                             to the rows in reach, with `andWhere()` and joins on {@see ALIAS}
	 * @param callable(array): ?array $rewrite The new value of a row, or
	 *                                         null to leave it as it is
	 * @return int Rows rewritten
	 */
	public static function rewrite(IDBConnection $db, string $table, string $column, string $needle, callable $scope, callable $rewrite): int {
		$afterId = 0;
		$rewritten = 0;
		do {
			$page = self::candidates($db, $table, $column, $needle, $scope, $afterId);
			$idsByResult = [];
			foreach ($page as $row) {
				$afterId = (int)$row['id'];
				$next = $rewrite(json_decode((string)$row[$column], true, 512, JSON_THROW_ON_ERROR));
				if ($next !== null) {
					$idsByResult[json_encode($next, JSON_THROW_ON_ERROR)][] = $afterId;
				}
			}
			foreach ($idsByResult as $json => $ids) {
				$rewritten += self::write($db, $table, $column, (string)$json, $ids);
			}
		} while (count($page) === self::PAGE_SIZE);
		return $rewritten;
	}

	/**
	 * One page of candidates in id order. The column is compared as text:
	 * PostgreSQL has no LIKE on its JSON type.
	 *
	 * @return list<array<string, mixed>>
	 */
	private static function candidates(IDBConnection $db, string $table, string $column, string $needle, callable $scope, int $afterId): array {
		$qb = $db->getQueryBuilder();
		$stored = self::ALIAS . '.' . $column;
		$qb->select(self::ALIAS . '.id', $stored)
			->from($table, self::ALIAS)
			->where($qb->expr()->gt(self::ALIAS . '.id', $qb->createNamedParameter($afterId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->like(
				$qb->expr()->castColumn($stored, IQueryBuilder::PARAM_STR),
				$qb->createNamedParameter('%' . $db->escapeLikeParameter($needle) . '%')
			))
			->orderBy(self::ALIAS . '.id', 'ASC')
			->setMaxResults(self::PAGE_SIZE);
		$scope($qb);
		$result = $qb->executeQuery();
		$rows = $result->fetchAll();
		$result->closeCursor();
		return $rows;
	}

	/** @param int[] $ids At most one page */
	private static function write(IDBConnection $db, string $table, string $column, string $json, array $ids): int {
		$qb = $db->getQueryBuilder();
		return $qb->update($table)
			->set($column, $qb->createNamedParameter($json))
			->where($qb->expr()->in('id', $qb->createNamedParameter($ids, IQueryBuilder::PARAM_INT_ARRAY)))
			->executeStatement();
	}
}
