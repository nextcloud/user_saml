<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Isolated\Symfony\Component\Finder\Finder;

// Production dependencies get the OCA\User_SAML\Vendor prefix, so they can't replace (or be replaced by) the copies
// that server and other apps ship, e.g. server's phpseclib that files_external's SFTP storage depends on.
// paragonie/random_compat is left out: it declares nothing on PHP >= 7.
// php-scoper 0.18.7 is the last release that runs on PHP 8.1 (the minimum of Nextcloud 32, used for release builds).
// On PHP >= 8.4 its dependency thecodingmachine/safe 2 raises deprecations, which php-scoper turns into exceptions
// unless they are excluded from error_reporting, hence the -d flag in composer.json's scope-dependencies script.

return [
	'prefix' => 'OCA\\User_SAML\\Vendor',
	'output-dir' => 'build/scoped',
	'finders' => [
		Finder::create()->files()
			->in([
				'vendor/onelogin/php-saml',
				'vendor/robrichards/xmlseclibs',
				'vendor/firebase/php-jwt',
				'vendor/phpseclib/phpseclib',
				'vendor/paragonie/constant_time_encoding',
			]),
	],
	'patchers' => [
		// phpseclib and xmlseclibs name phpseclib classes in strings php-scoper can't prefix: partial names
		// ('phpseclib3\Math\BigInteger\Engines\' . $main, '\phpseclib3\Crypt\EC\Curves\\' . $curveName) and code compiled
		// with eval() in Crypt/Common/SymmetricKey.php ('\phpseclib3\Common\Functions\Strings::shift(...)').
		// Written with \ or \\ separators. Not preceded by a word char or \, so names php-scoper already prefixed are left alone.
		static function (string $filePath, string $prefix, string $content): string {
			return preg_replace_callback(
				'/(?<![\w\\\\])(\\\\{0,2})phpseclib3(\\\\{1,2})/',
				static fn (array $m): string => $m[1] . str_replace('\\', $m[2], $prefix) . $m[2] . 'phpseclib3' . $m[2],
				$content,
			);
		},
	],
];
