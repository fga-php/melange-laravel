<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Feature\Commands;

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

        $this->artisan('melange:validate')->expectsOutputToContain('The schema is valid.')->assertSuccessful();
    }

    public function testItReportsAnInvalidSchema(): void
    {
        Process::fake([
            '*validate*' => Process::result(output: json_encode([
                'valid' => false,
                'error' => 'undefined reference',
            ])),
        ]);

        $this->artisan('melange:validate')->expectsOutputToContain('undefined reference')->assertFailed();
    }

    public function testItReportsAFailedCommand(): void
    {
        Process::fake([
            '*validate*' => Process::result(errorOutput: 'melange not found', exitCode: 1),
        ]);

        $this->artisan('melange:validate')->expectsOutputToContain('melange not found')->assertFailed();
    }

    public function testItReportsInvalidJson(): void
    {
        Process::fake([
            '*validate*' => Process::result(output: 'not json'),
        ]);

        $this->artisan('melange:validate')->assertFailed();
    }
}
