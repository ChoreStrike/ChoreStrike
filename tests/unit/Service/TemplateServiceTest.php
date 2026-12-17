<?php

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCA\ChoreStrike\Service\TemplateService;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the v2 room-type-based TemplateService.
 */
class TemplateServiceTest extends TestCase {
	private TemplateService $service;
	private IL10N $l10n;

	protected function setUp(): void {
		parent::setUp();

		$this->l10n = $this->createMock(IL10N::class);
		// t() is the identity function for tests; the catalog ships English
		// source text so this mirrors the untranslated (en) path exactly.
		$this->l10n->method('t')->willReturnCallback(fn ($text) => $text);

		$taskCategories = $this->createMock(\OCA\ChoreStrike\Service\TaskCategoryService::class);
		$taskCategories->method('isKnown')->willReturnCallback(static fn (string $key): bool => in_array($key, \OCA\ChoreStrike\Service\TaskCategoryService::DEFAULT_KEYS, true));
		$taskCategories->method('keyOrOther')->willReturnCallback(static fn (string $key): string => in_array($key, \OCA\ChoreStrike\Service\TaskCategoryService::DEFAULT_KEYS, true) ? $key : 'other');
		$taskCategories->method('getList')->willReturn(['revision' => 0, 'items' => array_map(static fn (string $key): array => ['key' => $key, 'label' => null], \OCA\ChoreStrike\Service\TaskCategoryService::DEFAULT_KEYS)]);
		$this->service = new TemplateService($this->l10n, $taskCategories);

		$this->injectProperty('templatesCache', self::FIXTURE_TEMPLATES);
		$this->injectProperty('templatesById', null);
		$this->injectProperty('roomTypesCache', self::FIXTURE_ROOM_TYPES);
		$this->injectProperty('topicsCache', self::FIXTURE_TOPICS);
	}

	private function injectProperty(string $name, $value): void {
		$ref = new \ReflectionProperty(TemplateService::class, $name);
		$ref->setAccessible(true);
		$ref->setValue($this->service, $value);
	}

	private const FIXTURE_ROOM_TYPES = [
		['id' => 'kitchen', 'defaultName' => 'Kitchen', 'icon' => 'Utensils', 'templateIds' => ['kitchen_counters', 'shared_dust']],
		['id' => 'bathroom', 'defaultName' => 'Bathroom', 'icon' => 'Bath', 'templateIds' => ['bathroom_toilet']],
		['id' => 'household', 'defaultName' => 'Household & Co.', 'icon' => 'WashingMachine', 'templateIds' => ['household_trash']],
	];

	private const FIXTURE_TOPICS = [
		['id' => 'pets', 'name' => 'Pets'],
	];

	private const FIXTURE_TEMPLATES = [
		[
			'id' => 'kitchen_counters',
			'name' => 'Wipe kitchen counters',
			'description' => 'Clear and wipe down the countertops.',
			'instructions' => 'Spray and wipe.',
			'category' => 'cleaning',
			'energyCost' => 1,
			'priority' => 3,
			'roomTypes' => ['kitchen'],
			'levels' => [
				'putzteufel' => ['frequencyType' => 'daily', 'frequencyValue' => 1, 'estimatedMinutes' => 10],
				'putzmuffel' => null,
			],
			'tags' => ['daily', 'hygiene'],
		],
		[
			'id' => 'shared_dust',
			'name' => 'Dust surfaces',
			'description' => 'Dust the surfaces.',
			'instructions' => 'Work top to bottom.',
			'category' => 'cleaning',
			'energyCost' => 2,
			'priority' => 2,
			'roomTypes' => ['kitchen', 'living', 'generic'],
			'levels' => [
				'putzteufel' => ['frequencyType' => 'weekly', 'frequencyValue' => 1, 'estimatedMinutes' => 15],
				'putzmuffel' => ['frequencyType' => 'weekly', 'frequencyValue' => 2, 'estimatedMinutes' => 12],
			],
			'tags' => ['weekly', 'dust'],
		],
		[
			'id' => 'bathroom_toilet',
			'name' => 'Clean toilet',
			'description' => 'Scrub the bowl.',
			'instructions' => 'Scrub and wipe.',
			'category' => 'cleaning',
			'energyCost' => 3,
			'priority' => 3,
			'roomTypes' => ['bathroom'],
			'levels' => [
				'putzteufel' => ['frequencyType' => 'weekly', 'frequencyValue' => 1, 'estimatedMinutes' => 15],
				'putzmuffel' => ['frequencyType' => 'weekly', 'frequencyValue' => 2, 'estimatedMinutes' => 12],
			],
			'tags' => ['weekly', 'hygiene'],
		],
		[
			'id' => 'household_trash',
			'name' => 'Take out all trash',
			'description' => 'Empty the bins.',
			'instructions' => 'Empty and reline.',
			'category' => 'cleaning',
			'energyCost' => 2,
			'priority' => 3,
			'roomTypes' => ['household'],
			'levels' => [
				'putzteufel' => ['frequencyType' => 'weekly', 'frequencyValue' => 1, 'estimatedMinutes' => 15],
				'putzmuffel' => ['frequencyType' => 'weekly', 'frequencyValue' => 1, 'estimatedMinutes' => 15],
			],
			'tags' => ['weekly', 'trash'],
		],
		[
			'id' => 'pets_bowls',
			'name' => 'Wash pet bowls',
			'description' => 'Wash the bowls.',
			'instructions' => 'Wash and refill.',
			'category' => 'cleaning',
			'energyCost' => 1,
			'priority' => 3,
			'roomTypes' => [],
			'topic' => 'pets',
			'levels' => [
				'putzteufel' => ['frequencyType' => 'daily', 'frequencyValue' => 1, 'estimatedMinutes' => 5],
				'putzmuffel' => ['frequencyType' => 'daily', 'frequencyValue' => 2, 'estimatedMinutes' => 5],
			],
			'tags' => ['daily', 'pets'],
		],
	];

