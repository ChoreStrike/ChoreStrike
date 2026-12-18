<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Db\CompletedTask;
use OCA\ChoreStrike\Db\CompletedTaskMapper;
use OCA\ChoreStrike\Db\Cycle;
use OCA\ChoreStrike\Db\CycleMapper;
use OCA\ChoreStrike\Db\Floor;
use OCA\ChoreStrike\Db\FloorMapper;
use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\HouseUser;
use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Db\Room;
use OCA\ChoreStrike\Db\RoomDayMapper;
use OCA\ChoreStrike\Db\RoomMapper;
use OCA\ChoreStrike\Db\RoomTask;
use OCA\ChoreStrike\Db\RoomTaskMapper;
use OCA\ChoreStrike\Db\TaskAssigneeMapper;
use OCA\ChoreStrike\Db\TaskMapper;
use OCA\ChoreStrike\Db\WalletMapper;
use OCA\ChoreStrike\Db\WorkShare;
use OCA\ChoreStrike\Db\WorkShareMapper;
use OCP\IConfig;
use OCP\IDBConnection;

/**
 * Service for managing test data profiles
 *
 * Provides four profiles:
 * - empty: Clean database (no data)
 * - emptyhouse: Clean ChoreStrike tables, reusing the seeded family Nextcloud
 *   accounts (CS-PLAN-062 §3.6 — the first-run setup wizard E2E journey)
 * - minimal: 1 House, 1 Floor, 1 Room, 2 Users
 * - family: Complete family (6 Users, 3 Floors, 6 Rooms, 12 Tasks)
 */
class TestDataService {
	/**
	 * Tables to clear during test-data reset.
	 *
	 * Canonical tables only, audited against the current migration chain
	 * (CR-SVC-42; table names re-verified against the real schema by
	 * CS-PLAN-037 — the checklist tables are chk_items/chk_progress as
	 * created by Version1005; the longer chorestrike_checklist_* names
	 * never existed). `chorestrike_task_assignees` is deleted before
	 * `chorestrike_room_tasks` to keep the logical dependency order (the
	 * schema declares indexes, not DB-level foreign keys).
	 *
	 * CS-PLAN-071 WP0: `wallet_entries` → `wallets` → `commands` are
	 * included in dependency order — this test-mode reset is the ONLY
	 * path allowed to clear the financial identity and receipt tables
	 * (production structural deletion tombstones and preserves evidence).
	 *
	 * CS-PLAN-072 WP1: the timeline tables clear before their
	 * `room_tasks`/`completed_tasks` referents (`agreements` →
	 * `occ_members` → `occurrences` → `schedule_revs`).
	 *
	 * CS-PLAN-073 WP2: the pause lifecycle table clears with the timeline
	 * block (its evidence references live in `agreements.pause_ref`).
	 *
	 * CS-PLAN-070 WP3: the accounting/journal tables clear in safe order —
	 * `work_shares`/`completion_revs`/`room_events` before their
	 * `completed_tasks`/`rooms` referents; the wallet block stays last.
	 *
	 * CS-PLAN-070 WP4: `member_prefs` clears with the house blocks (the
	 * consent rows reference house_users and are wiped with them).
	 *
	 * CS-PLAN-070 WP5: the digest queue and slot history clear with the
	 * house blocks — they reference houses/house_users and must never
	 * leak across seeded tests (the dispatch pass is instance-global and
	 * would otherwise see stale slots).
	 *
	 * CS-PLAN-091 WP-B1 (ADR-021): closed cycles and per-cycle sub-task
	 * ticks clear with the checklist progress, before `room_tasks` and
	 * `completed_tasks`.
	 *
	 * CS-PLAN-070 WP7 (CS-PLAN-078 §3.1): the reward tables clear before
	 * the wallet block in dependency order — `request_events` →
	 * `reward_requests` → `reward_items` — so reserved/settled promise
	 * rows never outlive their wallet or house referents.
	 *
	 * @var list<string>
	 */
	private const RESET_TABLES = [
		'chorestrike_task_assignees',
		'chorestrike_chk_progress',
		'chorestrike_cycle_progress',
		'chorestrike_cycles',
		'chorestrike_bonus_periods',
		'chorestrike_suggestion_days',
		'chorestrike_room_days',
		'chorestrike_agreements',
		'chorestrike_pauses',
		'chorestrike_member_prefs',
		'chorestrike_digest_changes',
		'chorestrike_digest_slots',
		'chorestrike_request_events',
		'chorestrike_reward_requests',
		'chorestrike_reward_items',
		'chorestrike_occ_members',
		'chorestrike_occurrences',
		'chorestrike_schedule_revs',
		'chorestrike_work_shares',
		'chorestrike_completion_revs',
		'chorestrike_completed_tasks',
		'chorestrike_room_events',
		'chorestrike_room_tasks',
		'chorestrike_chk_items',
		'chorestrike_tasks',
		'chorestrike_rooms',
		'chorestrike_floors',
		'chorestrike_wallet_entries',
		'chorestrike_wallets',
		'chorestrike_commands',
		'chorestrike_wgoal_receipts',
		'chorestrike_house_users',
		'chorestrike_houses',
		'chorestrike_medals',
		'chorestrike_minigame_scores',
	];

