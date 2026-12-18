<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Db\FloorMapper;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Db\RoomMapper;
use OCA\ChoreStrike\Db\RoomTaskMapper;
use OCA\ChoreStrike\Db\TaskAssigneeMapper;
use OCA\ChoreStrike\Db\TaskMapper;
use OCA\ChoreStrike\Db\TransactionExecutor;
use OCA\ChoreStrike\Exception\ConflictException;
use OCP\IL10N;

/**
 * Applies the first-run house setup wizard payload in a single transaction:
 * floors → rooms (with roomType) → tasks from the leveled catalog → room-task
 * links with per-room assignees.
 *
 * The whole operation is one atomic owner command (CS-PLAN-062): the
 * transaction locks the house row first (documented lock order: house →
 * room_task → task/assignee/reward rows), rechecks the first-run gate under
 * the lock (closing the former controller pre-check TOCTOU), revalidates
 * assignee memberships at the transaction boundary, and folds the optional
 * house rename into the same commit — any failure rolls back every write.
 *
 * Floor/house-wide chores need no new scope machinery (decision D2): floor-wide
 * tasks live in one `hallway` room per floor, house-wide tasks in one
 * `household` room — both materialized as ordinary rooms.
 *
 * Bulk materialization never swallows failures silently (BUG-TEMPLATE-001):
 * every template that cannot be materialized for the chosen level is logged
 * with its id and skipped, and the response reports the count of created tasks
 * so partial results are visible.
 */
class HouseSetupService {
	/** Hard cap on the number of floors a wizard payload may create. */
	public const MAX_FLOORS = 6;
	/** Hard cap on rooms per floor in a wizard payload. */
	public const MAX_ROOMS_PER_FLOOR = 12;	/** Max length for a room, floor, or house name. */
	public const MAX_NAME_LENGTH = 255;

	private FloorMapper $floorMapper;
	private HouseMapper $houseMapper;
	private RoomMapper $roomMapper;
	private TaskMapper $taskMapper;
	private RoomTaskMapper $roomTaskMapper;
	private TaskAssigneeMapper $taskAssigneeMapper;
	private HouseUserMapper $houseUserMapper;
	private WalletService $walletService;
	private TemplateService $templateService;
	private CycleService $cycleService;
	private CalendarService $calendarService;
	private RoomReplayService $roomReplayService;
	private TransactionExecutor $transactions;
	private IL10N $l10n;
	private AppLogger $appLogger;
	private AuthorizationService $authorization;

	public function __construct(
		FloorMapper $floorMapper,
		HouseMapper $houseMapper,
		RoomMapper $roomMapper,
		TaskMapper $taskMapper,
		RoomTaskMapper $roomTaskMapper,
		TaskAssigneeMapper $taskAssigneeMapper,
		HouseUserMapper $houseUserMapper,
		WalletService $walletService,
		TemplateService $templateService,
		CycleService $cycleService,
		CalendarService $calendarService,
		RoomReplayService $roomReplayService,
		TransactionExecutor $transactions,
		IL10N $l10n,
		AppLogger $appLogger,
		AuthorizationService $authorization,
	) {
		$this->floorMapper = $floorMapper;
		$this->houseMapper = $houseMapper;
		$this->roomMapper = $roomMapper;
		$this->taskMapper = $taskMapper;
		$this->roomTaskMapper = $roomTaskMapper;
		$this->taskAssigneeMapper = $taskAssigneeMapper;
		$this->houseUserMapper = $houseUserMapper;
		$this->walletService = $walletService;
		$this->templateService = $templateService;
		$this->cycleService = $cycleService;
		$this->calendarService = $calendarService;
		$this->roomReplayService = $roomReplayService;
		$this->transactions = $transactions;
		$this->l10n = $l10n;
		$this->appLogger = $appLogger;
		$this->authorization = $authorization;
	}

