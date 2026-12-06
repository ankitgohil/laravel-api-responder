<?php

declare(strict_types=1);

namespace Ankitgohil\LaravelApiResponder\Tests;

use Ankitgohil\LaravelApiResponder\ApiResponderServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * Get package service providers.
     *
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ApiResponderServiceProvider::class,
        ];
    }
}
