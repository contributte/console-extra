<?php declare(strict_types = 1);

namespace Tests\Cases\Command\Router;

use Contributte\Console\Extra\Command\Router\RouterDumpCommand;
use Contributte\Console\Extra\Exception\LogicalException;
use Contributte\Tester\Toolkit;
use Nette\Application\Routers\Route;
use Nette\Application\Routers\RouteList;
use Nette\Application\Routers\SimpleRouter;
use Nette\Http\IRequest;
use Nette\Http\UrlScript;
use Nette\Routing\Router;
use Nette\Routing\SimpleRouter as RoutingSimpleRouter;
use Symfony\Component\Console\Tester\CommandTester;
use Tester\Assert;

require_once __DIR__ . '/../../../bootstrap.php';

// SimpleRouter alone and in list of routes
Toolkit::test(function (): void {
	$list = new RouteList('Admin');
	$list->add(new SimpleRouter('Home:default'));

	$commandTester = new CommandTester(new RouterDumpCommand(new SimpleRouter('Home:default')));
	Assert::same(0, $commandTester->execute([]));
	Assert::match('~\|\s+\|\s+\| Home:default \| Nette\\\\Application\\\\Routers\\\\SimpleRouter~', $commandTester->getDisplay());

	$commandTester = new CommandTester(new RouterDumpCommand($list));
	Assert::same(0, $commandTester->execute([]));
	Assert::match('~\|\s+\| Admin\s+\| Home:default \| Nette\\\\Application\\\\Routers\\\\SimpleRouter~', $commandTester->getDisplay());
});

// Defaults of SimpleRouter
Toolkit::test(function (): void {
	$router = new RoutingSimpleRouter([
		'presenter' => 'Home',
		'action' => 'default',
		'id' => null,
		'page' => 1,
		'filter' => ['active'],
	]);

	$commandTester = new CommandTester(new RouterDumpCommand($router));
	Assert::same(0, $commandTester->execute([]));
	Assert::contains('| Home:default [page=>1,filter=>array] | ' . RoutingSimpleRouter::class, $commandTester->getDisplay());
});

// Routes and nested modules are dumped with SimpleRouter
Toolkit::test(function (): void {
	$nested = new RouteList('Api');
	$nested->add(new SimpleRouter('Users:list'));
	$list = new RouteList('Admin');
	$list->add($nested);
	$list->add(new Route('login', 'Sign:in'));

	$commandTester = new CommandTester(new RouterDumpCommand($list));
	Assert::same(0, $commandTester->execute([]));
	Assert::match('~\|\s+\| Admin:Api \| Users:list \| .+SimpleRouter~', $commandTester->getDisplay());
	Assert::match('~\| login \| Admin\s+\| Sign:in\s+\| .+Route ~', $commandTester->getDisplay());

	$commandTester = new CommandTester(new RouterDumpCommand(new Route('login', 'Sign:in')));
	Assert::same(0, $commandTester->execute([]));
	Assert::match('~\| login \|\s+\| Sign:in\s+\| .+Route ~', $commandTester->getDisplay());
});

// Unsupported router is named in exception
Toolkit::test(function (): void {
	$router = new class implements Router {

		/**
		 * @return mixed[]|null
		 */
		public function match(IRequest $httpRequest): ?array
		{
			return null;
		}

		/**
		 * @param mixed[] $params
		 */
		public function constructUrl(array $params, UrlScript $refUrl): ?string
		{
			return null;
		}

	};
	$list = new RouteList();
	$list->add($router);

	foreach ([$list, $router] as $unsupported) {
		Assert::exception(
			fn () => (new CommandTester(new RouterDumpCommand($unsupported)))->execute([]),
			LogicalException::class,
			'Router "' . Router::class . '@anonymous%A%" is not supported'
		);
	}
});
