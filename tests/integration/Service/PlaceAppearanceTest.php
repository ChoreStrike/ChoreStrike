<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Service;

use OCA\ChoreStrike\Db\FloorMapper;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\RoomMapper;
use OCA\ChoreStrike\Exception\ForbiddenException;
use OCA\ChoreStrike\Service\FloorService;
use OCA\ChoreStrike\Service\RoomService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;

/**
 * Icons and colours of floors and rooms against the real database
 * (CS-PLAN-092 WP-S, FEAT-UX-055): what the owner chooses is stored and
 * read back in the payloads, *automatic* is stored as no value, a room
 * always keeps an icon, and a member cannot choose.
 */
class PlaceAppearanceTest extends IntegrationTestCase {
	private const OWNER = 'app_owner';
	private const MEMBER = 'app_member';

	private FloorService $floors;
	private RoomService $rooms;
	private int $houseId;

	protected function setUp(): void {
		parent::setUp();
		$this->floors = \OC::$server->get(FloorService::class);
		$this->rooms = \OC::$server->get(RoomService::class);
		$this->houseId = $this->createHouse(self::OWNER, 'Appearance House');
		$this->addHouseMember($this->houseId, self::MEMBER, 'Member', 'member');
		$this->actingAs(self::OWNER);
	}

	/** @return array{0: array<string, mixed>, 1: array<string, mixed>} The first floor and its first room, as the read answers */
	private function read(): array {
		$this->actingAs(self::OWNER);
		$entry = $this->floors->getFloorsWithRooms(\OC::$server->get(HouseMapper::class)->find($this->houseId))[0];
		return [$entry['floor']->jsonSerialize(), $entry['rooms'][0]];
	}

	public function testWithoutAChoice_AFloorAndARoomAreStoredAsAutomatic(): void {
		$floor = $this->floors->createFloor($this->houseId, 'Ground Floor');
		$this->rooms->createRoom($floor->getId(), 'Kitchen', null, 'kitchen');

		[$floorPayload, $roomPayload] = $this->read();

		self::assertNull($floorPayload['icon']);
		self::assertNull($floorPayload['color']);
		self::assertSame('Home', $roomPayload['icon'], 'a room always has an icon');
		self::assertNull($roomPayload['color']);
	}

	public function testTheOwnersChoice_IsStoredAndReadBack_AndGoesBackToAutomatic(): void {
		$floor = $this->floors->createFloor($this->houseId, 'Ground Floor', null, ['icon' => 'Townhouse', 'color' => 'teal']);
		$room = $this->rooms->createRoom($floor->getId(), 'Kids', 'Baby', 'generic', 'pink');

		[$floorPayload, $roomPayload] = $this->read();
		self::assertSame(['Townhouse', 'teal'], [$floorPayload['icon'], $floorPayload['color']]);
		self::assertSame(['Baby', 'pink'], [$roomPayload['icon'], $roomPayload['color']]);

		// A change of the name alone keeps the appearance.
		$this->floors->updateFloor($floor->getId(), 'Downstairs');
		$this->rooms->updateRoom($room->getId(), 'Playroom');
		[$floorPayload, $roomPayload] = $this->read();
		self::assertSame(['Downstairs', 'Townhouse', 'teal'], [$floorPayload['name'], $floorPayload['icon'], $floorPayload['color']]);
		self::assertSame(['Playroom', 'Baby', 'pink'], [$roomPayload['name'], $roomPayload['icon'], $roomPayload['color']]);

		$this->floors->updateFloor($floor->getId(), 'Downstairs', ['icon' => null, 'color' => null]);
		$this->rooms->updateRoom($room->getId(), 'Playroom', ['icon' => 'Gamepad2', 'color' => null]);
		[$floorPayload, $roomPayload] = $this->read();
		self::assertSame([null, null], [$floorPayload['icon'], $floorPayload['color']]);
		self::assertSame(['Gamepad2', null], [$roomPayload['icon'], $roomPayload['color']]);
	}

	public function testAMember_CannotChoose_AndNothingChanges(): void {
		$floor = $this->floors->createFloor($this->houseId, 'Ground Floor');
		$room = $this->rooms->createRoom($floor->getId(), 'Kitchen', 'Utensils', 'kitchen');

		$this->actingAs(self::MEMBER);
		foreach ([
			fn () => $this->floors->updateFloor($floor->getId(), 'Ground Floor', ['color' => 'red']),
			fn () => $this->rooms->updateRoom($room->getId(), 'Kitchen', ['icon' => 'Coffee', 'color' => 'red']),
		] as $attempt) {
			try {
				$attempt();
				self::fail('A member changed the appearance of a place');
			} catch (ForbiddenException) {
			}
		}

		self::assertNull(\OC::$server->get(FloorMapper::class)->find($floor->getId())->getColor());
		$stored = \OC::$server->get(RoomMapper::class)->find($room->getId());
		self::assertSame(['Utensils', null], [$stored->getIcon(), $stored->getColor()]);
	}
}
