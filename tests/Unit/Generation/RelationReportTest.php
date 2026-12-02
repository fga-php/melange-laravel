<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Unit\Generation;

use Melange;
use PHPUnit\Framework\TestCase;
use Psl\Type\Exception\AssertException;

final class RelationReportTest extends TestCase
{
    public function testItNormalizesRelationsAndAccessibleFunctions(): void
    {
        $report = Melange\Laravel\Generation\from_report([
            'relations' => [
                [
                    'type' => 'document',
                    'relation' => 'can_read',
                    'functions' => [
                        ['kind' => 'accessible', 'public' => true, 'name' => 'accessible_document_can_read'],
                        ['kind' => 'check', 'public' => false, 'name' => 'check_document_can_read'],
                        ['kind' => 'accessible', 'public' => false, 'name' => 'internal_document_can_read'],
                        ['kind' => 'accessible', 'public' => true],
                    ],
                ],
                [
                    'type' => 'document',
                    'relation' => 'owner',
                ],
            ],
            'unknown' => 'ignored',
        ]);

        self::assertSame(
            [
                'DocumentCanRead' => 'can_read',
                'DocumentOwner' => 'owner',
            ],
            $report->constants,
        );

        self::assertSame(
            [
                'document.can_read' => 'accessible_document_can_read',
            ],
            $report->accessible,
        );

        self::assertSame(
            [
                'document' => ['can_read' => 'accessible_document_can_read'],
            ],
            $report->nested,
        );
    }

    public function testItHandlesAnEmptyReport(): void
    {
        $report = Melange\Laravel\Generation\from_report([]);

        self::assertSame([], $report->constants);
        self::assertSame([], $report->accessible);
        self::assertSame([], $report->nested);
    }

    public function testItRejectsAnInvalidRelationsShape(): void
    {
        $this->expectException(AssertException::class);

        Melange\Laravel\Generation\from_report(['relations' => 'not-a-list']);
    }
}
