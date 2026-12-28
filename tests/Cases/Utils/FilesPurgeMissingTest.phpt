<?php declare(strict_types = 1);

namespace Tests\Cases\Utils;

use Contributte\Console\Extra\Exception\RuntimeException;
use Contributte\Console\Extra\Utils\Files;
use Contributte\Tester\Environment;
use Contributte\Tester\Toolkit;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

// Missing directory is created including its parents
Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/temp/cache/latte';

	Files::purge($dir);

	Assert::same(['.', '..'], scandir($dir));
});

// Existing directory is purged, ignored file is kept
Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/existing';
	mkdir($dir . '/sub', recursive: true);
	touch($dir . '/sub/file.txt');
	touch($dir . '/.gitignore');

	Files::purge($dir, [$dir . '/.gitignore']);

	Assert::same(['.', '..', '.gitignore'], scandir($dir));
});

// Directory which cannot be created
Toolkit::test(function (): void {
	$file = Environment::getTestDir() . '/file.txt';
	touch($file);

	Assert::exception(fn () => Files::purge($file . '/dir'), RuntimeException::class, 'Directory "%a%file.txt/dir" was not created');
});
