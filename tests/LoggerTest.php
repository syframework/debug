<?php
namespace Sy\Debug\Tests;

use PHPUnit\Framework\TestCase;
use Psr\Log\InvalidArgumentException;
use Psr\Log\LogLevel;
use Sy\Debug\ILogger;
use Sy\Debug\Log;
use Sy\Debug\Logger;

class LoggerTest extends TestCase {

	private Logger $logger;

	private ILogger $handler;

	protected function setUp(): void {
		$this->logger  = new Logger();
		$this->handler = $this->makeHandler();
	}

	private function makeHandler(): ILogger {
		return new class implements ILogger {
			public array $logs = array();
			public function write(Log $log) {
				$this->logs[] = $log;
			}
		};
	}

	private function lastLog(ILogger $handler): Log {
		$this->assertNotEmpty($handler->logs);
		return $handler->logs[count($handler->logs) - 1];
	}

	public function testStartsWithoutHandler(): void {
		$this->assertSame(array(), $this->logger->getLogHandlers());
	}

	public function testAddsHandlersInOrder(): void {
		$second = $this->makeHandler();
		$this->logger->addLogHandler($this->handler);
		$this->logger->addLogHandler($second);
		$this->assertSame(array($this->handler, $second), $this->logger->getLogHandlers());
	}

	public function testPsrLevelsAreMapped(): void {
		$levels = array(
			LogLevel::EMERGENCY => Log::EMERG,
			LogLevel::ALERT     => Log::ALERT,
			LogLevel::CRITICAL  => Log::CRIT,
			LogLevel::ERROR     => Log::ERR,
			LogLevel::WARNING   => Log::WARN,
			LogLevel::NOTICE    => Log::NOTICE,
			LogLevel::INFO      => Log::INFO,
			LogLevel::DEBUG     => Log::DEBUG,
		);
		$this->logger->addLogHandler($this->handler);
		foreach ($levels as $psrLevel => $expected) {
			$this->logger->log($psrLevel, 'hello');
			$this->assertSame($expected, $this->lastLog($this->handler)->getLevel());
		}
		$this->assertCount(count($levels), $this->handler->logs);
	}

	public function testNumericLevelsAreAccepted(): void {
		$this->logger->addLogHandler($this->handler);
		$this->logger->log(Log::WARN, 'hello');
		$this->assertSame(Log::WARN, $this->lastLog($this->handler)->getLevel());
	}

	public function testUnknownLevelIsRejected(): void {
		$this->expectException(InvalidArgumentException::class);
		$this->logger->log('nope', 'hello');
	}

	public function testMessageObjectIsStringified(): void {
		$this->logger->addLogHandler($this->handler);
		$message = new class {
			public function __toString() {
				return 'from object';
			}
		};
		$this->logger->log(Log::INFO, $message);
		$this->assertSame('from object', $this->lastLog($this->handler)->getMessage());
	}

	public function testMessageObjectWithoutToStringIsRejected(): void {
		$this->expectException(InvalidArgumentException::class);
		$this->logger->log(Log::INFO, new \stdClass());
	}

	public function testNonStringMessageIsRejected(): void {
		$this->expectException(InvalidArgumentException::class);
		$this->logger->log(Log::INFO, 42);
	}

	public function testContextIsInterpolated(): void {
		$this->logger->addLogHandler($this->handler);
		$this->logger->log(Log::INFO, 'Hello {name}', array('name' => 'World'));
		$this->assertSame('Hello World', $this->lastLog($this->handler)->getMessage());
	}

	public function testObjectContextValueIsStringified(): void {
		$this->logger->addLogHandler($this->handler);
		$value = new class {
			public function __toString() {
				return 'object value';
			}
		};
		$this->logger->log(Log::INFO, 'Value: {value}', array('value' => $value));
		$this->assertSame('Value: object value', $this->lastLog($this->handler)->getMessage());
	}

	public function testContextBecomesLogInfo(): void {
		$this->logger->addLogHandler($this->handler);
		$this->logger->log(Log::INFO, 'hello', array('type' => 'QueryLog', 'tag' => 'sql'));
		$log = $this->lastLog($this->handler);
		$this->assertSame('QueryLog', $log->getType());
		$this->assertSame('sql', $log->getTag());
	}

	public function testEveryHandlerReceivesTheLog(): void {
		$second = $this->makeHandler();
		$this->logger->addLogHandler($this->handler);
		$this->logger->addLogHandler($second);
		$this->logger->log(Log::ERR, 'hello');
		$this->assertCount(1, $this->handler->logs);
		$this->assertCount(1, $second->logs);
		// The Log is built once and shared by every handler, not rebuilt per handler.
		$this->assertSame($this->handler->logs[0], $second->logs[0]);
		$this->assertSame('hello', $second->logs[0]->getMessage());
	}

	public function testPsrConvenienceMethods(): void {
		$this->logger->addLogHandler($this->handler);
		$this->logger->info('info');
		$this->logger->warning('warning');
		$this->logger->error('error');
		$levels = array_map(fn (Log $log) => $log->getLevel(), $this->handler->logs);
		$this->assertSame(array(Log::INFO, Log::WARN, Log::ERR), $levels);
	}

}
