<?php

declare(strict_types=1);
/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Tests\Service;

use OCA\User_SAML\AuditLog\AuditLogger;
use OCA\User_SAML\GroupBackend;
use OCA\User_SAML\Service\GroupMigration;
use OCP\DB\QueryBuilder\IExpressionBuilder;
use OCP\DB\QueryBuilder\IQueryBuilder;
use OCP\IDBConnection;
use OCP\IGroupManager;
use Override;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;
use Test\TestCase;

class GroupMigrationTest extends TestCase {
	private GroupBackend&MockObject $ownGroupBackend;
	private IDBConnection&MockObject $dbc;
	private IQueryBuilder&MockObject $queryBuilder;
	private AuditLogger&MockObject $auditLogger;
	private GroupMigration&MockObject $groupMigration;

	#[Override]
	protected function setUp(): void {
		parent::setUp();
		$this->ownGroupBackend = $this->createMock(GroupBackend::class);
		$this->dbc = $this->createMock(IDBConnection::class);
		$this->queryBuilder = $this->createMock(IQueryBuilder::class);
		$this->queryBuilder->method('delete')->willReturnSelf();
		$this->queryBuilder->method('where')->willReturnSelf();
		$this->queryBuilder->method('expr')->willReturn($this->createMock(IExpressionBuilder::class));
		$this->dbc->method('getQueryBuilder')->willReturn($this->queryBuilder);
		$this->auditLogger = $this->createMock(AuditLogger::class);
		$this->groupMigration = $this->getMockBuilder(GroupMigration::class)
			->setConstructorArgs([
				$this->ownGroupBackend,
				$this->createMock(IGroupManager::class),
				$this->dbc,
				$this->createMock(LoggerInterface::class),
				$this->auditLogger,
			])
			->onlyMethods(['migrateGroupUsers', 'cleanUpOldGroupUsers'])
			->getMock();
		$this->groupMigration->method('migrateGroupUsers')->willReturn(true);
	}

	public function testMigrateGroupIsAuditLogged(): void {
		$this->queryBuilder->method('executeStatement')->willReturn(1);
		$this->ownGroupBackend->method('createGroup')->with('admins')->willReturn('admins');
		$this->dbc->expects($this->once())->method('commit');
		$this->auditLogger->expects($this->once())
			->method('groupMigrated')
			->with('admins');

		$this->assertTrue($this->groupMigration->migrateGroup('admins'));
	}

	public function testFailedMigrateGroupIsNotAuditLogged(): void {
		$this->queryBuilder->method('executeStatement')->willReturn(0);
		$this->dbc->expects($this->once())->method('rollBack');
		$this->auditLogger->expects($this->never())
			->method('groupMigrated');

		$this->assertFalse($this->groupMigration->migrateGroup('admins'));
	}
}
