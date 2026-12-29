<?php declare(strict_types = 1);

namespace Contributte\Console\Extra\Utils;

use Contributte\Console\Extra\Exception\LogicalException;
use Contributte\Console\Extra\Exception\RuntimeException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

class Files
{

	public static function mkdir(string $dir, int $mode = 0777): void
	{
		if (!is_dir($dir) && !@mkdir($dir, $mode, recursive: true) && !is_dir($dir)) { // @ - dir may already exist
			throw new LogicalException(sprintf('Directory "%s" was not created with mode %s', $dir, $mode));
		}
	}

	/**
	 * @param string[] $ignored
	 */
	public static function purge(string $dir, array $ignored = []): void
	{
		if (!is_dir($dir) && !mkdir($dir)) {
			throw new RuntimeException(sprintf('Directory "%s" was not created', $dir));
		}

		$iterator = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
			RecursiveIteratorIterator::CHILD_FIRST
		);

		// Ignored symbolic link is kept together with its target
		$ignoredPaths = [];

		foreach ($ignored as $path) {
			$path = rtrim($path, '/\\');
			$ignoredPaths[] = str_replace('\\', '/', self::getPath($path));
			$ignoredPaths[] = str_replace('\\', '/', (string) realpath($path));
		}

		/** @var SplFileInfo $entry */
		foreach ($iterator as $entry) {
			$path = self::getPath($entry->getPathname());

			if (in_array(str_replace('\\', '/', $path), $ignoredPaths, true)) {
				continue;
			}

			// Symbolic links are removed themselves, their targets are kept
			if ($entry->isLink() && is_dir($path)) {
				if (!@unlink($path)) { // @ - symbolic link to directory is removed by rmdir() on Windows
					rmdir($path);
				}
			} elseif ($entry->isDir() && !$entry->isLink()) {
				rmdir($path);
			} else {
				unlink($path);
			}
		}
	}

	/**
	 * Returns real path, symbolic link itself is kept (only its directory is resolved)
	 */
	private static function getPath(string $path): string
	{
		if (is_link($path)) {
			return realpath(dirname($path)) . DIRECTORY_SEPARATOR . basename($path);
		}

		return (string) realpath($path);
	}

}
