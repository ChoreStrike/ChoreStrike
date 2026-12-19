<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

use OCA\ChoreStrike\Db\CommandReceiptMapper;
use OCA\ChoreStrike\Db\HouseUser;
use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Db\Pause;
use OCA\ChoreStrike\Db\PauseMapper;
use OCA\ChoreStrike\Exception\ConflictException;
use OCA\ChoreStrike\Service\PreferenceService;
use OCA\ChoreStrike\Service\RankingService;
use OCA\ChoreStrike\Service\TaskCreationService;
use OCA\ChoreStrike\Service\TestDataService;
use OCP\App\IAppManager;
use OCP\IDBConnection;
use OCP\IUserManager;
use OCP\IUserSession;

// Executable fixture of the P4 app-upgrade proof (CS-PLAN-090 WP-F), for
// the update from `0.8.0-alpha.5` to `0.8.0-alpha.6` (CS-PLAN-092 WP-S). It
// is copied next to the app, not into it, because `seed` runs on the
// installed source build and `verify`/`postcheck` on the candidate. So
// `seed` and `verify` name app classes only where both builds have them and
// compare stored rows through the database layer; only `postcheck` calls
// services the candidate alone has. The facts of the derived model the
// source is populated with, and the candidate's reads on them, live in
// `upgrade-cycles.php` next to this file. Owned cs082 P4 targets only.
$ownedTarget = is_file('/evidence/owned') ? trim((string)file_get_contents('/evidence/owned')) : '';
$isOwnedTarget = require __DIR__ . '/owned-target.php';
if (PHP_SAPI !== 'cli' || getenv('CS_RECOVERY_REHEARSAL') !== 'true' || getenv('NEXTCLOUD_TEST_MODE') !== 'true'
	|| preg_match('/-p4-(mysql|pgsql|sqlite)(-aio)?$/D', $ownedTarget) !== 1
	|| !$isOwnedTarget($ownedTarget, getenv('DB_HOST') ?: '')) {
	throw new RuntimeException('Upgrade fixture requires its isolated owned test target');
}
define('OC_CONSOLE', true);
require '/var/www/html/lib/base.php';
// Registers the app's autoloading; the source build ships no vendor tree.
\OC::$server->get(IAppManager::class)->loadApp('chorestrike');
// Nextcloud's production exception handler can return exit 0 without CLI output.
restore_exception_handler();
set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
	throw new ErrorException($message, 0, $severity, $file, $line);
});

require __DIR__ . '/upgrade-cycles.php';

const RECEIPTS = 'chorestrike_commands';
const BEFORE = '/evidence/upgrade-before.json';
const FIXTURE = '/evidence/upgrade-fixture.json';
// What the update adds (CS-PLAN-092 WP-S, `Version1039`): the table of the
// cleanliness history and the appearance of floors and rooms. A wallet can
// keep the memberships that ended (`Version1041`); nobody left the fixture's
// house, so that column is empty too.
const NEW_TABLES = ['chorestrike_room_days'];
const NEW_COLUMNS = [
	'chorestrike_floors' => ['icon', 'color'],
	'chorestrike_rooms' => ['color'],
	'chorestrike_wallets' => ['former_member_ids'],
];
// What the update changes (`Version1040`): every receipt forgets the hash of
// its payload, which the source build computed without a key.
const FORGOTTEN_HASH = 'k1:-';

function check(bool $condition, string $message): void {
	if (!$condition) {
		throw new RuntimeException($message);
	}
}

function uuid(): string {
	return sprintf('%s-%s-4%s-8%s-%s', bin2hex(random_bytes(4)), bin2hex(random_bytes(2)),
		substr(bin2hex(random_bytes(2)), 1), substr(bin2hex(random_bytes(2)), 1), bin2hex(random_bytes(6)));
}

/** The membership of a synthetic account, acting as that account. */
function member(int $houseId, string $userId): HouseUser {
	$user = \OC::$server->get(IUserManager::class)->get($userId);
	check($user !== null, 'Synthetic account missing: ' . $userId);
	\OC::$server->get(IUserSession::class)->setUser($user);
	$member = \OC::$server->get(HouseUserMapper::class)->findByNextcloudUserId($houseId, $userId);
	check($member !== null, 'Synthetic membership missing: ' . $userId);
	return $member;
}

function save(int $houseId, string $userId, int $expectedVersion, array $fields, ?string $commandId = null): array {
	return \OC::$server->get(PreferenceService::class)->updateOwnPreferences(
		$houseId, member($houseId, $userId), ['expectedVersion' => $expectedVersion] + $fields, $commandId ?? uuid());
}

