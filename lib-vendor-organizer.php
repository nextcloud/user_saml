<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 *
 * Moves the packages php-scoper wrote to build/scoped/<vendor>/<package>/ into lib/Vendor/, laid out by
 * their (prefixed) PSR-4 namespaces, so Nextcloud's OCA\User_SAML\ => lib/ autoloader finds them.
 * Based on the one of nextcloud/sharepoint; source and destination are separate directories, so
 * case-insensitive file systems don't mix up e.g. onelogin/ and OneLogin/.
 */

const SOURCE = __DIR__ . '/build/scoped';
const TARGET = __DIR__ . '/lib/Vendor';
const PREFIX = 'OCA\\User_SAML\\Vendor\\';

foreach (glob(SOURCE . '/*/*/composer.json') as $composerJson) {
	$package = dirname($composerJson);
	$psr4 = json_decode(file_get_contents($composerJson), true, flags: JSON_THROW_ON_ERROR)['autoload']['psr-4'] ?? [];
	if ($psr4 === []) {
		fwrite(STDERR, "$package has no PSR-4 autoload configuration\n");
		exit(1);
	}
	foreach ($psr4 as $namespace => $dir) {
		$destination = TARGET . '/' . str_replace('\\', '/', substr($namespace, strlen(PREFIX)));
		is_dir(dirname($destination)) || mkdir(dirname($destination), 0755, true);
		rename($package . '/' . rtrim($dir, '/'), $destination) || exit(1);
		foreach (glob($package . '/LICENSE*') as $license) {
			copy($license, $destination . '/' . basename($license));
		}
	}
}
