<?php

declare(strict_types=1);
/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Tests\AuditLog;

use OCA\User_SAML\AuditLog\AuditLogger;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use Override;
use PHPUnit\Framework\MockObject\MockObject;
use Test\TestCase;

class AuditLoggerTest extends TestCase {
	private IEventDispatcher&MockObject $eventDispatcher;
	private AuditLogger $auditLogger;
	private ?CriticalActionPerformedEvent $event = null;

	#[Override]
	protected function setUp(): void {
		parent::setUp();
		if (!method_exists(CriticalActionPerformedEvent::class, 'getOperation')) {
			$this->markTestSkipped('CriticalActionPerformedEvent has no operation before Nextcloud 36');
		}
		$this->eventDispatcher = $this->createMock(IEventDispatcher::class);
		$this->eventDispatcher->method('dispatchTyped')
			->willReturnCallback(function (CriticalActionPerformedEvent $event): void {
				$this->event = $event;
			});
		$this->auditLogger = new AuditLogger($this->eventDispatcher);
	}

	public function testNullParametersAreLoggedAsEmptyStrings(): void {
		$this->auditLogger->userProvisioned('alice', null, 'occ');

		$this->assertNotNull($this->event);
		$this->assertSame(['userId' => 'alice', 'providerId' => '', 'source' => 'occ'], $this->event->getParameters());
	}

	public function testGroupMembershipRemoved(): void {
		$this->auditLogger->groupMembershipRemoved('alice', 'admins');

		$this->assertNotNull($this->event);
		$this->assertOperation('user_saml.group_membership.removed');
		$this->assertSame('User %s was removed from group %s by SAML group mapping', $this->event->getLogMessage());
		$this->assertSame(['userId' => 'alice', 'groupId' => 'admins'], $this->event->getParameters());
	}

	public function testGroupMigrated(): void {
		$this->auditLogger->groupMigrated('admins');

		$this->assertNotNull($this->event);
		$this->assertOperation('user_saml.group.migrated');
		$this->assertSame('Local group %s was migrated to the SAML group backend', $this->event->getLogMessage());
		$this->assertSame(['groupId' => 'admins'], $this->event->getParameters());
	}

	private function assertOperation(string $operation): void {
		$this->assertNotNull($this->event);
		if (method_exists($this->event, 'getOperation')) {
			$this->assertSame($operation, $this->event->getOperation());
		}
	}
}
