<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Tests;

use OCA\User_SAML\Vendor\OneLogin\Saml2\Error;
use OCA\User_SAML\Vendor\phpseclib3\Crypt\AES;
use OCA\User_SAML\Vendor\phpseclib3\Crypt\EC;
use OCA\User_SAML\Vendor\phpseclib3\Crypt\PublicKeyLoader;
use OCA\User_SAML\Vendor\RobRichards\XMLSecLibs\Utils\XPath;
use Test\TestCase;

/**
 * Strings in lib/Vendor that php-scoper must not prefix (see the patchers in scoper.inc.php).
 */
class VendorScopingTest extends TestCase {
	public function testErrorFormatsItsParameters(): void {
		$error = new Error('Invalid array settings: %s', Error::SETTINGS_INVALID, ['idp_sso_url_invalid']);
		$this->assertSame('Invalid array settings: idp_sso_url_invalid', $error->getMessage());
	}

	public function testXPathRegexIsNotPrefixed(): void {
		$this->assertSame('\w\d', XPath::ALPHANUMERIC);
	}

	public function testPhpseclibFindsClassesNamedInStrings(): void {
		// EC curves, key formats and BigInteger engines are looked up by name
		$key = EC::createKey('nistp256');
		$publicKey = PublicKeyLoader::load($key->getPublicKey()->toString('PKCS8'));
		$this->assertInstanceOf(EC\PublicKey::class, $publicKey);
		$this->assertTrue($publicKey->verify('message', $key->sign('message')));

		// the Eval engine compiles code that names Strings::shift() and Strings::increment_str()
		$aes = new AES('ctr');
		$aes->setPreferredEngine('Eval');
		$aes->enableContinuousBuffer();
		$aes->setKey(str_repeat('k', 16));
		$aes->setIV(str_repeat('i', 16));
		$plaintext = str_repeat('0123456789', 5);
		$ciphertext = $aes->encrypt($plaintext) . $aes->encrypt($plaintext);
		$this->assertSame('Eval', $aes->getEngine());
		$aes->setIV(str_repeat('i', 16));
		$this->assertSame($plaintext . $plaintext, $aes->decrypt($ciphertext));
		// an unprefixed name would silently use server's phpseclib 3, if it ships one
		$this->assertFalse(class_exists('phpseclib3\Common\Functions\Strings', false));
	}
}
