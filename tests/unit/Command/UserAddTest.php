<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\User_SAML\Tests\Command;

use OCA\User_SAML\AuditLog\AuditLogger;
use OCA\User_SAML\Command\UserAdd;
use OCA\User_SAML\UserBackend;
use OCP\IUserManager;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Test\TestCase;

class UserAddTest extends TestCase {
	public function testFailsWhenProvisioningFails(): void {
		$userManager = $this->createMock(IUserManager::class);
		$userManager->method('userExists')->with('Alice')->willReturn(false);
		$backend = $this->createMock(UserBackend::class);
		$backend->expects($this->once())->method('createUserIfNotExists')->with('Alice')->willReturn(false);
		$backend->expects($this->never())->method('setDisplayName');
		$auditLogger = $this->createMock(AuditLogger::class);
		$auditLogger->expects($this->never())->method('userProvisioned');

		$input = $this->createMock(InputInterface::class);
		$input->method('getArgument')->with('uid')->willReturn('Alice');
		$output = $this->createMock(OutputInterface::class);
		$output->method('isQuiet')->willReturn(false);
		$messages = [];
		$output->method('writeln')->willReturnCallback(function (string $message) use (&$messages): void {
			$messages[] = $message;
		});

		$result = $this->invokePrivate(new UserAdd($userManager, $backend, $auditLogger), 'execute', [$input, $output]);

		$this->assertSame(Command::FAILURE, $result);
		$this->assertContains('<error>The account "Alice" could not be added to the SAML backend.</error>', $messages);
	}
}
