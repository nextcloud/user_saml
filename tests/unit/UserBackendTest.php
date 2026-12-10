<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2016 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Tests\Settings;

use NCU\User\Directory\AlreadyAssignedException;
use NCU\User\Directory\IDirectoryEntry;
use NCU\User\Directory\IUserDirectory;
use OC\Security\CSRF\CsrfToken;
use OC\Security\CSRF\CsrfTokenManager;
use OCA\User_SAML\Exceptions\UserFilterViolationException;
use OCA\User_SAML\GroupManager;
use OCA\User_SAML\Model\SessionData;
use OCA\User_SAML\SAMLSettings;
use OCA\User_SAML\UserBackend;
use OCA\User_SAML\UserData;
use OCP\AppFramework\Services\IAppConfig;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IConfig;
use OCP\ISession;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\User\Backend\IProvideEnabledStateBackend;
use OCP\User\Backend\ISetDisplayNameBackend;
use OCP\User\Events\UserChangedEvent;
use OCP\UserInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;
use Test\TestCase;

interface EnabledStateUserInterface extends UserInterface, IProvideEnabledStateBackend {
}

interface DisplayNameUserInterface extends UserInterface, ISetDisplayNameBackend {
}

class UserBackendTest extends TestCase {
	private UserData&MockObject $userData;
	private IConfig&MockObject $config;
	private IAppConfig&MockObject $appConfig;
	private IURLGenerator&MockObject $urlGenerator;
	private ISession&MockObject $session;
	private IUserDirectory&MockObject $directory;
	private IUserManager&MockObject $userManager;
	private GroupManager&MockObject $groupManager;
	private UserBackend|MockObject $userBackend;
	private SAMLSettings&MockObject $SAMLSettings;
	private LoggerInterface&MockObject $logger;
	private IEventDispatcher&MockObject $eventDispatcher;

	#[Override]
	protected function setUp(): void {
		parent::setUp();

		$this->config = $this->createMock(IConfig::class);
		$this->appConfig = $this->createMock(IAppConfig::class);
		$this->urlGenerator = $this->createMock(IURLGenerator::class);
		$this->session = $this->createMock(ISession::class);
		$this->directory = $this->createMock(IUserDirectory::class);
		$this->userManager = $this->createMock(IUserManager::class);
		$this->groupManager = $this->createMock(GroupManager::class);
		$this->SAMLSettings = $this->getMockBuilder(SAMLSettings::class)->disableOriginalConstructor()->getMock();
		$this->logger = $this->createMock(LoggerInterface::class);
		$this->userData = $this->createMock(UserData::class);
		$this->eventDispatcher = $this->createMock(IEventDispatcher::class);
	}

	/**
	 * @param list<non-empty-string> $mockedFunctions
	 */
	public function getMockedBuilder(array $mockedFunctions = []): UserBackend&MockObject {
		return $this->getMockBuilder(UserBackend::class)
			->setConstructorArgs([
				$this->config,
				$this->appConfig,
				$this->urlGenerator,
				$this->session,
				$this->directory,
				$this->userManager,
				$this->groupManager,
				$this->SAMLSettings,
				$this->logger,
				$this->userData,
				$this->eventDispatcher,
				'serverRoot',
			])
			->onlyMethods($mockedFunctions)
			->getMock();
	}

	public function getRealUserBackend(): UserBackend {
		return new UserBackend(
			$this->config,
			$this->appConfig,
			$this->urlGenerator,
			$this->session,
			$this->directory,
			$this->userManager,
			$this->groupManager,
			$this->SAMLSettings,
			$this->logger,
			$this->userData,
			$this->eventDispatcher,
			'serverRoot',
		);
	}

	private function createDirectoryEntry(string $backendId, string $legacyUid): IDirectoryEntry&MockObject {
		$entry = $this->createMock(IDirectoryEntry::class);
		$entry->method('getBackendId')->willReturn($backendId);
		$entry->method('getLegacyUid')->willReturn($legacyUid);
		return $entry;
	}

