<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Feature\Commands;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

use function glob;
use function implode;
use function is_array;
use function str_contains;

final class MigrationCommandTest extends CommandTestCase
{
    public function testItWritesALaravelMigrationWithUpAndDownSql(): void
    {
        Process::fake(static function (PendingProcess $process): ProcessResult {
            $command = is_array($process->command) ? implode(' ', $process->command) : $process->command;

            if (str_contains($command, '--up')) {
                return Process::result(
                    output: 'CREATE FUNCTION check_document_viewer() RETURNS integer AS $$ SELECT 1; $$;',
                );
            }

            if (str_contains($command, '--down')) {
                return Process::result(output: 'DROP FUNCTION IF EXISTS check_document_viewer;');
            }

            return Process::result(exitCode: 1, errorOutput: 'unexpected command');
        });

        $this->artisan('melange:migration')->assertSuccessful();

        $files = glob($this->basePath . '/database/migrations/*_melange_*.php');
        self::assertIsArray($files);
        self::assertCount(1, $files);

        $content = File::get($files[0]);

        self::assertStringContainsString('CREATE FUNCTION check_document_viewer', $content);
        self::assertStringContainsString('DROP FUNCTION IF EXISTS check_document_viewer', $content);
        self::assertStringContainsString('DB::unprepared', $content);
    }

    public function testItSkipsAnEmptyChangeSet(): void
    {
        Process::fake([
            '*--up*' => Process::result(output: ''),
            '*--down*' => Process::result(output: ''),
        ]);

        $this->artisan('melange:migration')->assertSuccessful();

        $files = glob($this->basePath . '/database/migrations/*_melange_*.php');
        self::assertIsArray($files);
        self::assertCount(0, $files);
    }

    public function testItFailsWhenTheGeneratorFails(): void
    {
        Process::fake([
            '*--up*' => Process::result(errorOutput: 'cannot compile', exitCode: 1),
        ]);

        $this->artisan('melange:migration')->expectsOutputToContain('cannot compile')->assertFailed();
    }

    public function testItPassesTheGitRef(): void
    {
        Process::fake([
            '*--up*' => Process::result(output: 'SELECT 1;'),
            '*--down*' => Process::result(output: 'SELECT 1;'),
        ]);

        $this->artisan('melange:migration', ['--git-ref' => 'main'])->assertSuccessful();

        Process::assertRan(static function (PendingProcess $process): bool {
            $command = is_array($process->command) ? implode(' ', $process->command) : $process->command;

            return str_contains($command, '--git-ref') && str_contains($command, 'main');
        });
    }
}
