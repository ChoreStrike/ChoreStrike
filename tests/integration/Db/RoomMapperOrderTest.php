<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Db;

use OCA\ChoreStrike\Db\Room;
use OCA\ChoreStrike\Db\RoomMapper;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCP\DB\QueryBuilder\IQueryBuilder;

/**
 * The rooms of a house come in the order they were created (interim
 * review of CS-PLAN-092 WP-B): the floor read hands them to the lists as
 * they come, and a completion writes its room's row, which a database
 * without an order may then return in another place.
 */
class RoomMapperOrderTest extends IntegrationTestCase {
	public function testFindByHouseId_KeepsTheOrderOfCreation_AlsoAfterRoomsWereWritten(): void {
		$houseId = $this->createHouse('order_owner', 'Order House');
		$upper = $this->createFloor($houseId, 'Upper', 2);
		$ground = $this->createFloor($houseId, 'Ground', 1);
		$created = [
			$this->createRoom($houseId, $ground, 'Kitchen'),
			$this->createRoom($houseId, $upper, 'Bedroom'),
			$this->createRoom($houseId, $ground, 'Bath'),
			$this->createRoom($houseId, $ground, 'Hall'),
		];
		// Written rows, oldest first: each gets a new row version behind the others.
		foreach ([$created[0], $created[2], $created[0]] as $roomId) {
			$qb = $this->db->getQueryBuilder();
			$qb->update('chorestrike_rooms')
				->set('last_cleaned', $qb->createNamedParameter(new \DateTime(), IQueryBuilder::PARAM_DATETIME_MUTABLE))
				->where($qb->expr()->eq('id', $qb->createNamedParameter($roomId, IQueryBuilder::PARAM_INT)))
				->executeStatement();
		}

		$rooms = \OC::$server->get(RoomMapper::class)->findByHouseId($houseId);

		self::assertSame($created, array_map(static fn (Room $room): int => (int)$room->getId(), $rooms));
	}
}
