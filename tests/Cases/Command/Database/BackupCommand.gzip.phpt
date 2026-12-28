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