	public function testCreateUserIfNotExistsSkipsUidOwnedByOtherBackend(): void {
		$this->directory->method('getByLegacyUid')->with('alice')
			->willReturn($this->createDirectoryEntry('database', 'alice'));
		$this->directory->expects($this->never())->method('assign');
		$this->logger->expects($this->never())->method('error');

		$this->assertFalse($this->getRealUserBackend()->createUserIfNotExists('alice'));
	}

	public function testCreateUserIfNotExistsRefusesUidOnlyDifferingByCase(): void {
		$this->directory->method('getByLegacyUid')->with('Alice')
			->willReturn($this->createDirectoryEntry('database', 'alice'));
		$this->directory->method('getByExternalId')->willReturn(null);
		$this->directory->expects($this->once())->method('assign')
			->with(UserBackend::BACKEND_ID, 'Alice', 'Alice')
			->willThrowException(new AlreadyAssignedException('Alice is already assigned to another user'));
		$this->logger->expects($this->once())->method('error');

		$this->assertFalse($this->getRealUserBackend()->createUserIfNotExists('Alice'));
	}

	public function testGetBackendName(): void {
		$this->userBackend = $this->getRealUserBackend();
		$this->assertSame('user_saml', $this->userBackend->getBackendName());
	}

	public function testIsUserEnabledDelegatesToActualBackend(): void {
		$this->userBackend = $this->getMockedBuilder(['getActualUserBackend']);
		/** @var EnabledStateUserInterface&MockObject $backend */
		$backend = $this->createMock(EnabledStateUserInterface::class);
		$queryDatabaseValue = static fn (): bool => true;

		$this->userBackend
			->expects($this->once())
			->method('getActualUserBackend')
			->with('ExistingUser')
			->willReturn($backend);
		$backend
			->expects($this->once())
			->method('isUserEnabled')
			->with('ExistingUser', $queryDatabaseValue)
			->willReturn(false);

		$this->assertFalse($this->userBackend->isUserEnabled('ExistingUser', $queryDatabaseValue));
	}

	public function testIsUserEnabledFallsBackToDatabaseValue(): void {
		$this->userBackend = $this->getMockedBuilder(['getActualUserBackend']);
		$queryDatabaseValue = static fn (): bool => false;

		$this->userBackend
			->expects($this->once())
			->method('getActualUserBackend')
			->with('ExistingUser')
			->willReturn(null);

		$this->assertFalse($this->userBackend->isUserEnabled('ExistingUser', $queryDatabaseValue));
	}

	public function testSetUserEnabledDelegatesToActualBackend(): void {
		$this->userBackend = $this->getMockedBuilder(['getActualUserBackend']);
		/** @var EnabledStateUserInterface&MockObject $backend */
		$backend = $this->createMock(EnabledStateUserInterface::class);
		$queryDatabaseValue = static fn (): bool => true;
		$databaseValues = [];
		$setDatabaseValue = static function (bool $enabled) use (&$databaseValues): void {
			$databaseValues[] = $enabled;
		};

		$this->userBackend
			->expects($this->once())
			->method('getActualUserBackend')
			->with('ExistingUser')
			->willReturn($backend);
		$backend
			->expects($this->once())
			->method('setUserEnabled')
			->with('ExistingUser', false, $queryDatabaseValue, $setDatabaseValue)
			->willReturn(false);

		$this->assertFalse($this->userBackend->setUserEnabled('ExistingUser', false, $queryDatabaseValue, $setDatabaseValue));
		$this->assertSame([], $databaseValues);
	}

	public function testSetUserEnabledFallsBackToDatabaseValue(): void {
		$this->userBackend = $this->getMockedBuilder(['getActualUserBackend']);
		$queryDatabaseValue = static fn (): bool => true;
		$databaseValues = [];
		$setDatabaseValue = static function (bool $enabled) use (&$databaseValues): void {
			$databaseValues[] = $enabled;
		};

		$this->userBackend
			->expects($this->once())
			->method('getActualUserBackend')
			->with('ExistingUser')
			->willReturn(null);

		$this->assertFalse($this->userBackend->setUserEnabled('ExistingUser', false, $queryDatabaseValue, $setDatabaseValue));
		$this->assertSame([false], $databaseValues);
	}

