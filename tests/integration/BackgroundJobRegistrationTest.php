<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration;

use OCP\App\IAppManager;
use OCP\BackgroundJob\IJob;
use PHPUnit\Framework\TestCase;

/**
 * RF-092-08: Nextcloud registers the jobs its own parser finds in
 * `appinfo/info.xml`, and ignores an element it does not know without a log
 * entry. So the parsed list, not the file, has to name every job class.
 */
class BackgroundJobRegistrationTest extends TestCase {
	public function testAppInfo_EveryJobClass_IsReadByNextcloud(): void {
		$classes = array_map(
			static fn (string $file): string => 'OCA\\ChoreStrike\\BackgroundJob\\' . basename($file, '.php'),
			glob(__DIR__ . '/../../lib/BackgroundJob/*.php') ?: []
		);
		self::assertNotSame([], $classes);

		$declared = \OC::$server->get(IAppManager::class)->getAppInfo('chorestrike')['background-jobs'] ?? [];

		self::assertEqualsCanonicalizing($classes, $declared);
		foreach ($declared as $class) {
			self::assertInstanceOf(IJob::class, \OC::$server->get($class));
		}
	}
}
