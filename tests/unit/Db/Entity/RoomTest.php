<?php

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Db\Entity;

use OCA\ChoreStrike\Db\Room;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Room entity
 */
class RoomTest extends TestCase {
	/**
	 * JsonSerialize_ReturnsCorrectArray
	 *
	 * ADR-024 decisions 5 and 7: the stored cleanliness, monster count and
	 * `last_cleaned` are caches of the room journal; no payload carries
	 * them. The derived values join in RoomCleanliness::payload().
	 */
	public function testJsonSerialize_ReturnsCorrectArray(): void {
		$room = new Room();
		$room->setId(1);
		$room->setFloorId(2);
		$room->setName('Kitchen');
		$room->setCleanliness(75);
		$room->setMonsterCount(2);
		$createdAt = new \DateTime('2026-02-01 10:00:00');
		$room->setCreatedAt($createdAt);
		$lastCleaned = new \DateTime('2026-02-23 15:30:00');
		$room->setLastCleaned($lastCleaned);

		$result = $room->jsonSerialize();

		self::assertEquals(1, $result['id']);
		self::assertEquals(2, $result['floorId']);
		self::assertEquals('Kitchen', $result['name']);
		self::assertEquals($createdAt->format('c'), $result['createdAt']);
		self::assertSame(
			['id', 'floorId', 'name', 'icon', 'color', 'roomType', 'createdAt'],
			array_keys($result),
			'the stored cleanliness, monster count and last cleaning stay out of the payload'
		);
	}
}
