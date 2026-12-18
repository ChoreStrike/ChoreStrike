<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Support;

use PHPUnit\Framework\TestCase;

/** TECH-TEST-017: a test that starts just before midnight UTC takes the next day as its own. */
class PinnedDayTest extends TestCase {
	private const NOON = 1766059200; // 2025-12-18 12:00:00 UTC

	public function testInsideTheDay_TakesTodayWithoutWaiting(): void {
		$slept = [];
		self::assertSame('2025-12-18', PinnedDay::today(self::NOON, function (int $seconds) use (&$slept): void {
			$slept[] = $seconds;
		}));
		self::assertSame([], $slept);
	}

	public function testInTheMarginBeforeMidnight_WaitsForTheNextDay(): void {
		$slept = [];
		$lastMinute = self::NOON + 12 * 3600 - 60;

		$day = PinnedDay::today($lastMinute, function (int $seconds) use (&$slept): void {
			$slept[] = $seconds;
		});

		self::assertSame('2025-12-19', $day);
		self::assertSame([60], $slept);
	}

	public function testTheMarginEndsExactly(): void {
		$midnight = self::NOON + 12 * 3600;
		self::assertSame(0, PinnedDay::secondsToWait($midnight - PinnedDay::MARGIN_SECONDS - 1));
		self::assertSame(PinnedDay::MARGIN_SECONDS, PinnedDay::secondsToWait($midnight - PinnedDay::MARGIN_SECONDS));
		self::assertSame(0, PinnedDay::secondsToWait($midnight), 'at midnight the new day has begun');
	}
}
