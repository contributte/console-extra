<?php declare(strict_types = 1);

namespace Tests\Cases\Command\Database;

use Contributte\Console\Extra\Command\Database\LoadCommand;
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

// Packed file is imported
Toolkit::test(function (): void {
	$binPath = DatabaseBinaries::create('mysql');
	DatabaseBinaries::create('psql');
	$filename = Environment::getTestDir() . '/it\'s $HOME "dump".gz';
	file_put_contents($filename, (string) gzencode('dump'));

	foreach (['mysql' => 'mysql', 'postgresql' => 'psql'] as $platform => $binary) {
		$commandTester = new CommandTester(new LoadCommand());

		Assert::same(0, $commandTester->execute(['platform' => $platform, 'filename' => $filename, '--bin-path' => $binPath] + ARGUMENTS));
		Assert::contains('Import finished', $commandTester->getDisplay());
		Assert::same('dump', DatabaseBinaries::getInput($binary));
	}
});

// Failed import and missing gunzip
Toolkit::test(function (): void {
	$filename = Environment::getTestDir() . '/dump.gz';
	file_put_contents($filename, (string) gzencode('dump'));
	$commandTester = new CommandTester(new LoadCommand());

	Assert::same(1, $commandTester->execute(ARGUMENTS + ['filename' => $filename, '--bin-path' => DatabaseBinaries::create('mysql', '', 1)]));
	Assert::notContains('Import finished', $commandTester->getDisplay());

	$path = (string) getenv('PATH');
	putenv('PATH=/missing');
	$exitCode = $commandTester->execute(ARGUMENTS + ['filename' => $filename]);
	putenv('PATH=' . $path);

	Assert::same(1, $exitCode);
	Assert::contains('Error: gunzip binary not found', $commandTester->getDisplay());
});