	private IDBConnection $db;
	private IConfig $config;
	private HouseMapper $houseMapper;
	private HouseUserMapper $houseUserMapper;
	private FloorMapper $floorMapper;
	private RoomMapper $roomMapper;
	private TaskMapper $taskMapper;
	private RoomTaskMapper $roomTaskMapper;
	private TaskAssigneeMapper $taskAssigneeMapper;
	private WalletMapper $walletMapper;
	private CycleService $cycleService;
	private CalendarService $calendarService;
	private RoomReplayService $roomReplayService;
	private CycleMapper $cycleMapper;
	private CompletedTaskMapper $completedTaskMapper;
	private WorkShareMapper $workShareMapper;
	private RewardConfigService $rewardConfig;
	private TaskCategoryService $taskCategories;
	private ArcadeStartPointStore $arcadeStartPoints;
	private ColorSchemeService $colorSchemes;

	// CR-SVC-40 / CS-PLAN-060 WP1, decision D6 documented exemption: this
	// service is NON-PRODUCTION test tooling (every entry point is guarded by
	// assertTestMode()). It keeps its IDBConnection injection purely for
	// query-builder access in reset()/seeding — it never opens transactions
	// or runs raw SQL, and a mapper-based QB access does not exist.

	public function __construct(
		IDBConnection $db,
		IConfig $config,
		HouseMapper $houseMapper,
		HouseUserMapper $houseUserMapper,
		FloorMapper $floorMapper,
		RoomMapper $roomMapper,
		TaskMapper $taskMapper,
		RoomTaskMapper $roomTaskMapper,
		TaskAssigneeMapper $taskAssigneeMapper,
		WalletMapper $walletMapper,
		CycleService $cycleService,
		CalendarService $calendarService,
		RoomReplayService $roomReplayService,
		CycleMapper $cycleMapper,
		CompletedTaskMapper $completedTaskMapper,
		WorkShareMapper $workShareMapper,
		RewardConfigService $rewardConfig,
		TaskCategoryService $taskCategories,
		ArcadeStartPointStore $arcadeStartPoints,
		ColorSchemeService $colorSchemes,
		private RoomDayMapper $roomDays,
		private RankingService $ranking,
	) {
		$this->db = $db;
		$this->config = $config;
		$this->houseMapper = $houseMapper;
		$this->houseUserMapper = $houseUserMapper;
		$this->floorMapper = $floorMapper;
		$this->roomMapper = $roomMapper;
		$this->taskMapper = $taskMapper;
		$this->roomTaskMapper = $roomTaskMapper;
		$this->taskAssigneeMapper = $taskAssigneeMapper;
		$this->walletMapper = $walletMapper;
		$this->cycleService = $cycleService;
		$this->calendarService = $calendarService;
		$this->roomReplayService = $roomReplayService;
		$this->cycleMapper = $cycleMapper;
		$this->completedTaskMapper = $completedTaskMapper;
		$this->workShareMapper = $workShareMapper;
		$this->rewardConfig = $rewardConfig;
		$this->taskCategories = $taskCategories;
		$this->arcadeStartPoints = $arcadeStartPoints;
		$this->colorSchemes = $colorSchemes;
	}

	/**
	 * Create the persistent wallet for a seeded member and return its id
	 * (CS-PLAN-071 WP0: seeds mirror the production membership paths —
	 * every membership row carries its wallet binding).
	 */
	private function seedWallet(int $houseId, string $nextcloudUserId): int {
		return $this->walletMapper->createOrGet($houseId, $nextcloudUserId)->getId();
	}

	/**
	 * Get the current Nextcloud instance ID
	 */
	private function getInstanceId(): string {
		return $this->config->getSystemValue('instanceid', 'default');
	}

