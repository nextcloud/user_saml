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
use OCA\User_SAML\Migration\Version8007Date20261209120001;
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
class Version8007Date20261209120001Test extends TestCase {
	private const OTHER_BACKEND = 'user_saml_migration_test_backend';

	private static bool $createdTable = false;

	#[\Override]
	public static function setUpBeforeClass(): void {
		parent::setUpBeforeClass();
		self::$createdTable = Version8007Date20261209120000Test::createUserSamlUsersTable();
	}

	#[\Override]
	public static function tearDownAfterClass(): void {
		if (self::$createdTable) {
			Server::get(IDBConnection::class)->dropTable('user_saml_users');
		}
		parent::tearDownAfterClass();
	}

	private IDBConnection $db;
	private IUserDirectory $directory;
	/** @var list<string> */
	private array $uids = [];
	/** @var list<string> SAML users of other tests that the copy migration may copy */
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
				$this->directory->unassign($entry->getBackendId(), $entry);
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
					$this->directory->unassign($entry->getBackendId(), $entry);
				}
			}
		}
		parent::tearDown();
	}

	private function insertSamlUser(string $uid): void {
		$this->uids[] = $uid;
		$qb = $this->db->getQueryBuilder();
		$qb->insert('user_saml_users')
			->setValue('uid', $qb->createNamedParameter($uid))
			->setValue('displayname', $qb->createNamedParameter(''))
			->setValue('home', $qb->createNamedParameter(''))
			->executeStatement();
	}

	private function runCopyMigration(): void {
		$migration = new Version8007Date20261209120000($this->db, $this->directory, $this->createMock(IEventDispatcher::class));
		$migration->postSchemaChange($this->createMock(IOutput::class), fn () => $this->createMock(ISchemaWrapper::class), []);
	}

	public function testDropsTableWhenAllUsersAreAccountedFor(): void {
		$this->insertSamlUser('samlmig_copied');
		$this->insertSamlUser('samlmig_other');
		$this->directory->assign(self::OTHER_BACKEND, 'samlmig_other', 'samlmig_other');
		$this->runCopyMigration();

		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')->with('user_saml_users')->willReturn(true);
		$schema->expects($this->once())->method('dropTable')->with('user_saml_users');
		$output = $this->createMock(IOutput::class);
		$output->expects($this->never())->method('warning');
		$eventDispatcher = $this->createMock(IEventDispatcher::class);
		$eventDispatcher->expects($this->never())->method('dispatchTyped');

		$migration = new Version8007Date20261209120001($this->db, $this->directory, $eventDispatcher);
		$this->assertSame($schema, $migration->changeSchema($output, fn () => $schema, []));
	}

	public function testKeepsTableWithUncopiedUsers(): void {
		$this->insertSamlUser('samlmig_uncopied');

		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')->with('user_saml_users')->willReturn(true);
		$schema->expects($this->never())->method('dropTable');
		$output = $this->createMock(IOutput::class);
		$output->expects($this->once())->method('warning')->with($this->stringContains('user_saml_users table is kept'));
		$eventDispatcher = $this->createMock(IEventDispatcher::class);
		$eventDispatcher->expects($this->once())->method('dispatchTyped')
			->with($this->callback(fn (RepairWarningEvent $event): bool => str_contains($event->getMessage(), 'user_saml_users table is kept')));

		$migration = new Version8007Date20261209120001($this->db, $this->directory, $eventDispatcher);
		$this->assertNull($migration->changeSchema($output, fn () => $schema, []));
	}

	public function testDropsTableFromSchemaWhenDatabaseNoLongerHasIt(): void {
		$connection = $this->createMock(IDBConnection::class);
		$connection->method('tableExists')->with('user_saml_users')->willReturn(false);
		$connection->expects($this->never())->method('getQueryBuilder');
		$schema = $this->createMock(ISchemaWrapper::class);
		$schema->method('hasTable')->with('user_saml_users')->willReturn(true);
		$schema->expects($this->once())->method('dropTable')->with('user_saml_users');

		$migration = new Version8007Date20261209120001($connection, $this->directory, $this->createMock(IEventDispatcher::class));
		$this->assertSame($schema, $migration->changeSchema($this->createMock(IOutput::class), fn () => $schema, []));
	}
}
