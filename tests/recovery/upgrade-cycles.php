<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

use OCA\ChoreStrike\BackgroundJob\TimelineJob;
use OCA\ChoreStrike\Db\FloorMapper;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\RoomDayMapper;
use OCA\ChoreStrike\Db\RoomMapper;
use OCA\ChoreStrike\Exception\ForbiddenException;
use OCA\ChoreStrike\Exception\ValidationException;
use OCA\ChoreStrike\Service\AppearanceCatalog;
use OCA\ChoreStrike\Service\CleanlinessHistoryService;
use OCA\ChoreStrike\Service\CoinMultiplierService;
use OCA\ChoreStrike\Service\CompletionService;
use OCA\ChoreStrike\Service\FloorService;
use OCA\ChoreStrike\Service\RegularityService;
use OCA\ChoreStrike\Service\RoomCleanliness;
use OCA\ChoreStrike\Service\RoomService;
use OCA\ChoreStrike\Service\RoomTaskReadService;
use OCA\ChoreStrike\Service\SuggestionService;
use OCP\IDBConnection;
use OCP\L10N\IFactory;

// The derived model and the appearance of floors and rooms in the P4
// app-upgrade proof (ADR-021, ADR-024, ADR-025, FEAT-UX-055). Functions
// only, loaded by `upgrade-fixture.php` after its target guard; it runs
// nothing itself. `seedDerivedFacts` runs on the source build and names
// only what `0.8.0-alpha.5` has; the postchecks call services the
// candidate alone has.

/**
 * The first room task with an open cycle that was never completed, so no
 * same-day rule can refuse its completion.
 *
 * @return array{0: int, 1: array<string, mixed>} Its id and its cycle block
 */
function completableRoomTask(int $houseId): array {
	$qb = \OC::$server->get(IDBConnection::class)->getQueryBuilder();
	$completed = array_flip(array_map(intval(...), array_column($qb->select('room_task_id')->from('chorestrike_completed_tasks')->executeQuery()->fetchAll(), 'room_task_id')));
	$read = \OC::$server->get(RoomTaskReadService::class);
	$roomTasks = $read->getHouseRoomTasks($houseId, member($houseId, 'mom'))->roomTasks;
	$facts = $read->cycleFacts($houseId, $roomTasks);
	foreach ($roomTasks as $roomTask) {
		$id = (int)$roomTask->getId();
		$block = $facts[$id]['block'] ?? null;
		if (isset($block['cycleKey']) && !isset($completed[$id])) {
			return [$id, $block];
		}
	}
	throw new RuntimeException('No room task reads a cycle that can be completed');
}

function completeAsMom(int $houseId): array {
	[$roomTaskId, $block] = completableRoomTask($houseId);
	$result = \OC::$server->get(CompletionService::class)->complete($houseId, 'mom', $roomTaskId, uuid(),
		$block['cycleKey'], (int)$block['expectedVersion'], [['userId' => 'mom', 'sharePct' => 100]], true);
	return [$roomTaskId, (string)$block['cycleKey'], (int)$result['completionId']];
}

/**
 * Facts of the derived model as the source build stores them: a coin
 * factor and bonus days the owner set, a completion that closed its cycle
 * and froze both multipliers, and today's stored suggestion.
 */
function seedDerivedFacts(int $houseId): string {
	member($houseId, 'mom');
	$house = \OC::$server->get(HouseMapper::class)->find($houseId);
	$multipliers = \OC::$server->get(CoinMultiplierService::class);
	check($multipliers->setFactor($houseId, 'mom', 2, uuid())->getCoinFactor() === 2, 'The coin factor did not hold on the source build');
	$today = (new DateTime('now', new DateTimeZone((string)$house->getTimezone())))->format('Y-m-d');
	check($multipliers->startPeriod($houseId, $today, 1, uuid())?->getCancelledAt() === null, 'The bonus day was not stored on the source build');

	[$roomTaskId, $cycleKey, $completionId] = completeAsMom($houseId);
	$qb = \OC::$server->get(IDBConnection::class)->getQueryBuilder();
	$closed = $qb->select('*')->from('chorestrike_cycles')
		->where($qb->expr()->eq('completion_id', $qb->createNamedParameter($completionId)))->executeQuery()->fetchAll();
	check(count($closed) === 1 && (int)$closed[0]['room_task_id'] === $roomTaskId && $closed[0]['cycle_key'] === $cycleKey && $closed[0]['outcome'] === 'done',
		'The completion did not close exactly its cycle on the source build');

	$placed = count(\OC::$server->get(SuggestionService::class)->view($house, new DateTime())->plan->placements());
	check($placed > 0 && countRows('chorestrike_suggestion_days') === 1, 'The source build did not store today\'s suggestion once');
	return 'coin factor 2, a bonus day, a completion that closed cycle ' . $cycleKey . ' and today\'s suggestion stored by the source build';
}

/**
 * The derived model on the upgraded rows, through the candidate's
 * services. The cycle the source build closed counts in the statistics.
 * The cleanliness history is empty and reads today live; the first pass
 * stores today once per room that has a value and a second one writes
 * nothing. A completion closes its cycle, and afterwards the stored day
 * is again the live reading. The timeline job runs on the upgraded
 * household. No row the source build stored about work disappears.
 */
