<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Facades;

use Fga\Contracts\Checker;
use Fga\Data\AccessSet;
use Fga\Data\CheckRequest;
use Fga\Data\ContextualTuple;
use Fga\Data\ListResult;
use Fga\Data\ObjectRef;
use Fga\Data\Page;
use Fga\Data\Trace;
use Fga\Data\UsersetTree;
use Fga\Melange\Laravel\FgaManager;
use Fga\Testing\FakeChecker;
use Illuminate\Support\Facades\Facade;
use Override;

/**
 * @method static Checker checker()
 * @method static bool check(\Illuminate\Contracts\Auth\Authenticatable|\Illuminate\Database\Eloquent\Model|ObjectRef|string $subject, string $relation, mixed $object, list<ContextualTuple> $contextualTuples = [])
 * @method static array<int, bool> checkBulk(list<CheckRequest> $requests, list<ContextualTuple> $contextualTuples = [])
 * @method static ListResult listObjects(\Illuminate\Contracts\Auth\Authenticatable|\Illuminate\Database\Eloquent\Model|ObjectRef|string $subject, string $relation, string $objectType, ?Page $page = null, list<ContextualTuple> $contextualTuples = [])
 * @method static ListResult listSubjects(mixed $object, string $relation, string $subjectType, ?Page $page = null, list<ContextualTuple> $contextualTuples = [])
 * @method static Trace explain(\Illuminate\Contracts\Auth\Authenticatable|\Illuminate\Database\Eloquent\Model|ObjectRef|string $subject, string $relation, mixed $object, ?int $maxNodes = null)
 * @method static UsersetTree expand(mixed $object, string $relation, ?string $subjectType = null, ?int $maxLeaf = null)
 * @method static AccessSet accessSet(\Illuminate\Contracts\Auth\Authenticatable|\Illuminate\Database\Eloquent\Model|ObjectRef|string $subject, string $relation, string $objectType)
 * @method static ObjectRef object(mixed $object)
 * @method static ObjectRef subject(\Illuminate\Contracts\Auth\Authenticatable|\Illuminate\Database\Eloquent\Model|ObjectRef|string $subject)
 * @method static FakeChecker fake(?FakeChecker $fake = null)
 *
 * @see FgaManager
 */
final class Fga extends Facade
{
    #[Override]
    protected static function getFacadeAccessor(): string
    {
        return FgaManager::class;
    }
}
