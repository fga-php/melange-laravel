<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests;

use Fga\Laravel\FgaServiceProvider;
use Melange\Laravel\MelangeServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Override;

abstract class TestCase extends OrchestraTestCase
{
    #[Override]
    protected function getPackageProviders($app): array
    {
        return [FgaServiceProvider::class, MelangeServiceProvider::class];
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
        $app['config']->set('fga.default', 'melange');
        $app['config']->set('fga.drivers.melange.driver', 'melange');
        $app['config']->set('fga.drivers.melange.connection', 'testing');
        $app['config']->set('fga.drivers.melange.database_schema', '');
        $app['config']->set('fga.gates', ['can_read' => 'can_read']);
        $app['config']->set('fga.subject_type', 'user');
    }
}
