<?php

declare(strict_types=1);

namespace Melange\Laravel;

use Fga;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;
use NoDiscard;

use function call_user_func;
use function class_basename;
use function is_callable;
use function is_string;

/**
 * The application-facing FGA entry point used by the Fga facade.
 */
final readonly class FgaManager
{
    public function __construct(
        private Container $container,
    ) {}

    public function checker(): Fga\Checker
    {
        /** @var Fga\Checker $checker */
        return $this->container->make(Fga\Checker::class);
    }

    /**
     * @param list<Fga\ContextualTuple> $contextualTuples
     */
    #[NoDiscard]
    public function check(
        Authenticatable|Model|Fga\ObjectRef|string $subject,
        string $relation,
        mixed $object,
        array $contextualTuples = [],
    ): bool {
        if ($object === null) {
            return false;
        }

        return $this->checker()->check($this->subject($subject), $relation, $this->object($object), $contextualTuples);
    }

    /**
     * @param list<Fga\CheckRequest> $requests
     * @param list<Fga\ContextualTuple> $contextualTuples
     * @return array<int, bool>
     */
    #[NoDiscard]
    public function checkBulk(array $requests, array $contextualTuples = []): array
    {
        return $this->checker()->checkBulk($requests, $contextualTuples);
    }

    /**
     * @param list<Fga\ContextualTuple> $contextualTuples
     */
    public function listObjects(
        Authenticatable|Model|Fga\ObjectRef|string $subject,
        string $relation,
        string $objectType,
        ?Fga\Page $page = null,
        array $contextualTuples = [],
    ): Fga\ListResult {
        return $this->checker()->listObjects(
            $this->subject($subject),
            $relation,
            $objectType,
            $page,
            $contextualTuples,
        );
    }

    /**
     * @param list<Fga\ContextualTuple> $contextualTuples
     */
    public function listSubjects(
        mixed $object,
        string $relation,
        string $subjectType,
        ?Fga\Page $page = null,
        array $contextualTuples = [],
    ): Fga\ListResult {
        return $this->checker()->listSubjects(
            $this->object($object),
            $relation,
            $subjectType,
            $page,
            $contextualTuples,
        );
    }

    public function explain(
        Authenticatable|Model|Fga\ObjectRef|string $subject,
        string $relation,
        mixed $object,
        ?int $maxNodes = null,
    ): Fga\Trace {
        return $this->checker()->explain($this->subject($subject), $relation, $this->object($object), $maxNodes);
    }

    public function expand(
        mixed $object,
        string $relation,
        ?string $subjectType = null,
        ?int $maxLeaf = null,
    ): Fga\UsersetTree {
        return $this->checker()->expand($this->object($object), $relation, $subjectType, $maxLeaf);
    }

    public function accessSet(
        Authenticatable|Model|Fga\ObjectRef|string $subject,
        string $relation,
        string $objectType,
    ): Fga\AccessSet {
        $checker = $this->checker();

        if (!$checker instanceof Fga\AccessFilter) {
            throw Fga\UnsupportedOperation::create(
                'accessSet',
                $checker::class . ' does not implement Fga\AccessFilter.',
            );
        }

        return $checker->accessSet($this->subject($subject), $relation, $objectType);
    }

    public function object(mixed $object): Fga\ObjectRef
    {
        if ($object instanceof Fga\ObjectRef) {
            return $object;
        }

        if (is_string($object)) {
            return Fga\ObjectRef::parse($object);
        }

        if ($object instanceof Model) {
            $resolver = [$object, 'fgaObject'];

            if (is_callable($resolver)) {
                $resolved = call_user_func($resolver);

                if ($resolved instanceof Fga\ObjectRef) {
                    return $resolved;
                }
            }

            return Fga\ObjectRef::of(Str::snake(class_basename($object)), (string) $object->getKey());
        }

        throw new InvalidArgumentException(
            'An FGA object must be an Fga\ObjectRef, an Eloquent model, or a "type:id" string.',
        );
    }

    public function subject(Authenticatable|Model|Fga\ObjectRef|string $subject): Fga\ObjectRef
    {
        if ($subject instanceof Fga\ObjectRef) {
            return $subject;
        }

        if ($subject instanceof Model) {
            return $this->object($subject);
        }

        if (is_string($subject)) {
            return Fga\ObjectRef::parse($subject);
        }

        $configuration = $this->container->make(Repository::class);
        $type = $configuration->get('fga.subject_type', 'user');

        return Fga\ObjectRef::of(is_string($type) ? $type : 'user', (string) $subject->getAuthIdentifier());
    }

    public function fake(?Fga\FakeChecker $fake = null): Fga\FakeChecker
    {
        $fake ??= new Fga\FakeChecker();
        $this->container->instance(Fga\Checker::class, $fake);

        return $fake;
    }
}
