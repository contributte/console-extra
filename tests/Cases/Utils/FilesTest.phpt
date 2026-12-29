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

	file_put_contents($dir . '/linked.txt', 'linked');
	file_put_contents($dir . '/removed.txt', 'removed');
	@mkdir($dir . '/target-dir');
	symlink($dir . '/target-dir', $dir . '/ignored-dir-link');
	$outsideLink = Environment::getTestDir() . '/outside-link';
	symlink($dir . '/linked.txt', $outsideLink);

	Files::purge($dir, [$dir . '/kept.txt', $dir . '/ignored-link', $dir . '/ignored-dir-link/', $outsideLink]);

	// Ignored files and links are kept including targets of the links
	Assert::equal(['.', '..', 'ignored-dir-link', 'ignored-link', 'kept.txt', 'linked.txt', 'target-dir', 'target.txt'], scandir($dir));
	unlink($outsideLink);
	unlink($dir . '/ignored-dir-link');
});

Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/purge-normalized';
	@mkdir($dir . '/sub', 0777, true);
	file_put_contents($dir . '/kept.txt', 'kept');
	file_put_contents($dir . '/removed.txt', 'removed');

	Files::purge($dir, [$dir . '/sub/../kept.txt', $dir . '/missing.txt']);

	// Paths of ignored files are normalized, missing ones are skipped
	Assert::equal(['.', '..', 'kept.txt'], scandir($dir));
});

Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/purge-links';
	@mkdir($dir . '/sub', 0777, true);
	symlink($dir . '/missing', $dir . '/broken');
	symlink($dir . '/missing', $dir . '/ignored-broken');
	symlink($dir . '/self', $dir . '/self');
	symlink($dir, $dir . '/sub/loop');

	Files::purge($dir, [$dir . '/ignored-broken']);

	// Broken, self-referencing and cyclic links are removed, ignored broken link is kept
	Assert::equal(['.', '..', 'ignored-broken'], scandir($dir));
});

Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/purge-target';
	$link = Environment::getTestDir() . '/purge-link';
	@mkdir($dir, 0777, true);
	file_put_contents($dir . '/file.txt', 'file');
	symlink($dir, $link);

	Files::purge($link);

	// Purged directory may be a link itself, its content is removed and the link is kept
	Assert::equal(['.', '..'], scandir($dir));
	Assert::true(is_link($link));
	unlink($link);
});

Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/purge-ignored-links';
	$link = Environment::getTestDir() . '/purge-ignored-links-alias';
	@mkdir($dir . '/sub', 0777, true);
	file_put_contents($dir . '/current.log', 'current');
	symlink('current.log', $dir . '/latest.log');
	symlink('missing.log', $dir . '/broken.log');
	symlink('current.log', $dir . '/removed.log');
	symlink($dir, $link);

	Files::purge($dir, [$dir . '/sub/../latest.log', $link . '/broken.log']);

	// Paths of ignored links are normalized too
	Assert::equal(['.', '..', 'broken.log', 'current.log', 'latest.log'], scandir($dir));
	unlink($link);
});

Toolkit::test(function (): void {
	$dir = Environment::getTestDir() . '/purge-ignored-target';
	@mkdir($dir, 0777, true);
	file_put_contents($dir . '/current.log', 'current');
	symlink('current.log', $dir . '/latest.log');

	Files::purge($dir, [$dir . '/current.log']);

	// Link to ignored file is removed, the file is kept
	Assert::equal(['.', '..', 'current.log'], scandir($dir));
	Assert::same('current', file_get_contents($dir . '/current.log'));
});
