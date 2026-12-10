<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2016 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML;

use NCU\User\Directory\AlreadyAssignedException;
use NCU\User\Directory\IDirectoryEntry;
use NCU\User\Directory\IUserDirectory;
use OC\Security\CSRF\CsrfTokenManager;
use OCA\User_SAML\Exceptions\UserFilterViolationException;
use OCA\User_SAML\Model\SessionData;
use OCP\AppFramework\Services\IAppConfig;
use OCP\Authentication\IApacheBackend;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\Files\IRootFolder;
use OCP\Files\NotPermittedException;
use OCP\IConfig;
use OCP\ISession;
use OCP\IURLGenerator;
use OCP\IUser;
use OCP\IUserBackend;
use OCP\IUserManager;
use OCP\IUserSession;
use OCP\Server;
use OCP\User\Backend\ABackend;
use OCP\User\Backend\ICustomLogout;
use OCP\User\Backend\IGetDisplayNameBackend;
use OCP\User\Backend\IGetHomeBackend;
use OCP\User\Backend\ILimitAwareCountUsersBackend;
use OCP\User\Backend\IProvideEnabledStateBackend;
use OCP\User\Backend\ISearchKnownUsersBackend;
use OCP\User\Backend\ISetDisplayNameBackend;
use OCP\User\Events\UserChangedEvent;
use OCP\User\Events\UserFirstTimeLoggedInEvent;
use OCP\UserInterface;
use Override;
use Psr\Log\LoggerInterface;

class UserBackend extends ABackend implements IApacheBackend, IUserBackend, IGetDisplayNameBackend, ILimitAwareCountUsersBackend, IGetHomeBackend, ICustomLogout, ISetDisplayNameBackend, IProvideEnabledStateBackend, ISearchKnownUsersBackend {
	public const BACKEND_ID = 'user_saml';

	/** @var \OCP\UserInterface[] */
	private static array $backends = [];

	public function __construct(
		private readonly IConfig $config,
		private readonly IAppConfig $appConfig,
		private readonly IURLGenerator $urlGenerator,
		private readonly ISession $session,
		private readonly IUserDirectory $directory,
		private readonly IUserManager $userManager,
		private readonly GroupManager $groupManager,
		private readonly SAMLSettings $settings,
		private readonly LoggerInterface $logger,
		private readonly UserData $userData,
		private readonly IEventDispatcher $eventDispatcher,
		private readonly string $serverRoot,
	) {
	}

	/**
	 * Directory entry of a user provisioned by this backend
	 */
	private function getEntry(string $uid): ?IDirectoryEntry {
		return $this->directory->getByExternalId(self::BACKEND_ID, $uid);
	}

	/**
	 * Whether another user backend in the user directory owns exactly $uid,
	 * in which case SAML logs the user in to that account
	 */
	private function isOwnedByOtherBackend(string $uid): bool {
		$entry = $this->directory->getByUid($uid);
		return $entry !== null && $entry->getBackendId() !== self::BACKEND_ID && $entry->getUid() === $uid;
	}

	/**
	 * Whether $uid was provisioned by this backend
	 */
	protected function userExistsInDatabase(string $uid): bool {
		return $this->getEntry($uid) !== null;
	}

	/**
	 * Creates a user if it does not exist. In case home directory mapping
	 * is enabled we also set up the user's home from $attributes.
	 *
	 * @return bool whether the user was created
	 */
	public function createUserIfNotExists(string $uid, array $attributes = []): bool {
		if ($this->isOwnedByOtherBackend($uid)) {
			return false;
		}
		if (!$this->userExistsInDatabase($uid)) {
			// Try to get the mapped home directory of the user
			try {
				$home = $this->getAttributeValue('saml-attribute-mapping-home_mapping', $attributes);
			} catch (\InvalidArgumentException) {
				$home = '';
			}

			if ($home !== '') {
				$dataDir = $this->config->getSystemValueString('datadirectory', $this->serverRoot . '/data');

				// note: Path traversal is allowed because we trust the idp and it allows to do partitioning
				// of the storage.
				//
				// If attribute's value is an absolute path take this, otherwise append it to data dir
				// check for / at the beginning or pattern c:\ resp. c:/
				if ($home[0] !== '/'
				   && !(strlen($home) > 3 && ctype_alpha($home[0])
					   && $home[1] === ':' && ($home[2] === '\\' || $home[2] === '/'))
				) {
					$home = $dataDir . '/' . $home;
				}
			}

			try {
				$this->directory->assign(self::BACKEND_ID, $uid, $uid, home: $home === '' ? null : $home);
			} catch (AlreadyAssignedException $e) {
				$this->logger->error('Cannot provision {uid}: the user id is already used by another user', ['app' => 'user_saml', 'uid' => $uid, 'exception' => $e]);
				return false;
			}

			$this->initializeHomeDir($uid);
			return true;
		}
		return false;
	}