	/**
	 * Guard every destructive entry point against a production run.
	 *
	 * Defense-in-depth backstop: callers (e.g. TestDataController) already
	 * gate on isTestMode(), but a future caller that forgets the preamble must
	 * not be able to truncate a production database. Throws unless the process
	 * is explicitly in test mode.
	 *
	 * @throws \RuntimeException when not running in test mode
	 */
	private function assertTestMode(): void {
		if (!$this->isTestMode()) {
			throw new \RuntimeException(
				'TestDataService destructive operations require test mode (NEXTCLOUD_TEST_MODE=true)'
			);
		}
	}

	/**
	 * Reset all tables (truncate, preserve schema) and the household app
	 * config a test may switch (CS-PLAN-086: the arcade gate returns to its
	 * default, so a spec that opened every game never leaks into the next;
	 * CS-PLAN-090 WP-J: so do the thresholds and every start point, and
	 * WP-K clears every colour scheme).
	 */
	public function reset(): void {
		$this->assertTestMode();
		$this->rewardConfig->resetArcadeGateEnabled();
		$this->rewardConfig->resetArcadeThresholds();
		$this->arcadeStartPoints->forgetAll();
		$this->colorSchemes->forgetAll();
		$this->taskCategories->resetToDefaults();

		foreach (self::RESET_TABLES as $table) {
			$qb = $this->db->getQueryBuilder();
			try {
				$qb->delete($table);
				$qb->executeStatement();
			} catch (\Throwable $exception) {
				if (!$this->isMissingTableException($exception)) {
					throw $exception;
				}
			}
		}
	}

	/**
	 * Determine whether an exception was caused by a missing table.
	 */
	private function isMissingTableException(\Throwable $exception): bool {
		$message = strtolower($exception->getMessage());

		return str_contains($message, 'no such table')
			|| str_contains($message, 'does not exist')
			|| str_contains($message, "doesn't exist")
			|| str_contains($message, 'unknown table')
			|| str_contains($message, 'undefined table')
			|| str_contains($message, 'table or view not found');
	}

	/**
	 * Seed the Nextcloud admin account as a plain household member of the
	 * given house (test-mode only, ADR-010 invite membership). The admin
	 * session is the default E2E session; the seeded membership makes its
	 * authorization state deterministic instead of racing the first-owner
	 * bootstrap after every reset. Idempotent via createOrGet semantics of a
	 * plain insert guarded by a lookup.
	 */
	private function seedAdminMembership(int $houseId): void {
		if ($this->houseUserMapper->findByHouseAndUser($houseId, 'admin') !== null) {
			return;
		}

		$admin = new HouseUser();
		$admin->setHouseId($houseId);
		$admin->setNextcloudUserId('admin');
		$admin->setDisplayName('Admin');
		$admin->setRole('member');
		$admin->setWalletId($this->seedWallet($houseId, 'admin'));
		$admin->setJoinedAt(new \DateTime());
		try {
			$this->houseUserMapper->insert($admin);
		} catch (\OCP\DB\Exception $e) {
			// A unique-constraint race (two seeds in parallel) is benign:
			// the winner's row satisfies the same purpose.
			if ($e->getReason() !== \OCP\DB\Exception::REASON_UNIQUE_CONSTRAINT_VIOLATION) {
				throw $e;
			}
		}
	}

	/**
	 * Seed empty profile (just reset)
	 *
	 * @return array Empty result
	 */
	public function seedEmpty(): array {
		$this->assertTestMode();
		$this->reset();
		return ['profile' => 'empty', 'data' => []];
	}

	/**
	 * Seed the empty-house wizard profile (CS-PLAN-062 §3.6, decision D6).
	 *
	 * Reset only: no ChoreStrike rows, no memberships — the first-run setup
	 * wizard journey (setup-wizard-journey.spec.ts) starts from a structurally
	 * empty house. The Nextcloud accounts (mom, dad, …) already exist via the
	 * auth-setup family seed and survive `reset()` (only `chorestrike_*`
	 * tables are truncated), so the journey authenticates real users whose
	 * first request bootstraps them to owner.
	 *
	 * @return array Empty result
	 */
	public function seedEmptyhouse(): array {
		$this->assertTestMode();
		$this->reset();
		return ['profile' => 'emptyhouse', 'data' => []];
	}

