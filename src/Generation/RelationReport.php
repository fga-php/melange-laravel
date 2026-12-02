<?php

declare(strict_types=1);

namespace Melange\Laravel\Generation;

/**
 * Normalized relation data from `melange functions --format json`.
 *
 * @api
 */
final readonly class RelationReport
{
    /**
     * @param array<string, string> $constants
     * @param array<string, string> $accessible flat "type.relation" => function map
     * @param array<string, array<string, string>> $nested nested type => relation => function map
     */
    public function __construct(
        public array $constants,
        public array $accessible,
        public array $nested,
    ) {}
}