	/**
	 * @throws \OCP\Files\NotFoundException
	 */
	public function initializeHomeDir(string $uid): void {
		### Code taken from lib/private/User/Session.php - function prepareUserLogin() ###
		//trigger creation of user home and /files folder
		$userFolder = Server::get(IRootFolder::class)->getUserFolder($uid);
		try {
			// copy skeleton
			\OC_Util::copySkeleton($uid, $userFolder);
		} catch (NotPermittedException) {
			// read only uses
		}
		// trigger any other initialization
		$user = $this->userManager->get($uid);
		if ($user === null) {
			throw new \LogicException('Trying to initialize home dir for a non-existent user');
		}
		$this->eventDispatcher->dispatchTyped(new UserFirstTimeLoggedInEvent($user));
	}

	#[Override]
	public function deleteUser($uid): bool {
		$entry = $this->getEntry($uid);
		if ($entry === null) {
			return false;
		}
		$this->directory->unassign(self::BACKEND_ID, $entry);
		return true;
	}

	#[Override]
	public function getHome(string $uid): string|false {
		return $this->getEntry($uid)?->getHome() ?? false;
	}

	#[Override]
	public function getUsers($search = '', $limit = null, $offset = null): array {
		// shamelessly duplicated from \OC\User\Database
		$users = $this->getDisplayNames($search, $limit, $offset);
		$userIds = array_map(fn ($uid) => (string)$uid, array_keys($users));
		sort($userIds, SORT_STRING | SORT_FLAG_CASE);
		return $userIds;
	}

	#[Override]
	public function userExists($uid): bool {
		if ($backend = $this->getActualUserBackend($uid)) {
			return $backend->userExists($uid);
		} else {
			return $this->userExistsInDatabase($uid);
		}
	}

	#[Override]
	public function setDisplayName(string $uid, $displayName): bool {
		if ($backend = $this->getActualUserBackend($uid)) {
			/** @var ISetDisplayNameBackend $backend */
			return $backend->setDisplayName($uid, $displayName);
		}

		$entry = $this->getEntry($uid);
		if ($entry === null) {
			return false;
		}
		$this->directory->setDisplayName(self::BACKEND_ID, $entry, $displayName);
		return true;
	}

	/**
	 * @param string $uid
	 */
	#[Override]
	public function getDisplayName($uid): string {
		if ($backend = $this->getActualUserBackend($uid)) {
			return $backend->getDisplayName($uid);
		}

		$entry = $this->getEntry($uid);
		if ($entry === null) {
			return $uid;
		}
		return $entry->getDisplayName() ?? '';
	}

	#[Override]
	public function getDisplayNames($search = '', $limit = null, $offset = null): array {
		return $this->toDisplayNames($this->directory->search(self::BACKEND_ID, $search, $limit, $offset));
	}

	/**
	 * @param list<IDirectoryEntry> $entries
	 * @return array<string, string>
	 */
	private function toDisplayNames(array $entries): array {
		$displayNames = [];
		foreach ($entries as $entry) {
			$displayNames[$entry->getUid()] = $entry->getDisplayName() ?? '';
		}
		return $displayNames;
	}

	#[Override]
	public function hasUserListings(): bool {
		return $this->autoprovisionAllowed();
	}

	#[Override]
	public function isSessionActive(): bool {
		return $this->session->get(SessionData::KEY_IDENTITY_PROVIDER_ID) !== null;
	}

