<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Db;

use OCA\ChoreStrike\Db\Floor;
use OCA\ChoreStrike\Db\FloorMapper;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;

/**
 * Floors on one position come by their id (interim Full review of
 * CS-PLAN-092 WP-S): a floor created after a deletion may share the
 * position of another, and the client orders them the same way, because
 * the automatic colour of a floor follows its place in the order.
 */
class FloorMapperOrderTest extends IntegrationTestCase {
	public function testFindByHouseId_OrdersByPosition_ThenById(): void {
		$houseId = $this->createHouse('floor_order_owner', 'Floor Order House');
		$second = $this->createFloor($houseId, 'Second', 2);
		$first = $this->createFloor($houseId, 'First', 1);
		$tiedLater = $this->createFloor($houseId, 'Also second', 2);

		$floors = \OC::$server->get(FloorMapper::class)->findByHouseId($houseId);

		self::assertSame([$first, $second, $tiedLater], array_map(static fn (Floor $floor): int => (int)$floor->getId(), $floors));
	}
}
