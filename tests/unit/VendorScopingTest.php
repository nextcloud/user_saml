<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Tests;

use OCA\User_SAML\Vendor\OneLogin\Saml2\Error;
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
}