	/**
	 * Seed minimal profile
	 *
	 * Creates:
	 * - 1 House
	 * - 1 Floor
	 * - 1 Room (Kitchen)
	 * - 2 Users (adult, kid)
	 *
	 * @return array Seeded data with IDs
	 */
	public function seedMinimal(): array {
		$this->assertTestMode();
		$this->reset();

		// Create house with real instance ID
		$instanceId = $this->getInstanceId();
		$house = new House();
		$house->setNextcloudInstanceId($instanceId);
		$house->setName('Test House');
		$house->setHouseHealth(100);
		$house->setCreatedAt(new \DateTime());
		$house->setUpdatedAt(new \DateTime());
		$house->setCyclesFrom(new \DateTime('today', new \DateTimeZone('UTC')));
		$house = $this->houseMapper->insert($house);

		// Create floor
		$floor = $this->floorMapper->create($house->getId(), 'Ground Floor', 0);

		// Create room
		$room = $this->roomMapper->create($floor->getId(), 'Kitchen');

		// Create users
		$users = [];
		$userData = [
			['userId' => 'adult', 'displayName' => 'Adult User', 'role' => 'owner'],
			['userId' => 'kid', 'displayName' => 'Kid User', 'role' => 'child'],
		];

		foreach ($userData as $data) {
			$houseUser = new HouseUser();
			$houseUser->setHouseId($house->getId());
			$houseUser->setNextcloudUserId($data['userId']);
			$houseUser->setDisplayName($data['displayName']);
			$houseUser->setRole($data['role']);
			$houseUser->setWalletId($this->seedWallet($house->getId(), $data['userId']));
			$houseUser->setJoinedAt(new \DateTime());
			$houseUser = $this->houseUserMapper->insert($houseUser);
			$users[$data['userId']] = $houseUser;
		}

		// Seed the NC admin account as an invited household member
		// (ADR-010: membership is invite-only after the first owner). The
		// admin session is the DEFAULT E2E session, so without an explicit
		// membership every default-session spec would non-deterministically
		// race the first-owner bootstrap after a reset. Excluded from the
		// returned payload — specs pin the seeded family member count.
		$this->seedAdminMembership($house->getId());

		return [
			'profile' => 'minimal',
			'data' => [
				'house' => $house->jsonSerialize(),
				'floors' => [$floor->jsonSerialize()],
				'rooms' => [$room->jsonSerialize()],
				'users' => array_values(array_map(fn ($u) => $u->jsonSerialize(), $users)),
			],
		];
	}

