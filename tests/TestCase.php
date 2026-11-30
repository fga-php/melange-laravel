<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Tests;

use Fga\Melange\Laravel\MelangeServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Override;

abstract class TestCase extends OrchestraTestCase
{
    #[Override]
    protected function getPackageProviders($app): array
    {
        return [MelangeServiceProvider::class];
    }

    #[Override]
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('fga.connection', 'testing');
        $app['config']->set('fga.gates', ['can_read' => 'can_read']);
        $app['config']->set('fga.subject_type', 'user');
    }
}
