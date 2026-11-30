<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Commands;

use Fga\Melange\Laravel\Commands\Concerns\InteractsWithMelange;
use Fga\Melange\Laravel\Support\RelationGenerator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Override;

use function base_path;
use function config;
use function dirname;
use function is_array;
use function is_string;
use function json_decode;
use function rtrim;
use function trim;

/**
 * Generate type-safe relation constants and accessible function names.
 */
final class GenerateCommand extends Command
{
    use InteractsWithMelange;

    #[Override]
    protected $signature = 'fga:generate';

    #[Override]
    protected $description = 'Generate PHP relation constants from the Melange schema';

    public function handle(): int
    {
        $result = $this->runMelange(['functions', '--format', 'json', '--schema', $this->melangeSchema()]);

        if (!$result->successful()) {
            $this->components->error($this->melangeError($result));

            return self::FAILURE;
        }

        $decoded = json_decode(trim($result->output()), true);
        if (!is_array($decoded)) {
            $this->components->error('Melange returned invalid JSON.');

            return self::FAILURE;
        }

        $namespace = config('fga.generate.namespace');
        $namespace = is_string($namespace) ? rtrim($namespace, '\\') : 'App\\FGA\\Generated';

        try {
            $generated = RelationGenerator::generate($decoded, $namespace);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $directory = config('fga.generate.path');
        $directory = is_string($directory) ? $directory : base_path('app/FGA/Generated');

        $configPath = config('fga.generate.config_path');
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