	/**
	 * Seed family profile
	 *
	 * Creates complete family structure:
	 * - 6 Users: mom, dad, teen, kid, grandma, friend
	 * - 3 Floors: Ground, First, Second
	 * - 6 Rooms: Kitchen, Living Room, Master Bedroom, Kids Bedroom, Master Bathroom, Kids Bathroom
	 * - 12 Tasks with various categories
	 * - 12 RoomTasks with assignments
	 *
	 * @param bool $closedWeekEvidence Also a completed past week of linked work
	 * @param bool $rankingEvidence Also the ranking on, with consents of mom and dad
	 * @return array Seeded data with IDs
	 */
	public function seedFamily(bool $closedWeekEvidence = false, bool $rankingEvidence = false): array {
		$this->assertTestMode();
		$this->reset();

		// Create house with real instance ID
		$instanceId = $this->getInstanceId();
		$house = new House();
		$house->setNextcloudInstanceId($instanceId);
		$house->setName('Test Family Home');
		$house->setHouseHealth(100);
		$house->setCreatedAt(new \DateTime());
		$house->setUpdatedAt(new \DateTime());
		// Derived windows own everything this profile seeds, including the
		// overdue example and the closed week before it (ADR-021).
		$house->setCyclesFrom(new \DateTime('monday last week -7 days', new \DateTimeZone('UTC')));
		$house->setRankingEnabled($rankingEvidence);
		$house = $this->houseMapper->insert($house);

		// Create floors
		$floors = [];
		$floorData = [
			['name' => 'Ground Floor', 'level' => 0],
			['name' => 'First Floor', 'level' => 1],
			['name' => 'Second Floor', 'level' => 2],
		];
		foreach ($floorData as $i => $data) {
			$floors[] = $this->floorMapper->create($house->getId(), $data['name'], $data['level']);
		}

		// Create rooms. Each has an icon of the appearance catalog and one a
		// colour of its own, the others the colour of their floor (FEAT-UX-055).
		$rooms = [];
		$roomData = [
			['floorIndex' => 0, 'name' => 'Kitchen', 'cleanliness' => 75, 'icon' => 'Utensils'],
			['floorIndex' => 0, 'name' => 'Living Room', 'cleanliness' => 60, 'icon' => 'Sofa'],
			['floorIndex' => 1, 'name' => 'Master Bedroom', 'cleanliness' => 80, 'icon' => 'Bed'],
			['floorIndex' => 1, 'name' => 'Kids Bedroom', 'cleanliness' => 40, 'icon' => 'Baby', 'color' => 'pink'],
			['floorIndex' => 0, 'name' => 'Master Bathroom', 'cleanliness' => 70, 'icon' => 'Bath'],
			['floorIndex' => 1, 'name' => 'Kids Bathroom', 'cleanliness' => 50, 'icon' => 'Bath'],
		];
		foreach ($roomData as $data) {
			$room = new Room();
			$room->setFloorId($floors[$data['floorIndex']]->getId());
			$room->setName($data['name']);
			$room->setIcon($data['icon']);
			$room->setColor($data['color'] ?? null);
			$room->setCleanliness($data['cleanliness']);
			$room->setCreatedAt(new \DateTime());
			$room = $this->roomMapper->insert($room);
			// WP3 §3.5: the seed baseline is journaled so test history
			// contains coherent room facts (CR-SVC-63 coverage).
			$this->roomReplayService->recordBaseline($room);
			$rooms[$data['name']] = $room;
		}

		// Create users
		$users = [];
		$userData = [
			// mom carries a seeded rhythm streak value so the family can
			// exercise rhythm thresholds; freeze mechanics are retired
			// (CS-PLAN-070 WP3) — pauses are the neutral absence mechanism.
			['userId' => 'mom', 'displayName' => 'Mom', 'role' => 'owner', 'currentStreak' => 5, 'preferences' => [
				'weekdayAvailability' => ['monday' => true, 'tuesday' => true, 'wednesday' => true, 'thursday' => true, 'friday' => true, 'saturday' => true, 'sunday' => true],
				'preferredTasks' => ['kitchen', 'laundry'],
				'maxDailyTasks' => 5,
			]],
			['userId' => 'dad', 'displayName' => 'Dad', 'role' => 'owner', 'preferences' => [
				'weekdayAvailability' => ['monday' => true, 'tuesday' => true, 'wednesday' => true, 'thursday' => true, 'friday' => true, 'saturday' => true, 'sunday' => true],
				'preferredTasks' => ['garage', 'yard'],
				'maxDailyTasks' => 4,
			]],
			['userId' => 'teen', 'displayName' => 'Teen', 'role' => 'child', 'preferences' => [
				// Available every day like the adults: the child My Day specs
				// (family-core-ux, core-household-journey) must pass on ANY
				// run weekday — a weekend-only grid would empty the child's
				// filtered daily list Mon–Fri and make the suite date-
				// dependent. The availability matrix itself is exercised by
				// availability-settings-flow and the unit pins.
				'weekdayAvailability' => ['monday' => true, 'tuesday' => true, 'wednesday' => true, 'thursday' => true, 'friday' => true, 'saturday' => true, 'sunday' => true],
				'preferredTasks' => ['bedroom', 'bathroom'],
				'maxDailyTasks' => 3,
			]],
			['userId' => 'kid', 'displayName' => 'Kid', 'role' => 'child', 'preferences' => [
				'weekdayAvailability' => ['monday' => true, 'tuesday' => true, 'wednesday' => true, 'thursday' => true, 'friday' => true, 'saturday' => true, 'sunday' => true],
				'preferredTasks' => ['toys', 'pets'],
				'maxDailyTasks' => 2,
			]],
			['userId' => 'grandma', 'displayName' => 'Grandma', 'role' => 'member', 'preferences' => [
				'weekdayAvailability' => ['monday' => true, 'tuesday' => true, 'wednesday' => true, 'thursday' => true, 'friday' => false, 'saturday' => true, 'sunday' => true],
				'preferredTasks' => ['kitchen', 'living_room'],
				'maxDailyTasks' => 2,
			]],
			['userId' => 'friend', 'displayName' => 'Friend', 'role' => 'member', 'preferences' => [
				'weekdayAvailability' => ['monday' => false, 'tuesday' => false, 'wednesday' => false, 'thursday' => false, 'friday' => false, 'saturday' => true, 'sunday' => false],
				'preferredTasks' => ['living_room'],
				'maxDailyTasks' => 1,
			]],
		];

		foreach ($userData as $data) {
			$houseUser = new HouseUser();
			$houseUser->setHouseId($house->getId());
			$houseUser->setNextcloudUserId($data['userId']);
			$houseUser->setDisplayName($data['displayName']);
			$houseUser->setRole($data['role']);
			$houseUser->setSchedulingPreferences($data['preferences']);
			$houseUser->setWalletId($this->seedWallet($house->getId(), $data['userId']));
			$houseUser->setJoinedAt(new \DateTime());
			if (isset($data['currentStreak'])) {
				$houseUser->setCurrentStreak($data['currentStreak']);
			}
			$houseUser = $this->houseUserMapper->insert($houseUser);
			$users[$data['userId']] = $houseUser;
		}

		// Seed the NC admin account as an invited household member
		// (ADR-010: membership is invite-only after the first owner). The
		// admin session is the DEFAULT E2E session, so without an explicit
		// membership every default-session spec would non-deterministically
		// race the first-owner bootstrap after a reset. Excluded from the
		// returned payload — specs pin the seeded family member count.
		$this->seedAdminMembership($house->getId());

		// Create tasks
		$tasks = [];
		$taskData = [
			['name' => 'Do the dishes', 'description' => 'Clean all dishes and load/unload dishwasher', 'energyCost' => 3, 'priority' => 2, 'frequencyType' => 'daily', 'estimatedMinutes' => 30, 'category' => 'cleaning'],
			['name' => 'Wipe kitchen counters', 'description' => 'Clean and disinfect all kitchen surfaces', 'energyCost' => 2, 'priority' => 2, 'frequencyType' => 'daily', 'estimatedMinutes' => 15, 'category' => 'cleaning'],
			['name' => 'Take out trash', 'description' => 'Empty kitchen trash and take to outside bin', 'energyCost' => 2, 'priority' => 3, 'frequencyType' => 'daily', 'estimatedMinutes' => 10, 'category' => 'maintenance'],
			['name' => 'Vacuum living room', 'description' => 'Vacuum all carpets and floors', 'energyCost' => 4, 'priority' => 2, 'frequencyType' => 'weekly', 'estimatedMinutes' => 20, 'category' => 'cleaning'],
			['name' => 'Dust furniture', 'description' => 'Dust all surfaces in living room', 'energyCost' => 2, 'priority' => 1, 'frequencyType' => 'weekly', 'estimatedMinutes' => 15, 'category' => 'cleaning'],
			['name' => 'Tidy up toys', 'description' => 'Put away all toys and games', 'energyCost' => 1, 'priority' => 1, 'frequencyType' => 'daily', 'estimatedMinutes' => 10, 'category' => 'organizing'],
			['name' => 'Make bed', 'description' => 'Make bed and arrange pillows', 'energyCost' => 1, 'priority' => 1, 'frequencyType' => 'daily', 'estimatedMinutes' => 5, 'category' => 'organizing'],
			['name' => 'Clean bedroom', 'description' => 'Vacuum, dust, and organize bedroom', 'energyCost' => 3, 'priority' => 2, 'frequencyType' => 'weekly', 'estimatedMinutes' => 30, 'category' => 'cleaning'],
			['name' => 'Do laundry', 'description' => 'Wash, dry, and fold clothes', 'energyCost' => 4, 'priority' => 2, 'frequencyType' => 'weekly', 'estimatedMinutes' => 60, 'category' => 'cleaning'],
			['name' => 'Clean toilet', 'description' => 'Clean and disinfect toilet', 'energyCost' => 3, 'priority' => 3, 'frequencyType' => 'weekly', 'estimatedMinutes' => 15, 'category' => 'cleaning'],
			['name' => 'Clean bathroom sink', 'description' => 'Clean sink and mirror', 'energyCost' => 2, 'priority' => 2, 'frequencyType' => 'weekly', 'estimatedMinutes' => 10, 'category' => 'cleaning'],
			['name' => 'Restock bathroom supplies', 'description' => 'Refill toilet paper, soap, etc.', 'energyCost' => 1, 'priority' => 1, 'frequencyType' => 'weekly', 'estimatedMinutes' => 5, 'category' => 'maintenance'],
		];

		foreach ($taskData as $data) {
			$task = $this->taskMapper->create(
				$data['name'],
				$data['description'],
				$data['energyCost'],
				$data['priority'],
				$data['frequencyType'],
				1, // frequencyValue
				$data['estimatedMinutes'],
				$data['category']
			);
			$tasks[$data['name']] = $task;
		}

		// Create room tasks with assignments
		$roomTasks = [];
		$seedAssignees = [];
		$today = new \DateTime();
		$tomorrow = (clone $today)->modify('+1 day');
		// Time-travel overdue seed (CS-PLAN-023): a due-date already in the
		// past, so the overdue flow (RoomTask::isOverdue / findOverdueByHouse)
		// is exercisable against the real clock with no multi-day wait.
		$overdueDue = (clone $today)->modify('-3 days');
		if ($closedWeekEvidence) {
			// Keep the overdue example outside the synthetic completed week
			// on every weekday, without inventing a completion or a pause.
			$overdueDue = new \DateTime('monday last week 00:00:00', new \DateTimeZone('UTC'));
			$overdueDue->modify('-1 day');
		}

		$roomTaskData = [
			['room' => 'Kitchen', 'task' => 'Do the dishes', 'due' => $today, 'assignedTo' => 'mom'],
			['room' => 'Kitchen', 'task' => 'Wipe kitchen counters', 'due' => $today, 'assignedTo' => 'teen'],
			['room' => 'Kitchen', 'task' => 'Take out trash', 'due' => $overdueDue, 'assignedTo' => 'dad'],
			['room' => 'Living Room', 'task' => 'Tidy up toys', 'due' => $today, 'assignedTo' => 'kid'],
			['room' => 'Living Room', 'task' => 'Vacuum living room', 'due' => $tomorrow, 'assignedTo' => null],
			['room' => 'Living Room', 'task' => 'Dust furniture', 'due' => $tomorrow, 'assignedTo' => 'grandma'],
			['room' => 'Kids Bedroom', 'task' => 'Make bed', 'due' => $today, 'assignedTo' => 'kid'],
			['room' => 'Master Bedroom', 'task' => 'Make bed', 'due' => $today, 'assignedTo' => 'teen'],
			['room' => 'Master Bedroom', 'task' => 'Clean bedroom', 'due' => $tomorrow, 'assignedTo' => null],
			['room' => 'Master Bedroom', 'task' => 'Do laundry', 'due' => $tomorrow, 'assignedTo' => 'mom'],
			['room' => 'Kids Bathroom', 'task' => 'Clean bathroom sink', 'due' => $today, 'assignedTo' => 'teen'],
			['room' => 'Master Bathroom', 'task' => 'Clean toilet', 'due' => $tomorrow, 'assignedTo' => null],
		];

		foreach ($roomTaskData as $data) {
			$roomTask = $this->roomTaskMapper->create(
				$rooms[$data['room']]->getId(),
				$tasks[$data['task']]->getId(),
				$data['due']
			);
			if ($data['assignedTo'] !== null) {
				$this->taskAssigneeMapper->addAssignee($roomTask->getId(), $data['assignedTo']);
			}
			// The seeded due day is the first date of the derived window.
			$timeZone = $this->calendarService->getTimeZone($house);
			$this->cycleService->startUnderLock(
				$roomTask,
				$tasks[$data['task']],
				$this->calendarService->dayKey($data['due'], $timeZone),
				$timeZone,
				new \DateTime(),
			);
			$roomTasks[] = $roomTask;
			// Canonical assignee key for seed consumers (E2E specs); the
			// plain entity payload carries no assignee information.
			$seedAssignees[$roomTask->getId()] = $data['assignedTo'] !== null
				? [$data['assignedTo']]
				: [];
		}
		if ($closedWeekEvidence) {
			$this->seedClosedWeeklyGoal($house, $users['mom'], $roomTasks[0]);
		}
		if ($rankingEvidence) {
			$this->seedRankingConsents($house, $users);
		}
		$this->seedCleanlinessHistory($house, $roomTasks);

		return [
			'profile' => 'family',
			'data' => [
				'house' => $house->jsonSerialize(),
				'floors' => array_values(array_map(fn ($f) => $f->jsonSerialize(), $floors)),
				'rooms' => array_values(array_map(fn ($r) => $r->jsonSerialize(), $rooms)),
				'users' => array_values(array_map(fn ($u) => $u->jsonSerialize(), $users)),
				'tasks' => array_values(array_map(fn ($t) => $t->jsonSerialize(), $tasks)),
				'roomTasks' => array_values(array_map(
					fn ($rt) => $rt->jsonSerialize() + ['assignees' => $seedAssignees[$rt->getId()] ?? []],
					$roomTasks
				)),
			],
		];
	}

