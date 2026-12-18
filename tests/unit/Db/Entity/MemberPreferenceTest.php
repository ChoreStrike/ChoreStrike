<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Db\Entity;

use OCA\ChoreStrike\Db\MemberPreference;
use PHPUnit\Framework\TestCase;

/**
 * The effective Monday of a ranking consent (ADR-015 decision 2,
 * CS-PLAN-092 D-092-90): midnight of the house-local Monday, also for a
 * row stored before 0.8.0-alpha.6 with UTC's day of that midnight.
 */
class MemberPreferenceTest extends TestCase {
	private static function consented(?string $storedDay, string $zone = 'Europe/Berlin'): MemberPreference {
		$pref = new MemberPreference();
		$pref->setRankingConsentGeneration(1);
		$pref->setRankingSavedZone($zone);
		$pref->setRankingEffectiveMonday($storedDay === null ? null : new \DateTime($storedDay . ' 00:00:00 UTC'));
		return $pref;
	}

	public function testEffectiveMondayKey_IsTheStoredMonday(): void {
		$this->assertSame('2026-09-28', self::consented('2026-09-28')->effectiveMondayKey());
	}

	public function testEffectiveMondayKey_ReadsTheSundayStoredEastOfUtcAsTheMondayAfter(): void {
		$this->assertSame('2026-09-28', self::consented('2026-09-27')->effectiveMondayKey());
	}

	public function testEffectiveMondayKey_IsNullWithoutAConsent(): void {
		$this->assertNull(self::consented(null)->effectiveMondayKey());
	}

	public function testIsEffectiveAt_BeginsAtMidnightOfTheHouseLocalMonday(): void {
		$pref = self::consented('2026-09-27');

		// Monday 00:00 in Berlin (summer time) is Sunday 22:00 UTC.
		$this->assertFalse($pref->isEffectiveAt(new \DateTime('2026-09-27 12:00:00 UTC')));
		$this->assertFalse($pref->isEffectiveAt(new \DateTime('2026-09-27 21:59:59 UTC')));
		$this->assertTrue($pref->isEffectiveAt(new \DateTime('2026-09-27 22:00:00 UTC')));
	}

	public function testIsEffectiveAt_WestOfUtc_KeepsTheStoredMonday(): void {
		$pref = self::consented('2026-09-28', 'America/New_York');

		// Monday 00:00 in New York (summer time) is Monday 04:00 UTC.
		$this->assertFalse($pref->isEffectiveAt(new \DateTime('2026-09-28 03:59:59 UTC')));
		$this->assertTrue($pref->isEffectiveAt(new \DateTime('2026-09-28 04:00:00 UTC')));
	}
}
