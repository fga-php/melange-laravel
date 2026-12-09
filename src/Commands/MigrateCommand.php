<?php

declare(strict_types=1);

namespace Melange\Laravel\Commands;

use Illuminate\Console\Command;
use Illuminate\Console\ConfirmableTrait;
use Melange\Laravel\Commands\Concerns\InteractsWithMelange;
use Override;
use Throwable;

use function config;
use function is_string;
use function str_ends_with;
use function trim;

/**
 * Apply the compiled Melange functions directly to the database.
 */
final class MigrateCommand extends Command
{
    use ConfirmableTrait;
    use InteractsWithMelange;

    #[Override]
    protected $signature = 'melange:migrate
        {--database= : The Laravel database connection to use}
        {--dry-run : Print the migration SQL without applying it}
        {--reapply : Re-apply even if unchanged and drop removed functions with CASCADE}
        {--if-deployed-checksum= : Apply only if the deployed schema checksum matches}
        {--force : Run the command in production without confirmation}';

    #[Override]
    protected $description = 'Apply the Melange schema to the configured PostgreSQL database';

    public function handle(): int
    {
        if (!$this->confirmToProceed('Melange will apply schema changes to the production database.')) {
            return self::FAILURE;
        }

        $connection = $this->option('database');
        $connection = is_string($connection) && $connection !== '' ? $connection : null;

        try {
            $database = $this->melangeDatabaseConnection($connection);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $arguments = ['migrate', '--schema', $this->melangeSchema(), '--db', $database['dsn']];

        $databaseSchema = config('fga.drivers.melange.database_schema');
        if (is_string($databaseSchema) && $databaseSchema !== '') {
            $arguments[] = '--db-schema';
            $arguments[] = $databaseSchema;
        }

        if ((bool) $this->option('dry-run')) {
            $arguments[] = '--dry-run';
        }

        if ((bool) $this->option('reapply')) {
            $arguments[] = '--force';
        }

        $checksum = $this->option('if-deployed-checksum');
        if ($checksum !== null) {
            $arguments[] = '--if-deployed-checksum';
            $arguments[] = is_string($checksum) ? $checksum : '';
        }

        $environment = $database['password'] === null ? [] : ['PGPASSWORD' => $database['password']];

        $result = $this->runMelange($arguments, $environment);
        if (!$result->successful()) {
            $this->components->error($this->melangeError($result));

            return self::FAILURE;
        }

        $output = $result->output();
        if ($output !== '') {
            $this->output->write($output);

            if (!str_ends_with($output, "\n")) {
                $this->output->write("\n");
            }
        }

        $errorOutput = trim($result->errorOutput());
        if ($errorOutput !== '') {
            $this->writeErrorOutput($errorOutput);
        }

        return self::SUCCESS;
    }

    private function writeErrorOutput(string $message): void
    {
        $this->output->getErrorStyle()->writeln($message);
    }
}
