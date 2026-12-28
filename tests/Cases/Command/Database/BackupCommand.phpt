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

// Arguments are passed to binary as they are
Toolkit::test(function (): void {
	$arguments = [
		'host' => 'ho st',
		'port' => '33 06',
		'username' => 'us er',
		'password' => 'pa\'ss $HOME `id` "&;\\ *|<>',
		'database' => 'data base',
	];
	$binPath = DatabaseBinaries::create('mysqldump');
	DatabaseBinaries::create('pg_dump');
	$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

	Assert::same(0, $commandTester->execute(['platform' => 'mysql', '--no-gzip' => true, '--bin-path' => $binPath] + $arguments));
	Assert::same(
		['--user', 'us er', '--password=' . $arguments['password'], '--host', 'ho st', '--port', '33 06', '--opt', 'data base'],
		DatabaseBinaries::getArguments('mysqldump')
	);

	Assert::same(0, $commandTester->execute(['platform' => 'postgresql', '--no-gzip' => true, '--bin-path' => $binPath] + $arguments));
	Assert::same(
		['--dbname=postgresql://us er:' . $arguments['password'] . '@ho st:33 06/data base', '--blobs', '--no-owner'],
		DatabaseBinaries::getArguments('pg_dump')
	);

	// Default port
	$commandTester->execute(['platform' => 'mysql', 'port' => '', '--no-gzip' => true, '--bin-path' => $binPath] + ARGUMENTS);
	Assert::same(
		['--user', 'user', '--password=password', '--host', '127.0.0.1', '--opt', 'database'],
		DatabaseBinaries::getArguments('mysqldump')
	);

	$commandTester->execute(['platform' => 'postgresql', 'port' => '', '--no-gzip' => true, '--bin-path' => $binPath] + ARGUMENTS);
	Assert::same(
		['--dbname=postgresql://user:password@127.0.0.1/database', '--blobs', '--no-owner'],
		DatabaseBinaries::getArguments('pg_dump')
	);
});

// Special characters in path to binary and to backup
Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/it\'s $HOME & "me"';
	mkdir($dir);
	rename(DatabaseBinaries::create('mysqldump', 'dump'), $dir . '/bin');
	$commandTester = new CommandTester(new BackupCommand($dir));

	Assert::same(0, $commandTester->execute(ARGUMENTS + ['filename' => 'my `id` dump.sql', '--no-gzip' => true, '--bin-path' => $dir . '/bin']));
	Assert::same('dump', file_get_contents($dir . '/my `id` dump.sql'));
});

// Failed dump is reported
Toolkit::test(function (): void {
	$binPath = DatabaseBinaries::create('mysqldump', str_repeat('dump', 20), 2);
	DatabaseBinaries::create('pg_dump', str_repeat('dump', 20), 1);

	foreach (['mysql', 'postgresql'] as $platform) {
		$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

		Assert::same(1, $commandTester->execute(['platform' => $platform, 'filename' => 'failed.sql', '--no-gzip' => true, '--bin-path' => $binPath] + ARGUMENTS));
		Assert::contains('Error: database dump failed', $commandTester->getDisplay());
		Assert::notContains('Backup created', $commandTester->getDisplay());
	}
});

// Missing binary and target which cannot be written are reported
Toolkit::test(function (): void {
	$binPath = DatabaseBinaries::create('mysqldump', 'dump');
	$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

	foreach ([['--bin-path' => '/missing'], ['filename' => 'missing/dump.sql']] as $arguments) {
		Assert::same(1, $commandTester->execute($arguments + ['filename' => 'dump.sql', '--no-gzip' => true, '--bin-path' => $binPath] + ARGUMENTS));
		Assert::contains('Error: database dump failed', $commandTester->getDisplay());
	}
});

// Generated filename contains time in 24-hour format
Toolkit::test(function (): void {
	$binPath = DatabaseBinaries::create('mysqldump', 'dump');
	$timezone = date_default_timezone_get();

	// Etc/GMT-n is UTC+n, choose timezone with afternoon
	date_default_timezone_set(sprintf('Etc/GMT%+d', (int) gmdate('G') - 18 < -11 ? (int) gmdate('G') + 6 : (int) gmdate('G') - 18));
	Assert::true((int) date('G') > 12);

	foreach ([[], ['filename' => '']] as $arguments) {
		$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));
		Assert::same(0, $commandTester->execute(ARGUMENTS + $arguments + ['--no-gzip' => true, '--bin-path' => $binPath]));
		Assert::match('~database\.backup\.\d{2}-\d{2}-\d{4}-(1[3-9]|2[0-3])-\d{2}\.sql~', $commandTester->getDisplay());
	}

	date_default_timezone_set($timezone);
});
