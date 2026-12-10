<?php

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

declare(strict_types=1);

namespace OCA\IntegrationGrist\Tests\Unit\Controller;

use OCA\IntegrationGrist\AppInfo\Application;
use OCA\IntegrationGrist\AuditLog\Operation;
use OCA\IntegrationGrist\Controller\GristController;
use OCA\IntegrationGrist\Service\UtilsService;
use OCP\Config\IUserConfig;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IRequest;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class GristControllerTest extends TestCase {
	private IUserConfig&MockObject $userConfig;
	private UtilsService&MockObject $utilsService;
	private IEventDispatcher&MockObject $eventDispatcher;
	private GristController $controller;

	protected function setUp(): void {
		parent::setUp();
		$this->userConfig = $this->createMock(IUserConfig::class);
		$this->utilsService = $this->createMock(UtilsService::class);
		$this->eventDispatcher = $this->createMock(IEventDispatcher::class);
		$this->controller = new GristController(
			Application::APP_ID,
			$this->createMock(IRequest::class),
			$this->userConfig,
			$this->utilsService,
			$this->eventDispatcher,
			'alice',
		);
	}

	public function testSettingTokenLogsAccountConnected(): void {
		$this->utilsService->expects($this->once())
			->method('setEncryptedUserValueString')
			->with('alice', 'token', 'secret-token');
		$this->userConfig->method('getValueString')
			->with('alice', Application::APP_ID, 'url')
			->willReturn('https://grist.example.com/');
		$event = $this->captureEvent();

		$this->controller->setConfig(['token' => 'secret-token']);

		$this->assertSame('User %s connected their Grist account at %s', $event[0]->getLogMessage());
		$this->assertSame(['userId' => 'alice', 'url' => 'https://grist.example.com/'], $event[0]->getParameters());
		$this->assertOperation(Operation::AccountConnected, $event[0]);
	}

	public function testClearingTokenLogsAccountDisconnected(): void {
		$event = $this->captureEvent();

		$this->controller->setConfig(['token' => '']);

		$this->assertSame('User %s disconnected their Grist account', $event[0]->getLogMessage());
		$this->assertSame(['userId' => 'alice'], $event[0]->getParameters());
		$this->assertOperation(Operation::AccountDisconnected, $event[0]);
	}

	public function testSettingUrlOnlyLogsNothing(): void {
		$this->eventDispatcher->expects($this->never())->method('dispatchTyped');

		$this->controller->setConfig(['url' => 'https://grist.example.com']);
	}

	/**
	 * @return \ArrayObject<int, CriticalActionPerformedEvent> filled with the dispatched event
	 */
	private function captureEvent(): \ArrayObject {
		$events = new \ArrayObject();
		$this->eventDispatcher->expects($this->once())
			->method('dispatchTyped')
			->willReturnCallback(static function (CriticalActionPerformedEvent $event) use ($events): void {
				$events[] = $event;
			});
		return $events;
	}

	private function assertOperation(Operation $operation, CriticalActionPerformedEvent $event): void {
		if (method_exists($event, 'getOperation')) {
			$this->assertSame($operation->value, $event->getOperation());
		}
	}
}
