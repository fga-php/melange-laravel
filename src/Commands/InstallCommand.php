<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Commands;

use Fga\Melange\Laravel\Commands\Concerns\InteractsWithMelange;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Override;

use function base_path;
use function date;
use function dirname;
use function sprintf;

/**
 * Publish the FGA configuration, schema, and tuples-view migration.
 */
final class InstallCommand extends Command
{
    use InteractsWithMelange;

    #[Override]
    protected $signature = 'fga:install {--force : Overwrite existing files}';

    #[Override]
    protected $description = 'Install the FGA configuration, Melange schema, and tuples view migration';

    public function handle(): int
    {
        $mode = (bool) $this->option('force') ? 'overwrite' : 'keep';
        $root = dirname(__DIR__, 2);

        $this->copy($root . '/config/fga.php', base_path('config/fga.php'), $mode);
        $this->copy($root . '/stubs/schema.fga.stub', base_path('melange/schema.fga'), $mode);
        $this->copy($root . '/stubs/melange.yaml.stub', base_path('melange.yaml'), $mode);

        $migration = base_path(sprintf('database/migrations/%s_create_melange_tuples_view.php', date('Y_m_d_His')));
        $this->copy($root . '/stubs/create_melange_tuples_view.php.stub', $migration, $mode);

        $this->components->info('FGA files installed. Edit melange/schema.fga and the tuples view migration next.');
        $this->line('  Run `php artisan fga:validate` after editing the schema.');
        $this->line('  Run `php artisan fga:migration` to generate the SQL migration.');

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
