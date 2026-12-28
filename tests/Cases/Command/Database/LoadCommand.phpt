<?php declare(strict_types = 1);

namespace Tests\Cases\Command\Database;

use Contributte\Console\Extra\Command\Database\LoadCommand;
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
	putenv('PATH=' . DatabaseBinaries::create('mysql') . PATH_SEPARATOR . $path);
	file_put_contents(Environment::getTestDir() . '/dump.sql', 'dump');

	$commandTester = new CommandTester(new LoadCommand());
	$exitCode = $commandTester->execute(ARGUMENTS + ['filename' => Environment::getTestDir() . '/dump.sql']);
	putenv('PATH=' . $path);

	Assert::same(0, $exitCode);
	Assert::contains('Import finished', $commandTester->getDisplay());
	Assert::same('dump', DatabaseBinaries::getInput('mysql'));
});

// Failed import
Toolkit::test(function (): void {
	$filename = Environment::getTestDir() . '/dump.sql';
	touch($filename);
	$commandTester = new CommandTester(new LoadCommand());

	Assert::same(1, $commandTester->execute(ARGUMENTS + ['filename' => $filename, '--bin-path' => DatabaseBinaries::create('mysql', '', 1)]));
	Assert::notContains('Import finished', $commandTester->getDisplay());
});

// Invalid arguments
Toolkit::test(function (): void {
	$dir = Environment::getTestDir();
	touch($dir . '/dump.sql');
	touch($dir . '/dump.zip');
	$cases = [
		sprintf('Error: file "%s/missing.sql" not found', $dir) => ['filename' => $dir . '/missing.sql'],
		'Error: unsupported file format, expected .sql or .gz file' => ['filename' => $dir . '/dump.zip'],
		'Error: unknown database connection type' => ['platform' => 'sqlite', 'filename' => $dir . '/dump.sql'],
	];

	foreach ($cases as $message => $arguments) {
		$commandTester = new CommandTester(new LoadCommand());

		Assert::same(1, $commandTester->execute($arguments + ARGUMENTS));
		Assert::contains($message, $commandTester->getDisplay());
	}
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
	$binPath = DatabaseBinaries::create('mysql');
	DatabaseBinaries::create('psql');
	$filename = Environment::getTestDir() . '/it\'s $HOME "dump".sql';
	file_put_contents($filename, 'dump');
	$commandTester = new CommandTester(new LoadCommand());

	Assert::same(0, $commandTester->execute(['platform' => 'mysql', 'filename' => $filename, '--bin-path' => $binPath] + $arguments));
	Assert::same('dump', DatabaseBinaries::getInput('mysql'));
	Assert::same(
		['--user', 'us er', '--password=' . $arguments['password'], '--host', 'ho st', '--port', '33 06', 'data base'],
		DatabaseBinaries::getArguments('mysql')
	);

	Assert::same(0, $commandTester->execute(['platform' => 'postgresql', 'filename' => $filename, '--bin-path' => $binPath] + $arguments));
	Assert::same('dump', DatabaseBinaries::getInput('psql'));
	Assert::same(
		['--dbname=postgresql://us er:' . $arguments['password'] . '@ho st:33 06/data base'],
		DatabaseBinaries::getArguments('psql')
	);

	// Default port
	$commandTester->execute(['platform' => 'mysql', 'port' => '', 'filename' => $filename, '--bin-path' => $binPath] + ARGUMENTS);
	Assert::same(['--user', 'user', '--password=password', '--host', '127.0.0.1', 'database'], DatabaseBinaries::getArguments('mysql'));

	$commandTester->execute(['platform' => 'postgresql', 'port' => '', 'filename' => $filename, '--bin-path' => $binPath] + ARGUMENTS);
	Assert::same(['--dbname=postgresql://user:password@127.0.0.1/database'], DatabaseBinaries::getArguments('psql'));
});

// File which is not packed is not checked by gunzip
Toolkit::test(function (): void {
	$binPath = DatabaseBinaries::create('mysql');
	DatabaseBinaries::create('gunzip', '', 1);
	$filename = Environment::getTestDir() . '/plain.sql';
	file_put_contents($filename, 'dump');
	$path = (string) getenv('PATH');
	putenv('PATH=' . $binPath . PATH_SEPARATOR . $path);

	$commandTester = new CommandTester(new LoadCommand());
	$exitCode = $commandTester->execute(ARGUMENTS + ['filename' => $filename]);
	putenv('PATH=' . $path);

	Assert::same(0, $exitCode);
	Assert::same('dump', DatabaseBinaries::getInput('mysql'));
	Assert::false(file_exists($binPath . '/gunzip.args'));
});