	/**
	 * Seed five weeks of cleanliness history for the rooms that have tasks
	 * (ADR-025), so the chart has a line: a steady wave per room and one day
	 * without a pass. Today has no row: the read computes it.
	 *
	 * @param list<RoomTask> $roomTasks
	 */
	private function seedCleanlinessHistory(House $house, array $roomTasks): void {
		$today = $this->calendarService->dayKey(new \DateTime(), $this->calendarService->getTimeZone($house));
		$roomIds = array_values(array_unique(array_map(static fn (RoomTask $roomTask): int => (int)$roomTask->getRoomId(), $roomTasks)));
		for ($back = 35; $back >= 1; $back--) {
			if ($back === 9) {
				continue;
			}
			$day = RecurrenceCalculator::offsetDays($today, -$back);
			foreach ($roomIds as $index => $roomId) {
				$value = (int)round(6000 + 3000 * sin(($back + 5 * $index) / 4));
				$this->roomDays->store((int)$house->getId(), $roomId, $day, $value, new \DateTime($day . ' 23:00:00'));
			}
		}
	}

	/**
	 * Seed the ranking over a period (FEAT-UX-060, D-092-80): `mom`'s consent
	 * became effective 20 weeks ago, before the longest period, and `dad`'s two
	 * weeks ago, so his counted weeks begin inside the last 4 weeks. Both
	 * consents go through the real consent path, given the week before.
	 *
	 * @param array<string, HouseUser> $users
	 */
	private function seedRankingConsents(House $house, array $users): void {
		$monday = new \DateTime('monday this week 12:00:00', $this->calendarService->getTimeZone($house));
		$this->ranking->consent((int)$house->getId(), $users['mom'], (clone $monday)->modify('-21 weeks'));
		$this->ranking->consent((int)$house->getId(), $users['dad'], (clone $monday)->modify('-3 weeks'));
	}