	/** @psalm-suppress LessSpecificImplementedReturnType */
	#[Override]
	public function getLogoutUrl(): string {
		$id = $this->settings->getProviderId();
		$settings = $this->settings->get($id);
		$slo = $settings['idp-singleLogoutService.url'] ?? '';

		// Without the normal login form, /login redirects straight back into SAML,
		// so a local logout would be pointless. In environment-variable mode the
		// external proxy owns the session and the local logout is still needed.
		if ($slo === ''
			&& $this->appConfig->getAppValueString('type') === 'saml'
			&& !$this->appConfig->getAppValueBool('general-nextcloud_login_form')) {
			return '';
		}

		$tokenManager = Server::get(CsrfTokenManager::class);
		return $this->urlGenerator->linkToRouteAbsolute(
			$slo === '' ? 'core.login.logout' : 'user_saml.SAML.singleLogoutService',
			[
				'requesttoken' => $tokenManager->getToken()->getEncryptedValue(),
			]
		);
	}

	/**
	 * Return user data from the idp
	 *
	 * @return array{
	 *      formatted: array{
	 *          email: ?string,
	 *           displayName: ?string,
	 *          quota: ?string,
	 *          groups: ?list<string>,
	 *           mfaVerified: ?string,
	 *          uid: non-empty-string,
	 *      },
	 *      raw: array,
	 *  }
	 */
	public function getUserData(): array {
		$userData = $this->session->get('user_saml.samlUserData');
		$userData = $this->formatUserData($userData);

		// make sure that a valid UID is given
		if (!isset($userData['formatted']['uid']) || $userData['formatted']['uid'] === '') {
			$this->logger->error('No valid uid given, please check your attribute mapping. Got uid: {uid}', ['app' => 'user_saml', 'uid' => $userData['formatted']['uid']]);
			throw new \InvalidArgumentException('No valid uid given, please check your attribute mapping. Got uid: ' . $userData['formatted']['uid']);
		}

		return $userData;
	}

	/**
	 * Format user data and map them to the configured attributes
	 *
	 * @return array{
	 *     formatted: array{
	 *         email: ?string,
	 *     	   displayName: ?string,
	 *         quota: ?string,
	 *         groups: ?list<string>,
	 *     	   mfaVerified: ?string,
	 *         uid: string,
	 *     },
	 *     raw: array,
	 * }
	 */
	private function formatUserData(array $attributes): array {
		$this->userData->setAttributes($attributes);

		$result = ['formatted' => [], 'raw' => $attributes];

		try {
			$result['formatted']['email'] = $this->getAttributeValue('saml-attribute-mapping-email_mapping', $attributes);
		} catch (\InvalidArgumentException) {
			$result['formatted']['email'] = null;
		}
		try {
			$result['formatted']['displayName'] = $this->getAttributeValue('saml-attribute-mapping-displayName_mapping', $attributes);
		} catch (\InvalidArgumentException) {
			$result['formatted']['displayName'] = null;
		}
		try {
			$result['formatted']['quota'] = $this->getAttributeValue('saml-attribute-mapping-quota_mapping', $attributes);
			if ($result['formatted']['quota'] === '') {
				$result['formatted']['quota'] = 'default';
			}
		} catch (\InvalidArgumentException) {
			$result['formatted']['quota'] = null;
		}

		try {
			$result['formatted']['groups'] = $this->userData->getGroups();
		} catch (\InvalidArgumentException) {
			$result['formatted']['groups'] = null;
		}

		try {
			$result['formatted']['mfaVerified'] = $this->getAttributeValue('saml-attribute-mapping-mfa_mapping', $attributes);
		} catch (\InvalidArgumentException) {
			$result['formatted']['mfaVerified'] = null;
		}

		$result['formatted']['uid'] = $this->userData->getEffectiveUid();

		return $result;
	}

	#[Override]
	public function getCurrentUserId(): string {
		$user = Server::get(IUserSession::class)->getUser();

		if ($user instanceof IUser && $this->session->get('user_saml.samlUserData')) {
			$uid = $user->getUID();
		} else {
			$this->userData->setAttributes($this->session->get('user_saml.samlUserData') ?? []);
			$uid = $this->userData->getEffectiveUid();
		}

		if ($uid !== '' && $this->userExists($uid)) {
			$this->session->set('last-password-confirm', strtotime('+4 year', time()));
			return $uid;
		}
		return '';
	}

	#[Override]
	public function getBackendName(): string {
		return 'user_saml';
	}

