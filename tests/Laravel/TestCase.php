<?php

declare(strict_types=1);

namespace VnLunar\Tests\Laravel;

use Illuminate\Foundation\Application;
use Orchestra\Testbench\TestCase as Orchestra;
use VnLunar\Laravel\Facades\Lunar;
use VnLunar\Laravel\VnLunarServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @param Application $app
     *
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [VnLunarServiceProvider::class];
    }

    /**
     * @param Application $app
     *
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return ['Lunar' => Lunar::class];
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $abstract
     *
     * @return T
     */
    protected function service(string $abstract): object
    {
        $app = $this->app;
        self::assertNotNull($app);

        return $app->make($abstract);
    }
}
