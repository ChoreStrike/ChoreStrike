<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\HouseUser;
use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Db\MemberPreference;
use OCA\ChoreStrike\Db\MemberPreferenceMapper;
use OCA\ChoreStrike\Db\TransactionExecutor;
use OCA\ChoreStrike\Db\WalletMapper;

/**
 * Consent-filtered chore ranking (CS-PLAN-070 WP4, C5i/C5l/D10b,
 * Q-075-01 Option A).
 *
 * The ranking shows, for the current house week or a period of 4 or 12
 * weeks that ends with it (D-092-80), ONE visible entry per EFFECTIVELY
 * CONSENTED member: the on-time ratio of that member's recognition facts on
 * household-public tasks ({@see RecognitionFactsService}: stored
 * occurrences for windows that ended before the house's cutover day,
 * cycles from it on — ADR-021 decision 5, ADR-015 as amended). For each
 * member a week counts only when it begins on or after the effective
 * Monday of the member's current consent generation. Non-consenting
 * members, foreign consent states, private-task facts, Coins and raw
 * contribution are never exposed — the filter lives here, server-side,
 * never client-side.
 *
 * Comparison is EXACT ({@see RankingOrder}); zero-denominator members (no
 * eligible public facts in the period) render neutral/unranked. The
 * period is provisional while the current week or any included window is
 * open.
 * Consented-but-not-yet-effective members appear as pending, without a
 * rank (C5l): a new consent generation activates the NEXT Monday 00:00 in
 * the house timezone (saved with that zone), never retroactively.
 *
 * Consent is personal and self-only (children included — C5i). Withdrawal
 * and a house-flag disable remove visible participation immediately and
 * invalidate every generation; re-enabling starts everyone unconsented.
 * Consent belongs to the active membership: departure deletes the row,
 * erasure purges it, rejoining starts quiet.
 */
class RankingService {
	/** The periods the ranking offers, in weeks: the current week and the evaluation periods. */
	public const PERIODS = [1, ...EvaluationPeriods::WEEKS];

	private HouseMapper $houseMapper;
	private HouseUserMapper $houseUserMapper;
	private MemberPreferenceMapper $prefMapper;
	private RecognitionFactsService $recognitionFacts;
	private WalletMapper $walletMapper;
	private CalendarService $calendar;
	private TransactionExecutor $transactions;

	public function __construct(
		HouseMapper $houseMapper,
		HouseUserMapper $houseUserMapper,
		MemberPreferenceMapper $prefMapper,
		RecognitionFactsService $recognitionFacts,
		WalletMapper $walletMapper,
		CalendarService $calendar,
		TransactionExecutor $transactions,
	) {
		$this->houseMapper = $houseMapper;
		$this->houseUserMapper = $houseUserMapper;
		$this->prefMapper = $prefMapper;
		$this->recognitionFacts = $recognitionFacts;
		$this->walletMapper = $walletMapper;
		$this->calendar = $calendar;
		$this->transactions = $transactions;
	}

	/**
	 * The consent-filtered ranking view for the caller's house.
	 *
	 * @param int $houseId The house ID
	 * @param HouseUser $viewer The calling member (own consent state only)
	 * @param int $weeks One of {@see PERIODS}: the current week and the weeks before it
	 * @param \DateTime|null $now Injectable clock (tests)
	 * @return array{rankingEnabled: bool, weeks: int, from: string, week: array{weekKey: string, weekStart: string, weekEnd: string, provisional: bool}, me: array{state: string, generation: int|null, effectiveMonday: string|null}, entries: list<array{houseUserId: int, displayName: string, eligible: int, onTime: int, neutral: bool, rank: int|null, tied: bool, isMe: bool, countsFrom: ?string}>, pending: list<array{houseUserId: int, displayName: string, effectiveMonday: string}>}
	 * @throws \InvalidArgumentException for another period: the controller refuses it first
	 */
	public function getRankingView(int $houseId, HouseUser $viewer, int $weeks = 1, ?\DateTime $now = null): array {
		if (!in_array($weeks, self::PERIODS, true)) {
			throw new \InvalidArgumentException('Unknown period');
		}
		$now ??= new \DateTime();
		$house = $this->houseMapper->find($houseId);
		$week = $this->weekFacts($house, $now);
		$from = RecurrenceCalculator::offsetDays($week['weekKey'], -7 * ($weeks - 1));
		$me = ['state' => 'none', 'generation' => null, 'effectiveMonday' => null];
		$entries = [];
		$pending = [];

		if ($house->getRankingEnabled()) {
			[$me, $entries, $pending, $weekOpen] = $this->consentedView($house, $houseId, $viewer, $from, $week['weekKey'], $now);
			$week['provisional'] = $week['provisional'] || $weekOpen;
		}

		return [
			'rankingEnabled' => $house->getRankingEnabled(),
			'weeks' => $weeks,
			'from' => $from,
			'week' => $week,
			'me' => $me,
			'entries' => $entries,
			'pending' => $pending,
		];
	}