	/**
	 * Checks the group filter against the attributes set on UserData.
	 *
	 * @throws UserFilterViolationException
	 */
	public function assertGroupMemberships(): void {
		if (!$this->autoprovisionAllowed()) {
			// return early, when users are provided by a different backend
			// - mappings are not available/configurable in that case
			// - control is solely based on presence and enabled-state of the user
			return;
		}

		$groups = $this->userData->getGroups();
		$settings = $this->settings->get($this->session->get('user_saml.Idp') ?? 1);

		$rejectGroupsString = $settings['saml-user-filter-reject_groups'] ?? '';
		$rejectGroups = array_map(trim(...), explode(',', $rejectGroupsString));

		if (!empty(array_intersect($groups, $rejectGroups))) {
			throw new UserFilterViolationException('User is member of a rejection group.');
		}

		$requireGroupsString = trim($settings['saml-user-filter-require_groups'] ?? '');
		$requireGroups = array_map(trim(...), explode(',', $requireGroupsString));
		if (!empty($requireGroupsString) && empty(array_intersect($groups, $requireGroups))) {
			throw new UserFilterViolationException('User is not member of a required group.');
		}
	}

	/**
	 * Whether autoprovisioning is enabled or not
	 */
	public function autoprovisionAllowed(): bool {
		return $this->appConfig->getAppValueInt('general-require_provisioned_account') === 0;
	}

	#[\Override]
	public function isUserEnabled(string $uid, callable $queryDatabaseValue): bool {
		$backend = $this->getActualUserBackend($uid);
		if ($backend instanceof IProvideEnabledStateBackend) {
			return $backend->isUserEnabled($uid, $queryDatabaseValue);
		}

		return $queryDatabaseValue();
	}

	#[\Override]
	public function setUserEnabled(string $uid, bool $enabled, callable $queryDatabaseValue, callable $setDatabaseValue): bool {
		$backend = $this->getActualUserBackend($uid);
		if ($backend instanceof IProvideEnabledStateBackend) {
			return $backend->setUserEnabled($uid, $enabled, $queryDatabaseValue, $setDatabaseValue);
		}

		$setDatabaseValue($enabled);
		return $enabled;
	}

	#[\Override]
	public function getDisabledUserList(?int $limit = null, int $offset = 0, string $search = ''): array {
		// user_saml does not keep a backend-specific disabled-user list beyond the core preference.
		return [];
	}

	/**
	 * Gets the actual user backend of the user
	 *
	 * @param string $uid
	 * @return null|UserInterface
	 */
	public function getActualUserBackend(string $uid): ?UserInterface {
		foreach (self::$backends as $backend) {
			if ($backend->userExists($uid)) {
				return $backend;
			}
		}

		return null;
	}

	/**
	 * Registers the used backends, used later to get the actual user backend
	 * of the user.
	 *
	 * @param \OCP\UserInterface[] $backends
	 */
	public function registerBackends(array $backends): void {
		self::$backends = $backends;
	}

	/**
	 * @throws \OCP\DB\Exception
	 * @return string[]
	 */
	private function getAttributeKeys(string $name): array {
		$settings = $this->settings->get($this->settings->getProviderId());
		$keys = explode(' ', $settings[$name] ?? $this->appConfig->getAppValueString($name, ''));

		if (count($keys) === 1 && $keys[0] === '') {
			throw new \InvalidArgumentException('Attribute is not configured');
		}
		return $keys;
	}

	private function getAttributeValue(string $name, array $attributes): string {
		$keys = $this->getAttributeKeys($name);

		$value = '';
		foreach ($keys as $key) {
			if (isset($attributes[$key])) {
				if (is_array($attributes[$key])) {
					foreach ($attributes[$key] as $attribute_part_value) {
						if ($value !== '') {
							$value .= ' ';
						}
						$value .= $attribute_part_value;
					}
				} else {
					if ($value !== '') {
						$value .= ' ';
					}
					$value .= $attributes[$key];
				}
			}
		}

		return $value;
	}

