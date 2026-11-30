<?php
namespace Sy\Debug\Tests;

use PHPUnit\Framework\TestCase;
use Sy\Debug\Log;
use Sy\Debug\TagLogger;

class TagLoggerTest extends TestCase {

	use TempDirectory;

	protected function tearDown(): void {
		$this->removeTempDir();
	}

	private function makeLog(string $message, string $tag = ''): Log {
		return new Log(array(
			'message' => $message,
			'level'   => Log::INFO,
			'type'    => 'TagLog',
			'tag'     => $tag,
		));
	}

	public function testWritesOneFilePerTag(): void {
		$path = $this->makeTempDir();
		$logger = new TagLogger($path);
		$logger->write($this->makeLog('first', 'sql'));
		$logger->write($this->makeLog('second', 'mail'));
		$this->assertFileExists($path . '/sql');
		$this->assertFileExists($path . '/mail');
		$this->assertStringContainsString('first', file_get_contents($path . '/sql'));
		$this->assertStringNotContainsString('second', file_get_contents($path . '/sql'));
		$this->assertStringContainsString('second', file_get_contents($path . '/mail'));
	}

	public function testAppendsToTheSameTag(): void {
		$path = $this->makeTempDir();
		$logger = new TagLogger($path);
		$logger->write($this->makeLog('first', 'sql'));
		$logger->write($this->makeLog('second', 'sql'));
		$content = file_get_contents($path . '/sql');
		$this->assertStringContainsString('first', $content);
		$this->assertStringContainsString('second', $content);
	}

	public function testFormatsTheEntry(): void {
		$path = $this->makeTempDir();
		$logger = new TagLogger($path);
		$logger->write($this->makeLog('hello', 'sql'));
		$content = file_get_contents($path . '/sql');
		$this->assertMatchesRegularExpression('/\[\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}\]\[INFO\]\[TagLog\]/', $content);
		$this->assertStringContainsString('hello', $content);
	}

	public function testCreatesNestedDirectories(): void {
		$path = $this->makeTempDir();
		$logger = new TagLogger($path);
		$logger->write($this->makeLog('hello', 'sub/dir'));
		$this->assertFileExists($path . '/sub/dir');
	}

	public function testIgnoresAnEmptyTag(): void {
		$path = $this->makeTempDir();
		$logger = new TagLogger($path);
		$logger->write($this->makeLog('hello'));
		$this->assertSame(array(), glob($path . '/*'));
	}

}
