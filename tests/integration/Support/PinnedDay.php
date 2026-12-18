<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Support;

/**
 * Today in UTC, pinned for the run of one test (TECH-TEST-017).
 *
 * The services read the wall clock, so a test that builds its fixture days
 * from one reading and then completes, corrects and reads would see two
 * different days if it ran across midnight. A test asks for its day here:
 * in the last `MARGIN_SECONDS` of a UTC day the call waits for the next
 * one, so the fixture and every read of the test fall on the same day.
 */
final class PinnedDay {
	/** Longer than any single integration test runs. */
	public const MARGIN_SECONDS = 120;

	/** @param int|null $now Unix time, injectable for the unit test of the wait */
	public static function today(?int $now = null, ?callable $sleep = null): string {
		$now ??= time();
		$wait = self::secondsToWait($now);
		if ($wait > 0) {
			($sleep ?? 'sleep')($wait);
			$now += $wait;
		}
		return gmdate('Y-m-d', $now);
	}

	/** How long a test started at `$now` waits for the next UTC day: 0 outside the margin. */
	public static function secondsToWait(int $now): int {
		$left = 86400 - ($now % 86400);
		return $left <= self::MARGIN_SECONDS ? $left : 0;
	}
}
