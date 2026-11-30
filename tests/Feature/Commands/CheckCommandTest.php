<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Tests\Feature\Commands;

use Fga\Data\ObjectRef;
use Fga\Melange\Laravel\Facades\Fga;

final class CheckCommandTest extends CommandTestCase
{
    public function testItReportsAnAllowedPermission(): void
    {
        $alice = ObjectRef::of('user', 'alice');
        $document = ObjectRef::of('document', 'doc-1');

        Fga::fake()->allow($alice, 'can_read', $document);

        $this
            ->artisan('fga:check', [
                'subject' => 'user:alice',
                'relation' => 'can_read',
                'object' => 'document:doc-1',
            ])
            ->expectsOutputToContain('✓')
            ->assertSuccessful();
    }

    public function testItReportsADeniedPermission(): void
    {
        Fga::fake();

        $this
            ->artisan('fga:check', [
                'subject' => 'user:alice',
                'relation' => 'can_read',
                'object' => 'document:doc-1',
            ])
            ->expectsOutputToContain('✗')
            ->assertFailed();
    }

    public function testItRejectsInvalidReferences(): void
    {
        $this->artisan('fga:check', [
            'subject' => 'invalid',
            'relation' => 'can_read',
            'object' => 'document:doc-1',
        ])->assertFailed();
    }
}
