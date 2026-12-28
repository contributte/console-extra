<?php declare(strict_types = 1);

namespace Tests\Cases\Command\Caching;

use Contributte\Console\Extra\Command\Caching\CachingClearCommand;
use Contributte\Tester\Toolkit;
use Nette\Caching\Cache;
use Nette\Caching\Storages\MemoryStorage;
use Symfony\Component\Console\Tester\CommandTester;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

Toolkit::test(function (): void {
	$storage = new class extends MemoryStorage {

		/** @var array<mixed[]> */
		public array $conditions = [];

		/**
		 * @param mixed[] $conditions
		 */
		public function clean(array $conditions): void
		{
			$this->conditions[] = $conditions;
		}

	};

	$commandTester = new CommandTester(new CachingClearCommand($storage));

	Assert::same(0, $commandTester->execute(['--all' => null]));
	Assert::same(0, $commandTester->execute(['--tag' => ['foo']]));
	Assert::same(0, $commandTester->execute(['--priority' => '50']));
	Assert::contains('Clearing by priority done.', $commandTester->getDisplay());
	Assert::same([[Cache::All => true], [Cache::Tags => ['foo']], [Cache::Priority => '50']], $storage->conditions);

	// More tags and tags with priority
	Assert::same(0, $commandTester->execute(['--tag' => ['foo', 'bar'], '--priority' => '50']));
	Assert::contains('Clearing by tags done.', $commandTester->getDisplay());
	Assert::same([Cache::Tags => ['foo', 'bar']], $storage->conditions[3]);

	// No strategy
	Assert::same(1, $commandTester->execute([]));
	Assert::contains('Specify clearing strategy.', $commandTester->getDisplay());
	Assert::count(4, $storage->conditions);
});
