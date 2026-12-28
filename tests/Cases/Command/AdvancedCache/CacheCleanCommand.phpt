<?php declare(strict_types = 1);

namespace Tests\Cases\Command\AdvancedCache;

use Contributte\Console\Extra\Cache\Cleaners\ICleaner;
use Contributte\Console\Extra\Command\AdvancedCache\CacheCleanCommand;
use Contributte\Console\Extra\Exception\LogicalException;
use Contributte\Tester\Toolkit;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

// Failure of the only used cleaner is reported
Toolkit::test(function (): void {
	foreach ([true, false] as $success) {
		$cleaner = new class ($success) implements ICleaner {

			public function __construct(
				private readonly bool $success,
			)
			{
			}

			public function getDescription(): string
			{
				return 'Dummy';
			}

			public function clean(InputInterface $input, OutputInterface $output): bool
			{
				return $this->success;
			}

		};

		$commandTester = new CommandTester(new CacheCleanCommand(['dummy' => $cleaner]));
		Assert::same(0, $commandTester->execute(['--cleaner' => 'dummy']));
		Assert::same(!$success, str_contains($commandTester->getDisplay(), 'Cleaner "dummy" failed.'));

		// All, nothing is reported by the message for the only one
		$commandTester->execute([]);
		Assert::same(!$success, str_contains($commandTester->getDisplay(), '0 success / 1 errors.'));
	}
});

// Undefined cleaner
Toolkit::test(function (): void {
	Assert::exception(
		fn () => (new CommandTester(new CacheCleanCommand([])))->execute(['--cleaner' => 'missing']),
		LogicalException::class,
		'Cannot run undefined cleaner "missing"'
	);
});
