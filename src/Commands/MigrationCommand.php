<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Commands;

use Fga\Melange\Laravel\Commands\Concerns\InteractsWithMelange;
use Fga\Melange\Laravel\Support\MigrationFile;
use Illuminate\Console\Command;
use Override;

use function base_path;
use function config;
use function is_string;
use function trim;

/**
 * Compile the schema into a standard Laravel migration.
 */
final class MigrationCommand extends Command
{
    use InteractsWithMelange;

    #[Override]
    protected $signature = 'fga:migration
        {--name=melange : Migration name suffix}
        {--git-ref= : Compare against this git ref}';

    #[Override]
    protected $description = 'Generate a Laravel migration from the Melange schema';

    public function handle(): int
    {
        $common = ['generate', 'migration', '--format', 'single', '--schema', $this->melangeSchema()];

        $databaseSchema = config('fga.database_schema');
        if (is_string($databaseSchema) && $databaseSchema !== '') {
            $common[] = '--db-schema';
            $common[] = $databaseSchema;
        }

        $gitRef = $this->option('git-ref');
        if (is_string($gitRef) && $gitRef !== '') {
            $common[] = '--git-ref';
            $common[] = $gitRef;
        }

        $up = $this->runMelange([...$common, '--up']);
        if (!$up->successful()) {
            $this->components->error($this->melangeError($up));

            return self::FAILURE;
        }

        if (trim($up->output()) === '') {
            $this->components->info('No schema changes to migrate.');

            return self::SUCCESS;
        }

        $down = $this->runMelange([...$common, '--down']);
        if (!$down->successful()) {
            $this->components->error($this->melangeError($down));

            return self::FAILURE;
        }

        $name = $this->option('name');
        $path = MigrationFile::write(
            base_path('database/migrations'),
            is_string($name) && $name !== '' ? $name : 'melange',
            MigrationFile::render($up->output(), $down->output()),
        );

        $this->components->info('Generated ' . $path);

        return self::SUCCESS;
    }
}
