<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Service;

/**
 * The exact-rational order of the ranking (CS-PLAN-070 WP4, ADR-015
 * decision 5): ratios are compared by cross-multiplying the integer counts
 * (no floats), equal ratios share the better rank (standard competition
 * ranks) and carry `tied`, and members without an eligible fact are
 * neutral and unranked, after everyone ranked. Pure.
 */
final class RankingOrder {
	/**
	 * @param list<array{houseUserId: int, displayName: string, eligible: int, onTime: int, isMe: bool, countsFrom: ?string}> $scored
	 * @return list<array{houseUserId: int, displayName: string, eligible: int, onTime: int, neutral: bool, rank: int|null, tied: bool, isMe: bool, countsFrom: ?string}>
	 */
	public static function rank(array $scored): array {
		$ranked = array_values(array_filter($scored, static fn (array $entry): bool => $entry['eligible'] > 0));
		$neutral = array_map(
			static fn (array $entry): array => self::entry($entry, null, false),
			array_values(array_filter($scored, static fn (array $entry): bool => $entry['eligible'] <= 0))
		);

		// onTime_a / eligible_a > onTime_b / eligible_b  ⇔  onTime_a * eligible_b > onTime_b * eligible_a
		usort($ranked, static fn (array $a, array $b): int => $b['onTime'] * $a['eligible'] <=> $a['onTime'] * $b['eligible']);

		$entries = [];
		$previous = null;
		$rank = 0;
		foreach ($ranked as $index => $entry) {
			$tied = $previous !== null
				&& $previous['onTime'] * $entry['eligible'] === $entry['onTime'] * $previous['eligible'];
			if (!$tied) {
				$rank = $index + 1;
			} else {
				// The first member of a tied rank carries the flag too.
				$entries[$index - 1]['tied'] = true;
			}
			$previous = $entry;
			$entries[] = self::entry($entry, $rank, $tied);
		}

		return array_merge($entries, $neutral);
	}

	/**
	 * One entry of the answer; without a rank it is neutral and shows no counts.
	 *
	 * @param array{houseUserId: int, displayName: string, eligible: int, onTime: int, isMe: bool, countsFrom: ?string} $entry
	 * @return array{houseUserId: int, displayName: string, eligible: int, onTime: int, neutral: bool, rank: int|null, tied: bool, isMe: bool, countsFrom: ?string}
	 */
	private static function entry(array $entry, ?int $rank, bool $tied): array {
		return [
			'houseUserId' => $entry['houseUserId'],
			'displayName' => $entry['displayName'],
			'eligible' => $rank === null ? 0 : $entry['eligible'],
			'onTime' => $rank === null ? 0 : $entry['onTime'],
			'neutral' => $rank === null,
			'rank' => $rank,
			'tied' => $tied,
			'isMe' => $entry['isMe'],
			'countsFrom' => $entry['countsFrom'],
		];
	}
}
