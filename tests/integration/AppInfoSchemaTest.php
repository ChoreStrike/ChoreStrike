<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */

declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Integration;

use PHPUnit\Framework\TestCase;

/**
 * RF-092-10: Nextcloud ignores an element of `appinfo/info.xml` it does not
 * know without a log entry, so a misspelled or invented one looks like a
 * working setting. The schema of the running Nextcloud names every element it
 * reads, and their order. Both files are read here and handed over as text,
 * because Nextcloud blocks libxml from opening files itself.
 */
class AppInfoSchemaTest extends TestCase {
	public function testAppInfo_AgainstNextcloudsOwnSchema_IsValid(): void {
		$info = file_get_contents(__DIR__ . '/../../appinfo/info.xml');
		$schema = file_get_contents(\OC::$SERVERROOT . '/resources/app-info.xsd');
		self::assertNotFalse($info);
		self::assertNotFalse($schema);

		$previous = libxml_use_internal_errors(true);
		try {
			$document = new \DOMDocument();
			$document->loadXML($info, LIBXML_NONET);
			$valid = $document->schemaValidateSource($schema);
			$errors = array_map(
				static fn (\LibXMLError $error): string => $error->line . ': ' . trim($error->message),
				libxml_get_errors()
			);
		} finally {
			libxml_clear_errors();
			libxml_use_internal_errors($previous);
		}

		self::assertSame([], $errors);
		self::assertTrue($valid);
	}
}
