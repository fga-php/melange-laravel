<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Feature;

use Melange\Laravel\Facades\Fga;
use Melange\Laravel\Tests\Fixtures\Document;
use Melange\Laravel\Tests\Fixtures\DocumentPolicy;
use Melange\Laravel\Tests\Fixtures\User;
use Melange\Laravel\Tests\TestCase;

final class PolicyTest extends TestCase
{
    public function testAPolicyAllowsAnFgaRelation(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        Fga::fake()->allow($user->fgaObject(), 'can_read', $document->fgaObject());

        self::assertTrue(new DocumentPolicy()->view($user, $document));
    }

    public function testAPolicyDeniesWhenFgaDenies(): void
    {
        $user = new User(['id' => 'alice']);
        $document = new Document(['id' => 'doc-1']);

        Fga::fake();

        self::assertFalse(new DocumentPolicy()->view($user, $document));
    }
}
