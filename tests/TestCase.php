<?php

namespace EeKay\CursorUsage\Tests;

use EeKay\CursorUsage\CursorUsageServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            CursorUsageServiceProvider::class,
        ];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('cache.default', 'array');
        $app['config']->set('cursor-usage.cache.enabled', false);
        $app['config']->set('cursor-usage.session_token', null);
        $app['config']->set('cursor-usage.timezone', 'UTC');
    }

    protected function jwt(int $exp): string
    {
        $encode = fn (array $payload): string => rtrim(strtr(base64_encode(json_encode($payload)), '+/', '-_'), '=');

        return $encode(['alg' => 'none']).'.'.$encode(['exp' => $exp]).'.sig';
    }
}