	public function testGetDisabledUserListReturnsEmptyArray(): void {
		$this->userBackend = $this->getMockedBuilder();

		$this->assertSame([], $this->userBackend->getDisabledUserList());
	}

	public function testUpdateAttributesWithoutAttributes(): void {
		$this->userBackend = $this->getMockedBuilder(['getDisplayName']);
		$user = $this->createMock(IUser::class);

		$this->appConfig->method('getAppValueString')
			->willReturnCallback(fn (string $key, string $default)
				// Unused parameters are intentionally kept for clarity
				=> $default);

		$this->appConfig->method('getAppValueInt')
			->willReturnCallback(fn (string $key, int $default)
				// Unused parameters are intentionally kept for clarity
			=> $default);

		$this->userManager
			->expects($this->once())
			->method('get')
			->with('ExistingUser')
			->willReturn($user);
		$user
			->expects($this->once())
			->method('getSystemEMailAddress')
			->willReturn(null);
		$user
			->expects($this->never())
			->method('setSystemEMailAddress');
		$this->userBackend
			->expects($this->once())
			->method('getDisplayName')
			->with('ExistingUser')
			->willReturn('');
		$this->groupManager
			->expects($this->once())
			->method('handleIncomingGroups')
			->with($user, []);
		$this->userBackend->updateAttributes('ExistingUser');
	}

	public function testUpdateAttributesWithoutValidUser(): void {
		$this->userBackend = $this->getRealUserBackend();

		$this->config->method('getAppValue')
			->willReturnCallback(fn (string $appId, string $key, string $default)
				// Unused parameters are intentionally kept for clarity
				=> $default);

		$this->userManager
			->expects($this->once())
			->method('get')
			->with('ExistingUser')
			->willReturn(null);
		$this->userBackend->updateAttributes('ExistingUser');
	}

	public function testUpdateAttributes(): void {
		$this->userBackend = $this->getMockedBuilder(['getDisplayName', 'setDisplayName']);
		$user = $this->createMock(IUser::class);

		$attributes = [
			'email' => 'new@example.com',
			'displayname' => 'New Displayname',
			'quota' => '50MB',
			'groups' => ['groupB', 'groupC'],
		];

		// Replace at() matcher with willReturnCallback to avoid deprecation warning
		$this->appConfig
			->method('getAppValueString')
			->willReturnCallback(static fn (string $key, string $default)
				=> match ($key) {
					'saml-attribute-mapping-email_mapping' => 'email',
					'saml-attribute-mapping-displayName_mapping' => 'displayname',
					'saml-attribute-mapping-quota_mapping' => 'quota',
					'saml-attribute-mapping-group_mapping' => 'groups',
					default => $default,
				});

		$this->userManager
			->expects($this->once())
			->method('get')
			->with('ExistingUser')
			->willReturn($user);
		$user
			->expects($this->once())
			->method('getSystemEMailAddress')
			->willReturn('old@example.com');
		$user
			->expects($this->once())
			->method('setSystemEMailAddress')
			->with('new@example.com');
		$user
			->expects($this->once())
			->method('setQuota')
			->with('50MB');
		$this->userBackend
			->expects($this->once())
			->method('getDisplayName')
			->with('ExistingUser')
			->willReturn('');
		$user->expects($this->once())
			->method('setDisplayName')
			->with('New Displayname');
		$this->groupManager
			->expects($this->once())
			->method('handleIncomingGroups')
			->with($user, ['groupB', 'groupC']);
		$this->userData->expects($this->any())
			->method('getAttributes')
			->willReturn($attributes);
		$this->userData->expects($this->any())
			->method('getGroups')
			->willReturn($attributes['groups']);
		$this->userBackend->updateAttributes('ExistingUser');
	}

