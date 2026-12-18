<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Service;

use OCA\ChoreStrike\Controller\RankingController;
use OCA\ChoreStrike\Db\HouseUser;
use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Service\HouseService;
use OCA\ChoreStrike\Service\RankingService;
use OCA\ChoreStrike\Service\RecurrenceCalculator;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCA\ChoreStrike\Tests\Integration\Support\PinnedDay;
use OCA\ChoreStrike\Tests\Integration\Support\QueryCounter;
use OCA\ChoreStrike\Tests\Integration\Support\StoredTimelineFixtures;
use OCP\DB\QueryBuilder\IQueryBuilder;

/**
 * The ranking over 4 and 12 weeks against the real database (FEAT-UX-060,
 * CS-PLAN-092 D-092-80, ADR-015 as amended): each member counts from the
 * Monday the current consent became effective, the entry names that
 * Monday when it lies inside the period, and the facts of all weeks are
 * read at a fixed cost. The rules themselves are pinned by
 * `RankingServiceTest`.
 *
 * The fixture, in weeks before the current house week (house zone UTC;
 * every window runs Tuesday to Thursday of its week):
 *  - The owner consented 21 weeks ago: kept -1, -5 and -11, missed -2.
 *  - The member consented 4 weeks ago, effective 3 weeks ago: kept -1 and
 *    -3, missed -2; kept -6 and -10, before the consent.
 *
 * Every read takes the clock of the fixture: noon of the pinned day.
 */
class RankingPeriodTest extends IntegrationTestCase {
	use StoredTimelineFixtures;

	private const OWNER = 'rp_owner';
	private const MEMBER = 'rp_member';
	private const OUTSIDER = 'rp_outsider';

	private RankingService $ranking;
	private string $monday;
	private \DateTime $now;

	protected function setUp(): void {
		parent::setUp();
		$this->ranking = \OC::$server->get(RankingService::class);
		$today = PinnedDay::today();
		$this->monday = RecurrenceCalculator::mondayOf($today);
		$this->now = new \DateTime($today . ' 12:00:00 UTC');
	}

	protected function tearDown(): void {
		// The route test joins the shared instance house.
		$qb = $this->db->getQueryBuilder();
		$qb->delete('chorestrike_house_users')
			->where($qb->expr()->in('nextcloud_user_id', $qb->createNamedParameter([self::MEMBER, self::OUTSIDER], IQueryBuilder::PARAM_STR_ARRAY)))
			->executeStatement();
		parent::tearDown();
	}

	/** The Monday of a week before the current one. */
	private function week(int $before): string {
		return RecurrenceCalculator::offsetDays($this->monday, -7 * $before);
	}

	private function member(int $houseId, string $userId): HouseUser {
		return \OC::$server->get(HouseUserMapper::class)->findByNextcloudUserId($houseId, $userId);
	}

