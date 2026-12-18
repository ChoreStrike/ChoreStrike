<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\HouseMapper;
use OCA\ChoreStrike\Db\Room;
use OCA\ChoreStrike\Db\RoomDayMapper;
use OCA\ChoreStrike\Db\RoomMapper;
use OCA\ChoreStrike\Service\CalendarService;
use OCA\ChoreStrike\Service\CleanlinessHistoryService;
use OCA\ChoreStrike\Service\RoomCleanliness;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * The rules of the cleanliness history (ADR-025): the pass writes only
 * what differs from the live reading and only for today; the read gives
 * every day of the period, stored days in whole percent and today live.
 * The real database is `CleanlinessHistoryTest`.
 */
class CleanlinessHistoryServiceTest extends TestCase {
	private RoomDayMapper&MockObject $days;
	private RoomCleanliness&MockObject $cleanliness;
	private HouseMapper&MockObject $houseMapper;
	private RoomMapper&MockObject $roomMapper;
	private CleanlinessHistoryService $service;
	private House $house;
	private \DateTimeImmutable $now;

	protected function setUp(): void {
		parent::setUp();
		$this->days = $this->createMock(RoomDayMapper::class);
		$this->cleanliness = $this->createMock(RoomCleanliness::class);
		$this->houseMapper = $this->createMock(HouseMapper::class);
		$this->roomMapper = $this->createMock(RoomMapper::class);
		$calendar = $this->createMock(CalendarService::class);
		$calendar->method('getTimeZone')->willReturn(new \DateTimeZone('Europe/Berlin'));
		$calendar->method('dayKey')->willReturnCallback(CalendarService::dayKeyOf(...));
		$this->service = new CleanlinessHistoryService($this->days, $this->cleanliness, $calendar, $this->houseMapper, $this->roomMapper);
		$this->house = new House();
		$this->house->setId(7);
		// 23:30 UTC is already the 18th in the house's zone.
		$this->now = new \DateTimeImmutable('2026-12-17 23:30:00', new \DateTimeZone('UTC'));
	}

	/** @param array<int, float> $values */
	private function live(array $values): void {
		$this->cleanliness->method('readingsOf')->with($this->house, null, $this->now, false)
			->willReturn(['values' => $values, 'pastDue' => [], 'lastDone' => []]);
	}

	/**
	 * The stored rows from a day on, as the mapper reads them.
	 *
	 * @param array<string, array<int, int>> $byDay
	 * @return list<array{roomId: int, dayKey: string, cleanliness: int}>
	 */
	private static function rows(array $byDay): array {
		$rows = [];
		foreach ($byDay as $day => $values) {
			foreach ($values as $roomId => $value) {
				$rows[] = ['roomId' => $roomId, 'dayKey' => $day, 'cleanliness' => $value];
			}
		}
		return $rows;
	}

	private static function room(int $id, int $floorId): Room {
		$room = new Room();
		$room->setId($id);
		$room->setFloorId($floorId);
		return $room;
	}

	public function testRecord_FirstPassOfTheDay_StoresEveryValueForTheHouseLocalDay(): void {
		$this->live([11 => 37.5, 12 => 200 / 3]);
		$this->days->expects($this->once())->method('findSince')->with(7, '2026-12-18')->willReturn([]);
		$stored = [];
		$this->days->method('store')->willReturnCallback(function (int $houseId, int $roomId, string $day, int $value) use (&$stored): void {
			$stored[] = [$houseId, $roomId, $day, $value];
		});
		$this->days->expects($this->never())->method('deleteRooms');

		$this->assertSame(2, $this->service->record($this->house, $this->now));
		$this->assertSame([[7, 11, '2026-12-18', 3750], [7, 12, '2026-12-18', 6667]], $stored, 'unrounded, in hundredths of a percent');
	}

	public function testRecord_WritesOnlyWhatDiffersFromTheLiveReading(): void {
		$this->live([11 => 37.5, 12 => 100.0]);
		$this->days->method('findSince')->willReturn(self::rows(['2026-12-18' => [11 => 3750, 12 => 5000, 13 => 8000]]));
		// A room with a row of today: replaced in one statement, no insert first.
		$this->days->expects($this->never())->method('store');
		$this->days->expects($this->once())->method('replace')->with(12, '2026-12-18', 10000, $this->now);
		// Room 13 lost its value: its counted tasks ended or fell asleep.
		$this->days->expects($this->once())->method('deleteRooms')->with(7, '2026-12-18', [13])->willReturn(1);

		$this->assertSame(2, $this->service->record($this->house, $this->now));
	}

	public function testRecord_WithoutADifference_WritesNothing(): void {
		$this->live([11 => 37.5]);
		$this->days->method('findSince')->willReturn(self::rows(['2026-12-18' => [11 => 3750]]));
		$this->days->expects($this->never())->method('store');
		$this->days->expects($this->never())->method('replace');
		$this->days->expects($this->never())->method('deleteRooms');

		$this->assertSame(0, $this->service->record($this->house, $this->now));
	}

