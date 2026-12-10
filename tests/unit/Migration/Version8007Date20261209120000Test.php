<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Tests\Migration;

use NCU\User\Directory\IUserDirectory;
use OC\Repair\Events\RepairWarningEvent;
use OCA\User_SAML\Migration\Version8007Date20261209120000;
use OCA\User_SAML\UserBackend;
use OCP\DB\ISchemaWrapper;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IDBConnection;
use OCP\Migration\IOutput;
use OCP\Server;
use Test\TestCase;

/**
 * @group DB
 */
class Version8007Date20261209120000Test extends TestCase {
	private const OTHER_BACKEND = 'user_saml_migration_test_backend';

	private IDBConnection $db;
	private IUserDirectory $directory;
	/** @var list<string> */
	private array $uids = [];
	/** @var list<string> SAML users of other tests that the migration may copy */
	private array $uncopiedUids = [];

	#[\Override]
	protected function setUp(): void {
		parent::setUp();
		$this->db = Server::get(IDBConnection::class);
		$this->directory = Server::get(IUserDirectory::class);

		$result = $this->db->getQueryBuilder()->select('uid')->from('user_saml_users')->executeQuery();
		foreach ($result->fetchAll() as $row) {
			$uid = (string)$row['uid'];
			if ($this->directory->getByExternalId(UserBackend::BACKEND_ID, $uid) === null) {
				$this->uncopiedUids[] = $uid;
			}
		}
		$result->closeCursor();
	}

	#[\Override]
	protected function tearDown(): void {
		foreach ($this->uncopiedUids as $uid) {
			$entry = $this->directory->getByExternalId(UserBackend::BACKEND_ID, $uid);
			if ($entry !== null) {
				$this->directory->unassign($entry);
			}
		}
		foreach ($this->uids as $uid) {
			$qb = $this->db->getQueryBuilder();
			$qb->delete('user_saml_users')
				->where($qb->expr()->eq('uid', $qb->createNamedParameter($uid)))
				->executeStatement();
			foreach ([UserBackend::BACKEND_ID, self::OTHER_BACKEND] as $backendId) {
				$entry = $this->directory->getByExternalId($backendId, $uid);
				if ($entry !== null) {
					$this->directory->unassign($entry);
				}
			}
		}
		parent::tearDown();
	}

	private function insertSamlUser(string $uid, string $displayName = '', string $home = ''): void {
		$this->uids[] = $uid;
		$qb = $this->db->getQueryBuilder();
		$qb->insert('user_saml_users')
			->setValue('uid', $qb->createNamedParameter($uid))
			->setValue('displayname', $qb->createNamedParameter($displayName))
			->setValue('home', $qb->createNamedParameter($home))
			->executeStatement();
	}

	/**
	 * @return array{info: list<string>, warning: list<string>, event: list<string>}
	 */
	private function runMigration(): array {
		$messages = ['info' => [], 'warning' => [], 'event' => []];
		$output = $this->createMock(IOutput::class);
		$output->method('info')->willReturnCallback(function (string $message) use (&$messages): void {
			$messages['info'][] = $message;
		});
		$output->method('warning')->willReturnCallback(function (string $message) use (&$messages): void {
			$messages['warning'][] = $message;
		});

		$eventDispatcher = $this->createMock(IEventDispatcher::class);
		$eventDispatcher->method('dispatchTyped')->willReturnCallback(function (RepairWarningEvent $event) use (&$messages): void {
			$messages['event'][] = $event->getMessage();
		});

		$migration = new Version8007Date20261209120000($this->db, $this->directory, $eventDispatcher);
		$migration->postSchemaChange($output, fn () => $this->createMock(ISchemaWrapper::class), []);

		$own = fn (string $message): bool => str_contains($message, '"samlmig_') || str_contains($message, '"Samlmig_') || str_contains($message, '"SAMLMIG_');
		return [
			'info' => array_values(array_filter($messages['info'], $own)),
			'warning' => array_values(array_filter($messages['warning'], $own)),
			'event' => array_values(array_filter($messages['event'], $own)),
		];
	}

	public function testCopiesUsers(): void {
		$this->insertSamlUser('samlmig_alice', 'Alice', '/srv/samlmig_alice');
		$this->insertSamlUser('samlmig_bob');

		$messages = $this->runMigration();

		$this->assertSame(['info' => [], 'warning' => [], 'event' => []], $messages);
		$alice = $this->directory->getByExternalId(UserBackend::BACKEND_ID, 'samlmig_alice');
		$this->assertNotNull($alice);
		$this->assertSame('samlmig_alice', $alice->getLegacyUid());
		$this->assertSame('Alice', $alice->getDisplayName());
		$this->assertSame('/srv/samlmig_alice', $alice->getHome());
		$bob = $this->directory->getByExternalId(UserBackend::BACKEND_ID, 'samlmig_bob');
		$this->assertNull($bob?->getDisplayName());
		$this->assertNull($bob?->getHome());
	}

	public function testRerunIsSilent(): void {
		$this->insertSamlUser('samlmig_rerun', 'Rerun');
		$this->runMigration();

		$this->assertSame(['info' => [], 'warning' => [], 'event' => []], $this->runMigration());
		$this->assertNotNull($this->directory->getByExternalId(UserBackend::BACKEND_ID, 'samlmig_rerun'));
	}

	public function testSkipsUserOfAnotherBackendWithInfo(): void {
		$this->insertSamlUser('samlmig_other', 'Other');
		$this->directory->assign(self::OTHER_BACKEND, 'samlmig_other', 'samlmig_other');

		$messages = $this->runMigration();

		$this->assertSame([], $messages['warning']);
		$this->assertSame([], $messages['event']);
		$this->assertCount(1, $messages['info']);
		$this->assertStringContainsString(self::OTHER_BACKEND, $messages['info'][0]);
		$this->assertNull($this->directory->getByExternalId(UserBackend::BACKEND_ID, 'samlmig_other'));
	}

	public function testRenamesUidOnlyDifferingByCaseFromStoredUser(): void {
		$this->insertSamlUser('Samlmig_case');
		$this->uids[] = 'samlmig_case';
		$this->directory->assign(self::OTHER_BACKEND, 'samlmig_case', 'samlmig_case');

		$messages = $this->runMigration();

		$warning = 'SAML user "Samlmig_case" only differs by case from another user and now logs in as "Samlmig_case_1"';
		$this->assertSame(['info' => [], 'warning' => [$warning], 'event' => [$warning]], $messages);
		$this->assertSame('Samlmig_case_1', $this->directory->getByExternalId(UserBackend::BACKEND_ID, 'Samlmig_case')?->getIdentifier());
	}

	public function testRenamesSamlUidsOnlyDifferingByCase(): void {
		$this->insertSamlUser('SAMLMIG_dup');
		$this->insertSamlUser('samlmig_dup');

		$messages = $this->runMigration();

		$this->assertSame([], $messages['info']);
		$this->assertCount(1, $messages['warning']);
		$this->assertSame($messages['warning'], $messages['event']);
		$upper = $this->directory->getByExternalId(UserBackend::BACKEND_ID, 'SAMLMIG_dup');
		$lower = $this->directory->getByExternalId(UserBackend::BACKEND_ID, 'samlmig_dup');
		$this->assertNotNull($upper);
		$this->assertNotNull($lower);
		$renamed = $upper->getIdentifier() === 'SAMLMIG_dup' ? $lower : $upper;
		$this->assertStringContainsString('"' . $renamed->getLegacyUid() . '" only differs by case from another user and now logs in as "' . $renamed->getIdentifier() . '"', $messages['warning'][0]);
	}
}
