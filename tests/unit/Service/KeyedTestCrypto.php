<?php

/**
 * @copyright Copyright (c) 2026 ChoreStrike Contributors
 * @license MIT
 */
declare(strict_types=1);

namespace OCA\ChoreStrike\Tests\Unit\Service;

use OCP\Security\ICrypto;

/**
 * Stands in for the instance's crypto service where a unit test builds a
 * real CommandService: a keyed hash that differs per message, as the
 * receipts need it. A plain mock would answer every payload with the same
 * empty string and make every command a replay of the last.
 */
final class KeyedTestCrypto implements ICrypto {
	public function calculateHMAC(string $message, string $password = ''): string {
		return hash_hmac('sha512', $message, 'unit-test-secret' . $password, true);
	}

	public function encrypt(string $plaintext, string $password = ''): string {
		throw new \LogicException('not used by the command receipts');
	}

	public function decrypt(string $authenticatedCiphertext, string $password = ''): string {
		throw new \LogicException('not used by the command receipts');
	}
}
