<?php declare(strict_types = 1);

namespace Tests\Cases\Utils;

use Contributte\Console\Extra\Utils\Files;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(function (): void {
	file_put_contents(Environment::getTestDir() . '/foo.txt', 'foo');
	file_put_contents(Environment::getTestDir() . '/bar.txt', 'bar');

	Assert::equal(['.', '..', 'bar.txt', 'foo.txt'], scandir(Environment::getTestDir()));

	Files::purge(Environment::getTestDir());
	Assert::equal(['.', '..'], scandir(Environment::getTestDir()));
});

Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/purge';
	$outside = Environment::getTestDir() . '/outside';
	@mkdir($dir . '/sub', 0777, true);
	@mkdir($outside . '/dir', 0777, true);
	file_put_contents($outside . '/file.txt', 'file');
	file_put_contents($outside . '/dir/nested.txt', 'nested');
	symlink($outside . '/file.txt', $dir . '/sub/file-link');
	symlink($outside . '/dir', $dir . '/dir-link');

	Files::purge($dir);

	// Links are removed, their targets are kept
	Assert::equal(['.', '..'], scandir($dir));
	Assert::same('file', file_get_contents($outside . '/file.txt'));
	Assert::same('nested', file_get_contents($outside . '/dir/nested.txt'));
});

Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/purge-ignored';
	@mkdir($dir, 0777, true);
	file_put_contents($dir . '/target.txt', 'target');
	file_put_contents($dir . '/kept.txt', 'kept');
	symlink($dir . '/target.txt', $dir . '/ignored-link');

	Files::purge($dir, [$dir . '/kept.txt', $dir . '/ignored-link']);

	// Ignored files and links are kept
	Assert::equal(['.', '..', 'ignored-link', 'kept.txt'], scandir($dir));
});