	/**
	 * Validate and transactionally apply a wizard payload (owner-only,
	 * CS-PLAN-061 §3.4 — the ensureHouseMember bootstrap preamble stays in
	 * the designated bootstrap endpoint setup#apply, the owner gate runs
	 * here).
	 *
	 * @param int $houseId The caller's house ID
	 * @param array $payload {houseName?: string, intensityLevel: string, options: {createHouseholdRoom?: bool, createHallways?: bool}, floors: [{name: string, rooms: [{name: string, roomType: string, icon?: string, assigneeUserId?: string}]}]}
	 * @return array{floors: int, rooms: int, tasks: int, roomTasks: int, skipped: array<int, string>, houseName: string}
	 *
	 * @throws \OCA\ChoreStrike\Exception\ForbiddenException if the caller is not the house owner
	 * @throws \OCA\ChoreStrike\Exception\ConflictException if the house is already set up (rechecked under the house lock)
	 * @throws \InvalidArgumentException on any validation failure
	 */
	public function applySetup(int $houseId, array $payload): array {
		$actorId = (int)$this->authorization->requireHouseOwner($houseId)->getId();

		$level = $this->validateBasics($payload);
		$options = $this->validateOptions($payload['options'] ?? []);
		$floors = $this->validateFloors($payload['floors'] ?? [], $houseId);
		$houseName = $this->validateHouseName($payload['houseName'] ?? null);

		// Pre-resolve the auto rooms so they participate in the same room
		// list / task-materialization pass as the user-defined rooms.
		$this->injectAutoRooms($floors, $options);

		$outcome = $this->transactions->run(function () use ($houseId, $floors, $level, $houseName, &$actorId): array {
			// First lock of the documented order (house → room_task →
			// task/assignee/reward): serialize concurrent applies on the
			// house row before the first-run gate recheck (CS-PLAN-062 §3.1).
			$house = $this->houseMapper->findForUpdate($houseId);
			$actorId = (int)$this->authorization->requireHouseOwner($houseId)->getId();

			// First-run gate, enforced INSIDE the transaction (CR-WF-03):
			// under the lock the count cannot race a concurrent apply, so
			// exactly one apply may ever pass this gate.
			if ($this->floorMapper->countByHouseId($houseId) > 0) {
				throw new ConflictException(
					$this->l10n->t('The house is already set up. Add tasks in the task list instead.')
				);
			}

			// Membership revalidation at the transaction boundary (CR-WF-03):
			// a membership removed after the pre-transaction check must not
			// leave assignee rows for a former member.
			$this->revalidateAssignees($floors, $houseId);

			// CS-PLAN-071 WP0: the owner and every invited member carry
			// their persistent wallet from this transaction on (identity
			// only — dormant balances, no API exposure, decision D1).
			// Membership creation paths (bootstrap, invite) normally bind
			// it already; this is the belt-and-suspenders creation point.
			$this->ensureWallets($houseId);

			// The house name is part of the setup command (CS-PLAN-062 §3.2):
			// written to the locked house row inside the same transaction, so
			// a failed apply can no longer leave a renamed/defaulted house.
			if ($houseName !== null) {
				$house->setName($houseName);
				$house->touch();
				$this->houseMapper->update($house);
			}

			$materializedTemplates = [];
			$skipped = [];
			$taskCount = 0;
			$roomTaskCount = 0;
			$roomCount = 0;
			// FEAT-UX-044: the first-run gate guarantees no live room yet, so
			// only the plan's own rooms can collide.
			$roomNames = [];
			// Every task of the setup starts tomorrow in the house zone; its
			// first date anchors the derived window (ADR-021).
			$timeZone = $this->calendarService->getTimeZone($house);
			$now = new \DateTime();
			$firstDate = RecurrenceCalculator::dayAfter($this->calendarService->dayKey($now, $timeZone));
			$nextDue = $this->calendarService->dayStartInstant($firstDate, $timeZone);

			foreach ($floors as $floorIndex => $floor) {
				$floorEntity = $this->floorMapper->create($houseId, $floor['name'], $floorIndex, $floor['icon'] ?? null, $floor['color'] ?? null);

				foreach ($floor['rooms'] as $room) {
					$name = RoomNamePolicy::unique($room['name'], $roomNames);
					$roomNames[] = $name;
					$roomEntity = $this->roomMapper->create(
						$floorEntity->getId(),
						$name,
						$room['icon'] ?? null,
						$room['roomType'],
						$room['color'] ?? null
					);
					// WP3 §3.5: the creation baseline is journaled before
					// any room mutation (setup path).
					$this->roomReplayService->recordBaseline($roomEntity);
					$roomCount++;

					$seeded = $this->seedRoomTasks($roomEntity, $room, $level, $materializedTemplates, $skipped, $firstDate, $nextDue, $timeZone, $now);
					$taskCount += $seeded;
					$roomTaskCount += $seeded;
				}
			}

			return [
				'house' => $house,
				'roomCount' => $roomCount,
				'taskCount' => $taskCount,
				'roomTaskCount' => $roomTaskCount,
				'skipped' => $skipped,
			];
		});

		$result = [
			'floors' => count($floors),
			'rooms' => $outcome['roomCount'],
			'tasks' => $outcome['taskCount'],
			'roomTasks' => $outcome['roomTaskCount'],
			'skipped' => $outcome['skipped'],
			// The effective name (a provided houseName is echoed so the wizard
			// can confirm it; otherwise the existing name).
			'houseName' => $outcome['house']->getName(),
		];

		// Q-081-03 operational audit: post-commit, minimal numeric context —
		// structure counts only, never names or template payloads.
		$this->appLogger->audit('Setup applied', [
			'event' => 'house.setup.applied',
			'service' => 'HouseSetupService',
			'houseId' => $houseId,
			'actorId' => $actorId,
			'floorCount' => count($floors),
			'roomCount' => (int)$outcome['roomCount'],
			'taskCount' => (int)$outcome['taskCount'],
			'outcome' => 'applied',
		]);
		return $result;
	}

