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
use OCA\User_SAML\UserBackend;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Migration\SimpleMigrationStep;
use Override;

/**
 * Copies the users provisioned by SAML into the user directory
 */
class Version8007Date20261209120000 extends SimpleMigrationStep {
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

		$this->directory->importFrom(UserBackend::BACKEND_ID, $this->getSource(), uid: 'uid', externalId: 'uid', displayName: 'displayname', home: 'home');
		foreach ($this->directory->getUnassigned(UserBackend::BACKEND_ID, $this->getSource(), 'uid') as $uid => $holder) {
			$this->reportSkipped($output, $uid, $holder);
		}
	}

	private function getSource(): IQueryBuilder {
		return $this->connection->getQueryBuilder()->from('user_saml_users');
	}

	/**
	 * @param ?IDirectoryEntry $holder the user having the user id or login name, case-insensitively
	 */
	private function reportSkipped(IOutput $output, string $uid, ?IDirectoryEntry $holder): void {
		if ($holder?->getUid() === $uid) {
			$output->info('SAML user "' . $uid . '" is provided by the ' . $holder->getBackendId() . ' user backend and keeps logging in to that account');
			return;
		}
		$reason = $holder === null
			? 'its external id is already used by another user'
			: 'it conflicts with user "' . $holder->getUid() . '" of the ' . $holder->getBackendId() . ' user backend';
		$this->warn($output, 'SAML user "' . $uid . '" was not copied: ' . $reason);
	}

	private function warn(IOutput $output, string $message): void {
		$output->warning($message);
		$this->eventDispatcher->dispatchTyped(new RepairWarningEvent($message));
	}
}
