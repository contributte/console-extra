<?php declare(strict_types = 1);

namespace Tests\Cases\Utils;

use Contributte\Console\Extra\Utils\Database;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(function (): void {
	$libs = ['mysql', 'psql'];

	Assert::same('', Database::normalizeBinPath(null, $libs));
	Assert::same('', Database::normalizeBinPath('mysql', $libs));
	Assert::same('/usr/bin/', Database::normalizeBinPath('/usr/bin', $libs));
	Assert::same('/usr/bin/', Database::normalizeBinPath('/usr/bin/', $libs));
	Assert::same('/usr/bin/', Database::normalizeBinPath('/usr/bin/mysql', $libs));
	Assert::same('/usr/bin/', Database::normalizeBinPath('/usr/bin/mysql/', $libs));
	Assert::same('/', Database::normalizeBinPath('/', $libs));
	Assert::same('/opt/mysql/bin/', Database::normalizeBinPath('/opt/mysql/bin/mysql', $libs));
	Assert::same('/opt/mysql/bin/', Database::normalizeBinPath('/opt/mysql/bin', $libs));
	Assert::same('/', Database::normalizeBinPath('/mysql', $libs));
	Assert::same('./', Database::normalizeBinPath('./psql', $libs));
	Assert::same('/opt/mysql-8/bin/', Database::normalizeBinPath('/opt/mysql-8/bin/psql', $libs));
	Assert::same('/usr/bin/mysqldump/', Database::normalizeBinPath('/usr/bin/mysqldump', $libs));
});

// Directory named as binary
Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/mysql';
	mkdir($dir);

	Assert::same($dir . '/', Database::normalizeBinPath($dir, ['mysql', 'psql']));
});

// Home directory
Toolkit::test(function (): void {
	$home = getenv('HOME');
	putenv('HOME=/home/user');

	Assert::same('/home/user/bin/', Database::normalizeBinPath('~/bin', ['mysql', 'psql']));
	Assert::same('/home/user/bin/', Database::normalizeBinPath('~/bin/mysql', ['mysql', 'psql']));
	Assert::same('/home/user/', Database::normalizeBinPath('~', ['mysql', 'psql']));
	Assert::same('/home/user/', Database::normalizeBinPath('~/', ['mysql', 'psql']));
	Assert::same('/opt/~/bin/', Database::normalizeBinPath('/opt/~/bin', ['mysql', 'psql']));

	// Home directory of another user is not supported
	Assert::same('~user/bin/', Database::normalizeBinPath('~user/bin', ['mysql', 'psql']));

	// Unknown home directory
	putenv('HOME');
	Assert::same('~/bin/', Database::normalizeBinPath('~/bin', ['mysql', 'psql']));

	putenv($home === false ? 'HOME' : 'HOME=' . $home);
});