/**
 * Preference rows and their receipts, as the source build writes them.
 * Mom's first save is the command a client retries after the update: on
 * the source build the retry replays. `grandma` and `friend` keep no row.
 *
 * @return string The command id of mom's first save
 */
function seedPreferences(int $houseId): string {
	$command = uuid();
	$first = save($houseId, 'mom', 0, ['taskDigestEnabled' => false], $command);
	check(save($houseId, 'mom', 0, ['taskDigestEnabled' => false], $command)['version'] === $first['version'], 'The source build does not replay a repeated command');
	save($houseId, 'dad', 0, ['animationEnabled' => false]);
	save($houseId, 'dad', 1, ['soundEnabled' => true]);
	save($houseId, 'teen', 0, ['quietStart' => '21:00', 'quietEnd' => '07:00']);
	\OC::$server->get(RankingService::class)->consent($houseId, member($houseId, 'kid'));
	// A receipt whose actor is gone, as the erasure of an account leaves it.
	\OC::$server->get(CommandReceiptMapper::class)->anonymizeActor($houseId, (int)member($houseId, 'teen')->getId());
	return $command;
}

function appendPause(int $houseId, string $userId, string $state, int $fromDays, int $toDays, ?int $group = null, string $scope = Pause::SCOPE_PERSONAL): int {
	$mapper = \OC::$server->get(PauseMapper::class);
	$member = member($houseId, $userId);
	$now = new DateTime();
	$pause = new Pause();
	$pause->setHouseId($houseId);
	$pause->setPauseGroupId($group ?? $mapper->maxGroupId());
	$pause->setScope($scope);
	if ($scope === Pause::SCOPE_PERSONAL) {
		$pause->setSubjectWalletId((int)$member->getWalletId());
	}
	$pause->setRequesterHouseUserId((int)$member->getId());
	$pause->setState($state);
	$pause->setReasonCode(Pause::REASON_TRAVEL);
	$pause->setStartDate(new DateTime(gmdate('Y-m-d', strtotime($fromDays . ' days'))));
	$pause->setEndDate(new DateTime(gmdate('Y-m-d', strtotime($toDays . ' days'))));
	$pause->setTimezone('Europe/Berlin');
	$pause->setCreatedAt($now);
	$pause->setUpdatedAt($now);
	return (int)$mapper->appendRevision($pause)->getPauseGroupId();
}

/**
 * Pause rows in every stored state: acknowledged (running, ended,
 * household), a pending request, a declined shortening, and the two rows the departure
 * rule cancels in place.
 */
function seedPauses(int $houseId): void {
	appendPause($houseId, 'dad', Pause::STATE_ACKNOWLEDGED, -1, 4);
	appendPause($houseId, 'grandma', Pause::STATE_ACKNOWLEDGED, -20, -15);
	appendPause($houseId, 'mom', Pause::STATE_ACKNOWLEDGED, 40, 47, null, Pause::SCOPE_HOUSE);
	appendPause($houseId, 'teen', Pause::STATE_REQUESTED, 10, 12);
	$declined = appendPause($houseId, 'teen', Pause::STATE_ACKNOWLEDGED, 20, 26);
	appendPause($houseId, 'teen', Pause::STATE_REJECTED, 20, 23, $declined);
	$shortened = appendPause($houseId, 'kid', Pause::STATE_ACKNOWLEDGED, 20, 26);
	appendPause($houseId, 'kid', Pause::STATE_REQUESTED, 20, 23, $shortened);
	appendPause($houseId, 'kid', Pause::STATE_REQUESTED, 30, 32);
	$cancelled = \OC::$server->get(PauseMapper::class)
		->cancelPendingPersonalForSubject($houseId, (int)member($houseId, 'kid')->getWalletId());
	check($cancelled === 2, 'The departure rule must cancel both pending rows in place');
}

/**
 * Room tasks on the rules the family seed lacks, created through the
 * source build's own creation service: a fixed weekly rule, a fixed
 * monthly rule, a one-time task and a task that sleeps.
 */
function seedRules(int $houseId, int $roomId): void {
	$mom = member($houseId, 'mom');
	$firstDate = gmdate('Y-m-d', strtotime('2 days'));
	foreach ([
		['task' => ['name' => 'Upgrade proof: fixed weekly', 'frequencyType' => 'weekly', 'schedulingMode' => 'static']],
		['task' => ['name' => 'Upgrade proof: fixed monthly', 'frequencyType' => 'monthly', 'schedulingMode' => 'static']],
		['task' => ['name' => 'Upgrade proof: one-time', 'recurrenceMode' => 'once']],
		['task' => ['name' => 'Upgrade proof: sleeping'], 'sleeping' => true],
	] as $form) {
		\OC::$server->get(TaskCreationService::class)->create($houseId, $mom,
			$form + ['roomId' => $roomId, 'assigneeUserIds' => ['mom'], 'firstDate' => $firstDate]);
	}
}

