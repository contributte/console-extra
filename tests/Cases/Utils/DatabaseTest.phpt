<?php declare(strict_types = 1);

namespace Tests\Cases\Utils;

use Contributte\Console\Extra\Utils\Database;
use Contributte\Tester\Toolkit;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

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
