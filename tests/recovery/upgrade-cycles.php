<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

use OCA\ChoreStrike\BackgroundJob\TimelineJob;
use OCA\ChoreStrike\Db\CompletedTaskMapper;
use OCA\ChoreStrike\Db\FloorMapper;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\RoomDayMapper;
use OCA\ChoreStrike\Db\RoomMapper;
use OCA\ChoreStrike\Db\RoomTaskMapper;
use OCA\ChoreStrike\Service\CleanlinessHistoryService;
use OCA\ChoreStrike\Service\CoinMultiplierService;
use OCA\ChoreStrike\Service\CompletionDateCommand;
use OCA\ChoreStrike\Service\CompletionService;
use OCA\ChoreStrike\Service\FloorService;
use OCA\ChoreStrike\Service\HouseService;
use OCA\ChoreStrike\Service\RegularityService;
use OCA\ChoreStrike\Service\RoomCleanliness;
use OCA\ChoreStrike\Service\RoomService;
use OCA\ChoreStrike\Service\RoomTaskReadService;
use OCA\ChoreStrike\Service\SuggestionService;
use OCA\ChoreStrike\Service\TaskCreationService;
use OCP\IDBConnection;

// The derived model and the first pass of the background jobs in the P4
// app-upgrade proof (ADR-021, ADR-024, ADR-025, RF-092-08). Functions only,
// loaded by `upgrade-fixture.php` after its target guard; it runs nothing
// itself. The `seed…` functions run on the source build and name only what
// `0.8.0-alpha.6` has.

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
	return [$roomTaskId, (string)$block['cycleKey'], completeCycle($houseId, $roomTaskId, $block)];
}

/** @param array<string, mixed> $block The room task's cycle block */
function completeCycle(int $houseId, int $roomTaskId, array $block): int {
	return (int)\OC::$server->get(CompletionService::class)->complete($houseId, 'mom', $roomTaskId, uuid(),
		$block['cycleKey'], (int)$block['expectedVersion'], [['userId' => 'mom', 'sharePct' => 100]], true)['completionId'];
}

/** @return array<string, mixed> The cycle block of one room task */
function cycleBlock(int $houseId, int $roomTaskId): array {
	$read = \OC::$server->get(RoomTaskReadService::class);
	$roomTasks = $read->getHouseRoomTasks($houseId, member($houseId, 'mom'))->roomTasks;
	$block = $read->cycleFacts($houseId, $roomTasks)[$roomTaskId]['block'] ?? null;
	check(isset($block['cycleKey']), 'Room task ' . $roomTaskId . ' reads no cycle');
	return $block;
}

/**
 * A cycle an undo left behind later valid work (BUG-UX-018, D-092-40), by
 * the source build's own commands: the first cycle of a fixed weekly task
 * is done early and dated to yesterday, the next one is done today, then
 * the first entry is deleted. Its window is still to come, so the source
 * build records no miss, and no later pass of it ever would.
 *
 * @return string The key of the cycle left behind
 */
function seedCycleLeftBehind(int $houseId, DateTimeZone $timeZone): string {
	$mom = member($houseId, 'mom');
	$roomId = (int)\OC::$server->get(RoomMapper::class)->findByHouseId($houseId)[0]->getId();
	$dayKey = static fn (string $offset): string => (new DateTime($offset, $timeZone))->format('Y-m-d');
	$roomTaskId = (int)\OC::$server->get(TaskCreationService::class)->create($houseId, $mom, [
		'task' => ['name' => 'Upgrade proof: left behind', 'frequencyType' => 'weekly', 'schedulingMode' => 'static'],
		'roomId' => $roomId, 'assigneeUserIds' => ['mom'], 'firstDate' => $dayKey('+2 days'),
	])['roomTask']->getId();

	$first = cycleBlock($houseId, $roomTaskId);
	check($first['cycleKey'] === 'd' . $dayKey('+2 days'), 'The first cycle is not the one of the first date');
	$early = completeCycle($houseId, $roomTaskId, $first);
	$completions = \OC::$server->get(CompletedTaskMapper::class);
	\OC::$server->get(CompletionDateCommand::class)->changeDate($houseId, $mom, $early, uuid(), $completions->find($early)->getCompletionVersion(), $dayKey('-1 day'));
	completeCycle($houseId, $roomTaskId, cycleBlock($houseId, $roomTaskId));
	\OC::$server->get(CompletionService::class)->undo($houseId, $mom, $early, uuid(), $completions->find($early)->getCompletionVersion(), null);

	check(cycleBlock($houseId, $roomTaskId)['cycleKey'] === 'd' . $dayKey('+16 days'), 'The current cycle does not follow the later valid work');
	check(array_column(closedCycles($roomTaskId), 'cycle_key') === ['d' . $dayKey('+9 days')], 'The source build kept or recorded the cycle that was left behind');
	return (string)$first['cycleKey'];
}

