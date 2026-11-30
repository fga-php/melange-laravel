<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Commands;

use Fga\Melange\Laravel\Commands\Concerns\InteractsWithMelange;
use Illuminate\Console\Command;
use Override;

use function is_array;
use function is_string;
use function json_decode;
use function trim;

/**
 * Validate the OpenFGA schema with the Melange CLI.
 */
final class ValidateCommand extends Command
{
    use InteractsWithMelange;

    #[Override]
    protected $signature = 'fga:validate';

    #[Override]
    protected $description = 'Validate the Melange OpenFGA schema';

    public function handle(): int
    {
        $result = $this->runMelange(['validate', '--format', 'json', '--schema', $this->melangeSchema()]);

        if (!$result->successful()) {
            $this->components->error($this->melangeError($result));

            return self::FAILURE;
        }

        $decoded = json_decode(trim($result->output()), true);
        if (!is_array($decoded)) {
            $this->components->error('Melange returned invalid JSON.');

            return self::FAILURE;
        }

        if (($decoded['valid'] ?? false) !== true) {
            $error = $decoded['error'] ?? 'The schema is invalid.';
            $this->components->error(is_string($error) ? $error : 'The schema is invalid.');

            return self::FAILURE;
        }

        $this->components->info('The schema is valid.');

        $types = $decoded['types'] ?? [];
        if (!is_array($types)) {
            return self::SUCCESS;
        }

        foreach ($types as $key => $type) {
            if (is_string($key)) {
                $this->line('  - ' . $key);
                continue;
            }

            if (is_array($type) && is_string($type['name'] ?? null)) {
                $this->line('  - ' . $type['name']);
            }
        }

        return self::SUCCESS;
    }
}
