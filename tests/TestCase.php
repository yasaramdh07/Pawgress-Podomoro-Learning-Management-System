<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        // Guard against cached config (bootstrap/cache/config.php) overriding phpunit.xml
        // and causing RefreshDatabase to wipe the local SQLite database.
        if (config('database.connections.sqlite.database') !== ':memory:') {
            $app['config']->set([
                'app.env' => 'testing',
                'database.default' => 'sqlite',
                'database.connections.sqlite.database' => ':memory:',
                'session.driver' => 'array',
                'cache.default' => 'array',
            ]);
        }

        return $app;
    }
}
