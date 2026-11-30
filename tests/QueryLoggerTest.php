<?php
namespace Sy\Debug\Tests;

use PHPUnit\Framework\TestCase;
use Sy\Debug\Log;
use Sy\Debug\QueryLogger;

class QueryLoggerTest extends TestCase {

	public function testStartsEmpty(): void {
		$this->assertSame(array(), (new QueryLogger())->getLogs());
	}

	public function testKeepsOnlyQueryLogs(): void {
		$logger = new QueryLogger();
		$query  = new Log(array('message' => 'SELECT 1', 'type' => 'QueryLog'));
		$other  = new Log(array('message' => 'hello', 'type' => 'FileLog'));
		$logger->write($query);
		$logger->write($other);
		$this->assertSame(array($query), $logger->getLogs());
	}

	public function testIgnoresATypelessLog(): void {
		$logger = new QueryLogger();
		$logger->write(new Log(array('message' => 'SELECT 1')));
		$this->assertSame(array(), $logger->getLogs());
	}

}
