<?php

declare(strict_types=1);

namespace Melange\Laravel\Support;

use Illuminate\Support\Str;
use Psl\Type;

use function count;
use function explode;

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

    public static function fromReport(mixed $report): self
    {
        $data = Type\shape([
            'relations' => Type\optional(Type\vec(Type\shape([
                'type' => Type\string(),
                'relation' => Type\string(),
                'functions' => Type\optional(Type\vec(Type\shape([
                    'kind' => Type\string(),
                    'public' => Type\optional(Type\bool()),
                    'name' => Type\optional(Type\string()),
                ], allowUnknownFields: true))),
            ], allowUnknownFields: true))),
        ], allowUnknownFields: true)->assert($report);

        $constants = [];
        $accessible = [];

        foreach ($data['relations'] ?? [] as $relation) {
            $type = $relation['type'];
            $name = $relation['relation'];

            $constants[Str::studly($type . '_' . $name)] = $name;

            foreach ($relation['functions'] ?? [] as $function) {
                if ($function['kind'] !== 'accessible' || ($function['public'] ?? false) !== true) {
                    continue;
                }

                $functionName = $function['name'] ?? null;
                if ($functionName !== null) {
                    $accessible[$type . '.' . $name] = $functionName;
                }
            }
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
}
