<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCA\ChoreStrike\Exception\ValidationException;
use OCA\ChoreStrike\Service\AppearanceCatalog;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;

/**
 * The catalog of icons and colours for floors and rooms (CS-PLAN-092 WP-S,
 * FEAT-UX-055, D-092-56): a stored value is one of its keys, never a colour
 * value, and a request is read against it before any write.
 */
class AppearanceCatalogTest extends TestCase {
	private IL10N $l;

	protected function setUp(): void {
		$this->l = $this->createMock(IL10N::class);
		$this->l->method('t')->willReturnArgument(0);
	}

	public function testCatalog_Has33IconsAnd12Colours_EachOnce(): void {
		self::assertCount(33, AppearanceCatalog::ICONS);
		self::assertCount(12, AppearanceCatalog::COLORS);
		self::assertSame(AppearanceCatalog::ICONS, array_values(array_unique(AppearanceCatalog::ICONS)));
		self::assertSame(AppearanceCatalog::COLORS, array_values(array_unique(AppearanceCatalog::COLORS)));
	}

	public function testCatalog_HoldsEveryIconTheRoomTypesStore_AndHome(): void {
		$registry = json_decode((string)file_get_contents(__DIR__ . '/../../../lib/Templates/RoomTypes.json'), true, 16, JSON_THROW_ON_ERROR);

		self::assertNotEmpty($registry['roomTypes']);
		foreach ($registry['roomTypes'] as $roomType) {
			self::assertTrue(AppearanceCatalog::isIcon($roomType['icon']), $roomType['id'] . ' stores an icon the catalog holds');
		}
		self::assertTrue(AppearanceCatalog::isIcon('Home'), 'the icon of a room created without one');
	}

	public function testKeys_AreShortEnoughForTheirColumns(): void {
		foreach (AppearanceCatalog::ICONS as $icon) {
			self::assertLessThanOrEqual(64, strlen($icon));
			self::assertMatchesRegularExpression('/^[A-Za-z0-9]+$/', $icon);
		}
		foreach (AppearanceCatalog::COLORS as $color) {
			self::assertLessThanOrEqual(32, strlen($color));
			self::assertMatchesRegularExpression('/^[a-z]+$/', $color, 'a key, never a colour value');
		}
	}

	/** @dataProvider provideUnknownValues */
	public function testIsIconAndIsColor_RefuseAnythingButAKey(mixed $value): void {
		self::assertFalse(AppearanceCatalog::isIcon($value));
		self::assertFalse(AppearanceCatalog::isColor($value));
	}

	public static function provideUnknownValues(): array {
		return [
			'another case' => ['home'],
			'a colour value' => ['#00679e'],
			'a css fragment' => ['red; background: url(x)'],
			'padded' => [' Home '],
			'empty' => [''],
			'null' => [null],
			'a number' => [3],
			'a list' => [['Home']],
			'true' => [true],
		];
	}

	public function testChanges_LeavesOutWhatWasNotGiven(): void {
		self::assertSame([], AppearanceCatalog::changes($this->l, null, null));
		self::assertSame(['color' => 'teal'], AppearanceCatalog::changes($this->l, null, 'teal'));
		self::assertSame(['icon' => 'Bed'], AppearanceCatalog::changes($this->l, 'Bed', null));
	}

	public function testChanges_ReadsKeysTrimmed_AndTheEmptyValueAsAutomatic(): void {
		self::assertSame(['icon' => 'Bed', 'color' => 'pink'], AppearanceCatalog::changes($this->l, ' Bed ', "pink\n"));
		self::assertSame(['icon' => null, 'color' => null], AppearanceCatalog::changes($this->l, '', '  '));
	}

	public function testChanges_OfARoom_RefusesTheEmptyIcon_ButTakesTheEmptyColour(): void {
		self::assertSame(['icon' => 'Bed', 'color' => null], AppearanceCatalog::changes($this->l, 'Bed', '', true));

		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage('Unknown icon');
		AppearanceCatalog::changes($this->l, '', 'pink', true);
	}

	/** @dataProvider provideRefusedRequests */
	public function testChanges_RefusesAValueTheCatalogDoesNotHold(mixed $icon, mixed $color, string $message): void {
		$this->expectException(ValidationException::class);
		$this->expectExceptionMessage($message);

		AppearanceCatalog::changes($this->l, $icon, $color);
	}

	public static function provideRefusedRequests(): array {
		return [
			'unknown icon' => ['Rocket', null, 'Unknown icon'],
			'icon in another case' => ['bed', 'pink', 'Unknown icon'],
			'icon that is no text' => [['Bed'], null, 'Unknown icon'],
			'unknown colour' => ['Bed', 'neon', 'Unknown colour'],
			'a colour value' => [null, '#ff0000', 'Unknown colour'],
			'a css fragment' => [null, 'red;background:url(x)', 'Unknown colour'],
			'colour that is no text' => [null, 7, 'Unknown colour'],
			'true for a colour' => [null, true, 'Unknown colour'],
		];
	}

	public function testChanges_RefusalIsAnInvalidArgument_SoEveryCuratedCatchSiteAnswers400(): void {
		try {
			AppearanceCatalog::changes($this->l, 'Rocket', null);
			self::fail('An unknown icon was taken');
		} catch (\InvalidArgumentException $e) {
			self::assertInstanceOf(ValidationException::class, $e);
			self::assertStringNotContainsString('Rocket', $e->getMessage(), 'the refusal does not echo the client value');
		}
	}
}