/** @param list<array<string, mixed>> $rows */
function inStableOrder(array $rows): array {
	usort($rows, static fn (array $a, array $b): int => strcmp(json_encode($a, JSON_THROW_ON_ERROR), json_encode($b, JSON_THROW_ON_ERROR)));
	return $rows;
}

/** The day of a stored date; SQLite may keep a midnight suffix. */
function day(mixed $value): ?string {
	return $value === null ? null : substr((string)$value, 0, 10);
}

function countRows(string $table): int {
	$qb = \OC::$server->get(IDBConnection::class)->getQueryBuilder();
	return (int)$qb->select($qb->func()->count('*'))->from($table)->executeQuery()->fetchOne();
}

/**
 * @return array<string, list<array<string, mixed>>> Every app table of the running build and the app config, rows in a stable order.
 */
function snapshot(): array {
	$db = \OC::$server->get(IDBConnection::class);
	$tables = (new ReflectionClass(TestDataService::class))->getConstant('RESET_TABLES');
	sort($tables);
	$result = [];
	foreach ($tables as $table) {
		$qb = $db->getQueryBuilder();
		$result[$table] = $qb->select('*')->from($table)->executeQuery()->fetchAll();
	}
	// The app config, except the installed version the update must change.
	$qb = $db->getQueryBuilder();
	$result['appconfig'] = $qb->select('configkey', 'configvalue')->from('appconfig')
		->where($qb->expr()->eq('appid', $qb->createNamedParameter('chorestrike')))
		->andWhere($qb->expr()->neq('configkey', $qb->createNamedParameter('installed_version')))
		->executeQuery()->fetchAll();
	// One representation for the stored and the fresh snapshot.
	return json_decode(json_encode(array_map(inStableOrder(...), $result), JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
}

function seed(): string {
	$family = \OC::$server->get(TestDataService::class)->seedFamily(true)['data'];
	$houseId = (int)$family['house']['id'];
	seedRules($houseId, (int)$family['rooms'][0]['id']);
	$command = seedPreferences($houseId);
	seedPauses($houseId);
	$derived = seedDerivedFacts($houseId);
	$before = snapshot();
	check(count($before) === 35, 'Expected the 34 app tables of the source build and the app config');
	$states = array_count_values(array_column($before['chorestrike_pauses'], 'state'));
	check(($states['cancelled'] ?? 0) === 2 && isset($states['acknowledged'], $states['rejected'], $states['requested']),
		'Pause rows do not cover every stored state');
	foreach (['chorestrike_houses', 'chorestrike_house_users', 'chorestrike_floors', 'chorestrike_rooms', 'chorestrike_room_tasks',
		'chorestrike_completed_tasks', 'chorestrike_wallets', 'chorestrike_member_prefs', 'chorestrike_cycles',
		'chorestrike_bonus_periods', 'chorestrike_suggestion_days', RECEIPTS] as $table) {
		check(count($before[$table]) > 0, 'Populated source is missing rows in ' . $table);
	}
	$anonymous = count(array_filter($before[RECEIPTS], static fn (array $row): bool => $row['actor_house_user_id'] === null));
	check($anonymous > 0 && $anonymous < count($before[RECEIPTS]), 'The receipts must hold some with and some without an actor');
	file_put_contents(FIXTURE, json_encode(['houseId' => $houseId, 'command' => $command], JSON_THROW_ON_ERROR));
	file_put_contents(BEFORE, json_encode($before, JSON_THROW_ON_ERROR));
	return count($before[RECEIPTS]) . ' receipts (' . $anonymous . ' without an actor), ' . count($before['chorestrike_pauses']) . ' pause rows; ' . $derived;
}

/**
 * The expected changes and nothing else. The update adds the table of the
 * cleanliness history, empty, the appearance columns of floors and rooms,
 * all null: nothing is chosen for anybody, and the former memberships of a
 * wallet, null while nobody left. Every receipt carries
 * the marker of a forgotten hash where the source build stored its
 * unkeyed one, with or without an actor. Every other column of every
 * table the source build had and the app config are identical.
 */
function verify(): string {
	$before = json_decode((string)file_get_contents(BEFORE), true, 512, JSON_THROW_ON_ERROR);
	$after = snapshot();
	check(array_values(array_diff(array_keys($after), array_keys($before))) === NEW_TABLES
		&& array_diff(array_keys($before), array_keys($after)) === [], 'The update must add the cleanliness history table and no other');
	foreach (NEW_TABLES as $table) {
		check($after[$table] === [], 'The update wrote rows into ' . $table);
	}
	$withoutHash = static fn (array $row): array => array_diff_key($row, ['payload_hash' => true]);
	foreach ($before as $table => $rows) {
		$added = array_flip(NEW_COLUMNS[$table] ?? []);
		foreach ($after[$table] as $row) {
			$new = array_intersect_key($row, $added);
			check(count($new) === count($added) && array_filter($new, static fn (mixed $value): bool => $value !== null) === [],
				'A column of the update is missing or filled in ' . $table);
		}
		$kept = array_map(static fn (array $row): array => array_diff_key($row, $added), $after[$table]);
		if ($table === RECEIPTS) {
			[$rows, $kept] = [array_map($withoutHash, $rows), array_map($withoutHash, $kept)];
		}
		check(inStableOrder($rows) === inStableOrder($kept), 'Stored rows changed in ' . $table);
	}
	foreach ($before[RECEIPTS] as $row) {
		check(!str_starts_with((string)$row['payload_hash'], 'k1:'), 'The source build already stored a keyed hash');
	}
	foreach ($after[RECEIPTS] as $row) {
		check($row['payload_hash'] === FORGOTTEN_HASH, 'Receipt ' . $row['id'] . ' still carries a hash of the source build');
	}
	return count($after[RECEIPTS]) . ' receipts forgot their hash; ' . (count($before) - 1) . ' other row sets identical in every stored column, '
		. count($before['chorestrike_pauses']) . ' pause rows and ' . count($before['chorestrike_cycles']) . ' closed cycles among them; '
		. count(NEW_TABLES) . ' empty table and ' . array_sum(array_map(count(...), NEW_COLUMNS)) . ' empty columns added';
}

/**
 * Receipts on the upgraded copy, through the candidate's services: the
 * command of before the update no longer replays, since nothing can show
 * that the retry carries the same payload; it conflicts and changes
 * nothing. A command of after the update stores a keyed hash and replays.
 */
function postcheckReceipts(int $houseId, string $oldCommand): string {
	$preferences = \OC::$server->get(PreferenceService::class);
	$stored = $preferences->getOwnPreferences($houseId, member($houseId, 'mom'));
	try {
		save($houseId, 'mom', 0, ['taskDigestEnabled' => false], $oldCommand);
		check(false, 'A command of before the update still replayed');
	} catch (ConflictException) {
	}
	check($preferences->getOwnPreferences($houseId, member($houseId, 'mom')) == $stored, 'The refused retry changed the preferences');

	$command = uuid();
	$receipts = countRows(RECEIPTS);
	$saved = save($houseId, 'mom', (int)$stored['version'], ['soundEnabled' => true], $command);
	check($saved['soundEnabled'] === true && $saved['version'] === (int)$stored['version'] + 1, 'A command of after the update did not hold');
	check(save($houseId, 'mom', (int)$stored['version'], ['soundEnabled' => true], $command)['version'] === $saved['version'] && countRows(RECEIPTS) === $receipts + 1,
		'A command of after the update does not replay');
	$qb = \OC::$server->get(IDBConnection::class)->getQueryBuilder();
	$hash = (string)$qb->select('payload_hash')->from(RECEIPTS)
		->where($qb->expr()->eq('command_uuid', $qb->createNamedParameter($command)))->executeQuery()->fetchOne();
	check(str_starts_with($hash, 'k1:') && $hash !== FORGOTTEN_HASH, 'The new receipt carries no keyed hash');
	return 'a command of before the update conflicts and changes nothing; a new one stores a keyed hash and replays';
}

/** Reads and writes through the candidate's services on the upgraded copy. */
function postcheck(): string {
	$fixture = json_decode((string)file_get_contents(FIXTURE), true, 512, JSON_THROW_ON_ERROR);
	$houseId = (int)$fixture['houseId'];
	return implode('; ', [postcheckReceipts($houseId, (string)$fixture['command']), postcheckDerived($houseId),
		postcheckLeftBehind($houseId), postcheckAppearance($houseId)]);
}

$mode = $argv[1] ?? '';
$detail = match ($mode) {
	'seed' => seed(),
	'verify' => verify(),
	'postcheck' => postcheck(),
	default => throw new InvalidArgumentException('Expected seed, verify or postcheck'),
};
echo 'Upgrade fixture ' . $mode . ': PASS (' . $detail . ")\n";
