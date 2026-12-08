<?php

declare(strict_types=1);

namespace Melange\Laravel\Commands\Concerns;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;
use Psl\Type;

use function base_path;
use function config;
use function escapeshellarg;
use function implode;
use function is_file;
use function is_string;
use function trim;

/**
 * Run the Melange CLI with the package configuration.
 */
trait InteractsWithMelange
{
    /**
     * @param list<string> $arguments
     */
    protected function runMelange(array $arguments): ProcessResult
    {
        $command = [escapeshellarg($this->melangeBinary())];

        foreach ($arguments as $argument) {
            $command[] = escapeshellarg($argument);
        }

        $config = $this->melangeConfig();
        if ($config !== null) {
            $command[] = '--config';
            $command[] = escapeshellarg($config);
        }

        $command[] = '--no-update-check';

        return Process::path(base_path())->timeout(120)->run(implode(' ', $command));
    }

    /**
     * @return non-empty-string
     */
    protected function melangeBinary(): string
    {
        $binary = config('fga.drivers.melange.cli.binary');

        return is_string($binary) && $binary !== '' ? $binary : 'melange';
    }

    protected function melangeSchema(): string
    {
        $schema = config('fga.drivers.melange.cli.schema');

        return is_string($schema) ? $schema : base_path('melange/schema.fga');
    }

    /**
     * @return non-empty-string|null
     */
    protected function melangeConfig(): ?string
    {
        $config = config('fga.drivers.melange.cli.config');

        return is_string($config) && is_file($config) ? Type\non_empty_string()->assert($config) : null;
    }

    /**
     * @return non-empty-string
     */
    protected function melangeError(ProcessResult $result): string
    {
        $error = trim($result->errorOutput());
        if ($error !== '') {
            return $error;
        }

        $output = trim($result->output());

        return Type\non_empty_string()->assert($output !== '' ? $output : 'The Melange command failed.');
    }
}
