<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Tests\Feature\Commands;

use Illuminate\Support\Facades\File;

use function glob;

final class InstallCommandTest extends CommandTestCase
{
    public function testItInstallsTheConfigurationSchemaAndMigration(): void
    {
        $this->artisan('fga:install')->assertSuccessful();

        self::assertFileExists($this->basePath . '/config/fga.php');
        self::assertFileExists($this->basePath . '/melange/schema.fga');
        self::assertFileExists($this->basePath . '/melange.yaml');

        $migrations = glob($this->basePath . '/database/migrations/*_create_melange_tuples_view.php');
        self::assertIsArray($migrations);
        self::assertCount(1, $migrations);
    }

    public function testItKeepsExistingFilesWithoutForce(): void
    {
        $this->artisan('fga:install')->assertSuccessful();

        $schema = $this->basePath . '/melange/schema.fga';
        File::put($schema, 'custom schema');

        $this->artisan('fga:install')->assertSuccessful();

        self::assertSame('custom schema', File::get($schema));
    }

    public function testItOverwritesExistingFilesWithForce(): void
    {
        $this->artisan('fga:install')->assertSuccessful();

        $schema = $this->basePath . '/melange/schema.fga';
        File::put($schema, 'custom schema');

        $this->artisan('fga:install', ['--force' => true])->assertSuccessful();

        self::assertStringContainsString('model', File::get($schema));
    }
}
