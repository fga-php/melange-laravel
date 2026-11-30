<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Commands;

use Fga\Data\ObjectRef;
use Fga\Melange\Laravel\Facades\Fga;
use Fga\Melange\Laravel\Support\TraceRenderer;
use Illuminate\Console\Command;
use InvalidArgumentException;
use Override;

use function is_numeric;
use function is_string;

/**
 * Explain a permission decision.
 */
final class ExplainCommand extends Command
{
    #[Override]
    protected $signature = 'fga:explain
        {subject : type:id}
        {relation}
        {object : type:id}
        {--max-nodes= : cap the trace nodes}
        {--json : print the raw wire-format trace}';

    #[Override]
    protected $description = 'Explain an FGA permission decision';

    public function handle(): int
    {
        $subjectArgument = $this->argument('subject');
        $objectArgument = $this->argument('object');

        if (!is_string($subjectArgument) || !is_string($objectArgument)) {
            return self::FAILURE;
        }

        try {
            $subject = ObjectRef::parse($subjectArgument);
            $object = ObjectRef::parse($objectArgument);
        } catch (InvalidArgumentException $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $relation = $this->argument('relation');
        if (!is_string($relation)) {
            return self::FAILURE;
        }

        $maxNodes = $this->option('max-nodes');
        $trace = Fga::explain($subject, $relation, $object, is_numeric($maxNodes) ? (int) $maxNodes : null);

        $this->line($this->option('json') ? TraceRenderer::json($trace) : TraceRenderer::render($trace));

        return self::SUCCESS;
    }
}