/** @return list<array<string, mixed>> The closed cycles of one room task */
function closedCycles(int $roomTaskId): array {
	$qb = \OC::$server->get(IDBConnection::class)->getQueryBuilder();
	return $qb->select('*')->from('chorestrike_cycles')
		->where($qb->expr()->eq('room_task_id', $qb->createNamedParameter($roomTaskId)))->orderBy('id', 'ASC')->executeQuery()->fetchAll();
}

/**
 * Facts of the derived model as the source build stores them: a coin
 * factor and bonus days the owner set, a completion that closed its cycle
 * and froze both multipliers, a cycle an undo left behind, and today's
 * stored suggestion.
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
	$leftBehind = seedCycleLeftBehind($houseId, new DateTimeZone((string)$house->getTimezone()));

	$placed = count(\OC::$server->get(SuggestionService::class)->view($house, new DateTime())->plan->placements());
	check($placed > 0 && countRows('chorestrike_suggestion_days') === 1, 'The source build did not store today\'s suggestion once');
	return 'coin factor 2, a bonus day, a completion that closed cycle ' . $cycleKey . ', cycle ' . $leftBehind
		. ' left behind by an undo and today\'s suggestion stored by the source build';
}

/** Moves stored days into the past, which no command of the app can do. */
function backdate(string $table, int $id, array $values): void {
	$qb = \OC::$server->get(IDBConnection::class)->getQueryBuilder();
	$qb->update($table)->where($qb->expr()->eq('id', $qb->createNamedParameter($id)));
	foreach ($values as $column => $value) {
		$qb->set($column, $qb->createNamedParameter($value));
	}
	check($qb->executeStatement() === 1, 'No row to backdate in ' . $table);
}

/**
 * What a build without background jobs leaves on an installation (RF-092-08):
 * a weekly task on fixed days that nobody touched since its first round 24
 * days ago, with no missed round recorded, and one that still sleeps although
 * its wake day was 20 days ago.
 *
 * @return array{neglected: int, asleep: int} Their room task ids
 */
function seedNeverTouched(int $houseId): array {
	$timeZone = new DateTimeZone((string)\OC::$server->get(HouseMapper::class)->find($houseId)->getTimezone());
	$dayKey = static fn (string $offset): string => (new DateTime($offset, $timeZone))->format('Y-m-d');
	$mom = member($houseId, 'mom');
	$roomId = (int)\OC::$server->get(RoomMapper::class)->findByHouseId($houseId)[0]->getId();
	$ids = [];
	foreach (['neglected', 'asleep'] as $name) {
		$ids[$name] = (int)\OC::$server->get(TaskCreationService::class)->create($houseId, $mom, [
			'task' => ['name' => 'Upgrade proof: ' . $name, 'frequencyType' => 'weekly', 'schedulingMode' => 'static'],
			'roomId' => $roomId, 'assigneeUserIds' => ['mom'], 'firstDate' => $dayKey('+4 days'),
		])['roomTask']->getId();
		backdate('chorestrike_room_tasks', $ids[$name], ['anchor_on' => $dayKey('-24 days'), 'created_at' => $dayKey('-40 days') . ' 08:00:00']);
	}
	backdate('chorestrike_room_tasks', $ids['asleep'], ['sleeping_since' => $dayKey('-25 days') . ' 08:00:00', 'wake_on' => $dayKey('-20 days')]);
	backdate('chorestrike_houses', $houseId, ['cycles_from' => $dayKey('-26 days')]);
	check(closedCycles($ids['neglected']) === [] && closedCycles($ids['asleep']) === [], 'A round of an untouched task is recorded already');
	return $ids;
}

/** An icon and colours the owner chose, and a wallet that remembers a member who left: the columns `0.8.0-alpha.6` added, filled. */
function seedPlacesAndDeparture(int $houseId): void {
	member($houseId, 'mom');
	$floors = \OC::$server->get(FloorMapper::class);
	$rooms = \OC::$server->get(RoomMapper::class);
	$floor = $floors->findByHouseId($houseId)[0];
	$room = $rooms->findByHouseId($houseId)[0];
	\OC::$server->get(FloorService::class)->updateFloor((int)$floor->getId(), $floor->getName(), ['icon' => 'Home', 'color' => 'teal']);
	\OC::$server->get(RoomService::class)->updateRoom((int)$room->getId(), $room->getName(), ['color' => 'pink']);
	check($floors->find((int)$floor->getId())->getIcon() === 'Home' && $rooms->find((int)$room->getId())->getColor() === 'pink', "The owner's choice did not hold on the source build");

	$walletId = (int)member($houseId, 'friend')->getWalletId();
	\OC::$server->get(HouseService::class)->leaveHouse($houseId);
	$qb = \OC::$server->get(IDBConnection::class)->getQueryBuilder();
	$former = $qb->select('former_member_ids')->from('chorestrike_wallets')->where($qb->expr()->eq('id', $qb->createNamedParameter($walletId)))->executeQuery()->fetchOne();
	check(is_string($former) && $former !== '', 'The wallet of the member who left does not remember the membership');
}

