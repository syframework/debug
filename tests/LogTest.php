<?php
namespace Sy\Debug\Tests;

use PHPUnit\Framework\TestCase;
use Sy\Debug\Log;

class LogTest extends TestCase {

	public function testDefaults(): void {
		$log = new Log(array());
		$this->assertSame('', $log->getMessage());
		$this->assertSame(Log::NOTICE, $log->getLevel());
		$this->assertSame('Notice', $log->getLevelName());
		$this->assertSame('', $log->getType());
		$this->assertSame('', $log->getTag());
		$this->assertEqualsWithDelta(time(), $log->getTime(), 1);
	}

	public function testReadsEveryInfoKey(): void {
		$log = new Log(array(
			'message'  => 'hello',
			'level'    => Log::ERR,
			'type'     => 'QueryLog',
			'file'     => '/tmp/file.php',
			'line'     => 42,
			'function' => 'doSomething',
			'class'    => 'Some\\Class',
			'tag'      => 'sql',
		));
		$this->assertSame('hello', $log->getMessage());
		$this->assertSame(Log::ERR, $log->getLevel());
		$this->assertSame('Error', $log->getLevelName());
		$this->assertSame('QueryLog', $log->getType());
		$this->assertSame('/tmp/file.php', $log->getFile());
		$this->assertSame(42, $log->getLine());
		$this->assertSame('doSomething', $log->getFunction());
		$this->assertSame('Some\\Class', $log->getClass());
		$this->assertSame('sql', $log->getTag());
	}

	/**
	 * The numeric levels are part of the contract: WebLogger counts every
	 * entry at or below ERR, so the ordering must not change.
	 */
	public function testLevelValues(): void {
		$this->assertSame(0, Log::EMERG);
		$this->assertSame(1, Log::ALERT);
		$this->assertSame(2, Log::CRIT);
		$this->assertSame(3, Log::ERR);
		$this->assertSame(4, Log::WARN);
		$this->assertSame(5, Log::NOTICE);
		$this->assertSame(6, Log::INFO);
		$this->assertSame(7, Log::DEBUG);
	}

	public function testLevelNames(): void {
		$names = array(
			Log::EMERG  => 'Emergency',
			Log::ALERT  => 'Alert',
			Log::CRIT   => 'Critical',
			Log::ERR    => 'Error',
			Log::WARN   => 'Warning',
			Log::NOTICE => 'Notice',
			Log::INFO   => 'Info',
			Log::DEBUG  => 'Debug',
		);
		foreach ($names as $level => $name) {
			$log = new Log(array('level' => $level));
			$this->assertSame($name, $log->getLevelName());
		}
	}

	public function testTimeIsRecordedAtConstruction(): void {
		$before = time();
		$log = new Log(array());
		$after = time();
		$this->assertGreaterThanOrEqual($before, $log->getTime());
		$this->assertLessThanOrEqual($after, $log->getTime());
	}

}
