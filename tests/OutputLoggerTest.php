<?php
namespace Sy\Debug\Tests;

use PHPUnit\Framework\TestCase;
use Sy\Debug\Log;
use Sy\Debug\OutputLogger;

class OutputLoggerTest extends TestCase {

	public function testWritesTheMessageOnItsOwnLine(): void {
		$logger = new OutputLogger();
		ob_start();
		$logger->write(new Log(array('message' => 'hello')));
		$output = ob_get_clean();
		$this->assertSame('hello' . PHP_EOL, $output);
	}

	public function testWritesOneLinePerLog(): void {
		$logger = new OutputLogger();
		ob_start();
		$logger->write(new Log(array('message' => 'first')));
		$logger->write(new Log(array('message' => 'second')));
		$output = ob_get_clean();
		$this->assertSame('first' . PHP_EOL . 'second' . PHP_EOL, $output);
	}

	public function testWritesAnEmptyLineWithoutMessage(): void {
		$logger = new OutputLogger();
		ob_start();
		$logger->write(new Log(array()));
		$this->assertSame(PHP_EOL, ob_get_clean());
	}

}