	public function testUpdateAttributesQuotaDefaultFallback(): void {
		$this->userBackend = $this->getMockedBuilder(['getDisplayName', 'setDisplayName']);
		$user = $this->createMock(IUser::class);
		$attributes = ['email' => 'new@example.com', 'displayname' => 'New Displayname', 'quota' => ''];

		$this->appConfig->method('getAppValueString')
			->willReturnCallback(static fn (string $key, string $default)
				// Unused $appId parameter is intentionally kept for clarity
				=> match ($key) {
					'saml-attribute-mapping-email_mapping' => 'email',
					'saml-attribute-mapping-displayName_mapping' => 'displayname',
					'saml-attribute-mapping-quota_mapping' => 'quota',
					default => $default,
				});

		$this->userManager
			->expects($this->once())
			->method('get')
			->with('ExistingUser')
			->willReturn($user);
		$user
			->expects($this->once())
			->method('getSystemEMailAddress')
			->willReturn('old@example.com');
		$user
			->expects($this->once())
			->method('setSystemEMailAddress')
			->with('new@example.com');
		$user
			->expects($this->once())
			->method('setQuota')
			->with('default');
		$this->userBackend
			->expects($this->once())
			->method('getDisplayName')
			->with('ExistingUser')
			->willReturn('');
		$user->expects($this->once())
			->method('setDisplayName')
			->with('New Displayname');
		$this->eventDispatcher->expects($this->once())
			->method('dispatchTyped')
			->with(new UserChangedEvent($user, 'displayName', 'New Displayname', ''));
		$this->groupManager
			->expects($this->once())
			->method('handleIncomingGroups')
			->with($user, []);
		$this->userData->expects($this->any())
			->method('getAttributes')
			->willReturn($attributes);
		$this->userData->expects($this->any())
			->method('getGroups')
			->willReturn([]);
		$this->userBackend->updateAttributes('ExistingUser');
	}

	public function testHasUserListingsReflectsAutoprovisioning(): void {
		$this->userBackend = $this->getRealUserBackend();

		$this->appConfig->method('getAppValueInt')
			->with('general-require_provisioned_account')
			->willReturn(0);
		$this->assertTrue($this->userBackend->hasUserListings());
	}

	public function testHasUserListingsFalseWhenProvisionedAccountRequired(): void {
		$this->userBackend = $this->getRealUserBackend();

		$this->appConfig->method('getAppValueInt')
			->with('general-require_provisioned_account')
			->willReturn(1);
		$this->assertFalse($this->userBackend->hasUserListings());
	}

	public function testIsSessionActiveWithIdentityProvider(): void {
		$this->userBackend = $this->getRealUserBackend();

		$this->session->method('get')
			->with(SessionData::KEY_IDENTITY_PROVIDER_ID)
			->willReturn(1);
		$this->assertTrue($this->userBackend->isSessionActive());
	}

	public function testIsSessionActiveWithoutIdentityProvider(): void {
		$this->userBackend = $this->getRealUserBackend();

		$this->session->method('get')
			->with(SessionData::KEY_IDENTITY_PROVIDER_ID)
			->willReturn(null);
		$this->assertFalse($this->userBackend->isSessionActive());
	}

	public function testGetLogoutUrlWithoutSingleLogoutService(): void {
		$this->userBackend = $this->getRealUserBackend();
		$token = $this->createMock(CsrfToken::class);
		$tokenManager = $this->createMock(CsrfTokenManager::class);
		$this->overwriteService(CsrfTokenManager::class, $tokenManager);

		$this->SAMLSettings->method('getProviderId')->willReturn(1);
		$this->SAMLSettings->method('get')->with(1)->willReturn([]);
		$this->appConfig->method('getAppValueBool')
			->with('general-nextcloud_login_form')
			->willReturn(true);
		$token->method('getEncryptedValue')->willReturn('token-value');
		$tokenManager->method('getToken')->willReturn($token);
		$this->urlGenerator
			->expects($this->once())
			->method('linkToRouteAbsolute')
			->with('core.login.logout', ['requesttoken' => 'token-value'])
			->willReturn('https://example.com/logout');

		$this->assertSame('https://example.com/logout', $this->userBackend->getLogoutUrl());
	}

