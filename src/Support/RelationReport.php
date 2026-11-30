<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Support;

use Illuminate\Support\Str;
use InvalidArgumentException;

use function count;
use function explode;
use function is_array;
use function is_string;

/**
 * Normalized relation data from `melange functions --format json`.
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

    /**
     * @param array<array-key, mixed> $report
     */
    public static function fromReport(array $report): self
    {
        $relations = $report['relations'] ?? [];
        if (!is_array($relations)) {
            throw new InvalidArgumentException('The Melange functions report has no relations list.');
        }

        $constants = [];
        $accessible = [];

        foreach ($relations as $relation) {
            if (!is_array($relation)) {
                continue;
            }

            $type = $relation['type'] ?? null;
            $name = $relation['relation'] ?? null;

            if (!is_string($type) || !is_string($name)) {
                continue;
            }

            $constants[Str::studly($type . '_' . $name)] = $name;
            self::collectFunctions($relation, $type, $name, $accessible);
        }

        $nested = [];
        foreach ($accessible as $key => $function) {
            $parts = explode('.', $key, 2);
            if (count($parts) === 2) {
                $nested[$parts[0]][$parts[1]] = $function;
            }
        }

        return new self($constants, $accessible, $nested);
    }

    /**
     * @param array<array-key, mixed> $relation
     * @param array<string, string> $accessible
     */
    private static function collectFunctions(array $relation, string $type, string $name, array &$accessible): void
    {
        $functions = $relation['functions'] ?? [];
        if (!is_array($functions)) {
            return;
        }

        foreach ($functions as $function) {
            if (!is_array($function)) {
                continue;
            }

            if (($function['kind'] ?? null) !== 'accessible' || ($function['public'] ?? false) !== true) {
                continue;
            }

            $functionName = $function['name'] ?? null;
            if (is_string($functionName)) {
                $accessible[$type . '.' . $name] = $functionName;
            }
        }
    }
}