/** @return list<string> The keys of the missed rounds of one room task, oldest first */
function missedKeys(int $roomTaskId): array {
	$missed = array_filter(closedCycles($roomTaskId), static fn (array $row): bool => $row['outcome'] === 'missed' && $row['completion_id'] === null);
	$keys = array_column($missed, 'cycle_key');
	sort($keys);
	return $keys;
}

/**
 * The first real run of the background jobs on the upgraded household, done
 * by Nextcloud's own `cron.php` (RF-092-08). It records every missed round
 * of the untouched task, wakes the overdue sleeper as of its wake day and
 * stores the cleanliness of today once per room; the pass after it records
 * the sleeper's rounds since its wake day. Work, wallets, Coins and the
 * stored days stay as they are, no digest slot of an earlier day appears,
 * and a third pass changes nothing.
 */
function firstPass(): string {
	$before = json_decode((string)file_get_contents(BEFORE), true, 512, JSON_THROW_ON_ERROR);
	$fixture = json_decode((string)file_get_contents(FIXTURE), true, 512, JSON_THROW_ON_ERROR);
	$house = \OC::$server->get(HouseMapper::class)->find((int)$fixture['houseId']);
	$timeZone = new DateTimeZone((string)$house->getTimezone());
	$dayKey = static fn (string $offset): string => (new DateTime($offset, $timeZone))->format('Y-m-d');
	check(array_filter(jobRuns(), static fn (?int $run): bool => $run === null || $run === 0) === [], 'The cron run did not start both background jobs');

	check(missedKeys((int)$fixture['neglected']) === ['d' . $dayKey('-24 days'), 'd' . $dayKey('-17 days'), 'd' . $dayKey('-10 days')],
		'The first pass did not record exactly the three missed rounds of the untouched task');
	$asleep = \OC::$server->get(RoomTaskMapper::class)->find((int)$fixture['asleep']);
	check($asleep->getSleepingSince() === null && $asleep->getWakeOn() === null, 'The overdue sleeper did not wake');
	check(missedKeys((int)$fixture['asleep']) === [], 'The pass that wakes a task already recorded its rounds');
	$job = \OC::$server->get(TimelineJob::class);
	$job->reconcileAt(new DateTime());
	check(missedKeys((int)$fixture['asleep']) === ['d' . $dayKey('-17 days'), 'd' . $dayKey('-10 days')],
		'The woken task does not carry exactly the missed rounds since its wake day');

	$after = snapshot();
	foreach (['chorestrike_completed_tasks', 'chorestrike_work_shares', 'chorestrike_wallets', 'chorestrike_wallet_entries', 'chorestrike_tasks', 'chorestrike_pauses'] as $table) {
		check($after[$table] === $before[$table], 'The first pass changed ' . $table);
	}
	$rowsOf = static fn (array $rows): array => array_map(static fn (array $row): string => json_encode($row, JSON_THROW_ON_ERROR), $rows);
	check(array_diff($rowsOf($before['chorestrike_cycles']), $rowsOf($after['chorestrike_cycles'])) === [], 'The first pass changed a closed cycle');
	check(array_diff($rowsOf($before['chorestrike_room_days']), $rowsOf($after['chorestrike_room_days'])) === [], 'The first pass changed a stored day');
	$today = array_filter($after['chorestrike_room_days'], static fn (array $row): bool => (string)$row['day_key'] === $dayKey('now'));
	check($today !== [] && count($after['chorestrike_room_days']) === count($before['chorestrike_room_days']) + count($today), 'The first pass did not store today once per room with a value');
	foreach ($after['chorestrike_digest_slots'] as $slot) {
		check((string)$slot['local_day'] >= $dayKey('now'), 'The first pass created a digest slot of an earlier day');
	}

	$job->reconcileAt(new DateTime());
	check(snapshot() === $after, 'A third pass changed something');
	return 'cron started both jobs; 3 missed rounds of the untouched task recorded and, one pass later, 2 of the woken sleeper, '
		. (count($after['chorestrike_cycles']) - count($before['chorestrike_cycles'])) . ' misses in all; today stored once for ' . count($today)
		. ' rooms; work, wallets and Coins unchanged; a third pass changed nothing';
}

