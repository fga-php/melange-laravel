<?php

declare(strict_types=1);

namespace Melange\Laravel\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Melange\Laravel\Concerns\HasFgaIdentity;
use Override;

final class Document extends Model
{
    use HasFgaIdentity;

    #[Override]
    protected $table = 'documents';

    #[Override]
    protected $guarded = [];

    #[Override]
    public $incrementing = false;

    #[Override]
    protected $keyType = 'string';
}
