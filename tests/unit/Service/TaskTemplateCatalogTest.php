<?php

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCA\ChoreStrike\Service\TaskCategoryService;
use OCA\ChoreStrike\Service\TemplateService;
use PHPUnit\Framework\TestCase;

/**
 * The invariants of the shipped template catalog (FEAT-UX-043, CS-PLAN-092
 * WP-C): Putzteufel is a strict superset of Putzmuffel with the same or a
 * shorter rhythm, every template has a home (room types or a topic), and
 * every catalog text has German copy.
 */
class TaskTemplateCatalogTest extends TestCase {
	private const ROOT = __DIR__ . '/../../..';
	private const DAYS = ['daily' => 1, 'weekly' => 7, 'monthly' => 30];

	/** @var array<int, array<string, mixed>> */
	private array $templates;
	/** @var array<int, array<string, mixed>> */
	private array $topics;
	/** @var array<int, array<string, mixed>> */
	private array $roomTypes;

	protected function setUp(): void {
		parent::setUp();
		$catalog = self::read('lib/Templates/TaskTemplates.json');
		$this->templates = $catalog['templates'];
		$this->topics = $catalog['topics'];
		$this->roomTypes = self::read('lib/Templates/RoomTypes.json')['roomTypes'];
	}

	/** @return array<string, mixed> */
	private static function read(string $path): array {
		return json_decode((string)file_get_contents(self::ROOT . '/' . $path), true, 512, JSON_THROW_ON_ERROR);
	}

	/** @param array<string, mixed> $level */
	private static function intervalDays(array $level): int {
		return self::DAYS[$level['frequencyType']] * $level['frequencyValue'];
	}

	public function testEveryTemplate_HasAUniqueIdAndValidFields(): void {
		$ids = array_column($this->templates, 'id');
		$this->assertSame($ids, array_values(array_unique($ids)));

		foreach ($this->templates as $template) {
			$id = $template['id'];
			$this->assertMatchesRegularExpression('/^[a-z]+(_[a-z]+)+$/', $id);
			foreach (['name', 'description', 'instructions'] as $field) {
				$this->assertNotSame('', trim((string)$template[$field]), "$id.$field");
			}
			$this->assertContains($template['category'], TaskCategoryService::DEFAULT_KEYS, "$id.category");
			$this->assertContains($template['energyCost'], [1, 2, 3, 4, 5], "$id.energyCost");
			$this->assertContains($template['priority'], [1, 2, 3], "$id.priority");
			foreach (array_filter($template['levels']) as $name => $level) {
				$this->assertContains($name, TemplateService::LEVELS, $id);
				$this->assertArrayHasKey($level['frequencyType'], self::DAYS, "$id.$name");
				$this->assertGreaterThanOrEqual(1, $level['frequencyValue'], "$id.$name");
				$this->assertGreaterThanOrEqual(1, $level['estimatedMinutes'], "$id.$name");
			}
		}
	}

	public function testPutzteufel_IsAStrictSupersetWithTheSameOrAShorterRhythm(): void {
		$relaxed = 0;
		foreach ($this->templates as $template) {
			$id = $template['id'];
			$this->assertSame(TemplateService::LEVELS, array_keys($template['levels']), $id);
			$thorough = $template['levels'][TemplateService::LEVEL_PUTZTEUFEL];
			$this->assertIsArray($thorough, "$id is missing from Putzteufel");

			$easy = $template['levels'][TemplateService::LEVEL_PUTZMUFFEL];
			if ($easy === null) {
				continue;
			}
			$relaxed++;
			$this->assertLessThanOrEqual(self::intervalDays($easy), self::intervalDays($thorough), "$id comes more often in Putzmuffel");
			$this->assertLessThanOrEqual($thorough['estimatedMinutes'], $easy['estimatedMinutes'], "$id takes longer in Putzmuffel");
		}

		$this->assertLessThan(count($this->templates), $relaxed, 'Putzteufel has no task of its own');
	}

	public function testEveryTemplate_BelongsToKnownRoomTypesOrAKnownTopic(): void {
		$roomTypeIds = array_column($this->roomTypes, 'id');
		$topicIds = array_column($this->topics, 'id');
		$this->assertSame($topicIds, array_values(array_unique($topicIds)));
		$this->assertSame([], array_intersect($topicIds, $roomTypeIds), 'A topic is no room type');

		foreach ($this->templates as $template) {
			$this->assertSame([], array_diff($template['roomTypes'], $roomTypeIds), $template['id']);
			if (isset($template['topic'])) {
				$this->assertContains($template['topic'], $topicIds, $template['id']);
			}
			$this->assertTrue($template['roomTypes'] !== [] || isset($template['topic']), $template['id'] . ' has no home');
		}
	}

	public function testRoomTypes_ListExactlyTheirTemplatesInCatalogOrder(): void {
		foreach ($this->roomTypes as $roomType) {
			$expected = array_column(array_filter(
				$this->templates,
				static fn (array $template): bool => in_array($roomType['id'], $template['roomTypes'], true)
			), 'id');

			$this->assertSame($expected, $roomType['templateIds'], $roomType['id']);
		}
	}

	public function testEveryRoomTypeAndTopic_OffersTemplatesAtBothLevels(): void {
		$groups = [];
		foreach ($this->roomTypes as $roomType) {
			$groups[$roomType['id']] = static fn (array $template): bool => in_array($roomType['id'], $template['roomTypes'], true);
		}
		foreach ($this->topics as $topic) {
			$groups[$topic['id']] = static fn (array $template): bool => ($template['topic'] ?? null) === $topic['id'];
		}

		foreach ($groups as $id => $belongs) {
			$members = array_filter($this->templates, $belongs);
			$this->assertNotSame([], $members, $id);
			$this->assertNotSame([], array_filter($members, static fn (array $template): bool => $template['levels'][TemplateService::LEVEL_PUTZMUFFEL] !== null), "$id has nothing in Putzmuffel");
		}
	}

	public function testEveryCatalogText_HasGermanCopy(): void {
		$german = self::read('l10n/de.json')['translations'];
		$texts = array_merge(array_column($this->topics, 'name'), array_column($this->roomTypes, 'defaultName'));
		foreach ($this->templates as $template) {
			array_push($texts, $template['name'], $template['description'], $template['instructions']);
		}

		foreach (array_unique($texts) as $text) {
			$this->assertNotSame('', trim((string)($german[$text] ?? '')), "No German copy for: $text");
		}
	}
}
