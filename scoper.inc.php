<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

use Isolated\Symfony\Component\Finder\Finder;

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
		// phpseclib and xmlseclibs name phpseclib classes in strings php-scoper can't prefix
		static function (string $filePath, string $prefix, string $content): string {
			return preg_replace_callback(
				'/(?<![\w\\\\])(\\\\{0,2})phpseclib3(\\\\{1,2})/',
				static fn (array $m): string => $m[1] . str_replace('\\', $m[2], $prefix) . $m[2] . 'phpseclib3' . $m[2],
				$content,
			);
		},
	],
];
