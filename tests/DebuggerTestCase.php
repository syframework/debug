<?php
namespace Sy\Debug\Tests;

use PHPUnit\Framework\TestCase;
use Sy\Debug\Debugger;

/**
 * Base class for the tests that go through the Debugger singleton.
 *
 * The singleton keeps its state for the whole process, so every test gets a
 * fresh instance and the superglobals it reads are restored afterwards.
 */
abstract class DebuggerTestCase extends TestCase {

	private array $previousGet = array();

	protected function setUp(): void {
		$this->previousGet = $_GET;
		$this->resetDebugger();
	}

	protected function tearDown(): void {
		$_GET = $this->previousGet;
		$this->resetDebugger();
	}

	/**
	 * Drop the instance held by Debugger::getInstance().
	 */
	protected function resetDebugger(): void {
		$property = new \ReflectionProperty(Debugger::class, 'instance');
		$property->setValue(null, null);
	}

	protected function debugger(): Debugger {
		return Debugger::getInstance();
	}

}
