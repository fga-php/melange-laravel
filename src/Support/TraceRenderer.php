<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Support;

use Fga\Data\Trace;
use Fga\Data\TraceNode;
use JsonException;

use function count;
use function implode;
use function json_encode;
use function sprintf;

use const JSON_PRETTY_PRINT;
use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/**
 * Render explain traces for the terminal.
 */
final class TraceRenderer
{
    public static function render(Trace $trace): string
    {
        $lines = [sprintf(
            '%s %s has %s on %s',
            $trace->result === true ? '✓' : '✗',
            $trace->subject ?? 'unknown subject',
            $trace->relation,
            $trace->object,
        )];

        if ($trace->root instanceof TraceNode) {
            self::node($trace->root, '', '', '', $lines);
        }

        return implode("\n", $lines);
    }

    public static function json(Trace $trace): string
    {
        try {
            return json_encode($trace->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            return '{"error":"' . $exception->getMessage() . '"}';
        }
    }

    /**
     * @param list<string> $lines
     */
    private static function node(
        TraceNode $node,
        string $prefix,
        string $branch,
        string $childPrefix,
        array &$lines,
    ): void {
        $marker = $node->result === false ? '✗' : '✓';
        $label = $node->type;

        if ($node->label !== null && $node->label !== '') {
            $label .= ': ' . $node->label;
        }

        $lines[] = $prefix . $branch . $marker . ' ' . $label;

        $count = count($node->children);

        foreach ($node->children as $index => $child) {
            $last = $index === ($count - 1);
            self::node($child, $prefix . $childPrefix, $last ? '└── ' : '├── ', $last ? '    ' : '│   ', $lines);
        }
    }
}