	/**
	 * Give ranking consent for the calling membership (self-only, children
	 * included). Creates a fresh generation effective next Monday 00:00 in
	 * the house timezone, saved with that zone; never retroactive. An
	 * existing pending generation is replaced by the new one.
	 *
	 * Q-076-03 A: the consent updates the membership's preference row IN
	 * PLACE (or inserts it when absent) — delivery preferences and the
	 * shared `version` chain survive every consent transition.
	 *
	 * @return array{state: string, generation: int, effectiveMonday: string}
	 */
	public function consent(int $houseId, HouseUser $actor, ?\DateTime $now = null): array {
		$now ??= new \DateTime();
		return $this->transactions->run(function () use ($houseId, $actor, $now): array {
			// FIRST lock of the documented order: the house row, then the
			// membership row — consent belongs to the ACTIVE membership, so
			// the fresh row state decides.
			$house = $this->houseMapper->findForUpdate($houseId);
			$locked = $this->houseUserMapper->findForUpdate((int)$actor->getId());

			$tz = $this->calendar->getTimeZone($house);
			$monday = $this->nextMonday($now, $tz);
			// The generation watermark lives on the locked house row (consent
			// states are resettable — the max-row heuristic cannot survive a
			// withdrawal, the watermark can).
			$generation = $house->getRankingGenerationSeq() + 1;
			$house->setRankingGenerationSeq($generation);
			$this->houseMapper->update($house);

			// In-place consent (Q-076-03 A): the singular row carries both
			// the consent block and the delivery preferences.
			$pref = $this->prefMapper->findByHouseAndUser($houseId, (int)$locked->getId());
			if ($pref === null) {
				// The delivery fields are written with their defaults: a row
				// created by consent must not switch the animation off.
				$pref = MemberPreference::createFor($houseId, (int)$locked->getId(), $now);
				$created = true;
			} else {
				$pref->setVersion($pref->getVersion() + 1);
				$created = false;
			}
			$pref->setRankingConsentGeneration($generation);
			// The house-local day of that Monday, whatever UTC's day is (D-092-90).
			$pref->setRankingEffectiveMonday(new \DateTime($this->calendar->dayKey($monday, $tz), new \DateTimeZone('UTC')));
			$pref->setRankingSavedZone($tz->getName());
			$pref->setUpdatedAt($now);
			$pref = $created ? $this->prefMapper->insertOrGet($pref) : $this->prefMapper->update($pref);

			return [
				'state' => 'pending',
				'generation' => (int)$pref->getRankingConsentGeneration(),
				'effectiveMonday' => $pref->effectiveMondayKey(),
			];
		});
	}

	/**
	 * Withdraw the calling membership's ranking consent. Removes the
	 * member from the visible ranking immediately and invalidates the
	 * generation (re-consent starts a fresh generation at the next full
	 * week). Q-076-03 A: ONLY the consent columns are reset — delivery
	 * preferences survive. Idempotent — withdrawing without consent is a
	 * no-op.
	 */
	public function withdraw(int $houseId, HouseUser $actor): void {
		$this->transactions->run(function () use ($houseId, $actor): void {
			$this->houseMapper->findForUpdate($houseId);
			$locked = $this->houseUserMapper->findForUpdate((int)$actor->getId());
			$this->prefMapper->clearRankingConsentByHouseAndUser($houseId, (int)$locked->getId(), new \DateTime());
		});
	}

