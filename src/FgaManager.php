<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel;

use Fga\Contracts\AccessFilter;
use Fga\Contracts\Checker;
use Fga\Data\AccessSet;
use Fga\Data\CheckRequest;
use Fga\Data\ContextualTuple;
use Fga\Data\ListResult;
use Fga\Data\ObjectRef;
use Fga\Data\Page;
use Fga\Data\Trace;
use Fga\Data\UsersetTree;
use Fga\Exceptions\UnsupportedOperation;
use Fga\Testing\FakeChecker;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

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

    public function checker(): Checker
    {
        /** @var Checker $checker */
        return $this->container->make(Checker::class);
    }

    /**
     * @param list<ContextualTuple> $contextualTuples
     */
    public function check(
        Authenticatable|Model|ObjectRef|string $subject,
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
     * @param list<CheckRequest> $requests
     * @param list<ContextualTuple> $contextualTuples
     * @return array<int, bool>
     */
    public function checkBulk(array $requests, array $contextualTuples = []): array
    {
        return $this->checker()->checkBulk($requests, $contextualTuples);
    }

    /**
     * @param list<ContextualTuple> $contextualTuples
     */
    public function listObjects(
        Authenticatable|Model|ObjectRef|string $subject,
        string $relation,
        string $objectType,
        ?Page $page = null,
        array $contextualTuples = [],
    ): ListResult {
        return $this->checker()->listObjects(
            $this->subject($subject),
            $relation,
            $objectType,
            $page,
            $contextualTuples,
        );
    }

    /**
     * @param list<ContextualTuple> $contextualTuples
     */
    public function listSubjects(
        mixed $object,
        string $relation,
        string $subjectType,
        ?Page $page = null,
        array $contextualTuples = [],
    ): ListResult {
        return $this->checker()->listSubjects(
            $this->object($object),
            $relation,
            $subjectType,
            $page,
            $contextualTuples,
        );
    }

    public function explain(
        Authenticatable|Model|ObjectRef|string $subject,
        string $relation,
        mixed $object,
        ?int $maxNodes = null,
    ): Trace {
        return $this->checker()->explain($this->subject($subject), $relation, $this->object($object), $maxNodes);
    }

    public function expand(
        mixed $object,
        string $relation,
        ?string $subjectType = null,
        ?int $maxLeaf = null,
    ): UsersetTree {
        return $this->checker()->expand($this->object($object), $relation, $subjectType, $maxLeaf);
    }

    public function accessSet(
        Authenticatable|Model|ObjectRef|string $subject,
        string $relation,
        string $objectType,
    ): AccessSet {
        $checker = $this->checker();

        if (!$checker instanceof AccessFilter) {
            throw UnsupportedOperation::create('accessSet', $checker::class . ' does not implement AccessFilter.');
        }

        return $checker->accessSet($this->subject($subject), $relation, $objectType);
    }

    public function object(mixed $object): ObjectRef
    {
        if ($object instanceof ObjectRef) {
            return $object;
        }

        if (is_string($object)) {
            return ObjectRef::parse($object);
        }

        if ($object instanceof Model) {
            $resolver = [$object, 'fgaObject'];

            if (is_callable($resolver)) {
                $resolved = call_user_func($resolver);

                if ($resolved instanceof ObjectRef) {
                    return $resolved;
                }
            }

            return ObjectRef::of(Str::snake(class_basename($object)), (string) $object->getKey());
        }

        throw new InvalidArgumentException(
            'An FGA object must be an ObjectRef, an Eloquent model, or a "type:id" string.',
        );
    }

    public function subject(Authenticatable|Model|ObjectRef|string $subject): ObjectRef
    {
        if ($subject instanceof ObjectRef) {
            return $subject;
        }

        if ($subject instanceof Model) {
            return $this->object($subject);
        }

        if (is_string($subject)) {
            return ObjectRef::parse($subject);
        }

        $configuration = $this->container->make(Repository::class);
        $type = $configuration->get('fga.subject_type', 'user');

        return ObjectRef::of(is_string($type) ? $type : 'user', (string) $subject->getAuthIdentifier());
    }

    public function fake(?FakeChecker $fake = null): FakeChecker
    {
        $fake ??= new FakeChecker();
        $this->container->instance(Checker::class, $fake);

        return $fake;
    }
}
