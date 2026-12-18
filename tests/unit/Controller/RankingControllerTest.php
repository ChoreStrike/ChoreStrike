<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Controller;

use OCA\ChoreStrike\Controller\RankingController;
use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\HouseUser;
use OCA\ChoreStrike\Service\AuthorizationService;
use OCA\ChoreStrike\Service\HouseService;
use OCA\ChoreStrike\Service\RankingService;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for RankingController (CS-PLAN-070 WP4): thin endpoint —
 * membership gates run here, the ranking authority is RankingService.
 */
class RankingControllerTest extends TestCase {
	private RankingController $controller;
	private $rankingService;
	private $houseService;
	private $authService;

	protected function setUp(): void {
		parent::setUp();
		$this->rankingService = $this->createMock(RankingService::class);
		$this->houseService = $this->createMock(HouseService::class);
		$this->authService = $this->createMock(AuthorizationService::class);

		$this->controller = new RankingController(
			$this->createMock(IRequest::class),
			$this->rankingService,
			$this->houseService,
			$this->authService,
			$this->createIdentityL10n(),
			$this->createMock(\OCA\ChoreStrike\Service\AppLogger::class)
		);
	}

	private function createIdentityL10n(): \OCP\IL10N {
		$l10n = $this->createMock(\OCP\IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text, array $parameters = []): string => vsprintf($text, $parameters));
		return $l10n;
	}

	private function member(int $id): HouseUser {
		$member = new HouseUser();
		$member->setId($id);
		$member->setNextcloudUserId('nc-' . $id);
		return $member;
	}

	private function house(): House {
		$house = new House();
		$house->setId(1);
		return $house;
	}

	public function testIndex_ReturnsTheConsentFilteredView(): void {
		$viewer = $this->member(11);
		$view = [
			'rankingEnabled' => true,
			'weeks' => 1,
			'from' => '2026-09-21',
			'week' => ['weekKey' => '2026-09-21', 'weekStart' => '', 'weekEnd' => '', 'provisional' => true],
			'me' => ['state' => 'effective', 'generation' => 2, 'effectiveMonday' => '2026-09-14'],
			'entries' => [['houseUserId' => 11, 'displayName' => 'Alice', 'eligible' => 3, 'onTime' => 2, 'neutral' => false, 'rank' => 1, 'tied' => false, 'isMe' => true, 'countsFrom' => null]],
			'pending' => [],
		];

		$this->houseService->method('getInstanceId')->willReturn('instance-1');
		$this->houseService->method('getOrCreateHouse')->willReturn($this->house());
		$this->authService->method('assertHouseMember')->willReturn($viewer);
		$this->rankingService->expects($this->once())
			->method('getRankingView')
			->with(1, $viewer, 1)
			->willReturn($view);

		// Without a period the answer is the current week's, as before (D-092-80).
		$response = $this->controller->index();

		$this->assertEquals(200, $response->getStatus());
		$data = $response->getData();
		$this->assertTrue($data['success']);
		$this->assertSame($view, $data['data']);
	}

	public function testConsent_DelegatesTheSelfOnlyMutation(): void {
		$viewer = $this->member(11);
		$this->houseService->method('getInstanceId')->willReturn('instance-1');
		$this->houseService->method('getOrCreateHouse')->willReturn($this->house());
		$this->authService->method('assertHouseMember')->willReturn($viewer);
		$this->rankingService->expects($this->once())
			->method('consent')
			->with(1, $viewer)
			->willReturn(['state' => 'pending', 'generation' => 3, 'effectiveMonday' => '2026-09-28']);

		$response = $this->controller->consent();

		$this->assertEquals(200, $response->getStatus());
		$data = $response->getData();
		$this->assertTrue($data['success']);
		$this->assertSame('pending', $data['data']['state']);
	}

	public function testWithdraw_DelegatesTheSelfOnlyMutation(): void {
		$viewer = $this->member(11);
		$this->houseService->method('getInstanceId')->willReturn('instance-1');
		$this->houseService->method('getOrCreateHouse')->willReturn($this->house());
		$this->authService->method('assertHouseMember')->willReturn($viewer);
		$this->rankingService->expects($this->once())
			->method('withdraw')
			->with(1, $viewer);

		$response = $this->controller->withdraw();

		$this->assertEquals(200, $response->getStatus());
		$data = $response->getData();
		$this->assertTrue($data['success']);
		$this->assertSame('none', $data['data']['state']);
	}

	public function testIndex_NonMember_IsForbidden(): void {
		$this->houseService->method('getInstanceId')->willReturn('instance-1');
		$this->houseService->method('getOrCreateHouse')->willReturn($this->house());
		$this->authService->method('assertHouseMember')
			->willThrowException(new \OCA\ChoreStrike\Exception\ForbiddenException('Not a member'));

		$response = $this->controller->index();

		$this->assertEquals(403, $response->getStatus());
	}

	/** FEAT-UX-060 (D-092-80): the longer periods reach the service as asked. */
	public function testIndex_PassesThePeriod(): void {
		$viewer = $this->member(11);
		$this->houseService->method('getInstanceId')->willReturn('instance-1');
		$this->houseService->method('getOrCreateHouse')->willReturn($this->house());
		$this->authService->method('assertHouseMember')->willReturn($viewer);
		$this->rankingService->expects($this->exactly(2))
			->method('getRankingView')
			->willReturnCallback(static fn (int $houseId, HouseUser $member, int $weeks): array => ['weeks' => $weeks]);

		$this->assertSame(['weeks' => 4], $this->controller->index(4)->getData()['data']);
		$this->assertSame(['weeks' => 12], $this->controller->index(12)->getData()['data']);
	}

	/** Refused at the boundary: nothing is read for a period the ranking does not offer. */
	public function testIndex_AnUnknownPeriodIsAValidationError(): void {
		$this->authService->expects($this->never())->method('assertHouseMember');
		$this->rankingService->expects($this->never())->method('getRankingView');

		foreach ([0, 2, 5, 52, -4] as $weeks) {
			$response = $this->controller->index($weeks);

			$this->assertSame(400, $response->getStatus());
			$this->assertSame(['code' => 'VALIDATION_ERROR', 'message' => 'The period must be 1, 4 or 12 weeks'], $response->getData()['error']);
		}
	}
}
