<?php

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Tests;

use OCA\User_SAML\Exceptions\NoUserFoundException;
use OCA\User_SAML\UserResolver;
use OCP\IConfig;
use OCP\IUserManager;
use OCP\LDAP\ILDAPProviderFactory;
use Override;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class UserResolverTest extends TestCase {
	private IUserManager&MockObject $userManager;
	private ILDAPProviderFactory&MockObject $ldapProviderFactory;
	private IConfig&MockObject $config;
	private UserResolver $userResolver;

	#[Override]
	protected function setUp(): void {
		parent::setUp();

		$this->userManager = $this->createMock(IUserManager::class);
		$this->ldapProviderFactory = $this->createMock(ILDAPProviderFactory::class);
		$this->config = $this->createMock(IConfig::class);

		$this->userResolver = new UserResolver(
			$this->userManager,
			$this->ldapProviderFactory,
			$this->config,
		);
	}

	public function testFindExistingUserIdWithEmptyUidDoesNotSearchBackends(): void {
		$this->userManager->expects($this->never())->method('search');
		$this->userManager->expects($this->never())->method('userExists');

		$this->expectException(NoUserFoundException::class);
		$this->userResolver->findExistingUserId('', [], true);
	}

	public function testFindExistingUserIdForcesBackendLookup(): void {
		$this->userManager->expects($this->once())
			->method('search')
			->with('alice');
		$this->userManager->method('userExists')
			->with('alice', ['user_saml'])
			->willReturn(true);

		$this->assertSame('alice', $this->userResolver->findExistingUserId('alice', [], true));
	}
}
