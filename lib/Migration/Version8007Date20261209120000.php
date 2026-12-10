<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Migration;

use Closure;
use OC\Repair\Events\RepairWarningEvent;
use NCU\User\Directory\IDirectoryEntry;
use NCU\User\Directory\IUserDirectory;
use NCU\User\Directory\NewDirectoryEntry;
use OCA\User_SAML\UserBackend;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use Override;

/**
 * Copies the users provisioned by SAML into the user directory
 */
class Version8007Date20261209120000 extends SimpleMigrationStep {
	private const BATCH_SIZE = 1000;

	public function __construct(
		private readonly IDBConnection $connection,
		private readonly IUserDirectory $directory,
		private readonly IEventDispatcher $eventDispatcher,
	) {
	}

	#[Override]
	public function postSchemaChange(IOutput $output, Closure $schemaClosure, array $options): void {
		if (!$this->connection->tableExists('user_saml_users')) {
			return;
		}

		$lastUid = null;
		do {
			$select = $this->connection->getQueryBuilder();
			$select->select('uid', 'displayname', 'home')
				->from('user_saml_users')
				->orderBy('uid', 'ASC')
				->setMaxResults(self::BATCH_SIZE);
			if ($lastUid !== null) {
				$select->where($select->expr()->gt('uid', $select->createNamedParameter($lastUid)));
			}
			$result = $select->executeQuery();
			$rows = $result->fetchAll();
			$result->closeCursor();

			$entries = [];
			foreach ($rows as $row) {
				$uid = (string)$row['uid'];
				$lastUid = $uid;
				if ($uid === '') {
					continue;
				}
				$displayName = (string)$row['displayname'];
				$home = (string)$row['home'];
				$entries[] = new NewDirectoryEntry(
					externalId: $uid,
					legacyUid: $uid,
					displayName: $displayName === '' ? null : $displayName,
					home: $home === '' ? null : $home,
				);
			}

			if ($entries === []) {
				continue;
			}
			$result = $this->directory->import(UserBackend::BACKEND_ID, $entries);
			foreach ($result->getRenamed() as $uid => $entry) {
				$this->warn($output, 'SAML user "' . $uid . '" only differs by case from another user and now logs in as "' . $entry->getIdentifier() . '"');
			}
			foreach ($result->getConflicts() as $uid => $owner) {
				$this->reportConflict($output, $uid, $owner);
			}
		} while (count($rows) === self::BATCH_SIZE);
	}

	/**
	 * @param IDirectoryEntry|null $owner the entry holding the user id, or null when another row of the batch does
	 */
	private function reportConflict(IOutput $output, string $uid, ?IDirectoryEntry $owner): void {
		if ($owner !== null && $owner->getBackendId() === UserBackend::BACKEND_ID && $owner->getExternalId() === $uid) {
			return;
		}
		if ($owner !== null && $owner->getLegacyUid() === $uid) {
			$output->info('SAML user "' . $uid . '" is provided by the ' . $owner->getBackendId() . ' user backend and keeps logging in to that account');
			return;
		}
		$this->warn($output, 'SAML user "' . $uid . '" was not copied: its user id or external id is already used by another user');
	}

	private function warn(IOutput $output, string $message): void {
		$output->warning($message);
		$this->eventDispatcher->dispatchTyped(new RepairWarningEvent($message));
	}
}