function postcheckDerived(int $houseId): string {
	$before = json_decode((string)file_get_contents(BEFORE), true, 512, JSON_THROW_ON_ERROR);
	$mom = member($houseId, 'mom');
	$house = \OC::$server->get(HouseMapper::class)->find($houseId);
	$now = new DateTime();

	$statistics = \OC::$server->get(RegularityService::class)->forViewer($house, $mom, 4, $now);
	$closedBefore = array_values(array_filter($before['chorestrike_cycles'], static fn (array $cycle): bool => $cycle['completion_id'] !== null));
	$counted = array_column($statistics['tasks'], 'closed', 'roomTaskId');
	foreach ($closedBefore as $cycle) {
		check(($counted[(int)$cycle['room_task_id']] ?? 0) >= 1, 'The statistics do not count the cycle the source build closed for room task ' . $cycle['room_task_id']);
	}
	check($closedBefore !== [], 'The populated source holds no closed cycle');

	$history = \OC::$server->get(CleanlinessHistoryService::class);
	check(countRows('chorestrike_room_days') === 0, 'A day was stored before the first pass');
	$view = $history->forHouse($house, 4, $now);
	check($view['firstDay'] === null && count($view['days']) === 28 && end($view['house']) !== null
		&& count($view['rooms']) === count($before['chorestrike_rooms']), 'The upgraded household does not read its cleanliness of today');
	$written = $history->record($house, $now);
	check($written > 0 && countRows('chorestrike_room_days') === $written, 'The first pass did not store today once per room with a value');
	check($history->record($house, $now) === 0, 'A second pass wrote the day again');

	[, $cycleKey] = completeAsMom($houseId);
	check($history->record($house, $now) <= 1, 'A completion changed the day of more than its room');
	$live = array_map(CleanlinessHistoryService::toStored(...), \OC::$server->get(RoomCleanliness::class)->readingsOf($house, null, $now, false)['values']);
	$stored = array_column(\OC::$server->get(RoomDayMapper::class)->findSince($houseId, (string)$view['to']), 'cleanliness', 'roomId');
	ksort($live);
	ksort($stored);
	check($live === $stored, 'The stored day is not the live reading');

	\OC::$server->get(TimelineJob::class)->reconcileAt($now);
	check(countRows('chorestrike_room_days') === count($stored), 'The timeline job stored the day again');
	foreach (['chorestrike_completed_tasks' => 1, 'chorestrike_cycles' => 1, 'chorestrike_work_shares' => 1, 'chorestrike_room_tasks' => 0, 'chorestrike_tasks' => 0] as $table => $added) {
		check(countRows($table) >= count($before[$table]) + $added, 'Rows of the source build are missing in ' . $table);
	}
	return 'closed cycles of the source build counted in the statistics: ' . count($closedBefore) . '; today read live and stored once for ' . $written
		. ' rooms; a completion closed cycle ' . $cycleKey . ' and the stored day follows the live reading; the timeline job ran';
}

/**
 * Icons and colours on the upgraded household (FEAT-UX-055): what the
 * source build stored reads as automatic, the owner's choice holds and
 * goes back to automatic, a value outside the catalog is refused before a
 * write, and a member's choice is refused.
 */
function postcheckAppearance(int $houseId): string {
	$floors = \OC::$server->get(FloorMapper::class);
	$rooms = \OC::$server->get(RoomMapper::class);
	$floor = $floors->findByHouseId($houseId)[0] ?? null;
	$room = $rooms->findByHouseId($houseId)[0] ?? null;
	check($floor !== null && $room !== null, 'The populated source holds no floor or room');
	check($floor->getIcon() === null && $floor->getColor() === null && $room->getColor() === null, 'A floor or room of the source build is not automatic');
	$floorId = (int)$floor->getId();
	$roomId = (int)$room->getId();
	$icon = $room->getIcon();

	member($houseId, 'mom');
	\OC::$server->get(FloorService::class)->updateFloor($floorId, $floor->getName(), ['icon' => 'Home', 'color' => 'teal']);
	$roomService = \OC::$server->get(RoomService::class);
	$roomService->updateRoom($roomId, $room->getName(), ['color' => 'pink']);
	$stored = $floors->find($floorId);
	check($stored->getIcon() === 'Home' && $stored->getColor() === 'teal' && $stored->getName() === $floor->getName(), "The owner's choice for a floor did not hold");
	$stored = $rooms->find($roomId);
	check($stored->getColor() === 'pink' && $stored->getIcon() === $icon && $stored->getName() === $room->getName(), "The owner's colour for a room did not hold, or moved its icon or name");

	\OC::$server->get(FloorService::class)->updateFloor($floorId, $floor->getName(), ['icon' => null, 'color' => null]);
	$stored = $floors->find($floorId);
	check($stored->getIcon() === null && $stored->getColor() === null, 'A floor did not go back to automatic');

	try {
		AppearanceCatalog::changes(\OC::$server->get(IFactory::class)->get('chorestrike'), 'Rocket', '#ff0000');
		check(false, 'A value outside the catalog was taken');
	} catch (ValidationException) {
	}

	member($houseId, 'kid');
	try {
		$roomService->updateRoom($roomId, $room->getName(), ['color' => 'red']);
		check(false, 'A member changed the colour of a room');
	} catch (ForbiddenException) {
	}
	check($rooms->find($roomId)->getColor() === 'pink', "A refused choice changed the room's colour");
	return 'floors and rooms of the source build read as automatic; the owner chose and reset an icon and a colour; an unknown value and a member were refused';
}
