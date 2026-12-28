<?php declare(strict_types = 1);

namespace Tests\Cases\Command\Cache;

use Contributte\Console\Extra\Command\Cache\CachePurgeCommand;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Symfony\Component\Console\Tester\CommandTester;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

Toolkit::test(function (): void {
	$commandTester = new CommandTester(new CachePurgeCommand([Environment::getTestDir()]));

	foreach ([[[], false], [['--recreate' => null], true], [['--recreate' => '1'], true], [['--recreate' => '0'], false]] as [$options, $recreated]) {
		Assert::same(0, $commandTester->execute($options));
		Assert::same($recreated, str_contains($commandTester->getDisplay(), 'Recreating: '));
	}
});

// All directories are purged and kept
Toolkit::test(function (): void {
	$dirs = [Environment::getTestDir() . '/cache', Environment::getTestDir() . '/proxies'];

	foreach ([[], ['--recreate' => null], ['--recreate' => 'false']] as $options) {
		foreach ($dirs as $dir) {
			@mkdir($dir . '/sub', recursive: true); // @ - directory may exist
			touch($dir . '/sub/file.php');
		}

		$commandTester = new CommandTester(new CachePurgeCommand($dirs));

		Assert::same(0, $commandTester->execute($options));
		Assert::contains('Purging done. Total 2 folders purged.', $commandTester->getDisplay());

		foreach ($dirs as $dir) {
			Assert::same(['.', '..'], scandir($dir));
		}
	}
});