	/**
	 * The house-week facts shared by every ranking response. The key is the
	 * house-local Monday.
	 *
	 * @return array{weekKey: string, weekStart: string, weekEnd: string, provisional: bool}
	 */
	private function weekFacts(House $house, \DateTime $now): array {
		$tz = $this->calendar->getTimeZone($house);
		$start = $this->calendar->weekStart($now, $tz);
		$end = (clone $start)->modify('+7 days');
		return [
			'weekKey' => (clone $start)->setTimezone($tz)->format('Y-m-d'),
			'weekStart' => $start->format('c'),
			'weekEnd' => $end->format('c'),
			'provisional' => $now < $end,
		];
	}

	/**
	 * The next Monday 00:00 strictly after `$now`, in the house zone (the
	 * Monday of the FOLLOWING house-local week — a consent never activates
	 * mid-week).
	 */
	private function nextMonday(\DateTime $now, \DateTimeZone $tz): \DateTime {
		$monday = $this->calendar->weekStart($now, $tz);
		return (clone $monday)->modify('+7 days');
	}

	/**
	 * The caller's own consent state: none / pending / effective.
	 *
	 * @param array<int, MemberPreference> $prefs
	 * @return array{state: string, generation: int|null, effectiveMonday: string|null}
	 */
	private function ownState(array $prefs, int $viewerId, \DateTime $now): array {
		$pref = $prefs[$viewerId] ?? null;
		if ($pref === null) {
			return ['state' => 'none', 'generation' => null, 'effectiveMonday' => null];
		}
		if (!$pref->isEffectiveAt($now)) {
			return [
				'state' => 'pending',
				'generation' => (int)$pref->getRankingConsentGeneration(),
				'effectiveMonday' => $pref->effectiveMondayKey(),
			];
		}
		return [
			'state' => 'effective',
			'generation' => (int)$pref->getRankingConsentGeneration(),
			'effectiveMonday' => $pref->effectiveMondayKey(),
		];
	}

	/**
	 * The first week that counts for a member in a period: the period's, or
	 * the effective Monday of the member's current consent generation when
	 * that is later (ADR-015 decision 2, D-092-80).
	 */
	private static function countsFrom(MemberPreference $pref, string $fromKey): string {
		return max($fromKey, (string)$pref->effectiveMondayKey());
	}

	/**
	 * The part of the view that consent decides: the caller's own state, the
	 * ranked entries, the pending members, and whether an included window is
	 * still open.
	 *
	 * @return array{0: array{state: string, generation: int|null, effectiveMonday: string|null}, 1: list<array<string, mixed>>, 2: list<array{houseUserId: int, displayName: string, effectiveMonday: string}>, 3: bool}
	 */
	private function consentedView(House $house, int $houseId, HouseUser $viewer, string $from, string $weekKey, \DateTime $now): array {
		// Key the consent rows by membership id (the mapper returns a
		// list). Ranking-inactive rows (generation 0 — delivery-only
		// preference rows, RF-076-01) never enter the ranking.
		$prefs = [];
		foreach ($this->prefMapper->findByHouseId($houseId) as $pref) {
			if ($pref->getRankingConsentGeneration() > 0) {
				$prefs[(int)$pref->getHouseUserId()] = $pref;
			}
		}
		$members = [];
		foreach ($this->houseUserMapper->findByHouseId($houseId) as $member) {
			$members[(int)$member->getId()] = $member;
		}

		[$ratioFacts, $weekOpen] = $this->ratioFacts($house, $prefs, $members, $from, $weekKey, $now);
		[$scored, $pending] = $this->splitEffective($prefs, $members, $viewer, $now, $ratioFacts, $from);
		return [$this->ownState($prefs, (int)$viewer->getId(), $now), RankingOrder::rank($scored), $pending, $weekOpen];
	}