	public function testRecord_AfterTheZoneMovedWestwards_NeverWritesTheDayThatEnded(): void {
		// The last pass in the old zone already wrote the 19th: the 18th has ended.
		$this->days->method('findSince')->with(7, '2026-12-18')->willReturn(self::rows([
			'2026-12-18' => [11 => 2000],
			'2026-12-19' => [11 => 3750],
		]));
		$this->cleanliness->expects($this->never())->method('readingsOf');
		$this->days->expects($this->never())->method('store');
		$this->days->expects($this->never())->method('replace');
		$this->days->expects($this->never())->method('deleteRooms');

		$this->assertSame(0, $this->service->record($this->house, $this->now));
	}

	public function testRecordForJobs_BeforeAHouseExists_ReadsNothing(): void {
		$this->houseMapper->method('findOneForJobs')->willReturn(null);
		$this->cleanliness->expects($this->never())->method('readingsOf');

		$this->assertSame(0, $this->service->recordForJobs($this->now));
	}

	public function testRecordForJobs_RecordsTheInstancesHousehold(): void {
		$this->houseMapper->method('findOneForJobs')->willReturn($this->house);
		$this->live([11 => 50.0]);
		$this->days->method('findSince')->willReturn([]);
		$this->days->expects($this->once())->method('store')->with(7, 11, '2026-12-18', 5000, $this->now);

		$this->assertSame(1, $this->service->recordForJobs($this->now));
	}

	public function testForHouse_RefusesAnotherPeriod(): void {
		$this->days->expects($this->never())->method('findSince');

		$this->expectException(\InvalidArgumentException::class);
		$this->service->forHouse($this->house, 8, $this->now);
	}

	/** @dataProvider providePeriods */
	public function testForHouse_CoversTheDaysThatEndToday(int $weeks, string $from, int $count): void {
		$this->live([]);
		$this->roomMapper->method('findByHouseId')->willReturn([]);
		$this->days->expects($this->once())->method('findSince')->with(7, $from)->willReturn([]);
		$this->days->expects($this->once())->method('firstDayBefore')->with(7, '2026-12-18')->willReturn(null);

		$view = $this->service->forHouse($this->house, $weeks, $this->now);

		$this->assertSame([$weeks, $from, '2026-12-18', null], [$view['weeks'], $view['from'], $view['to'], $view['firstDay']]);
		$this->assertCount($count, $view['days']);
		$this->assertSame([$from, '2026-12-18'], [$view['days'][0], $view['days'][$count - 1]]);
		$this->assertSame(array_fill(0, $count, null), $view['house'], 'a house without a value has none on any day');
		$this->assertSame([[], []], [$view['floors'], $view['rooms']]);
	}

	/** @return array<string, array{int, string, int}> */
	public static function providePeriods(): array {
		return ['4 weeks' => [4, '2026-11-21', 28], '12 weeks' => [12, '2026-09-26', 84]];
	}

	public function testForHouse_GivesStoredDaysInWholePercentAndTodayLive(): void {
		$this->live([11 => 62.5, 12 => 100.0]);
		$this->roomMapper->method('findByHouseId')->with(7)->willReturn([self::room(11, 1), self::room(12, 1), self::room(13, 2)]);
		$this->days->method('findSince')->willReturn([
			['roomId' => 11, 'dayKey' => '2026-12-16', 'cleanliness' => 4050],
			['roomId' => 12, 'dayKey' => '2026-12-16', 'cleanliness' => 8050],
			// A room deleted since: in the house of that day, on no floor and without a line.
			['roomId' => 99, 'dayKey' => '2026-12-16', 'cleanliness' => 1000],
			// A row of today is not read: today is the live value.
			['roomId' => 11, 'dayKey' => '2026-12-18', 'cleanliness' => 100],
		]);
		// The history began before the period: the chart says nothing about its start.
		$this->days->method('firstDayBefore')->with(7, '2026-12-18')->willReturn('2026-10-02');

		$view = $this->service->forHouse($this->house, 4, $this->now);

		$last = static fn (array $values): array => array_slice($values, -3);
		$this->assertSame('2026-10-02', $view['firstDay']);
		$this->assertSame([44, null, 81], $last($view['house']), '(40.5 + 80.5 + 10) / 3 = 43.67; a day without rows is a gap; (62.5 + 100) / 2 = 81.25');
		$this->assertSame([
			['id' => 1, 'values' => [61, null, 81]],
			['id' => 2, 'values' => [null, null, null]],
		], array_map(static fn (array $floor): array => ['id' => $floor['id'], 'values' => $last($floor['values'])], $view['floors']), '(40.5 + 80.5) / 2 = 60.5 rounds half up');
		$this->assertSame([
			['id' => 11, 'floorId' => 1, 'values' => [41, null, 63]],
			['id' => 12, 'floorId' => 1, 'values' => [81, null, 100]],
			['id' => 13, 'floorId' => 2, 'values' => [null, null, null]],
		], array_map(static fn (array $room): array => ['id' => $room['id'], 'floorId' => $room['floorId'], 'values' => $last($room['values'])], $view['rooms']));
	}
}
