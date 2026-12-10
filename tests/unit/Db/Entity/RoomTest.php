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
	 * ADR-024 decision 5: the stored cleanliness and monster count are
	 * caches of the room journal; no payload carries them. The derived
	 * value joins in RoomCleanliness::payload().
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
		self::assertEquals($lastCleaned->format('c'), $result['lastCleaned']);
		self::assertSame(
			['id', 'floorId', 'name', 'icon', 'roomType', 'lastCleaned', 'createdAt'],
			array_keys($result),
			'the stored cleanliness and monster count stay out of the payload'
		);
	}
}
