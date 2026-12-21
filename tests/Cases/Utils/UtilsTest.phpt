<?php declare(strict_types = 1);

namespace Tests\Cases\Utils;

use Contributte\Console\Extra\Exception\LogicalException;
use Contributte\Console\Extra\Utils\Utils;
use Contributte\Tester\Toolkit;
use stdClass;
use Tester\Assert;

require_once __DIR__ . '/../../bootstrap.php';

Toolkit::test(function (): void {
	Assert::same('foo', Utils::stringify('foo'));
	Assert::same('10', Utils::stringify(10));
	Assert::same('foo|10|1', Utils::stringify(['foo', 10, true]));
	Assert::same('foo|bar|baz', Utils::stringify(['foo', ['bar', 'baz']]));
	Assert::same('', Utils::stringify([]));
	Assert::same('0||', Utils::stringify([0, false, '']));

	Assert::exception(fn () => Utils::stringify(new stdClass()), LogicalException::class, 'Cannot stringify object');
	Assert::exception(fn () => Utils::stringify(['foo', null]), LogicalException::class, 'Cannot stringify NULL');
	Assert::exception(fn () => Utils::stringify(['foo', new stdClass()]), LogicalException::class, 'Cannot stringify object');
});