	public function testGetCatalog_ReturnsLevelsRoomTypesTopicsAndTemplates(): void {
		$catalog = $this->service->getCatalog();

		$this->assertSame(['levels', 'roomTypes', 'topics', 'templates'], array_keys($catalog));

		$this->assertCount(2, $catalog['levels']);
		$this->assertSame(['putzteufel', 'putzmuffel'], array_column($catalog['levels'], 'id'));
		$this->assertSame([['id' => 'pets', 'name' => 'Pets']], $catalog['topics']);
		$this->assertCount(5, $catalog['templates']);
	}

	public function testGetTopics_AreLocalized(): void {
		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text): string => $text === 'Pets' ? 'Haustiere' : $text);
		$service = new TemplateService($l10n, $this->createMock(\OCA\ChoreStrike\Service\TaskCategoryService::class));
		$ref = new \ReflectionProperty(TemplateService::class, 'topicsCache');
		$ref->setAccessible(true);
		$ref->setValue($service, self::FIXTURE_TOPICS);

		$this->assertSame([['id' => 'pets', 'name' => 'Haustiere']], $service->getTopics());
	}

	public function testGetTopics_ReadTheShippedCatalog(): void {
		$this->injectProperty('topicsCache', null);

		$this->assertSame(['pets', 'plants', 'laundry', 'vehicles'], array_column($this->service->getTopics(), 'id'));
	}

	/** A topic is no room type: no room gets its templates from the setup. */
	public function testTopicTemplate_CarriesItsTopicAndMatchesNoRoomType(): void {
		$byId = array_column($this->service->getCatalog()['templates'], null, 'id');

		$this->assertSame('pets', $byId['pets_bowls']['topic']);
		$this->assertSame([], $byId['pets_bowls']['roomTypes']);
		$this->assertNull($byId['kitchen_counters']['topic']);
		$this->assertFalse($this->service->isValidRoomType('pets'));
		$this->assertSame([], $this->service->getTemplatesForRoomType('pets'));
		foreach (array_column(self::FIXTURE_ROOM_TYPES, 'id') as $roomType) {
			$this->assertNotContains('pets_bowls', array_column($this->service->getTemplatesForRoomType($roomType), 'id'));
		}
	}

	public function testMaterializeTemplate_OfATopic_UsesTheLevelRhythm(): void {
		$payload = $this->service->materializeTemplate('pets_bowls', TemplateService::LEVEL_PUTZMUFFEL);

		$this->assertSame('daily', $payload['frequencyType']);
		$this->assertSame(2, $payload['frequencyValue']);
	}

	public function testGetRoomTypes_AreLocalizedAndCarryTemplateIds(): void {
		$roomTypes = $this->service->getRoomTypes();

		$this->assertCount(3, $roomTypes);
		$kitchen = $roomTypes[0];
		$this->assertSame('kitchen', $kitchen['id']);
		$this->assertSame('Kitchen', $kitchen['defaultName']);
		$this->assertSame('Utensils', $kitchen['icon']);
		$this->assertSame(['kitchen_counters', 'shared_dust'], $kitchen['templateIds']);
	}

	public function testIsValidRoomType(): void {
		$this->assertTrue($this->service->isValidRoomType('kitchen'));
		$this->assertFalse($this->service->isValidRoomType('dungeon'));
	}

	public function testGetTemplatesForRoomType_IsMultiValued(): void {
		// shared_dust lists both kitchen and living — both must match.
		$kitchen = $this->service->getTemplatesForRoomType('kitchen');
		$ids = array_column($kitchen, 'id');

		$this->assertContains('kitchen_counters', $ids);
		$this->assertContains('shared_dust', $ids);
		$this->assertNotContains('household_trash', $ids);
	}

	public function testGetTemplatesForRoomType_LivingMatchesSharedTemplate(): void {
		$living = $this->service->getTemplatesForRoomType('living');

		$this->assertSame(['shared_dust'], array_column($living, 'id'));
	}

	public function testGetTemplatesForRoomType_UnknownType_ReturnsEmpty(): void {
		$this->assertSame([], $this->service->getTemplatesForRoomType('dungeon'));
	}

	public function testMaterializeTemplate_Putzteufel_UsesStandardFrequency(): void {
		$payload = $this->service->materializeTemplate('kitchen_counters', TemplateService::LEVEL_PUTZTEUFEL);

		$this->assertSame('Wipe kitchen counters', $payload['name']);
		$this->assertSame('daily', $payload['frequencyType']);
		$this->assertSame(1, $payload['frequencyValue']);
		$this->assertSame(10, $payload['estimatedMinutes']);
		$this->assertSame(1, $payload['energyCost']);
		$this->assertSame('room', $payload['scopeType']);
		$this->assertSame('dynamic', $payload['schedulingMode']);
	}

	/**
	 * CS-PLAN-090 WP-I (D-090-65): a template keeps its key while the
	 * household lists it and falls back to *Other* once it was deleted.
	 */
	public function testMaterializeTemplate_CategoryFollowsTheHouseholdList(): void {
		$this->assertSame('cleaning', $this->service->materializeTemplate('kitchen_counters', TemplateService::LEVEL_PUTZTEUFEL)['category']);

		$withoutCleaning = $this->createMock(\OCA\ChoreStrike\Service\TaskCategoryService::class);
		$withoutCleaning->method('keyOrOther')->willReturnCallback(static fn (string $key): string => $key === 'cleaning' ? 'other' : $key);
		$this->service = new TemplateService($this->l10n, $withoutCleaning);
		$this->injectProperty('templatesCache', self::FIXTURE_TEMPLATES);
		$this->injectProperty('roomTypesCache', self::FIXTURE_ROOM_TYPES);

		$this->assertSame('other', $this->service->materializeTemplate('kitchen_counters', TemplateService::LEVEL_PUTZTEUFEL)['category']);
	}

	public function testMaterializeTemplate_Putmuffel_UsesRelaxedFrequency(): void {
		$payload = $this->service->materializeTemplate('shared_dust', TemplateService::LEVEL_PUTZMUFFEL);

		// Putzmuffel roughly halves the frequency and shortens the time.
		$this->assertSame('weekly', $payload['frequencyType']);
		$this->assertSame(2, $payload['frequencyValue']);
		$this->assertSame(12, $payload['estimatedMinutes']);
	}

	public function testMaterializeTemplate_LevelExclusiveNull_Throws(): void {
		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage('not available for level');

		// kitchen_counters has putzmuffel === null.
		$this->service->materializeTemplate('kitchen_counters', TemplateService::LEVEL_PUTZMUFFEL);
	}

	public function testMaterializeTemplate_UnknownTemplate_Throws(): void {
		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage('Template not found');

		$this->service->materializeTemplate('nope', TemplateService::LEVEL_PUTZTEUFEL);
	}

	public function testMaterializeTemplate_InvalidLevel_Throws(): void {
		$this->expectException(\InvalidArgumentException::class);
		$this->expectExceptionMessage('Invalid cleaning level');

		$this->service->materializeTemplate('shared_dust', 'gammypuss');
	}

	public function testMaterializeTemplate_OverridesApplied(): void {
		$payload = $this->service->materializeTemplate(
			'shared_dust',
			TemplateService::LEVEL_PUTZTEUFEL,
			[
				'name' => 'My dust task',
				'frequencyValue' => 3,
				'estimatedMinutes' => 20,
				'energyCost' => 4,
			]
		);

		$this->assertSame('My dust task', $payload['name']);
		$this->assertSame(3, $payload['frequencyValue']);
		$this->assertSame(20, $payload['estimatedMinutes']);
		$this->assertSame(4, $payload['energyCost']);
		// Non-overridden fields keep their catalog/level values.
		$this->assertSame('weekly', $payload['frequencyType']);
	}

	public function testMaterializeTemplate_OverridesIgnoreNull(): void {
		$payload = $this->service->materializeTemplate(
			'shared_dust',
			TemplateService::LEVEL_PUTZTEUFEL,
			['name' => null]
		);

		$this->assertSame('Dust surfaces', $payload['name']);
	}

	public function testLocalizedTemplate_NormalizesLevels(): void {
		$catalog = $this->service->getCatalog();
		$kitchen = null;
		foreach ($catalog['templates'] as $template) {
			if ($template['id'] === 'kitchen_counters') {
				$kitchen = $template;
				break;
			}
		}

		$this->assertNotNull($kitchen);
		$this->assertNull($kitchen['levels']['putzmuffel']);
		$this->assertSame('daily', $kitchen['levels']['putzteufel']['frequencyType']);
	}
}
