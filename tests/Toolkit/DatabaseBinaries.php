<?php declare(strict_types = 1);

namespace Tests\Toolkit;

use Contributte\Tester\Environment;
use Contributte\Tester\Utils\FileSystem;

final class DatabaseBinaries
{

	/**
	 * Creates fake database binary, it saves its arguments and input, and returns path to its directory
	 */
	public static function create(string $name, string $output = '', int $exitCode = 0): string
	{
		$dir = Environment::getTestDir() . '/bin';
		$binary = $dir . '/' . $name;

		FileSystem::mkdir($dir);
		file_put_contents($binary . '.output', $output);
		file_put_contents($binary, sprintf(
			"#!/bin/sh\nprintf '%%s\\n' \"$@\" > \"$0.args\"\n[ -t 0 ] || cat > \"$0.input\"\ncat \"$0.output\"\nexit %d\n",
			$exitCode
		));
		chmod($binary, 0755);

		return $dir;
	}

	/**
	 * @return string[]
	 */
	public static function getArguments(string $name): array
	{
		return explode("\n", rtrim((string) file_get_contents(Environment::getTestDir() . '/bin/' . $name . '.args'), "\n"));
	}

	public static function getInput(string $name): string
	{
		return (string) file_get_contents(Environment::getTestDir() . '/bin/' . $name . '.input');
	}

}
