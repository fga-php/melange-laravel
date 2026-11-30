<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Tests\Feature;

use Fga\Contracts\AccessFilter;
use Fga\Contracts\Checker;
use Fga\Melange\Laravel\FgaManager;
use Fga\Melange\Laravel\MelangeServiceProvider;
use Fga\Melange\Laravel\Tests\TestCase;
use Fga\Melange\MelangeChecker;
use Illuminate\Support\Facades\Gate;

final class ServiceProviderTest extends TestCase
{
    public function testItBindsTheCheckerAndItsAliases(): void
    {
        self::assertInstanceOf(MelangeChecker::class, $this->app->make(Checker::class));
        self::assertInstanceOf(MelangeChecker::class, $this->app->make('fga'));
        self::assertInstanceOf(MelangeChecker::class, $this->app->make(AccessFilter::class));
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
