<?php
namespace Sy\Debug\Tests;

use PHPUnit\Framework\TestCase;
use Sy\Debug\Log;
use Sy\Debug\WebLogger;

class WebLoggerTest extends TestCase {

	public function testStartsEmpty(): void {
		$logger = new WebLogger();
		$this->assertSame(array(), $logger->getLogs());
		$this->assertSame(0, $logger->getNbError());
	}

	public function testCollectsTheLogsInOrder(): void {
		$logger = new WebLogger();
		$first  = new Log(array('message' => 'first'));
		$second = new Log(array('message' => 'second'));
		$logger->write($first);
		$logger->write($second);
		$this->assertSame(array($first, $second), $logger->getLogs());
	}

	public function testCountsEveryLevelAtOrBelowError(): void {
		$logger = new WebLogger();
		foreach (array(Log::EMERG, Log::ALERT, Log::CRIT, Log::ERR) as $level) {
			$logger->write(new Log(array('level' => $level)));
		}
		$this->assertSame(4, $logger->getNbError());
	}

	public function testDoesNotCountWarningsAndBelow(): void {
		$logger = new WebLogger();
		foreach (array(Log::WARN, Log::NOTICE, Log::INFO, Log::DEBUG) as $level) {
			$logger->write(new Log(array('level' => $level)));
		}
		$this->assertSame(0, $logger->getNbError());
		$this->assertCount(4, $logger->getLogs());
	}

}
