<?php

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Db\Entity;

use OCA\ChoreStrike\Db\Task;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for Task entity
 */
class TaskTest extends TestCase {
	/**
	 * The one energy floor of the completion ledger, a missed cycle and
	 * the live suggestion (RF-091-14).
	 *
	 * @dataProvider energies
	 */
	public function testEnergy_IsTheEnergyCostAndAtLeastOne(int $cost, int $energy): void {
		$task = new Task();
		$task->setEnergyCost($cost);

		self::assertSame($energy, $task->energy());
	}

	/** @return array<string, array{int, int}> */
	public static function energies(): array {
		return ['a cost' => [4, 4], 'the lowest cost' => [1, 1], 'no cost' => [0, 1], 'a negative cost' => [-3, 1]];
	}

	/**
	 * JsonSerialize_ReturnsCorrectArray
	 */
	public function testJsonSerialize_ReturnsCorrectArray(): void {
		$task = new Task();
		$task->setId(1);
		$task->setName('Test Task');
		$task->setDescription('Test Description');
		$task->setEnergyCost(2);
		$task->setPriority(2);
		$task->setFrequencyType('weekly');
		$task->setFrequencyValue(1);
		$task->setEstimatedMinutes(30);
		$task->setCategory('cleaning');
		$task->setScopeType('room');
		$task->setScopeLabel('Kitchen');
		$task->setRecurrenceMode('recurring');
		$task->setIsVoluntary(false);
		$createdAt = new \DateTime('2026-02-24 12:00:00');
		$task->setCreatedAt($createdAt);

		$result = $task->jsonSerialize();

		self::assertEquals(1, $result['id']);
		self::assertEquals('Test Task', $result['name']);
		self::assertEquals('Test Description', $result['description']);
		self::assertEquals(2, $result['energyCost']);
		self::assertEquals('weekly', $result['frequencyType']);
		self::assertEquals($createdAt->format('c'), $result['createdAt']);
	}
}