/**
 * The derived model on the upgraded rows, through the candidate's
 * services. The cycle the source build closed counts in the statistics.
 * The cleanliness history reads today live, and the day the first pass
 * stored needs no second write. A completion closes its cycle, and
 * afterwards the stored day is again the live reading. No row the source
 * build stored about work disappears.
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
	$view = $history->forHouse($house, 4, $now);
	check($view['firstDay'] !== null && count($view['days']) === 28 && end($view['house']) !== null
		&& count($view['rooms']) === count($before['chorestrike_rooms']), 'The upgraded household does not read its cleanliness');
	check($history->record($house, $now) === 0, 'The day of the first pass was written again');

	[, $cycleKey] = completeAsMom($houseId);
	check($history->record($house, $now) <= 1, 'A completion changed the day of more than its room');
	$live = array_map(CleanlinessHistoryService::toStored(...), \OC::$server->get(RoomCleanliness::class)->readingsOf($house, null, $now, false)['values']);
	$stored = array_column(\OC::$server->get(RoomDayMapper::class)->findSince($houseId, (string)$view['to']), 'cleanliness', 'roomId');
	ksort($live);
	ksort($stored);
	check($live === $stored, 'The stored day is not the live reading');

	$days = countRows('chorestrike_room_days');
	\OC::$server->get(TimelineJob::class)->reconcileAt($now);
	check(countRows('chorestrike_room_days') === $days, 'The timeline job stored the day again');
	foreach (['chorestrike_completed_tasks' => 1, 'chorestrike_cycles' => 1, 'chorestrike_work_shares' => 1, 'chorestrike_room_tasks' => 0, 'chorestrike_tasks' => 0] as $table => $added) {
		check(countRows($table) >= count($before[$table]) + $added, 'Rows of the source build are missing in ' . $table);
	}
	return 'closed cycles of the source build counted in the statistics: ' . count($closedBefore)
		. '; a completion closed cycle ' . $cycleKey . ' and the stored day follows the live reading; the timeline job ran';
}

/**
 * The cycles the source build left behind (BUG-UX-018, D-092-40). The pass
 * of the update day, which has run, leaves one whose window is still to
 * come alone. The first pass after that window records it as missed, once,
 * with the window its completion froze and for the member responsible; no
 * Coin moves. Other fixed cycles that nobody did by then are missed in the
 * same pass, so the answer names both numbers.
 */
function postcheckLeftBehind(int $houseId): string {
	$before = json_decode((string)file_get_contents(BEFORE), true, 512, JSON_THROW_ON_ERROR);
	$keyOf = static fn (array $row): string => $row['room_task_id'] . ':' . $row['cycle_key'];
	$closed = array_flip(array_map($keyOf, $before['chorestrike_cycles']));
	$left = array_values(array_filter($before['chorestrike_completed_tasks'], static fn (array $row): bool => $row['undone_at'] !== null
		&& str_starts_with((string)$row['cycle_key'], 'd') && !isset($closed[$keyOf($row)])));
	check(count($left) === 1, 'The source build must leave exactly one cycle behind');
	$roomTaskId = (int)$left[0]['room_task_id'];
	$recorded = static fn (): array => array_values(array_filter(closedCycles($roomTaskId), static fn (array $row): bool => $row['cycle_key'] === $left[0]['cycle_key']));
	check($recorded() === [], 'The pass of the update day recorded a cycle whose window is still to come');

	$house = \OC::$server->get(HouseMapper::class)->find($houseId);
	$entries = countRows('chorestrike_wallet_entries');
	$cycles = countRows('chorestrike_cycles');
	$after = (new DateTime(day($left[0]['window_end_on']) . ' 12:00:00', new DateTimeZone((string)$house->getTimezone())))->modify('+1 day');
	$job = \OC::$server->get(TimelineJob::class);
	$job->reconcileAt($after);
	$missed = countRows('chorestrike_cycles') - $cycles;
	$rows = $recorded();
	check(count($rows) === 1 && $rows[0]['outcome'] === 'missed' && $rows[0]['completion_id'] === null, 'The cycle left behind is not recorded as missed once');
	check(day($rows[0]['window_start_on']) === day($left[0]['window_start_on']) && day($rows[0]['window_end_on']) === day($left[0]['window_end_on']),
		'The miss does not carry the window its completion froze');
	check(json_decode((string)$rows[0]['responsible'], true) === [(int)member($houseId, 'mom')->getWalletId()], 'The miss does not count for the member responsible');
	$job->reconcileAt($after);
	check(countRows('chorestrike_cycles') === $cycles + $missed, 'A second pass recorded a miss again');
	check(countRows('chorestrike_wallet_entries') === $entries, 'Recording misses moved Coins');
	return 'cycles left behind before the update and recorded as missed by the first pass after their window: 1 of 1, among ' . $missed . ' misses of that pass';
}
