<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Feature;

use Fga\AccessFilter;
use Fga\Evaluator;
use Fga\Laravel\Facades\Fga;
use Fga\Laravel\FgaManager;
use Fga\Laravel\FgaServiceProvider;
use Illuminate\Support\Facades\Gate;
use Melange;
use Melange\Laravel\MelangeServiceProvider;
use Melange\Laravel\Tests\TestCase;

use function config;

final class ServiceProviderTest extends TestCase
{
    public function testItRegistersTheMelangeDriver(): void
    {
        self::assertInstanceOf(FgaManager::class, $this->app->make(FgaManager::class));
        self::assertInstanceOf(Melange\Evaluator::class, $this->app->make(Evaluator::class));
        self::assertInstanceOf(Melange\Evaluator::class, $this->app->make('fga'));
        self::assertInstanceOf(Melange\Evaluator::class, $this->app->make(AccessFilter::class));
        self::assertInstanceOf(Melange\Evaluator::class, Fga::driver('melange'));
    }

    public function testItMergesTheMelangeDriverConfiguration(): void
    {
        self::assertSame('melange', config('fga.drivers.melange.driver'));
        self::assertSame('testing', config('fga.drivers.melange.connection'));
        self::assertSame('', config('fga.drivers.melange.database_schema'));
    }

    public function testItRegistersConfiguredGates(): void
    {
        self::assertTrue(Gate::has('can_read'));
    }

    public function testItPublishesTheBaseConfigurationAndMelangeStubs(): void
    {
        $config = FgaServiceProvider::pathsToPublish(FgaServiceProvider::class, 'fga-config');
        self::assertNotEmpty($config);

        $stubs = MelangeServiceProvider::pathsToPublish(MelangeServiceProvider::class, 'melange-stubs');
        self::assertNotEmpty($stubs);
    }
}
