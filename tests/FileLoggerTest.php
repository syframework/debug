<?php
namespace Sy\Debug\Tests;

use PHPUnit\Framework\TestCase;
use Sy\Debug\FileLogger;
use Sy\Debug\Log;

class FileLoggerTest extends TestCase {

	use TempDirectory;

	protected function tearDown(): void {
		$this->removeTempDir();
	}

	private function makeLog(string $message, int $level = Log::INFO, array $info = array()): Log {
		return new Log($info + array(
			'message'  => $message,
			'level'    => $level,
			'type'     => 'FileLog',
			'class'    => 'Some\\Class',
			'function' => 'doIt',
			'file'     => '/tmp/a.php',
			'line'     => 12,
		));
	}

	public function testWritesIntoAMissingDirectory(): void {
		$file = $this->makeTempDir() . '/sub/dir/debug.log';
		$logger = new FileLogger($file, 90, 'Y-m-d H:i:s');
		$logger->write($this->makeLog('hello'));
		$this->assertFileExists($file);
	}

	public function testFormatsTheEntry(): void {
		$file = $this->makeTempDir() . '/debug.log';
		$logger = new FileLogger($file, 90, 'Y-m-d H:i:s');
		$log = $this->makeLog('hello');
		$logger->write($log);
		$content = $logger->getLogs();
		$this->assertStringContainsString(date('Y-m-d H:i:s', $log->getTime()) . ' [INFO]', $content);
		$this->assertStringContainsString('[FileLog]', $content);
		$this->assertStringContainsString('Some\\Class::doIt() in /tmp/a.php line 12', $content);
		$this->assertStringContainsString('hello', $content);
	}

	public function testUsesTheGivenDateFormat(): void {
		$file = $this->makeTempDir() . '/debug.log';
		$logger = new FileLogger($file, 90, 'Y');
		$logger->write($this->makeLog('hello'));
		$this->assertStringContainsString(date('Y') . ' [INFO]', $logger->getLogs());
	}

	public function testAppendsWithinTheTtl(): void {
		$file = $this->makeTempDir() . '/debug.log';
		$logger = new FileLogger($file, 90, 'Y-m-d H:i:s');
		$logger->write($this->makeLog('first'));
		$logger->write($this->makeLog('second'));
		$content = $logger->getLogs();
		$this->assertStringContainsString('first', $content);
		$this->assertStringContainsString('second', $content);
	}

	public function testOverwritesAfterTheTtl(): void {
		$file = $this->makeTempDir() . '/debug.log';
		$logger = new FileLogger($file, 90, 'Y-m-d H:i:s');
		$logger->write($this->makeLog('first'));
		touch($file, time() - 3600);
		$logger->write($this->makeLog('second'));
		$content = $logger->getLogs();
		$this->assertStringNotContainsString('first', $content);
		$this->assertStringContainsString('second', $content);
	}

	public function testGetFile(): void {
		$file = $this->makeTempDir() . '/debug.log';
		$logger = new FileLogger($file, 90, 'Y-m-d H:i:s');
		$this->assertSame($file, $logger->getFile());
	}

	public function testGetLogsReturnsAnEmptyStringWithoutFile(): void {
		$file = $this->makeTempDir() . '/missing.log';
		$logger = new FileLogger($file, 90, 'Y-m-d H:i:s');
		$this->assertSame('', $logger->getLogs());
	}

	public function testClearLogs(): void {
		$file = $this->makeTempDir() . '/debug.log';
		$logger = new FileLogger($file, 90, 'Y-m-d H:i:s');
		$logger->write($this->makeLog('hello'));
		$logger->clearLogs();
		$this->assertFileDoesNotExist($file);
		$this->assertSame('', $logger->getLogs());
	}

	public function testClearLogsWithoutFileIsANoop(): void {
		$file = $this->makeTempDir() . '/missing.log';
		$logger = new FileLogger($file, 90, 'Y-m-d H:i:s');
		$logger->clearLogs();
		$this->assertFileDoesNotExist($file);
	}

}
