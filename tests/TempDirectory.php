<?php
namespace Sy\Debug\Tests;

/**
 * Throw-away directory shared by the tests that hit the file system.
 */
trait TempDirectory {

	private ?string $tempDir = null;

	/**
	 * Create a unique directory and register it for removal.
	 */
	protected function makeTempDir(): string {
		$dir = sys_get_temp_dir() . '/sy-debug-' . bin2hex(random_bytes(6));
		mkdir($dir, 0777, true);
		$this->tempDir = $dir;
		return $dir;
	}

	/**
	 * Path inside the directory created by makeTempDir().
	 */
	protected function tempPath(string $suffix = ''): string {
		return $this->tempDir . ($suffix === '' ? '' : '/' . $suffix);
	}

	/**
	 * Remove the directory and everything it contains.
	 */
	protected function removeTempDir(): void {
		if ($this->tempDir === null or !is_dir($this->tempDir)) {
			$this->tempDir = null;
			return;
		}
		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator($this->tempDir, \FilesystemIterator::SKIP_DOTS),
			\RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ($iterator as $item) {
			if ($item->isDir()) rmdir($item->getPathname());
			else unlink($item->getPathname());
		}
		rmdir($this->tempDir);
		$this->tempDir = null;
	}

}
