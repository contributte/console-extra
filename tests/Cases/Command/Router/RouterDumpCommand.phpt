<?php declare(strict_types = 1);

namespace Tests\Cases\Command\Router;

use Contributte\Console\Extra\Command\Router\RouterDumpCommand;
use Contributte\Tester\Toolkit;
use DateTimeImmutable;
use Nette\Application\Routers\Route;
use Nette\Application\Routers\RouteList;
use Nette\Http\UrlImmutable;
use Symfony\Component\Console\Tester\CommandTester;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

// Defaults of routes are dumped, including values which are not strings
Toolkit::test(function (): void {
	$router = new RouteList();
	$router->addRoute('/articles[/<id>]', ['presenter' => 'Article', 'action' => 'detail', 'id' => 10]);
	$router->withModule('Admin')
		->addRoute('/users', ['presenter' => 'User', 'action' => 'list', 'page' => 1, 'sort' => null, 'filter' => [Route::Value => ['active']]]);

	$commandTester = new CommandTester(new RouterDumpCommand($router));

	Assert::same(0, $commandTester->execute([]));

	$output = $commandTester->getDisplay();
	Assert::match('~/articles\[/<id>\]\s+\|\s+\|\s+Article:detail:10\s+\|~', $output);
	Assert::match('~/users\s+\|\s+Admin\s+\|\s+User:list \[page=>1,sort=>,filter=>array\]\s+\|~', $output);
});

// Falsy defaults are dumped, objects are dumped as their types
Toolkit::test(function (): void {
	foreach ([[0, '0'], [false, '0'], ['', ''], [1.5, '1.5'], [new DateTimeImmutable(), 'DateTimeImmutable'], [fn () => null, 'Closure']] as [$value, $expected]) {
		$router = new RouteList();
		$router->addRoute('/', ['presenter' => 'Home', 'value' => [Route::Value => $value]]);

		$commandTester = new CommandTester(new RouterDumpCommand($router));
		$commandTester->execute([]);

		Assert::contains(sprintf('| Home [value=>%s]', $expected), $commandTester->getDisplay());
	}
});

// Defaults which can be converted to string are dumped as their values
Toolkit::test(function (): void {
	$router = new RouteList();
	$router->addRoute('/', ['presenter' => 'Home', 'backlink' => [Route::Value => new UrlImmutable('https://example.org/cs')]]);

	$commandTester = new CommandTester(new RouterDumpCommand($router));
	$commandTester->execute([]);

	Assert::contains('| Home [backlink=>https://example.org/cs]', $commandTester->getDisplay());
});
