<?php declare(strict_types = 1);

namespace Tests\Cases\Command\Database;

use Contributte\Console\Extra\Command\Database\BackupCommand;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Symfony\Component\Console\Tester\CommandTester;
use Tester\Assert;
use Tests\Toolkit\DatabaseBinaries;

require_once __DIR__ . '/../../../bootstrap.php';

if (exec('command -v gzip') === '' || exec('command -v gunzip') === '') {
	Environment::skip('Test requires gzip and gunzip');
}

const ARGUMENTS = [
	'platform' => 'mysql',
	'host' => '127.0.0.1',
	'port' => '3306',
	'username' => 'user',
	'password' => 'password',
	'database' => 'database',
];

// Created backup is packed and reported
Toolkit::test(function (): void {
	$dump = implode("\n", array_map(static fn (int $id): string => sprintf('INSERT INTO `user` VALUES (%d);', $id), range(1, 100)));
	$binPath = DatabaseBinaries::create('mysqldump', $dump);
	$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

	Assert::same(0, $commandTester->execute(ARGUMENTS + ['filename' => 'packed.gz', '--bin-path' => $binPath]));
	Assert::contains(sprintf('Backup created, see "%s/packed.gz" for result', Environment::getTestDir()), $commandTester->getDisplay());
	Assert::notContains('backup is empty', $commandTester->getDisplay());
	Assert::same($dump, gzdecode((string) file_get_contents(Environment::getTestDir() . '/packed.gz')));

	// Generated filename
	Assert::same(0, $commandTester->execute(ARGUMENTS + ['--bin-path' => $binPath]));
	Assert::match('~database\.backup\.[\d-]+\.gz~', $commandTester->getDisplay());
});

// Extension of file and missing gzip
Toolkit::test(function (): void {
	$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

	Assert::same(1, $commandTester->execute(ARGUMENTS + ['filename' => 'dump.sql']));
	Assert::contains('Error: expected ".gz" filename extension', $commandTester->getDisplay());

	$path = (string) getenv('PATH');
	putenv('PATH=/missing');
	$exitCode = $commandTester->execute(ARGUMENTS + ['filename' => 'dump.gz']);
	putenv('PATH=' . $path);

	Assert::same(1, $exitCode);
	Assert::contains('Error: gzip binary not found, use "--no-gzip" option', $commandTester->getDisplay());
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
	$binPath = DatabaseBinaries::create('mysqldump', 'dump');
	DatabaseBinaries::create('pg_dump', 'dump');
	$dir = Environment::getTestDir() . '/it\'s $HOME';
	mkdir($dir);

	foreach (['mysql', 'postgresql'] as $platform) {
		$commandTester = new CommandTester(new BackupCommand($dir));

		Assert::same(0, $commandTester->execute(['platform' => $platform, 'filename' => $platform . ' "dump".gz', '--bin-path' => $binPath] + $arguments));
		Assert::same('dump', gzdecode((string) file_get_contents($dir . '/' . $platform . ' "dump".gz')));
	}

	Assert::contains('--password=' . $arguments['password'], DatabaseBinaries::getArguments('mysqldump'));
	Assert::contains('--dbname=postgresql://us er:' . $arguments['password'] . '@ho st:33 06/data base', DatabaseBinaries::getArguments('pg_dump'));
});

// Failed dump, missing binary and target which cannot be written are reported
Toolkit::test(function (): void {
	$binPath = DatabaseBinaries::create('mysqldump', str_repeat('dump', 20), 2);
	DatabaseBinaries::create('pg_dump', str_repeat('dump', 20));
	$cases = [
		'failed dump' => ['--bin-path' => $binPath],
		'missing binary' => ['--bin-path' => '/missing'],
		'missing directory' => ['platform' => 'postgresql', 'filename' => 'missing/dump.gz', '--bin-path' => $binPath],
	];

	foreach ($cases as $case => $arguments) {
		$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

		Assert::same(1, $commandTester->execute($arguments + ['filename' => 'failed.gz'] + ARGUMENTS), $case);
		Assert::contains('Error: database dump failed', $commandTester->getDisplay(), $case);
		Assert::notContains('Backup created', $commandTester->getDisplay(), $case);
	}
});

// Dump killed together with its shell is reported
Toolkit::test(function (): void {
	$binPath = DatabaseBinaries::create('mysqldump');
	file_put_contents($binPath . '/mysqldump', "#!/bin/sh\nkill -9 \$PPID\n");
	$commandTester = new CommandTester(new BackupCommand(Environment::getTestDir()));

	Assert::same(1, $commandTester->execute(ARGUMENTS + ['filename' => 'killed.gz', '--bin-path' => $binPath]));
	Assert::contains('Error: database dump failed', $commandTester->getDisplay());
});
