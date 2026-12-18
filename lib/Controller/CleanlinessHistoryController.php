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
use OCA\ChoreStrike\Service\CleanlinessHistoryService;
use OCA\ChoreStrike\Service\HouseService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IL10N;
use OCP\IRequest;

/**
 * API controller for the cleanliness history (FEAT-UX-058, ADR-025): the
 * values of the house, its floors and its rooms per day. Thin endpoint:
 * membership here, the series in {@see CleanlinessHistoryService}. The
 * history counts the tasks the whole household may see, so every member
 * reads the same.
 */
class CleanlinessHistoryController extends Controller {
	use ControllerLoggingTrait;

	public function __construct(
		IRequest $request,
		private CleanlinessHistoryService $history,
		private HouseService $houseService,
		private AuthorizationService $authService,
		private IL10N $l,
		AppLogger $appLogger,
	) {
		parent::__construct('chorestrike', $request);
		$this->initializeControllerLogger($appLogger);
	}

	/**
	 * The cleanliness of the last weeks, day by day.
	 *
	 * @NoAdminRequired
	 * @param int $weeks The period: 4 or 12
	 */
	public function index(int $weeks = 4): JSONResponse {
		if (!in_array($weeks, CleanlinessHistoryService::PERIODS, true)) {
			return ControllerErrorFormatter::validation(new \InvalidArgumentException(
				$this->l->t('The period must be %1$s or %2$s weeks', CleanlinessHistoryService::PERIODS)
			));
		}
		try {
			$house = $this->houseService->getOrCreateHouse($this->houseService->getInstanceId());
			$this->authService->assertHouseMember((int)$house->getId());

			return new JSONResponse([
				'success' => true,
				'data' => $this->history->forHouse($house, $weeks),
			]);
		} catch (ForbiddenException $e) {
			return ControllerErrorFormatter::forbiddenResponse($e);
		} catch (\Exception $e) {
			$this->logControllerException('index', $e);
			return ControllerErrorFormatter::serverErrorResponse($e, 'CLEANLINESS_HISTORY_ERROR');
		}
	}
}
