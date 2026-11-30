<?php
namespace Sy\Debug\Tests;

use Sy\Debug\FileLogger;
use Sy\Debug\Log;
use Sy\Debug\Logger;
use Sy\Debug\OutputLogger;
use Sy\Debug\QueryLogger;
use Sy\Debug\TagLogger;
use Sy\Debug\WebLogger;

class DebuggerTest extends DebuggerTestCase {

	use TempDirectory;

	protected function tearDown(): void {
		$this->removeTempDir();
		parent::tearDown();
	}

	private function webLogs(): array {
		$logger = $this->debugger()->getLoggers()['web'] ?? null;
		$this->assertInstanceOf(WebLogger::class, $logger);
		return $logger->getLogs();
	}

	public function testSingleton(): void {
		$this->assertSame($this->debugger(), $this->debugger());
	}

	public function testStartsWithoutLogger(): void {
		$debugger = $this->debugger();
		$this->assertInstanceOf(Logger::class, $debugger->getLogger());
		$this->assertSame(array(), $debugger->getLoggers());
		$this->assertSame(array(), $debugger->getLogger()->getLogHandlers());
		$this->assertFalse($debugger->phpInfoActive());
		$this->assertFalse($debugger->timeRecordActive());
	}

	public function testEnablesEveryLogger(): void {
		$debugger = $this->debugger();
		$debugger->enableWebLog();
		$debugger->enableFileLog($this->makeTempDir() . '/debug.log');
		$debugger->enableTagLog($this->tempPath('tags'));
		$debugger->enableQueryLog();
		$debugger->enableOutputLog();

		$this->assertTrue($debugger->webLogActive());
		$this->assertTrue($debugger->fileLogActive());
		$this->assertTrue($debugger->tagLogActive());
		$this->assertTrue($debugger->queryLogActive());
		$this->assertTrue($debugger->outputLogActive());

		$loggers = $debugger->getLoggers();
		$this->assertSame(array('web', 'file', 'tag', 'query', 'output'), array_keys($loggers));
		$this->assertInstanceOf(FileLogger::class, $loggers['file']);
		$this->assertInstanceOf(TagLogger::class, $loggers['tag']);
		$this->assertInstanceOf(QueryLogger::class, $loggers['query']);
		$this->assertInstanceOf(OutputLogger::class, $loggers['output']);
		$this->assertCount(5, $debugger->getLogger()->getLogHandlers());
	}

	public function testEnablingALoggerTwiceKeepsOneInstance(): void {
		$debugger = $this->debugger();
		$debugger->enableWebLog();
		$web = $debugger->getLoggers()['web'];
		$debugger->enableWebLog();
		$debugger->enableQueryLog();
		$query = $debugger->getLoggers()['query'];
		$debugger->enableQueryLog();

		$this->assertSame($web, $debugger->getLoggers()['web']);
		$this->assertSame($query, $debugger->getLoggers()['query']);
		$this->assertCount(2, $debugger->getLoggers());
		$this->assertCount(2, $debugger->getLogger()->getLogHandlers());
	}

	public function testLogReachesTheWebLogger(): void {
		$this->debugger()->enableWebLog();
		$this->debugger()->log('hello');
		$logs = $this->webLogs();
		$this->assertCount(1, $logs);
		$this->assertSame('hello', $logs[0]->getMessage());
		$this->assertSame(Log::INFO, $logs[0]->getLevel());
	}

	public function testLogWarningAndLogErrorUseTheirLevels(): void {
		$this->debugger()->enableWebLog();
		$this->debugger()->logWarning('warning');
		$this->debugger()->logError('error');
		$logs = $this->webLogs();
		$this->assertCount(2, $logs);
		$this->assertSame(Log::WARN, $logs[0]->getLevel());
		$this->assertSame(Log::ERR, $logs[1]->getLevel());
	}

	public function testLogAcceptsAnExplicitLevel(): void {
		$this->debugger()->enableWebLog();
		$this->debugger()->log('critical', array('level' => Log::CRIT));
		$this->assertSame(Log::CRIT, $this->webLogs()[0]->getLevel());
	}

	public function testLogTagSetsTheTag(): void {
		$this->debugger()->enableWebLog();
		$this->debugger()->logTag('hello', 'sql');
		$this->assertSame('sql', $this->webLogs()[0]->getTag());
	}

	public function testLogPrintsArrays(): void {
		$this->debugger()->enableWebLog();
		$this->debugger()->log(array('answer' => 42));
		$message = $this->webLogs()[0]->getMessage();
		$this->assertStringContainsString('Array', $message);
		$this->assertStringContainsString('[answer] => 42', $message);
	}

	public function testLogIsSilencedByTheQueryParameter(): void {
		$this->debugger()->enableWebLog();
		$_GET['sy_debug_log'] = 'off';
		$this->debugger()->log('hidden');
		$this->assertSame(array(), $this->webLogs());

		unset($_GET['sy_debug_log']);
		$this->debugger()->log('visible');
		$this->assertCount(1, $this->webLogs());
	}

	public function testLogWithoutLoggerDoesNothing(): void {
		$this->debugger()->log('hello');
		$this->debugger()->logWarning('warning');
		$this->assertSame(array(), $this->debugger()->getLoggers());
		$this->assertSame(array(), $this->debugger()->getLogger()->getLogHandlers());
	}

	public function testLogRecordsTheCallSite(): void {
		$this->debugger()->enableWebLog();
		$line = __LINE__ + 1;
		$this->debugger()->log('hello');
		$log = $this->webLogs()[0];
		$this->assertSame(__FILE__, $log->getFile());
		$this->assertSame($line, $log->getLine());
		$this->assertSame(self::class, $log->getClass());
		$this->assertSame(__FUNCTION__, $log->getFunction());
	}

	public function testFileLogWritesThroughTheDebugger(): void {
		$file = $this->makeTempDir() . '/debug.log';
		$this->debugger()->enableFileLog($file);
		$this->debugger()->log('hello');
		$this->assertFileExists($file);
		$this->assertStringContainsString('hello', file_get_contents($file));
	}

	public function testTagLogWritesThroughTheDebugger(): void {
		$path = $this->makeTempDir();
		$this->debugger()->enableTagLog($path);
		$this->debugger()->logTag('hello', 'sql');
		$this->assertFileExists($path . '/sql');
		$this->assertStringContainsString('hello', file_get_contents($path . '/sql'));
	}

	public function testOutputLogWritesThroughTheDebugger(): void {
		$this->debugger()->enableOutputLog();
		ob_start();
		$this->debugger()->log('hello');
		$this->assertSame('hello' . PHP_EOL, ob_get_clean());
	}

	public function testPhpInfoIsOffUntilEnabled(): void {
		$this->assertFalse($this->debugger()->phpInfoActive());
		$this->debugger()->enablePhpInfo();
		$this->assertTrue($this->debugger()->phpInfoActive());
	}

	public function testTimeRecordIsOffByDefault(): void {
		$this->debugger()->timeStart('boot');
		$this->debugger()->timeStop('boot');
		$this->assertSame(array(), $this->debugger()->getTimes());
	}

	public function testTimeRecord(): void {
		$this->debugger()->enableTimeRecord();
		$this->assertTrue($this->debugger()->timeRecordActive());
		$this->debugger()->timeStart('boot');
		usleep(2000);
		$this->debugger()->timeStop('boot');
		$times = $this->debugger()->getTimes();
		$this->assertArrayHasKey('boot', $times);
		$this->assertGreaterThan(0, $times['boot']);
	}

}
