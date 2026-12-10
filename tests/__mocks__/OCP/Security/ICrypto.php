<?php

namespace OCP\Security;

/**
 * Mock interface for Nextcloud's crypto service (keyed command receipts,
 * BUG-SEC-004).
 */
interface ICrypto {
	/**
	 * @param string $message The message to authenticate
	 * @param string $password Password to use (defaults to `secret` in config.php)
	 * @return string Calculated HMAC (raw bytes)
	 */
	public function calculateHMAC(string $message, string $password = ''): string;

	public function encrypt(string $plaintext, string $password = ''): string;

	public function decrypt(string $authenticatedCiphertext, string $password = ''): string;
}