	/** Seed linked past-week work for notification and retention E2E. */
	private function seedClosedWeeklyGoal(House $house, HouseUser $member, RoomTask $roomTask): void {
		$weekStart = new \DateTime('monday last week 00:00:00', new \DateTimeZone('UTC'));
		// A historical performer must already have belonged to the household;
		// this also makes the fixture eligible for quiet weekly recognition.
		$member->setJoinedAt(clone $weekStart);
		$this->houseUserMapper->update($member);
		$completedAt = (clone $weekStart)->modify('+12 hours');
		$cycleKey = CurrentCycle::keyOn($weekStart->format('Y-m-d'));

		$completion = new CompletedTask();
		$completion->setRoomTaskId($roomTask->getId());
		$completion->setUserId($member->getId());
		$completion->setCompletedAt(clone $completedAt);
		$completion->setTotalEnergy(3);
		$completion->setRateMinor(1000);
		$completion->setCompletionVersion(0);
		$completion->setAllocationRevision(1);
		$completion->setCommandUuid('11111111-1111-4111-8111-111111111111');
		$completion->setWorkDate(clone $weekStart);
		$completion->setWorkZone('UTC');
		$completion->setCompletionClass(CompletedTask::CLASS_ON_TIME);
		$completion->setCycleKey($cycleKey);
		$completion->setWindowStartOn(clone $weekStart);
		$completion->setWindowEndOn(clone $weekStart);
		$completion = $this->completedTaskMapper->insert($completion);

		// The closed cycle of that completion (ADR-021): a one-day window
		// on the Monday, kept by its assignee.
		$cycle = new Cycle();
		$cycle->setHouseId($house->getId());
		$cycle->setRoomTaskId($roomTask->getId());
		$cycle->setCycleKey($cycleKey);
		$cycle->setWindowStartOn(clone $weekStart);
		$cycle->setWindowEndOn(clone $weekStart);
		$cycle->setWeekStart(clone $weekStart);
		$cycle->setTimezone('UTC');
		$cycle->setOutcome(Cycle::OUTCOME_DONE);
		$cycle->setCompletionId($completion->getId());
		$cycle->setCompletionClass(CompletedTask::CLASS_ON_TIME);
		$cycle->setEnergy(3);
		$cycle->setResponsible([(int)$member->getWalletId()]);
		$cycle->setCreatedAt(clone $completedAt);
		$this->cycleMapper->insert($cycle);

		$share = new WorkShare();
		$share->setCompletionId($completion->getId());
		$share->setAllocationRevision(1);
		$share->setWalletId($member->getWalletId());
		$share->setSharePct(100);
		$share->setEnergyMinor(300);
		$share->setCoinMinor(3000);
		$share->setCreatedAt(clone $completedAt);
		$this->workShareMapper->insert($share);
	}

	/**
	 * Seed by profile name
	 *
	 * @param string $profile Profile name (empty, emptyhouse, minimal, family)
	 * @return array Seeded data
	 */
	public function seed(string $profile): array {
		$this->assertTestMode();

		return match ($profile) {
			'empty' => $this->seedEmpty(),
			'emptyhouse' => $this->seedEmptyhouse(),
			'minimal' => $this->seedMinimal(),
			'family' => $this->seedFamily(),
			default => throw new \InvalidArgumentException("Unknown profile: {$profile}. Valid profiles: empty, emptyhouse, minimal, family"),
		};
	}

	/**
	 * Check if test mode is enabled
	 *
	 * @return bool
	 */
	public function isTestMode(): bool {
		return getenv('NEXTCLOUD_TEST_MODE') === 'true'
			|| ($_ENV['NEXTCLOUD_TEST_MODE'] ?? '') === 'true';
	}
}
