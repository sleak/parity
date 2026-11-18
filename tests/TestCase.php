<?php

namespace Sleak\Parity\Tests;

use Orchestra\Testbench\TestCase as BaseTestCase;
use Sleak\Parity\Providers\ParityServiceProvider;

abstract class TestCase extends BaseTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            ParityServiceProvider::class,
        ];
    }
}
