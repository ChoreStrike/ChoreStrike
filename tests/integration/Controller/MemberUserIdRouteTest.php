<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration\Controller;

use OCA\ChoreStrike\Db\HouseUserMapper;
use OCA\ChoreStrike\Service\ArcadeAccessService;
use OCA\ChoreStrike\Service\ArcadeStartPointStore;
use OCA\ChoreStrike\Service\CoinMultiplierService;
use OCA\ChoreStrike\Service\SchedulingService;
use OCA\ChoreStrike\Tests\Integration\IntegrationTestCase;
use OCP\App\IAppManager;
use OCP\IURLGenerator;
use OCP\Route\IRouter;
use Symfony\Component\Routing\Exception\InvalidParameterException;
use Symfony\Component\Routing\Exception\ResourceNotFoundException;
use Symfony\Component\Routing\RequestContext;

/**
 * BUG-API-002: the three routes that name a member in their path take
 * every character Nextcloud allows in a user ID — here a space and an
 * apostrophe — through the real router, and the services behind them find
 * that member in the caller's house.
 */
class MemberUserIdRouteTest extends IntegrationTestCase {
	private const OWNER = 'mur_owner';
	private const MEMBER = "mur o'neil x";
	private const ENCODED = 'mur%20o%27neil%20x';

	protected function setUp(): void {
		parent::setUp();
		// Nextcloud reads the routes of a loaded app only; a request loads it first.
		\OC::$server->get(IAppManager::class)->loadApp('chorestrike');
	}

	protected function tearDown(): void {
		\OC::$server->get(ArcadeStartPointStore::class)->forget(self::MEMBER);
		parent::tearDown();
	}

	/**
	 * Match a path as a request with the given verb does. The router of a
	 * test process matches as a GET request, which none of these routes is.
	 *
	 * @return array<string, mixed>
	 */
	private function matchAs(string $verb, string $path): array {
		$router = \OC::$server->get(IRouter::class);
		$context = new \ReflectionProperty($router, 'context');
		$processContext = $context->getValue($router);
		self::assertInstanceOf(RequestContext::class, $processContext);
		$router->setContext((clone $processContext)->setMethod($verb));
		try {
			return $router->findMatchingRoute('/apps/chorestrike' . $path);
		} finally {
			$router->setContext($processContext);
		}
	}

	/** @dataProvider memberRouteProvider */
	public function testRoute_TakesASpaceAndAnApostrophe(string $route, string $verb, string $path): void {
		$url = \OC::$server->get(IURLGenerator::class)->linkToRoute($route, ['userId' => self::MEMBER]);
		self::assertStringEndsWith(str_replace('{userId}', self::ENCODED, $path), $url, 'the requirement accepts the user ID');

		$match = $this->matchAs($verb, str_replace('{userId}', self::ENCODED, $path));

		self::assertSame(self::MEMBER, $match['userId'], 'the router hands the decoded user ID to the controller');
		self::assertSame(strtolower($route), $match['_route'], 'Nextcloud registers route names in lower case');
	}

	/** @dataProvider memberRouteProvider */
	public function testRoute_KeepsTheUserIdInsideItsPathSegment(string $route, string $verb, string $path): void {
		try {
			$this->matchAs($verb, str_replace('{userId}', 'a%2Fb', $path));
			self::fail('a slash never belongs to a user ID');
		} catch (ResourceNotFoundException) {
			$this->addToAssertionCount(1);
		}

		$this->expectException(InvalidParameterException::class);
		\OC::$server->get(IURLGenerator::class)->linkToRoute($route, ['userId' => 'a/b']);
	}

	/**
	 * Review of CS-PLAN-092 WP-E: no user ID starts or ends with a space,
	 * and MariaDB would compare such a value as equal to the stored one.
	 *
	 * @dataProvider memberRouteProvider
	 */
	public function testRoute_RefusesASpaceAtEitherEnd(string $route, string $verb, string $path): void {
		foreach (['%20mur', 'mur%20', '%20'] as $padded) {
			try {
				$this->matchAs($verb, str_replace('{userId}', $padded, $path));
				self::fail('matched ' . $padded);
			} catch (ResourceNotFoundException) {
				$this->addToAssertionCount(1);
			}
		}
		self::assertSame('m', $this->matchAs($verb, str_replace('{userId}', 'm', $path))['userId'], 'one character is a user ID');

		$this->expectException(InvalidParameterException::class);
		\OC::$server->get(IURLGenerator::class)->linkToRoute($route, ['userId' => 'mur ']);
	}

	/** @return array<string, array{string, string, string}> */
	public static function memberRouteProvider(): array {
		return [
			'planning of a member' => ['chorestrike.scheduling.updateMemberAvailability', 'PUT', '/api/v1/scheduling/members/{userId}'],
			'arcade reset' => ['chorestrike.arcadeSettings.resetMember', 'POST', '/api/v1/house/members/{userId}/arcade-reset'],
			'coin factor' => ['chorestrike.coinMultiplier.setFactor', 'PUT', '/api/v1/house/members/{userId}/coin-factor'],
		];
	}

	public function testOwner_EditsResetsAndRewardsSuchAMember(): void {
		$houseId = $this->createHouse(self::OWNER);
		$this->addHouseMember($houseId, self::MEMBER, "Mur O'Neil", 'child');
		$this->actingAs(self::OWNER);

		\OC::$server->get(SchedulingService::class)->updateMemberAvailabilityByNextcloudUserId($houseId, self::MEMBER, ['maxDailyTasks' => 4]);
		$member = \OC::$server->get(HouseUserMapper::class)->findByHouseAndUser($houseId, self::MEMBER);
		self::assertSame(4, $member->getSchedulingPreferences()['maxDailyTasks'] ?? null);

		$progress = \OC::$server->get(ArcadeAccessService::class)->resetMember($houseId, self::MEMBER);
		self::assertNotNull(array_column($progress, null, 'userId')[self::MEMBER]['resetAt']);

		$wallet = \OC::$server->get(CoinMultiplierService::class)->setFactor($houseId, self::MEMBER, 2, $this->newCommandId());
		self::assertSame(2, $wallet->getCoinFactor());
	}
}
