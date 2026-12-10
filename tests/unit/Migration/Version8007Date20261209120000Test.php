<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Tests\Migration;

use NCU\User\Directory\IUserDirectory;
use OCA\User_SAML\Migration\Version3001Date20200630193443;
use OC\Migration\NullOutput;
use OC\DB\SchemaWrapper;
use OC\DB\Connection;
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

	private static bool $createdTable = false;

	/**
	 * Create user_saml_users as the app's earlier migrations did, as installing the app drops it
	 */
	public static function createUserSamlUsersTable(): bool {
		$connection = Server::get(Connection::class);
		if ($connection->tableExists('user_saml_users')) {
			return false;
		}
		$schema = new SchemaWrapper($connection);
		(new Version3001Date20200630193443())->changeSchema(new NullOutput(), fn () => $schema, []);
		$connection->migrateToSchema($schema->getWrappedSchema());
		return true;
	}

	#[\Override]
	public static function setUpBeforeClass(): void {
		parent::setUpBeforeClass();
		self::$createdTable = self::createUserSamlUsersTable();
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
		$this->assertSame('samlmig_alice', $alice->getUid());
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

	public function testRerunAcceptsNumericUid(): void {
		$this->insertSamlUser('918273645');
		$this->runMigration();
		$this->runMigration();

		$this->assertSame('918273645', $this->directory->getByExternalId(UserBackend::BACKEND_ID, '918273645')?->getUid());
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

	public function testSkipsUidOnlyDifferingByCaseFromStoredUser(): void {
		$this->insertSamlUser('Samlmig_case');
		$this->uids[] = 'samlmig_case';
		$this->directory->assign(self::OTHER_BACKEND, 'samlmig_case', 'samlmig_case');

		$messages = $this->runMigration();

		$warning = 'SAML user "Samlmig_case" was not copied: it conflicts with user "samlmig_case" of the ' . self::OTHER_BACKEND . ' user backend';
		$this->assertSame(['info' => [], 'warning' => [$warning], 'event' => [$warning]], $messages);
		$this->assertNull($this->directory->getByExternalId(UserBackend::BACKEND_ID, 'Samlmig_case'));
	}

	public function testCopiesOneOfTheUidsOnlyDifferingByCase(): void {
		$this->insertSamlUser('SAMLMIG_dup');
		$this->insertSamlUser('samlmig_dup');

		$messages = $this->runMigration();

		$copied = $this->directory->getByUid('samlmig_dup')?->getUid();
		$skipped = $copied === 'samlmig_dup' ? 'SAMLMIG_dup' : 'samlmig_dup';
		$warning = 'SAML user "' . $skipped . '" was not copied: it conflicts with user "' . $copied . '" of the ' . UserBackend::BACKEND_ID . ' user backend';
		$this->assertSame(['info' => [], 'warning' => [$warning], 'event' => [$warning]], $messages);
		$this->assertNull($this->directory->getByExternalId(UserBackend::BACKEND_ID, $skipped));
	}
}
