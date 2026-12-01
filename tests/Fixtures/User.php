<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Fixtures;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Melange\Laravel\Concerns\HasFgaIdentity;
use Override;

final class User extends Authenticatable
{
    use HasFgaIdentity;

    #[Override]
    protected $table = 'users';

    #[Override]
    protected $guarded = [];

    #[Override]
    public $incrementing = false;

    #[Override]
    protected $keyType = 'string';
}
