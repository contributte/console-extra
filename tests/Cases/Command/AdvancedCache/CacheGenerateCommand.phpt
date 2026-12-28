<?php declare(strict_types = 1);

namespace Tests\Cases\Command\AdvancedCache;

use Contributte\Console\Extra\Cache\Generators\IGenerator;
use Contributte\Console\Extra\Command\AdvancedCache\CacheGenerateCommand;
use Contributte\Console\Extra\Exception\LogicalException;
use Contributte\Tester\Toolkit;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

// Failure of the only used generator is reported
Toolkit::test(function (): void {
	foreach ([true, false] as $success) {
		$generator = new class ($success) implements IGenerator {

			public function __construct(
				private readonly bool $success,
			)
			{
			}

			public function getDescription(): string
			{
				return 'Dummy';
			}

			public function generate(InputInterface $input, OutputInterface $output): bool
			{
				return $this->success;
			}

		};

		$commandTester = new CommandTester(new CacheGenerateCommand(['dummy' => $generator]));
		Assert::same(0, $commandTester->execute(['--generator' => 'dummy']));
		Assert::same(!$success, str_contains($commandTester->getDisplay(), 'Generator "dummy" failed.'));

		// All, nothing is reported by the message for the only one
		$commandTester->execute([]);
		Assert::same(!$success, str_contains($commandTester->getDisplay(), '0 success / 1 errors.'));
	}
});

// Undefined generator
Toolkit::test(function (): void {
	Assert::exception(
		fn () => (new CommandTester(new CacheGenerateCommand([])))->execute(['--generator' => 'missing']),
		LogicalException::class,
		'Cannot run undefined generator "missing"'
	);
});
