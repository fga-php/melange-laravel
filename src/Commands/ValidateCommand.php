<?php

declare(strict_types=1);

namespace Melange\Laravel\Commands;

use Illuminate\Console\Command;
use Melange\Laravel\Commands\Concerns\InteractsWithMelange;
use Override;
use Psl\Json;
use Psl\Type;
use Throwable;

use function trim;

/**
 * Validate the OpenFGA schema with the Melange CLI.
 */
final class ValidateCommand extends Command
{
    use InteractsWithMelange;

    #[Override]
    protected $signature = 'melange:validate';

    #[Override]
    protected $description = 'Validate the Melange OpenFGA schema';

    public function handle(): int
    {
        $result = $this->runMelange(['validate', '--format', 'json', '--schema', $this->melangeSchema()]);

        if (!$result->successful()) {
            $this->components->error($this->melangeError($result));

            return self::FAILURE;
        }

        try {
            $data = Type\shape([
                'valid' => Type\bool(),
                'error' => Type\optional(Type\string()),
                'types' => Type\optional(Type\vec(Type\shape([
                    'name' => Type\string(),
                    'relations' => Type\optional(Type\vec(Type\string())),
                ], allowUnknownFields: true))),
            ], allowUnknownFields: true)->assert(Json\decode(trim($result->output())));
        } catch (Throwable $exception) {
            $this->components->error('Melange returned invalid JSON: ' . $exception->getMessage());

            return self::FAILURE;
        }

        if (!$data['valid']) {
            $this->components->error($data['error'] ?? 'The schema is invalid.');

            return self::FAILURE;
        }

        $this->components->info('The schema is valid.');

        foreach ($data['types'] ?? [] as $type) {
            $this->line('  - ' . $type['name']);
        }

        return self::SUCCESS;
    }
}