	/**
	 * Per-member on-time facts of the period over household-public work —
	 * the SAME facts the rhythm and the weekly goal read
	 * ({@see RecognitionFactsService}), read at once for all its weeks: the
	 * work a member is responsible for in the Monday-Sunday house weeks
	 * from the member's first counted week on, kept when a valid on-time
	 * completion carries a share of theirs; an absence is neutral.
	 *
	 * @param array<int, MemberPreference> $prefs
	 * @param array<int, HouseUser> $members
	 * @param string $fromKey The period's first Monday
	 * @param string $weekKey The current week's Monday
	 * @return array{0: array<int, array{eligible: int, onTime: int}>, 1: bool} membership id => facts, and whether any included window is still open
	 */
	private function ratioFacts(House $house, array $prefs, array $members, string $fromKey, string $weekKey, \DateTime $now): array {
		$facts = array_fill_keys(array_keys($prefs), ['eligible' => 0, 'onTime' => 0]);
		$walletToMember = self::walletToMember($members);
		if ($facts === [] || $walletToMember === []) {
			return [$facts, false];
		}

		$countsFrom = array_map(static fn (MemberPreference $pref): string => self::countsFrom($pref, $fromKey), $prefs);
		$periodFacts = $this->recognitionFacts->factsForWeeks($house, $fromKey, $weekKey, $now);
		// A stored occurrence carries its visibility frozen at agreement
		// time; a cycle is public while its definition is (D-092-91).
		$public = $this->recognitionFacts->publicRoomTaskIds((int)$house->getId(), array_values(array_filter(array_map(
			static fn (RecognitionFact $fact): ?int => $fact->roomTaskId,
			$periodFacts
		))));

		$weekOpen = false;
		foreach ($periodFacts as $fact) {
			if ($fact->isPublic ?? isset($public[(int)$fact->roomTaskId])) {
				$weekOpen = $weekOpen || $fact->provisional;
				self::countFact($fact, $walletToMember, $countsFrom, $facts);
			}
		}
		return [$facts, $weekOpen];
	}

	/**
	 * Membership id by wallet id: responsibility is wallet-keyed
	 * (persistent financial identity), the ranking is per membership.
	 *
	 * @param array<int, HouseUser> $members
	 * @return array<int, int>
	 */
	private static function walletToMember(array $members): array {
		$walletToMember = [];
		foreach ($members as $member) {
			if ($member->getWalletId() !== null) {
				$walletToMember[(int)$member->getWalletId()] = (int)$member->getId();
			}
		}
		return $walletToMember;
	}

	/**
	 * Count one fact for each responsible member it counts for. An absence
	 * makes the unkept work neutral, kept work still counts, and a week
	 * before the member's consent never counts.
	 *
	 * @param array<int, int> $walletToMember
	 * @param array<int, string> $countsFrom Membership id => first counted Monday
	 * @param array<int, array{eligible: int, onTime: int}> $facts Counted in place
	 */
	private static function countFact(RecognitionFact $fact, array $walletToMember, array $countsFrom, array &$facts): void {
		foreach ($fact->responsible as $walletId) {
			$houseUserId = $walletToMember[$walletId] ?? null;
			if ($houseUserId === null || !isset($facts[$houseUserId]) || !$fact->countsFor($walletId)
				|| $fact->weekStart < $countsFrom[$houseUserId]) {
				continue;
			}
			$facts[$houseUserId]['eligible']++;
			if ($fact->isKeptBy($walletId)) {
				$facts[$houseUserId]['onTime']++;
			}
		}
	}

	/**
	 * Split consented members into ranked-effective and pending groups. An
	 * effective member whose counted weeks begin after the period does
	 * names that Monday.
	 *
	 * @param array<int, MemberPreference> $prefs
	 * @param array<int, HouseUser> $members
	 * @param array<int, array{eligible: int, onTime: int}> $ratioFacts
	 * @return array{0: list<array{houseUserId: int, displayName: string, eligible: int, onTime: int, isMe: bool, countsFrom: ?string}>, 1: list<array{houseUserId: int, displayName: string, effectiveMonday: string}>}
	 */
	private function splitEffective(array $prefs, array $members, HouseUser $viewer, \DateTime $now, array $ratioFacts, string $fromKey): array {
		$effective = [];
		$pending = [];
		foreach ($prefs as $houseUserId => $pref) {
			$member = $members[$houseUserId] ?? null;
			if ($member === null) {
				continue;
			}
			if (!$pref->isEffectiveAt($now)) {
				$pending[] = [
					'houseUserId' => $houseUserId,
					'displayName' => $member->getDisplayName(),
					'effectiveMonday' => $pref->effectiveMondayKey(),
				];
				continue;
			}
			$fact = $ratioFacts[$houseUserId];
			$countsFrom = self::countsFrom($pref, $fromKey);
			$effective[] = [
				'houseUserId' => $houseUserId,
				'displayName' => $member->getDisplayName(),
				'eligible' => $fact['eligible'],
				'onTime' => $fact['onTime'],
				'isMe' => $houseUserId === (int)$viewer->getId(),
				'countsFrom' => $countsFrom > $fromKey ? $countsFrom : null,
			];
		}
		return [$effective, $pending];
	}
}
