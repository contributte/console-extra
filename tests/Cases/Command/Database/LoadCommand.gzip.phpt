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

// Damaged file is not imported
Toolkit::test(function (): void {
	$dump = str_repeat('dump', 100);
	$packed = (string) gzencode($dump);
	$filename = Environment::getTestDir() . '/damaged.gz';
	$binPath = DatabaseBinaries::create('mysql');
	@unlink($binPath . '/mysql.input'); // @ - file may not exist
	$cases = [
		'truncated' => substr($packed, 0, -10),
		'wrong checksum' => substr($packed, 0, -8) . str_repeat("\0", 8),
		'not packed' => $dump,
		'empty' => '',
	];

	foreach ($cases as $case => $content) {
		file_put_contents($filename, $content);
		$commandTester = new CommandTester(new LoadCommand());

		Assert::same(1, $commandTester->execute(ARGUMENTS + ['filename' => $filename, '--bin-path' => $binPath]), $case);
		Assert::match(sprintf('Error: file "%s" cannot be unpacked%%A%%gz%%A%%', $filename), $commandTester->getDisplay(), $case);
		Assert::notContains('Import', $commandTester->getDisplay(), $case);
		Assert::false(file_exists($binPath . '/mysql.input'), $case);
	}
});

// Garbage after packed data is only a warning
Toolkit::test(function (): void {
	$filename = Environment::getTestDir() . '/garbage.gz';
	file_put_contents($filename, gzencode('dump') . 'garbage');
	$commandTester = new CommandTester(new LoadCommand());

	Assert::same(0, $commandTester->execute(ARGUMENTS + ['filename' => $filename, '--bin-path' => DatabaseBinaries::create('mysql')]));
	Assert::contains('Import finished', $commandTester->getDisplay());
	Assert::same('dump', DatabaseBinaries::getInput('mysql'));
});
