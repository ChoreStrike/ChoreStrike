<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Db;

use JsonSerializable;
use OCP\AppFramework\Db\Entity;

/**
 * @method int getId()
 * @method void setId(int $id)
 * @method int getFloorId()
 * @method void setFloorId(int $floorId)
 * @method string getName()
 * @method void setName(string $name)
 * @method int getCleanliness()
 * @method void setCleanliness(int $cleanliness)
 * @method int getMonsterCount()
 * @method void setMonsterCount(int $monsterCount)
 * @method string getIcon()
 * @method void setIcon(string $icon)
 * @method string|null getColor()
 * @method void setColor(?string $color)
 * @method string getRoomType()
 * @method void setRoomType(string $roomType)
 * @method \DateTime getLastCleaned()
 * @method void setLastCleaned(\DateTime $lastCleaned)
 * @method \DateTime getCreatedAt()
 * @method void setCreatedAt(\DateTime $createdAt)
 * @method \DateTime|null getDeletedAt()
 * @method void setDeletedAt(?\DateTime $deletedAt)
 */
class Room extends Entity implements JsonSerializable {
	/** @var int */
	protected $floorId;

	/** @var string */
	protected $name;

	/** @var int */
	protected $cleanliness = 50;

	/** @var int */
	protected $monsterCount = 0;

	/** @var string */
	protected $icon = 'Home';

	/** @var string|null Key of the appearance catalog; null = automatic (ADR-025). */
	protected $color;

	/** @var string */
	protected $roomType = 'generic';

	/** @var \DateTime|null */
	protected $lastCleaned;

	/** @var \DateTime */
	protected $createdAt;

	/** @var \DateTime|null Tombstone (Q-070-01): NULL = live row. */
	protected $deletedAt;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('floorId', 'integer');
		$this->addType('name', 'string');
		$this->addType('cleanliness', 'integer');
		$this->addType('monsterCount', 'integer');
		$this->addType('icon', 'string');
		$this->addType('color', 'string');
		$this->addType('roomType', 'string');
		$this->addType('lastCleaned', 'datetime');
		$this->addType('createdAt', 'datetime');
		$this->addType('deletedAt', 'datetime');
	}

	/**
	 * The room as a payload names it. Its cleanliness and the day it was
	 * last cleaned are derived on read
	 * ({@see \OCA\ChoreStrike\Service\RoomCleanliness::payload()}, ADR-024):
	 * the stored cleanliness, monster count and `last_cleaned` are caches
	 * of the room journal that no payload carries.
	 */
	public function jsonSerialize(): array {
		return [
			'id' => $this->id,
			'floorId' => $this->floorId,
			'name' => $this->name,
			'icon' => $this->icon ?? 'Home',
			'color' => $this->color,
			'roomType' => $this->roomType ?? 'generic',
			'createdAt' => $this->createdAt?->format('c'),
		];
	}
}
