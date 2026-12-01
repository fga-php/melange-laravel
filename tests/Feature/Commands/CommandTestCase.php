<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Feature\Commands;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Melange\Laravel\Tests\TestCase;

use function sys_get_temp_dir;

abstract class CommandTestCase extends TestCase
{
    protected string $basePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->basePath = sys_get_temp_dir() . '/fga-melange-' . Str::random(12);
        File::ensureDirectoryExists($this->basePath);
        $this->app->setBasePath($this->basePath);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->basePath);

        parent::tearDown();
    }
}