	public function testGetLogoutUrlWithoutSingleLogoutServiceAndLoginForm(): void {
		$this->userBackend = $this->getRealUserBackend();

		$this->SAMLSettings->method('getProviderId')->willReturn(1);
		$this->SAMLSettings->method('get')->with(1)->willReturn([]);
		$this->appConfig->method('getAppValueString')
			->with('type')
			->willReturn('saml');
		$this->appConfig->method('getAppValueBool')
			->with('general-nextcloud_login_form')
			->willReturn(false);
		$this->urlGenerator
			->expects($this->never())
			->method('linkToRouteAbsolute');

		$this->assertSame('', $this->userBackend->getLogoutUrl());
	}

	public function testGetLogoutUrlEnvironmentVariableWithoutLoginForm(): void {
		$this->userBackend = $this->getRealUserBackend();
		$token = $this->createMock(CsrfToken::class);
		$tokenManager = $this->createMock(CsrfTokenManager::class);
		$this->overwriteService(CsrfTokenManager::class, $tokenManager);

		$this->SAMLSettings->method('getProviderId')->willReturn(1);
		$this->SAMLSettings->method('get')->with(1)->willReturn([]);
		$this->appConfig->method('getAppValueString')
			->with('type')
			->willReturn('environment-variable');
		$this->appConfig->method('getAppValueBool')
			->with('general-nextcloud_login_form')
			->willReturn(false);
		$token->method('getEncryptedValue')->willReturn('token-value');
		$tokenManager->method('getToken')->willReturn($token);
		$this->urlGenerator
			->expects($this->once())
			->method('linkToRouteAbsolute')
			->with('core.login.logout', ['requesttoken' => 'token-value'])
			->willReturn('https://example.com/logout');

		$this->assertSame('https://example.com/logout', $this->userBackend->getLogoutUrl());
	}

	public function testGetLogoutUrlWithSingleLogoutService(): void {
		$this->userBackend = $this->getRealUserBackend();
		$token = $this->createMock(CsrfToken::class);
		$tokenManager = $this->createMock(CsrfTokenManager::class);
		$this->overwriteService(CsrfTokenManager::class, $tokenManager);

		$this->SAMLSettings->method('getProviderId')->willReturn(1);
		$this->SAMLSettings->method('get')->with(1)->willReturn(['idp-singleLogoutService.url' => 'https://idp.example.com/slo']);
		$token->method('getEncryptedValue')->willReturn('token-value');
		$tokenManager->method('getToken')->willReturn($token);
		$this->urlGenerator
			->expects($this->once())
			->method('linkToRouteAbsolute')
			->with('user_saml.SAML.singleLogoutService', ['requesttoken' => 'token-value'])
			->willReturn('https://example.com/slo');

		$this->assertSame('https://example.com/slo', $this->userBackend->getLogoutUrl());
	}

	public function testGetCurrentUserIdFromActiveSession(): void {
		$this->userBackend = $this->getMockedBuilder(['userExists']);
		$userSession = $this->createMock(IUserSession::class);
		$this->overwriteService(IUserSession::class, $userSession);
		$user = $this->createMock(IUser::class);

		$user->method('getUID')->willReturn('ExistingUser');
		$userSession->method('getUser')->willReturn($user);
		$this->session->method('get')
			->with('user_saml.samlUserData')
			->willReturn(['attribute' => 'value']);
		$this->userBackend->method('userExists')->with('ExistingUser')->willReturn(true);

		$this->assertSame('ExistingUser', $this->userBackend->getCurrentUserId());
	}

	public function testGetCurrentUserIdReturnsEmptyWhenUserDoesNotExist(): void {
		$this->userBackend = $this->getMockedBuilder(['userExists']);
		$userSession = $this->createMock(IUserSession::class);
		$this->overwriteService(IUserSession::class, $userSession);

		$userSession->method('getUser')->willReturn(null);
		$this->session->method('get')->willReturn(null);
		$this->userData->method('getEffectiveUid')->willReturn('');
		$this->userBackend->method('userExists')->willReturn(false);

		$this->assertSame('', $this->userBackend->getCurrentUserId());
	}

