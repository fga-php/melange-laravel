<?php

declare(strict_types=1);

namespace Melange\Laravel\Commands\Concerns;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;
use Melange\Laravel\Exceptions\ConfigurationException;
use Melange\Laravel\Migration;
use Psl\Type;

use function base_path;
use function config;
use function escapeshellarg;
use function implode;
use function is_array;
use function is_file;
use function is_string;
use function sprintf;
use function trim;

/**
 * Run the Melange CLI with the package configuration.
 */
trait InteractsWithMelange
{
    /**
     * @param list<string> $arguments
     * @param array<string, string> $environment
     */
    protected function runMelange(array $arguments, array $environment = []): ProcessResult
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

        return Process::path(base_path())->timeout(120)->env($environment)->run(implode(' ', $command));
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
     * @return array{dsn: non-empty-string, password: non-empty-string|null}
     */
    protected function melangeDatabaseConnection(?string $database = null): array
    {
        $name = $this->melangeConnectionName($database);

        try {
            $connection = DB::connection($name);
        } catch (InvalidArgumentException $exception) {
            throw ConfigurationException::create($exception->getMessage());
        }

        $config = $connection->getConfig();
        if (!is_array($config)) {
            throw ConfigurationException::create(sprintf(
                'The [%s] database connection has no configuration.',
                $connection->getName(),
            ));
        }

        $driver = $config['driver'] ?? null;
        if ($driver !== 'pgsql') {
            throw ConfigurationException::create(sprintf(
                'The [%s] database connection uses [%s]. Melange requires a PostgreSQL connection.',
                $connection->getName(),
                is_string($driver) && $driver !== '' ? $driver : 'unknown',
            ));
        }

        $password = $config['password'] ?? null;
        $password = is_string($password) && $password !== '' ? $password : null;

        unset($config['password']);

        return [
            'dsn' => Migration\dsn($config),
            'password' => $password,
        ];
    }

    protected function melangeConnectionName(?string $database = null): ?string
    {
        if ($database !== null && $database !== '') {
            return $database;
        }

        $name = config('fga.drivers.melange.connection');
        if (is_string($name) && $name !== '') {
            return $name;
        }

        $name = config('database.default');

        return is_string($name) && $name !== '' ? $name : null;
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
