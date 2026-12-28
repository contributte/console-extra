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