	public function testUserExistsDelegatesToActualBackend(): void {
		$this->userBackend = $this->getMockedBuilder(['getActualUserBackend']);
		$backend = $this->createMock(UserInterface::class);

		$this->userBackend
			->expects($this->once())
			->method('getActualUserBackend')
			->with('ExistingUser')
			->willReturn($backend);
		$backend->expects($this->once())
			->method('userExists')
			->with('ExistingUser')
			->willReturn(true);

		$this->assertTrue($this->userBackend->userExists('ExistingUser'));
	}

	public function testGetDisplayNameDelegatesToActualBackend(): void {
		$this->userBackend = $this->getMockedBuilder(['getActualUserBackend']);
		/** @var DisplayNameUserInterface&MockObject $backend */
		$backend = $this->createMock(DisplayNameUserInterface::class);

		$this->userBackend
			->expects($this->once())
			->method('getActualUserBackend')
			->with('ExistingUser')
			->willReturn($backend);
		$backend->expects($this->once())
			->method('getDisplayName')
			->with('ExistingUser')
			->willReturn('Actual Backend Name');

		$this->assertSame('Actual Backend Name', $this->userBackend->getDisplayName('ExistingUser'));
	}

	public function testSetDisplayNameDelegatesToActualBackend(): void {
		$this->userBackend = $this->getMockedBuilder(['getActualUserBackend']);
		/** @var DisplayNameUserInterface&MockObject $backend */
		$backend = $this->createMock(DisplayNameUserInterface::class);

		$this->userBackend
			->expects($this->once())
			->method('getActualUserBackend')
			->with('ExistingUser')
			->willReturn($backend);
		$backend->expects($this->once())
			->method('setDisplayName')
			->with('ExistingUser', 'New Name')
			->willReturn(true);

		$this->assertTrue($this->userBackend->setDisplayName('ExistingUser', 'New Name'));
	}

	public static function userFilterDataProvider(): array {
		return [
			[ // 0 - test rejection by membership
				'Group C',
				'Group A, Group B',
				true,
				'User is member of a rejection group.',
			],
			[ // 1 - test rejection by required membership
				'Group D',
				'Group B',
				true,
				'User is not member of a required group.',
			],
			[ // 2 - test satisfy all requirements
				'Group D',
				'Group A',
				false,
			],
			[ // 3 - test no filtering
				null,
				null,
				false,
			],
		];
	}

	#[DataProvider('userFilterDataProvider')]
	public function testUserFilter(?string $rejectGroups, ?string $requireGroups, bool $isException, string $message = ''): void {
		$this->userData->expects($this->any())
			->method('getGroups')
			->willReturn(['Group A', 'Group C']);

		$this->session->expects($this->any())
			->method('get')
			->with('user_saml.Idp')
			->willReturn(1);

		$settings = [];
		if ($rejectGroups !== null && $requireGroups !== null) {
			$settings = [
				'saml-user-filter-reject_groups' => $rejectGroups,
				'saml-user-filter-require_groups' => $requireGroups,
			];
		}
		$this->SAMLSettings->expects($this->any())
			->method('get')
			->with(1)
			->willReturn($settings);

		$this->appConfig->expects($this->any())
			->method('getAppValueInt')
			->with('general-require_provisioned_account')
			->willReturn(0);

		if ($isException) {
			$this->expectException(UserFilterViolationException::class);
			$this->expectExceptionMessage($message);
		} else {
			// Nothing to assert other than no exception being thrown
			$this->assertTrue(true);
		}

		$this->getRealUserBackend()->assertGroupMemberships();
	}

	public function testUserFilterNotApplicable(): void {
		$this->userData->expects($this->never())
			->method('getGroups');

		$this->session->expects($this->never())
			->method('get');

		$this->appConfig->expects($this->any())
			->method('getAppValueInt')
			->with('general-require_provisioned_account')
			->willReturn(1);

		$this->getRealUserBackend()->assertGroupMemberships();
	}
}
