<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Tests\Feature\Commands;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

use function config;
use function json_encode;

final class GenerateCommandTest extends CommandTestCase
{
    public function testItGeneratesRelationConstantsAndAccessibleFunctions(): void
    {
        config([
            'fga.generate.path' => $this->basePath . '/app/FGA/Generated',
            'fga.generate.config_path' => $this->basePath . '/config/fga-generated.php',
            'fga.generate.namespace' => 'App\\FGA\\Generated',
        ]);

        Process::fake([
            '*functions*' => Process::result(output: json_encode([
                'relations' => [
                    [
                        'type' => 'document',
                        'relation' => 'can_read',
                        'exposed' => true,
                        'functions' => [
                            ['kind' => 'accessible', 'public' => true, 'name' => 'accessible_document_can_read'],
                            ['kind' => 'check', 'public' => false, 'name' => 'check_document_can_read'],
                        ],
                    ],
                    [
                        'type' => 'document',
                        'relation' => 'owner',
                        'exposed' => true,
                        'functions' => [],
                    ],
                ],
            ])),
        ]);

        $this->artisan('fga:generate')->assertSuccessful();

        $class = File::get($this->basePath . '/app/FGA/Generated/Relations.php');
        self::assertStringContainsString("public const string DocumentCanRead = 'can_read';", $class);
        self::assertStringContainsString("public const string DocumentOwner = 'owner';", $class);
        self::assertStringContainsString("'accessible_document_can_read'", $class);

        $generated = require $this->basePath . '/config/fga-generated.php';
        self::assertIsArray($generated);
        self::assertSame(
            ['document.can_read' => 'accessible_document_can_read'],
            $generated['accessible_functions'] ?? null,
        );
    }

    public function testItGeneratesWhenThereAreNoRelations(): void
    {
        config([
            'fga.generate.path' => $this->basePath . '/app/FGA/Generated',
            'fga.generate.config_path' => $this->basePath . '/config/fga-generated.php',
        ]);

        Process::fake([
            '*functions*' => Process::result(output: json_encode(['relations' => []])),
        ]);

        $this->artisan('fga:generate')->assertSuccessful();

        $class = File::get($this->basePath . '/app/FGA/Generated/Relations.php');
        self::assertStringContainsString('ACCESSIBLE_FUNCTIONS', $class);
    }

    public function testItFailsOnInvalidJson(): void
    {
        Process::fake([
            '*functions*' => Process::result(output: 'not json'),
        ]);

        $this->artisan('fga:generate')->assertFailed();
    }

    public function testItFailsWhenMelangeFails(): void
    {
        Process::fake([
            '*functions*' => Process::result(errorOutput: 'invalid schema', exitCode: 1),
        ]);

        $this->artisan('fga:generate')->expectsOutputToContain('invalid schema')->assertFailed();
    }
}
