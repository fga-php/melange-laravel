<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Feature\Commands;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

use function implode;
use function is_array;
use function str_contains;

final class MigrateCommandTest extends CommandTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app['config']->set('database.connections.pgsql', [
            'driver' => 'pgsql',
            'host' => '127.0.0.1',
            'port' => '5432',
            'database' => 'app',
            'username' => 'app',
            'password' => 'secret',
            'charset' => 'utf8',
            'prefix' => '',
            'search_path' => 'public',
        ]);
        $this->app['config']->set('fga.drivers.melange.connection', 'pgsql');
    }

    public function testItRunsTheBuiltInMigrationAgainstTheConfiguredConnection(): void
    {
        Process::fake(static fn(): ProcessResult => Process::result(output: 'Authz schema applied successfully.'));

        $this->artisan('melange:migrate')->assertSuccessful();

        Process::assertRan(static function (PendingProcess $process): bool {
            $command = self::command($process);

            return (
                str_contains($command, 'migrate')
                && str_contains($command, '--db')
                && str_contains($command, 'dbname=')
                && str_contains($command, '127.0.0.1')
                && str_contains($command, 'app')
                && !str_contains($command, 'secret')
                && ($process->environment['PGPASSWORD'] ?? null) === 'secret'
            );
        });
    }

    public function testItPassesTheDatabaseSchema(): void
    {
        $this->app['config']->set('fga.drivers.melange.database_schema', 'authz');

        Process::fake(static fn(): ProcessResult => Process::result(output: 'ok'));

        $this->artisan('melange:migrate')->assertSuccessful();

        Process::assertRan(static function (PendingProcess $process): bool {
            $command = self::command($process);

            return str_contains($command, '--db-schema') && str_contains($command, 'authz');
        });
    }

    public function testItUsesTheDatabaseOption(): void
    {
        $this->app['config']->set('database.connections.other', [
            'driver' => 'pgsql',
            'host' => '127.0.0.1',
            'port' => '5432',
            'database' => 'other_db',
            'username' => 'app',
            'password' => 'secret',
            'charset' => 'utf8',
            'prefix' => '',
            'search_path' => 'public',
        ]);

        Process::fake(static fn(): ProcessResult => Process::result(output: 'ok'));

        $this->artisan('melange:migrate', ['--database' => 'other'])->assertSuccessful();

        Process::assertRan(static fn(PendingProcess $process): bool => str_contains(
            self::command($process),
            'other_db',
        ));
    }

    public function testItReadsAConnectionUrl(): void
    {
        $this->app['config']->set('database.connections.pgsql', [
            'url' => 'postgres://app:secret@db.example.com:5432/app?sslmode=require',
            'prefix' => '',
        ]);

        Process::fake(static fn(): ProcessResult => Process::result(output: 'ok'));

        $this->artisan('melange:migrate')->assertSuccessful();

        Process::assertRan(static function (PendingProcess $process): bool {
            $command = self::command($process);

            return (
                str_contains($command, 'db.example.com')
                && str_contains($command, 'sslmode=')
                && str_contains($command, 'require')
                && !str_contains($command, 'secret')
                && ($process->environment['PGPASSWORD'] ?? null) === 'secret'
            );
        });
    }

    public function testItRejectsANonPostgresConnection(): void
    {
        $this->app['config']->set('fga.drivers.melange.connection', 'testing');

        Process::fake();

        $this
            ->artisan('melange:migrate')
            ->expectsOutputToContain('Melange requires a PostgreSQL connection')
            ->assertFailed();

        Process::assertNothingRan();
    }

    public function testItPrintsSqlOnADryRun(): void
    {
        Process::fake(static fn(): ProcessResult => Process::result(output: 'SELECT 1;'));

        $this
            ->artisan('melange:migrate', ['--dry-run' => true])
            ->expectsOutputToContain('SELECT 1;')
            ->assertSuccessful();

        Process::assertRan(static fn(PendingProcess $process): bool => str_contains(
            self::command($process),
            '--dry-run',
        ));
    }

    public function testItMapsReapplyToTheMelangeForceFlag(): void
    {
        Process::fake(static fn(): ProcessResult => Process::result(output: 'ok'));

        $this->artisan('melange:migrate', ['--reapply' => true])->assertSuccessful();

        Process::assertRan(static fn(PendingProcess $process): bool => str_contains(
            self::command($process),
            '--force',
        ));
    }

    public function testForceOnlyConfirmsTheProductionRun(): void
    {
        Process::fake(static fn(): ProcessResult => Process::result(output: 'ok'));

        $this->artisan('melange:migrate', ['--force' => true])->assertSuccessful();

        Process::assertRan(static fn(PendingProcess $process): bool => !str_contains(
            self::command($process),
            '--force',
        ));
    }

    public function testItPassesTheDeployedChecksumGuard(): void
    {
        Process::fake(static fn(): ProcessResult => Process::result(output: 'ok'));

        $this->artisan('melange:migrate', ['--if-deployed-checksum' => 'abc123'])->assertSuccessful();

        Process::assertRan(static function (PendingProcess $process): bool {
            $command = self::command($process);

            return str_contains($command, '--if-deployed-checksum') && str_contains($command, 'abc123');
        });
    }

    public function testItFailsWhenMelangeFails(): void
    {
        Process::fake(static fn(): ProcessResult => Process::result(errorOutput: 'migration refused', exitCode: 1));

        $this->artisan('melange:migrate')->expectsOutputToContain('migration refused')->assertFailed();
    }

    private static function command(PendingProcess $process): string
    {
        return is_array($process->command) ? implode(' ', $process->command) : $process->command;
    }
}
