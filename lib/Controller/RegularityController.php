<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Controller;

use OCA\ChoreStrike\Exception\ForbiddenException;
use OCA\ChoreStrike\Service\AppLogger;
use OCA\ChoreStrike\Service\AuthorizationService;
use OCA\ChoreStrike\Service\HouseService;
use OCA\ChoreStrike\Service\RegularityService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IL10N;
use OCP\IRequest;

/**
 * API controller for the household statistics (FEAT-UX-058): which tasks
 * get done regularly. Thin endpoint: membership here, the evaluation and
 * the viewer's visibility in {@see RegularityService}.
 */
class RegularityController extends Controller {
	use ControllerLoggingTrait;

	public function __construct(
		IRequest $request,
		private RegularityService $regularity,
		private HouseService $houseService,
		private AuthorizationService $authService,
		private IL10N $l,
		AppLogger $appLogger,
	) {
		parent::__construct('chorestrike', $request);
		$this->initializeControllerLogger($appLogger);
	}

	/**
	 * The closed cycles of the last weeks per task and per category, for
	 * the tasks the calling member may see.
	 *
	 * @NoAdminRequired
	 * @param int $weeks The period: 4 or 12
	 */
	public function index(int $weeks = 4): JSONResponse {
		if (!in_array($weeks, RegularityService::PERIODS, true)) {
			return ControllerErrorFormatter::validation(new \InvalidArgumentException(
				$this->l->t('The period must be %1$s or %2$s weeks', RegularityService::PERIODS)
			));
		}
		try {
			$house = $this->houseService->getOrCreateHouse($this->houseService->getInstanceId());
			$member = $this->authService->assertHouseMember((int)$house->getId());

			return new JSONResponse([
				'success' => true,
				'data' => $this->regularity->forViewer($house, $member, $weeks),
			]);
		} catch (ForbiddenException $e) {
			return ControllerErrorFormatter::forbiddenResponse($e);
		} catch (\Exception $e) {
			$this->logControllerException('index', $e);
			return ControllerErrorFormatter::serverErrorResponse($e, 'REGULARITY_ERROR');
		}
	}
}
