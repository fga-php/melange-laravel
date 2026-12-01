<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Feature;

use Fga;
use Illuminate\Support\Facades\Gate;
use Melange;
use Melange\Checker;
use Melange\Laravel\FgaManager;
use Melange\Laravel\MelangeServiceProvider;
use Melange\Laravel\Tests\TestCase;

final class ServiceProviderTest extends TestCase
{
    public function testItBindsTheCheckerAndItsAliases(): void
    {
        self::assertInstanceOf(Melange\Checker::class, $this->app->make(Fga\Checker::class));
        self::assertInstanceOf(Melange\Checker::class, $this->app->make('fga'));
        self::assertInstanceOf(Melange\Checker::class, $this->app->make(Fga\AccessFilter::class));
        self::assertInstanceOf(FgaManager::class, $this->app->make(FgaManager::class));
    }

    public function testItRegistersConfiguredGates(): void
    {
        self::assertTrue(Gate::has('can_read'));
    }

    public function testItPublishesConfigurationAndStubs(): void
    {
        $paths = MelangeServiceProvider::pathsToPublish(MelangeServiceProvider::class, 'fga-config');
        self::assertNotEmpty($paths);

        $stubs = MelangeServiceProvider::pathsToPublish(MelangeServiceProvider::class, 'fga-stubs');
        self::assertNotEmpty($stubs);
    }
}
