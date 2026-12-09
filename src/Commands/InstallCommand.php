<?php

declare(strict_types=1);

namespace Melange\Laravel\Commands;

use Fga\Laravel\FgaServiceProvider;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Override;

use function array_key_first;
use function base_path;
use function date;
use function dirname;
use function is_string;
use function sprintf;

/**
 * Publish the Melange schema, CLI configuration, and tuples-view migration.
 */
final class InstallCommand extends Command
{
    #[Override]
    protected $signature = 'melange:install {--force : Overwrite existing files}';

    #[Override]
    protected $description = 'Install the Melange schema, CLI configuration, and tuples view migration';

    public function handle(): int
    {
        $mode = (bool) $this->option('force') ? 'overwrite' : 'keep';
        $root = dirname(__DIR__, 2);

        $paths = FgaServiceProvider::pathsToPublish(FgaServiceProvider::class, 'fga-config');
        $configSource = array_key_first($paths);

        if (is_string($configSource)) {
            $this->copy($configSource, base_path('config/fga.php'), $mode);
        }

        $this->copy($root . '/stubs/schema.fga.stub', base_path('melange/schema.fga'), $mode);
        $this->copy($root . '/stubs/melange.yaml.stub', base_path('melange.yaml'), $mode);

        $migration = base_path(sprintf('database/migrations/%s_create_melange_tuples_view.php', date('Y_m_d_His')));
        $this->copy($root . '/stubs/create_melange_tuples_view.php.stub', $migration, $mode);

        $this->components->info('Melange files installed. Edit melange/schema.fga and the tuples view migration next.');
        $this->line('  Run `php artisan melange:validate` after editing the schema.');
        $this->line('  Run `php artisan migrate` to create the tuples view.');
        $this->line('  Run `php artisan melange:migrate` to install the compiled functions.');
        $this->line('  Use `php artisan melange:migration` only when you commit generated SQL migrations.');

        return self::SUCCESS;
    }

    private function copy(string $source, string $target, string $mode): void
    {
        if (File::exists($target) && $mode !== 'overwrite') {
            $this->components->warn(sprintf('Skipped %s (already exists; use --force to overwrite).', $target));

            return;
        }

        File::ensureDirectoryExists(dirname($target));
        File::copy($source, $target);

        $this->components->task(sprintf('Wrote %s', $target));
    }
}
