<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Db;

use OCP\AppFramework\Db\Entity;

/**
 * The cleanliness of one room on one house-local day (ADR-025): the
 * derived value as the last timeline pass of that day read it, unrounded,
 * in hundredths of a percent. History, not a cache: a past day cannot be
 * derived again.
 *
 * @method int getHouseId()
 * @method void setHouseId(int $houseId)
 * @method int getRoomId()
 * @method void setRoomId(int $roomId)
 * @method string getDayKey()
 * @method void setDayKey(string $dayKey)
 * @method int getCleanliness()
 * @method void setCleanliness(int $cleanliness)
 * @method \DateTime getRecordedAt()
 * @method void setRecordedAt(\DateTime $recordedAt)
 */
class RoomDay extends Entity {
	/** @var int */
	protected $houseId;

	/** @var int */
	protected $roomId;

	/** @var string House-local day, `Y-m-d` */
	protected $dayKey;

	/** @var int 0 to 10000 */
	protected $cleanliness;

	/** @var \DateTime */
	protected $recordedAt;

	public function __construct() {
		$this->addType('id', 'integer');
		$this->addType('houseId', 'integer');
		$this->addType('roomId', 'integer');
		$this->addType('dayKey', 'string');
		$this->addType('cleanliness', 'integer');
		$this->addType('recordedAt', 'datetime');
	}
}
