<?php declare(strict_types = 1);

namespace Tests\Cases\Command\Database;

use Contributte\Console\Extra\Command\Database\BackupCommand;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Symfony\Component\Console\Tester\CommandTester;
use Tester\Assert;
use Tests\Toolkit\DatabaseBinaries;

require_once __DIR__ . '/../../../bootstrap.php';

const ARGUMENTS = [
	'platform' => 'mysql',
	'host' => '127.0.0.1',
	'port' => '3306',
	'username' => 'user',
	'password' => 'password',
	'database' => 'database',
];

// Binary is found in PATH when bin-path is not given
Toolkit::test(function (): void {
	$path = (string) getenv('PATH');
	putenv('PATH=' . DatabaseBinaries::create('mysqldump', 'dump') . PATH_SEPARATOR . $path);

	$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));
	$commandTester->execute(ARGUMENTS + ['filename' => 'path.sql', '--no-gzip' => true]);
	putenv('PATH=' . $path);

	Assert::same('dump', file_get_contents(Environment::getTestDir() . '/path.sql'));
});

// Directory of binary and path to binary
Toolkit::test(function (): void {
	$binPath = DatabaseBinaries::create('mysqldump', 'dump');
	$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

	foreach ([$binPath, $binPath . '/', $binPath . '/mysqldump'] as $key => $value) {
		$commandTester->execute(ARGUMENTS + ['filename' => $key . '.sql', '--no-gzip' => true, '--bin-path' => $value]);
		Assert::same('dump', file_get_contents(Environment::getTestDir() . '/' . $key . '.sql'));
	}
});

// Created backup is reported
Toolkit::test(function (): void {
	$binPath = DatabaseBinaries::create('mysqldump', str_repeat('dump', 20));
	$dir = Environment::getTestDir() . '/backups';
	mkdir($dir);
	$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

	Assert::same(0, $commandTester->execute(ARGUMENTS + ['filename' => 'plain.sql', '--no-gzip' => true, '--bin-path' => $binPath]));
	Assert::contains(sprintf('Backup created, see "%s/plain.sql" for result', Environment::getTestDir()), $commandTester->getDisplay());
	Assert::notContains('backup is empty', $commandTester->getDisplay());

	// Path given by argument
	Assert::same(0, $commandTester->execute(ARGUMENTS + ['path' => $dir . '/', 'filename' => 'plain.sql', '--no-gzip' => true, '--bin-path' => $binPath]));
	Assert::contains(sprintf('Backup created, see "%s/plain.sql" for result', $dir), $commandTester->getDisplay());
	Assert::same(str_repeat('dump', 20), file_get_contents($dir . '/plain.sql'));
});

// Empty backup is reported
Toolkit::test(function (): void {
	$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

	Assert::same(0, $commandTester->execute(ARGUMENTS + ['filename' => 'empty.sql', '--no-gzip' => true, '--bin-path' => DatabaseBinaries::create('mysqldump')]));
	Assert::contains('Warning: created backup is empty', $commandTester->getDisplay());
});

// Missing backup is reported
Toolkit::test(function (): void {
	$file = Environment::getTestDir() . '/removed.sql';
	$binPath = DatabaseBinaries::create('mysqldump');
	file_put_contents($binPath . '/mysqldump', sprintf("#!/bin/sh\nrm %s\n", escapeshellarg($file)));
	$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

	Assert::same(1, $commandTester->execute(ARGUMENTS + ['filename' => 'removed.sql', '--no-gzip' => true, '--bin-path' => $binPath]));
	Assert::contains('Error: backup was not created', $commandTester->getDisplay());
	Assert::notContains('Backup created', $commandTester->getDisplay());
});

// Invalid arguments
Toolkit::test(function (): void {
	$binPath = DatabaseBinaries::create('mysqldump');
	@unlink($binPath . '/mysqldump.args'); // @ - file may not exist
	$cases = [
		'Error: expected ".sql" filename extension' => ['filename' => 'dump.gz', '--no-gzip' => true],
		'Error: given path "/missing/directory" was not found' => ['path' => '/missing/directory', '--no-gzip' => true],
		'Error: unknown database connection type' => ['platform' => 'sqlite', '--no-gzip' => true],
	];

	foreach ($cases as $message => $arguments) {
		$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

		Assert::same(1, $commandTester->execute($arguments + ['--bin-path' => $binPath] + ARGUMENTS));
		Assert::contains($message, $commandTester->getDisplay());
	}

	Assert::false(file_exists($binPath . '/mysqldump.args'));
});