	/**
	 * Give one new room the tasks of its type at the chosen level UNDER
	 * LOCK. A template is materialized once for the whole setup, but every
	 * room gets a definition of its own (D-091-88): an edit in one room
	 * never changes another room's task. Each task starts on the first
	 * date; a room task of this transaction has no completions to read.
	 *
	 * @param \OCA\ChoreStrike\Db\Room $roomEntity The room just created
	 * @param array<string, mixed> $room The validated room of the payload
	 * @param array<string, array<string, mixed>> $materialized Templates materialized so far, by id
	 * @param string[] $skipped Templates the setup leaves out, for the result
	 * @return int How many tasks the room got
	 */
	private function seedRoomTasks($roomEntity, array $room, string $level, array &$materialized, array &$skipped, string $firstDate, \DateTime $nextDue, \DateTimeZone $timeZone, \DateTime $now): int {
		$seeded = 0;
		foreach ($this->templateService->getTemplatesForRoomType($room['roomType']) as $template) {
			if (($template['levels'][$level] ?? null) === null) {
				// Template is level-exclusive (omitted from this plan).
				// Report it for transparency without logging — this is
				// expected behaviour, not the swallow-on-exception case.
				if (!in_array($template['id'], $skipped, true)) {
					$skipped[] = $template['id'];
				}
				continue;
			}
			$definition = $materialized[$template['id']] ?? $this->materialize($template['id'], $level, $skipped);
			if ($definition === null) {
				continue;
			}
			$materialized[$template['id']] = $definition;

			$task = $this->taskMapper->create(
				name: $definition['name'],
				description: $definition['description'],
				energyCost: $definition['energyCost'],
				priority: $definition['priority'],
				frequencyType: $definition['frequencyType'],
				frequencyValue: $definition['frequencyValue'],
				estimatedMinutes: $definition['estimatedMinutes'],
				category: $definition['category'],
				scopeType: $definition['scopeType'],
				schedulingMode: $definition['schedulingMode'],
				instructions: $definition['instructions'],
			);
			$roomTask = $this->roomTaskMapper->create($roomEntity->getId(), $task->getId(), $nextDue);
			if (!empty($room['assigneeUserId'])) {
				$this->taskAssigneeMapper->addAssignee($roomTask->getId(), $room['assigneeUserId']);
			}
			$this->cycleService->startUnderLock($roomTask, $task, $firstDate, $timeZone, $now, []);
			$seeded++;
		}
		return $seeded;
	}

	/**
	 * Materialize a template at the level; one that cannot be is logged,
	 * reported as skipped and left out (BUG-TEMPLATE-001: never swallowed).
	 *
	 * @param string[] $skipped
	 * @return array<string, mixed>|null
	 */
	private function materialize(string $templateId, string $level, array &$skipped): ?array {
		try {
			return $this->templateService->materializeTemplate($templateId, $level);
		} catch (\InvalidArgumentException $e) {
			$this->appLogger->warning('Setup wizard skipped template', [
				'service' => 'HouseSetupService',
				'event' => 'setup.skip-template',
				'templateId' => $templateId,
				'level' => $level,
				'reason' => $e->getMessage(),
			]);
			if (!in_array($templateId, $skipped, true)) {
				$skipped[] = $templateId;
			}
			return null;
		}
	}

	/**
	 * Validate the top-level intensity level.
	 *
	 * @param array $payload
	 * @return string The validated level
	 * @throws \InvalidArgumentException
	 */
	private function validateBasics(array $payload): string {
		$level = $payload['intensityLevel'] ?? null;
		if (!is_string($level) || !in_array($level, TemplateService::LEVELS, true)) {
			throw new \InvalidArgumentException($this->l10n->t('Invalid or missing intensity level'));
		}

		return $level;
	}

