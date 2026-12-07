<?php

declare(strict_types=1);

namespace Melange\Laravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Melange\Laravel\Commands\Concerns\InteractsWithMelange;
use Melange\Laravel\Generation;
use Override;
use Psl\Json;
use Psl\Type;
use Throwable;

use function base_path;
use function config;
use function dirname;
use function is_string;
use function rtrim;
use function trim;

/**
 * Generate type-safe relation constants and accessible function names.
 */
final class GenerateCommand extends Command
{
    use InteractsWithMelange;

    #[Override]
    protected $signature = 'melange:generate';

    #[Override]
    protected $description = 'Generate PHP relation constants from the Melange schema';

    public function handle(): int
    {
        $result = $this->runMelange(['functions', '--format', 'json', '--schema', $this->melangeSchema()]);

        if (!$result->successful()) {
            $this->components->error($this->melangeError($result));

            return self::FAILURE;
        }

        try {
            $decoded = Json\decode(trim($result->output()));
            $report = Type\dict(Type\string(), Type\mixed())->assert($decoded);
        } catch (Throwable $exception) {
            $this->components->error('Melange returned invalid JSON: ' . $exception->getMessage());

            return self::FAILURE;
        }

        $namespace = config('fga.drivers.melange.generate.namespace');
        $namespace = is_string($namespace) ? rtrim($namespace, '\\') : 'App\\FGA\\Generated';

        $generated = Generation\relations($report, $namespace);

        $directory = config('fga.drivers.melange.generate.path');
        $directory = is_string($directory) ? $directory : base_path('app/FGA/Generated');

        $configPath = config('fga.drivers.melange.generate.config_path');
        $configPath = is_string($configPath) ? $configPath : base_path('config/fga-generated.php');

        File::ensureDirectoryExists($directory);
        File::ensureDirectoryExists(dirname($configPath));
        File::put($directory . '/Relations.php', $generated['class']);
        File::put($configPath, $generated['config']);

        $this->components->info('Generated ' . $directory . '/Relations.php');
        $this->components->info('Generated ' . $configPath);

        return self::SUCCESS;
    }
}