	public function updateAttributes(string $uid): void {
		$attributes = $this->userData->getAttributes();
		$user = $this->userManager->get($uid);
		try {
			$newEmail = $this->getAttributeValue('saml-attribute-mapping-email_mapping', $attributes);
			$this->logger->debug('Email attribute content: {email}', ['app' => 'user_saml', 'email' => $newEmail]);
		} catch (\InvalidArgumentException $e) {
			$this->logger->debug('Failed to fetch email attribute: {exception}', ['app' => 'user_saml', 'exception' => $e->getMessage()]);
			$newEmail = null;
		}
		try {
			$newDisplayname = $this->getAttributeValue('saml-attribute-mapping-displayName_mapping', $attributes);
			$this->logger->debug('Display name attribute content: {displayName}', ['app' => 'user_saml', 'displayName' => $newDisplayname]);
		} catch (\InvalidArgumentException $e) {
			$this->logger->debug('Failed to fetch display name attribute: {exception}', ['app' => 'user_saml', 'exception' => $e->getMessage()]);
			$newDisplayname = null;
		}
		try {
			$newQuota = $this->getAttributeValue('saml-attribute-mapping-quota_mapping', $attributes);
			$this->logger->debug('Quota attribute content: {quota}', ['app' => 'user_saml', 'quota' => $newQuota]);
			if ($newQuota === '') {
				$newQuota = 'default';
			}
		} catch (\InvalidArgumentException $e) {
			$this->logger->debug('Failed to fetch quota attribute: {exception}', ['app' => 'user_saml', 'exception' => $e->getMessage()]);
			$newQuota = null;
		}

		try {
			$newGroups = $this->userData->getGroups();
			$this->logger->debug('Group attribute content: {groups}', ['app' => 'user_saml', 'groups' => json_encode($newGroups)]);
		} catch (\InvalidArgumentException $e) {
			$this->logger->debug('Failed to fetch group attribute: {exception}', ['app' => 'user_saml', 'exception' => $e->getMessage()]);
			$newGroups = null;
		}

		if ($user !== null) {
			$this->logger->debug('Updating attributes for existing user', ['app' => 'user_saml', 'user' => $user->getUID()]);
			$currentEmail = (string)$user->getSystemEMailAddress();
			if ($newEmail !== null
				&& $currentEmail !== $newEmail) {
				$user->setSystemEMailAddress($newEmail);
				$this->logger->debug('Email address updated', ['app' => 'user_saml', 'user' => $user->getUID()]);
			} else {
				$this->logger->debug('Email address not updated', [
					'app' => 'user_saml',
					'user' => $user->getUID(),
					'currentEmail' => $currentEmail,
					'newEmail' => $newEmail,
				]);
			}
			$currentDisplayname = $this->getDisplayName($uid);
			if ($newDisplayname !== null
				&& $currentDisplayname !== $newDisplayname) {
				$user->setDisplayName($newDisplayname);
				$this->logger->debug('Display name updated', ['app' => 'user_saml', 'user' => $user->getUID()]);
				$this->eventDispatcher->dispatchTyped(new UserChangedEvent($user, 'displayName', $newDisplayname, $currentDisplayname));
				$this->logger->debug('Display name update event dispatched', ['app' => 'user_saml', 'user' => $user->getUID()]);
			} else {
				$this->logger->debug('Display name not updated', [
					'app' => 'user_saml',
					'user' => $user->getUID(),
					'newDisplayname' => $newDisplayname,
					'currentDisplayname' => $currentDisplayname,
				]);
			}

			if ($newQuota !== null) {
				$user->setQuota($newQuota);
				$this->logger->debug('Quota updated', ['app' => 'user_saml', 'user' => $user->getUID()]);
			} else {
				$this->logger->debug('Quota not updated', [
					'app' => 'user_saml',
					'user' => $user->getUID(),
				]);
			}

			$this->groupManager->handleIncomingGroups($user, $newGroups ?? []);
			$this->logger->debug('Incoming groups updated', [
				'app' => 'user_saml',
				'user' => $user->getUID(),
				'groups' => $newGroups,
			]);
		}
	}

	#[\Override]
	public function countUsers(int $limit = 0): int|false {
		return $this->directory->count(self::BACKEND_ID);
	}

	#[\Override]
	public function searchKnownUsersByDisplayName(string $searcher, string $pattern, ?int $limit = null, ?int $offset = null): array {
		return $this->toDisplayNames($this->directory->searchKnownUsers(self::BACKEND_ID, $searcher, $pattern, $this->fixLimit($limit), $offset));
	}

	private function fixLimit(?int $limit): ?int {
		if (is_int($limit) && $limit >= 0) {
			return $limit;
		}

		return null;
	}
}