	/**
	 * Normalize and validate the options block.
	 *
	 * @param mixed $options
	 * @return array{createHouseholdRoom: bool, createHallways: bool}
	 */
	private function validateOptions($options): array {
		if (!is_array($options)) {
			$options = [];
		}

		return [
			'createHouseholdRoom' => (bool)($options['createHouseholdRoom'] ?? true),
			'createHallways' => (bool)($options['createHallways'] ?? true),
		];
	}

	/**
	 * Validate the floors/rooms structure and every assignee's house membership.
	 *
	 * @param mixed $floors
	 * @param int $houseId
	 * @return array<int, array{name: string, icon: ?string, color: ?string, rooms: array<int, array{name: string, roomType: string, icon: ?string, color: ?string, assigneeUserId: ?string}>}>
	 * @throws \InvalidArgumentException
	 */
	private function validateFloors($floors, int $houseId): array {
		if (!is_array($floors) || $floors === []) {
			throw new \InvalidArgumentException($this->l10n->t('At least one floor is required'));
		}

		if (count($floors) > self::MAX_FLOORS) {
			throw new \InvalidArgumentException($this->l10n->t('A maximum of %1$d floors is allowed', [self::MAX_FLOORS]));
		}

		$validated = [];
		foreach ($floors as $floor) {
			if (!is_array($floor)) {
				throw new \InvalidArgumentException($this->l10n->t('Invalid floor definition'));
			}

			$name = $this->validateName($floor['name'] ?? null, 'floor');
			// FEAT-UX-055: icons and colours are keys of the appearance catalog,
			// here as on every other way in. A blank value is none.
			$floorAppearance = AppearanceCatalog::changes($this->l10n, $floor['icon'] ?? null, $floor['color'] ?? null);
			$rooms = $floor['rooms'] ?? [];
			if (!is_array($rooms) || $rooms === []) {
				throw new \InvalidArgumentException($this->l10n->t('At least one room is required per floor'));
			}
			if (count($rooms) > self::MAX_ROOMS_PER_FLOOR) {
				throw new \InvalidArgumentException(
					$this->l10n->t('A maximum of %1$d rooms per floor is allowed', [self::MAX_ROOMS_PER_FLOOR])
				);
			}

			$validated[] = [
				'name' => $name,
				'icon' => $floorAppearance['icon'] ?? null,
				'color' => $floorAppearance['color'] ?? null,
				'rooms' => array_map(fn ($room): array => $this->validateRoom($room, $houseId), array_values($rooms)),
			];
		}

		return $validated;
	}

	/**
	 * Validate one room of the setup: name, room type, appearance and the
	 * assignee's house membership. Without a chosen icon the room gets the
	 * icon of its type.
	 *
	 * @param mixed $room
	 * @return array{name: string, roomType: string, icon: ?string, color: ?string, assigneeUserId: ?string}
	 * @throws \InvalidArgumentException
	 */
	private function validateRoom($room, int $houseId): array {
		if (!is_array($room)) {
			throw new \InvalidArgumentException($this->l10n->t('Invalid room definition'));
		}

		$roomName = $this->validateName($room['name'] ?? null, 'room');
		$roomType = $room['roomType'] ?? null;
		if (!is_string($roomType) || !$this->templateService->isValidRoomType($roomType)) {
			throw new \InvalidArgumentException($this->l10n->t('Invalid room type: %1$s', [(string)$roomType]));
		}

		$assigneeUserId = $room['assigneeUserId'] ?? null;
		if (is_string($assigneeUserId) && trim($assigneeUserId) !== '') {
			if ($this->houseUserMapper->findByHouseAndUser($houseId, $assigneeUserId) === null) {
				throw new \InvalidArgumentException(
					$this->l10n->t('Assignee is not a member of this house: %1$s', [$assigneeUserId])
				);
			}
		} else {
			$assigneeUserId = null;
		}

		$appearance = AppearanceCatalog::changes($this->l10n, $room['icon'] ?? null, $room['color'] ?? null);
		return [
			'name' => $roomName,
			'roomType' => $roomType,
			'icon' => $appearance['icon'] ?? $this->templateService->getRoomType($roomType)['icon'] ?? null,
			'color' => $appearance['color'] ?? null,
			'assigneeUserId' => $assigneeUserId,
		];
	}

