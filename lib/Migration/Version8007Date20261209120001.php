<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Migration;

use Closure;
use NCU\User\Directory\IUserDirectory;
use OC\Repair\Events\RepairWarningEvent;
use OCA\User_SAML\UserBackend;
use OCP\DB\ISchemaWrapper;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IDBConnection;
use OCP\Migration\Attributes\DropTable;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use Override;

/**
 * Drops user_saml_users once all of its users are in the user directory, either as
 * SAML users or as users of another backend that SAML logs them in to
 */
#[DropTable(table: 'user_saml_users', description: 'SAML users are stored in oc_user_directory')]
class Version8007Date20261209120001 extends SimpleMigrationStep {
	private const BATCH_SIZE = 1000;

	public function __construct(
		private readonly IDBConnection $connection,
		private readonly IUserDirectory $directory,
		private readonly IEventDispatcher $eventDispatcher,
	) {
	}

	#[Override]
	public function changeSchema(IOutput $output, Closure $schemaClosure, array $options): ?ISchemaWrapper {
		/** @var ISchemaWrapper $schema */
		$schema = $schemaClosure();
		if (!$schema->hasTable('user_saml_users')) {
			return null;
		}

		$uncopied = $this->connection->tableExists('user_saml_users') ? $this->countUncopiedUsers() : 0;
		if ($uncopied > 0) {
			$message = 'The user_saml_users table is kept: ' . $uncopied . ' of its users are not in the user directory';
			$output->warning($message);
			$this->eventDispatcher->dispatchTyped(new RepairWarningEvent($message));
			return null;
		}

		$schema->dropTable('user_saml_users');
		return $schema;
	}

	private function countUncopiedUsers(): int {
		$uncopied = 0;
		$lastUid = null;
		do {
			$select = $this->connection->getQueryBuilder();
			$select->select('uid')
				->from('user_saml_users')
				->orderBy('uid', 'ASC')
				->setMaxResults(self::BATCH_SIZE);
			if ($lastUid !== null) {
				$select->where($select->expr()->gt('uid', $select->createNamedParameter($lastUid)));
			}
			$result = $select->executeQuery();
			$uids = array_values(array_map(static fn (array $row): string => (string)$row['uid'], $result->fetchAll()));
			$result->closeCursor();
			if ($uids === []) {
				break;
			}
			$lastUid = end($uids);

			$copied = $this->directory->getByExternalIds(UserBackend::BACKEND_ID, $uids);
			foreach ($uids as $uid) {
				if ($uid !== '' && !isset($copied[$uid]) && !$this->isOwnedByOtherBackend($uid)) {
					$uncopied++;
				}
			}
		} while (count($uids) === self::BATCH_SIZE);
		return $uncopied;
	}

	private function isOwnedByOtherBackend(string $uid): bool {
		$entry = $this->directory->getByLegacyUid($uid);
		return $entry !== null && $entry->getBackendId() !== UserBackend::BACKEND_ID && $entry->getLegacyUid() === $uid;
	}
}