	/** A public task without assignees: only the cycles below name who was responsible. */
	private function publicRoomTask(int $houseId, int $roomId, string $name): int {
		$taskId = $this->createTask($houseId, $name);
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_tasks')
			->set('visibility_type', $qb->createNamedParameter('public'))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($taskId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
		return $this->assignTaskToRoom($taskId, $roomId, null, $this->week(30) . ' 00:00:00');
	}

	/** A closed cycle of a week for one member: kept on time with their share, or missed. */
	private function cycle(int $houseId, int $roomTaskId, HouseUser $member, int $before, bool $kept): void {
		$start = RecurrenceCalculator::offsetDays($this->week($before), 1);
		$end = RecurrenceCalculator::offsetDays($this->week($before), 3);
		$completionId = null;
		if ($kept) {
			$completionId = $this->insertCompletionRow($roomTaskId, (int)$member->getId(), $end . ' 12:00:00');
			$this->share($completionId, $member, $end);
		}
		$this->insertClosedCycle($houseId, $roomTaskId, $start, $end, [(int)$member->getWalletId()], $completionId);
	}

	/** A stored appointment of a week's Tuesday before the cutover, kept with the member's share or missed. */
	private function storedAppointment(int $houseId, int $roomTaskId, HouseUser $member, int $before, bool $kept): void {
		$day = RecurrenceCalculator::offsetDays($this->week($before), 1);
		$completionId = $kept ? $this->insertCompletionRow($roomTaskId, (int)$member->getId(), $day . ' 12:00:00') : null;
		if ($completionId !== null) {
			$this->share($completionId, $member, $day);
		}
		$occurrenceId = $this->insertStoredOccurrence($houseId, $roomTaskId, $day, $completionId === null ? [] : ['completion_id' => $completionId]);
		$this->insertStoredMember($occurrenceId, (int)$member->getWalletId());
	}

	private function share(int $completionId, HouseUser $member, string $day): void {
		$qb = $this->db->getQueryBuilder();
		$qb->insert('chorestrike_work_shares')
			->values([
				'completion_id' => $qb->createNamedParameter($completionId, IQueryBuilder::PARAM_INT),
				'allocation_revision' => $qb->createNamedParameter(1, IQueryBuilder::PARAM_INT),
				'wallet_id' => $qb->createNamedParameter((int)$member->getWalletId(), IQueryBuilder::PARAM_INT),
				'share_pct' => $qb->createNamedParameter(100, IQueryBuilder::PARAM_INT),
				'energy_minor' => $qb->createNamedParameter(300, IQueryBuilder::PARAM_INT),
				'coin_minor' => $qb->createNamedParameter(3000, IQueryBuilder::PARAM_INT),
				'created_at' => $qb->createNamedParameter($day . ' 12:00:00'),
			])
			->executeStatement();
	}

	private function updateHouse(int $houseId, string $column, mixed $value, int|string $type = IQueryBuilder::PARAM_STR): void {
		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_houses')
			->set($column, $qb->createNamedParameter($value, $type))
			->where($qb->expr()->eq('id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->executeStatement();
	}

	/** Consent given on the Wednesday of a week: it becomes effective the Monday after. */
	private function consentIn(int $houseId, string $userId, int $before): void {
		$this->ranking->consent($houseId, $this->member($houseId, $userId), new \DateTime(RecurrenceCalculator::offsetDays($this->week($before), 2) . ' 12:00:00 UTC'));
	}

	private function household(): int {
		$houseId = $this->createHouse(self::OWNER, 'Ranking Period House');
		$this->addHouseMember($houseId, self::MEMBER, 'Period Member', 'member');
		$this->updateHouse($houseId, 'ranking_enabled', true, IQueryBuilder::PARAM_BOOL);
		$roomId = $this->createRoom($houseId, $this->createFloor($houseId, 'Ground', 1), 'Kitchen');
		$owner = $this->member($houseId, self::OWNER);
		$member = $this->member($houseId, self::MEMBER);

		$ownerTask = $this->publicRoomTask($houseId, $roomId, 'Owner chore');
		foreach ([1 => true, 2 => false, 5 => true, 11 => true] as $before => $kept) {
			$this->cycle($houseId, $ownerTask, $owner, $before, $kept);
		}
		$memberTask = $this->publicRoomTask($houseId, $roomId, 'Member chore');
		foreach ([1 => true, 2 => false, 3 => true, 6 => true, 10 => true] as $before => $kept) {
			$this->cycle($houseId, $memberTask, $member, $before, $kept);
		}

		$this->consentIn($houseId, self::OWNER, 21);
		$this->consentIn($houseId, self::MEMBER, 4);
		return $houseId;
	}

	private function view(int $houseId, int $weeks): array {
		return $this->ranking->getRankingView($houseId, $this->member($houseId, self::OWNER), $weeks, $this->now);
	}

	/** @return array{0: int, 1: int} The statements of a 4 and of a 12 weeks read. */
	private function statements(int $houseId): array {
		$viewer = $this->member($houseId, self::OWNER);
		// Warm what a request reads once whatever it asks for.
		$this->ranking->getRankingView($houseId, $viewer, 4, $this->now);

		$counter = QueryCounter::attach($this->db);
		try {
			$counter->mark();
			$this->ranking->getRankingView($houseId, $viewer, 4, $this->now);
			$four = $counter->count();
			$counter->mark();
			$this->ranking->getRankingView($houseId, $viewer, 12, $this->now);
			return [$four, $counter->count()];
		} finally {
			$counter->detach();
		}
	}

	/** @return array<string, array{0: ?int, 1: int, 2: int, 3: ?string}> rank, on time, eligible and first counted week by name */
	private static function standings(array $view): array {
		$standings = [];
		foreach ($view['entries'] as $entry) {
			$standings[$entry['displayName']] = [$entry['rank'], $entry['onTime'], $entry['eligible'], $entry['countsFrom']];
		}
		return $standings;
	}

	public function testTwelveWeeks_CountEachMemberFromTheirConsentOn(): void {
		$houseId = $this->household();
		$owner = $this->member($houseId, self::OWNER)->getDisplayName();

		$view = $this->view($houseId, 12);

		$this->assertSame([12, $this->week(11)], [$view['weeks'], $view['from']]);
		$this->assertSame([
			$owner => [1, 3, 4, null],
			// The two kept weeks before the consent stay out.
			'Period Member' => [2, 2, 3, $this->week(3)],
		], self::standings($view));
	}

	public function testFourWeeks_BeginWithTheConsentOfTheMember(): void {
		$houseId = $this->household();
		$owner = $this->member($houseId, self::OWNER)->getDisplayName();

		$view = $this->view($houseId, 4);

		// The member's first counted week is the period's: no week to name.
		$this->assertSame([4, $this->week(3)], [$view['weeks'], $view['from']]);
		$this->assertSame([
			'Period Member' => [1, 2, 3, null],
			$owner => [2, 1, 2, null],
		], self::standings($view));
	}

	public function testTheCurrentWeek_IsTheRankingAsBefore(): void {
		$houseId = $this->household();

		$view = $this->view($houseId, 1);

		$this->assertSame([1, $this->monday, $this->monday], [$view['weeks'], $view['from'], $view['week']['weekKey']]);
		$this->assertTrue($view['week']['provisional']);
		$this->assertSame([true, true], array_column($view['entries'], 'neutral'));
	}

	public function testAPeriod_CostsTheSameForFourAndTwelveWeeks(): void {
		[$four, $twelve] = $this->statements($this->household());

		// The house, the consents, the members; the pass (room tasks,
		// absences, definitions, the two reads of the completion inputs,
		// assignees); the closed cycles of all weeks and their shares; the
		// visibility (room tasks, definitions). The household's cutover lies
		// more than a year back, so no stored occurrence is read.
		$this->assertSame(13, $four);
		$this->assertSame($four, $twelve);
	}

	/**
	 * A household that switched to the derived cycles inside the last 12
	 * weeks, as one updated to 0.8.0-alpha.5 did: the weeks before its
	 * cutover come from the stored occurrences, read once for the period.
	 */
	public function testAPeriodBeforeTheCutover_ReadsTheStoredOccurrencesOnce(): void {
		$houseId = $this->createHouse(self::OWNER, 'Ranking Cutover House');
		$this->updateHouse($houseId, 'ranking_enabled', true, IQueryBuilder::PARAM_BOOL);
		$this->updateHouse($houseId, 'cycles_from', $this->week(8));
		$owner = $this->member($houseId, self::OWNER);
		$roomTask = $this->publicRoomTask($houseId, $this->createRoom($houseId, $this->createFloor($houseId, 'Ground', 1), 'Kitchen'), 'Owner chore');
		$this->storedAppointment($houseId, $roomTask, $owner, 10, true);
		$this->storedAppointment($houseId, $roomTask, $owner, 9, false);
		$this->cycle($houseId, $roomTask, $owner, 1, true);
		$this->consentIn($houseId, self::OWNER, 21);

		$this->assertSame([1, 1, 1, null], self::standings($this->view($houseId, 4))[$owner->getDisplayName()]);
		$this->assertSame([1, 2, 3, null], self::standings($this->view($houseId, 12))[$owner->getDisplayName()]);
		[$four, $twelve] = $this->statements($houseId);
		// Within a year of the cutover every period asks for stored
		// occurrences (one statement); 12 weeks find two and read their
		// completions, members and shares.
		$this->assertSame([14, 17], [$four, $twelve]);
	}

	/**
	 * A consent east of UTC takes effect at midnight of the house-local
	 * Monday (ADR-015 decision 2), and the entry names that Monday, also
	 * for a row stored before 0.8.0-alpha.6 with UTC's day of that midnight,
	 * the Sunday before (D-092-90).
	 */
	public function testAConsentEastOfUtc_CountsFromTheHouseLocalMonday(): void {
		$houseId = $this->household();
		$this->updateHouse($houseId, 'timezone', 'Europe/Berlin');
		$member = $this->member($houseId, self::MEMBER);
		$this->ranking->withdraw($houseId, $member);
		$this->consentIn($houseId, self::MEMBER, 4);

		$stored = $this->db->getQueryBuilder();
		$stored->select('ranking_effective_monday')->from('chorestrike_member_prefs')
			->where($stored->expr()->eq('house_user_id', $stored->createNamedParameter((int)$member->getId(), IQueryBuilder::PARAM_INT)));
		$this->assertSame($this->week(3), substr((string)$stored->executeQuery()->fetchOne(), 0, 10));
		$this->assertSame($this->week(3), self::standings($this->view($houseId, 12))['Period Member'][3]);

		$qb = $this->db->getQueryBuilder();
		$qb->update('chorestrike_member_prefs')
			->set('ranking_effective_monday', $qb->createNamedParameter(RecurrenceCalculator::offsetDays($this->week(3), -1)))
			->where($qb->expr()->eq('house_user_id', $qb->createNamedParameter((int)$member->getId(), IQueryBuilder::PARAM_INT)))
			->executeStatement();
		$this->assertSame($this->week(3), self::standings($this->view($houseId, 12))['Period Member'][3]);
	}

	public function testTheRoute_AnswersAMemberAndRefusesEveryoneElse(): void {
		$houseService = \OC::$server->get(HouseService::class);
		$houseId = (int)$houseService->getOrCreateHouse($houseService->getInstanceId())->getId();
		$qb = $this->db->getQueryBuilder();
		$qb->delete('chorestrike_house_users')
			->where($qb->expr()->eq('house_id', $qb->createNamedParameter($houseId, IQueryBuilder::PARAM_INT)))
			->andWhere($qb->expr()->in('nextcloud_user_id', $qb->createNamedParameter([self::MEMBER, self::OUTSIDER], IQueryBuilder::PARAM_STR_ARRAY)))
			->executeStatement();
		$this->addHouseMember($houseId, self::MEMBER, 'Period Member', 'member');

		$member = $this->getController(RankingController::class, self::MEMBER)->index(12);
		$this->assertSame(200, $member->getStatus());
		$this->assertSame(['rankingEnabled', 'weeks', 'from', 'week', 'me', 'entries', 'pending'], array_keys($member->getData()['data']));
		$this->assertSame(12, $member->getData()['data']['weeks']);

		$invalid = $this->getController(RankingController::class, self::MEMBER)->index(5);
		$this->assertSame(400, $invalid->getStatus());
		$this->assertSame('VALIDATION_ERROR', $invalid->getData()['error']['code']);

		$outsider = $this->getController(RankingController::class, self::OUTSIDER)->index(4);
		$this->assertSame(403, $outsider->getStatus());
		$this->assertSame('FORBIDDEN', $outsider->getData()['error']['code']);
	}
}
