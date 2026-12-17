<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Controller;

use OCA\ChoreStrike\Controller\RegularityController;
use OCA\ChoreStrike\Db\House;
use OCA\ChoreStrike\Db\HouseUser;
use OCA\ChoreStrike\Exception\ForbiddenException;
use OCA\ChoreStrike\Service\AppLogger;
use OCA\ChoreStrike\Service\AuthorizationService;
use OCA\ChoreStrike\Service\HouseService;
use OCA\ChoreStrike\Service\RegularityService;
use OCP\IL10N;
use OCP\IRequest;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * RegularityController (FEAT-UX-058): a thin endpoint. Membership runs
 * here; the period and the viewer's visibility belong to the service.
 */
class RegularityControllerTest extends TestCase {
	private RegularityController $controller;
	private RegularityService&MockObject $regularity;
	private AuthorizationService&MockObject $authService;
	private AppLogger&MockObject $logger;
	private House $house;

	protected function setUp(): void {
		parent::setUp();
		$this->regularity = $this->createMock(RegularityService::class);
		$this->authService = $this->createMock(AuthorizationService::class);
		$this->logger = $this->createMock(AppLogger::class);
		$this->house = new House();
		$this->house->setId(1);
		$houseService = $this->createMock(HouseService::class);
		$houseService->method('getInstanceId')->willReturn('instance');
		$houseService->method('getOrCreateHouse')->with('instance')->willReturn($this->house);

		$l10n = $this->createMock(IL10N::class);
		$l10n->method('t')->willReturnCallback(static fn (string $text, array $parameters = []): string => vsprintf($text, $parameters));

		$this->controller = new RegularityController($this->createMock(IRequest::class), $this->regularity, $houseService, $this->authService, $l10n, $this->logger);
	}

	public function testIndex_GivesTheMemberTheirEvaluation(): void {
		$member = new HouseUser();
		$member->setId(11);
		$view = ['weeks' => 12, 'from' => '2026-11-24', 'to' => '2026-12-17', 'tasks' => [], 'categories' => []];
		$this->authService->expects($this->once())->method('assertHouseMember')->with(1)->willReturn($member);
		$this->regularity->expects($this->once())->method('forViewer')->with($this->house, $member, 12)->willReturn($view);

		$response = $this->controller->index(12);

		$this->assertSame(200, $response->getStatus());
		$this->assertSame(['success' => true, 'data' => $view], $response->getData());
	}

	public function testIndex_DefaultsToFourWeeks(): void {
		$this->authService->method('assertHouseMember')->willReturn(new HouseUser());
		$this->regularity->expects($this->once())->method('forViewer')->with($this->anything(), $this->anything(), 4)->willReturn([]);

		$this->assertSame(200, $this->controller->index()->getStatus());
	}

	public function testIndex_RefusesANonMemberBeforeAnyRead(): void {
		$this->authService->method('assertHouseMember')->willThrowException(new ForbiddenException('Not a member of this house'));
		$this->regularity->expects($this->never())->method('forViewer');

		$response = $this->controller->index(4);

		$this->assertSame(403, $response->getStatus());
		$this->assertSame('FORBIDDEN', $response->getData()['error']['code']);
	}

	/** Refused at the boundary: nothing is read for a period the evaluation does not offer. */
	public function testIndex_AnUnknownPeriodIsAValidationError(): void {
		$this->authService->expects($this->never())->method('assertHouseMember');
		$this->regularity->expects($this->never())->method('forViewer');

		$response = $this->controller->index(5);

		$this->assertSame(400, $response->getStatus());
		$this->assertSame(['code' => 'VALIDATION_ERROR', 'message' => 'The period must be 4 or 12 weeks'], $response->getData()['error']);
	}

	/** Only the boundary answers 400: an argument error from the read is a failure like any other. */
	public function testIndex_AnArgumentErrorOfTheReadGivesNoDetail(): void {
		$this->authService->method('assertHouseMember')->willReturn(new HouseUser());
		$this->regularity->method('forViewer')->willThrowException(new \InvalidArgumentException('Invalid day key: 2026-13-40'));

		$response = $this->controller->index(4);

		$this->assertSame(500, $response->getStatus());
		$this->assertStringNotContainsString('2026-13-40', $response->getData()['error']['message']);
	}

	public function testIndex_AFailureIsLoggedAndGivesNoDetail(): void {
		$this->authService->method('assertHouseMember')->willReturn(new HouseUser());
		$this->regularity->method('forViewer')->willThrowException(new \RuntimeException('SQLSTATE[42S02]: table gone'));
		$this->logger->expects($this->once())->method('logException')->with('Controller action failed', $this->isInstanceOf(\RuntimeException::class));

		$response = $this->controller->index(4);

		$this->assertSame(500, $response->getStatus());
		$this->assertSame('REGULARITY_ERROR', $response->getData()['error']['code']);
		$this->assertStringNotContainsString('SQLSTATE', $response->getData()['error']['message']);
	}
}