	/**
	 * Validate the optional house name (CS-PLAN-062 §3.2, decision D1):
	 * absent or blank keeps the current name; a present value is trimmed and
	 * length-validated like any other name. Invalid names fail before any
	 * write (400 VALIDATION_ERROR path).
	 *
	 * CR-062-01 (CS-PLAN-063 §3.1): a present but non-string houseName is a
	 * hard 400 — never silently treated as absent (which answered 200 and
	 * kept the old name).
	 *
	 * @param mixed $houseName
	 * @return string|null The validated name, or null to keep the current one
	 * @throws \InvalidArgumentException
	 */
	private function validateHouseName($houseName): ?string {
		if ($houseName === null) {
			return null;
		}

		if (!is_string($houseName)) {
			throw new \InvalidArgumentException($this->l10n->t('A house name must be a string'));
		}

		if (trim($houseName) === '') {
			return null;
		}

		return $this->validateName($houseName, 'house');
	}

	/**
	 * Re-run the assignee membership checks inside the transaction boundary
	 * (CS-PLAN-062 §3.3, decision D3): every distinct assignee must still be
	 * a member under the lock, before any assignee write happens.
	 *
	 * @param array $floors Validated floors with resolved room assignees
	 * @param int $houseId
	 * @return void
	 * @throws \InvalidArgumentException
	 */
	private function revalidateAssignees(array $floors, int $houseId): void {
		$assignees = [];
		foreach ($floors as $floor) {
			foreach ($floor['rooms'] as $room) {
				if ($room['assigneeUserId'] !== null) {
					$assignees[] = $room['assigneeUserId'];
				}
			}
		}
		$this->authorization->assertMembersUnderLock($houseId, $assignees);
	}

	/**
	 * Ensure every member (owner + invited members) carries their
	 * persistent wallet inside the apply transaction (CS-PLAN-071 WP0,
	 * decision D1): create the wallet when absent and bind its id on the
	 * house_users row. WP3: the wallet is the sole monetary authority.
	 *
	 * @param int $houseId The locked house ID
	 */
	private function ensureWallets(int $houseId): void {
		foreach ($this->houseUserMapper->findByHouseId($houseId) as $member) {
			$this->walletService->ensureBinding($houseId, $member);
		}
	}

	/**
	 * Validate a room/floor name.
	 *
	 * @param mixed $name
	 * @param string $context Used in the error message
	 * @return string
	 * @throws \InvalidArgumentException
	 */
	private function validateName($name, string $context): string {
		if (!is_string($name) || trim($name) === '') {
			throw new \InvalidArgumentException($this->l10n->t('A %1$s name is required', [$context]));
		}

		$trimmed = trim($name);
		if (mb_strlen($trimmed) > self::MAX_NAME_LENGTH) {
			throw new \InvalidArgumentException($this->l10n->t('A %1$s name must not exceed %2$d characters', [$context, self::MAX_NAME_LENGTH]));
		}

		return $trimmed;
	}

	/**
	 * Append the toggleable auto rooms (house-wide + per-floor hallway) to the
	 * floor list so they are materialized like ordinary rooms.
	 *
	 * @param array $floors
	 * @param array{createHouseholdRoom: bool, createHallways: bool} $options
	 */
	private function injectAutoRooms(array &$floors, array $options): void {
		if ($options['createHallways']) {
			$hallwayType = $this->templateService->getRoomType('hallway');
			foreach ($floors as &$floor) {
				$floor['rooms'][] = [
					'name' => $hallwayType['defaultName'] ?? 'Hallway & Stairs',
					'roomType' => 'hallway',
					'icon' => $hallwayType['icon'] ?? null,
					'assigneeUserId' => null,
				];
			}
			unset($floor);
		}

		if ($options['createHouseholdRoom'] && $floors !== []) {
			// House-wide chores land on the ground floor (or the basement floor
			// when one is present), since they are not tied to a specific level.
			$householdFloorIndex = 0;
			$lastFloor = $floors[count($floors) - 1];
			$lastFloorRoomTypes = array_column($lastFloor['rooms'], 'roomType');
			if (in_array('basement', $lastFloorRoomTypes, true)) {
				$householdFloorIndex = count($floors) - 1;
			}

			$householdType = $this->templateService->getRoomType('household');
			$floors[$householdFloorIndex]['rooms'][] = [
				'name' => $householdType['defaultName'] ?? 'Household & Co.',
				'roomType' => 'household',
				'icon' => $householdType['icon'] ?? null,
				'assigneeUserId' => null,
			];
		}
	}
}
