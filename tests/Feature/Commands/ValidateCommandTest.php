<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Tests\Feature\Commands;

use Illuminate\Support\Facades\Process;

use function json_encode;

final class ValidateCommandTest extends CommandTestCase
{
    public function testItReportsAValidSchema(): void
    {
        Process::fake([
            '*validate*' => Process::result(output: json_encode([
                'valid' => true,
                'types' => [['name' => 'user'], ['name' => 'document']],
            ])),
        ]);

        $this->artisan('fga:validate')->expectsOutputToContain('The schema is valid.')->assertSuccessful();
    }

    public function testItReportsAnInvalidSchema(): void
    {
        Process::fake([
            '*validate*' => Process::result(output: json_encode([
                'valid' => false,
                'error' => 'undefined reference',
            ])),
        ]);

        $this->artisan('fga:validate')->expectsOutputToContain('undefined reference')->assertFailed();
    }

    public function testItReportsAFailedCommand(): void
    {
        Process::fake([
            '*validate*' => Process::result(errorOutput: 'melange not found', exitCode: 1),
        ]);

        $this->artisan('fga:validate')->expectsOutputToContain('melange not found')->assertFailed();
    }

    public function testItReportsInvalidJson(): void
    {
        Process::fake([
            '*validate*' => Process::result(output: 'not json'),
        ]);

        $this->artisan('fga:validate')->assertFailed();
    }
}
