<?php

declare(strict_types=1);

namespace Fga\Melange\Laravel\Tests\Fixtures;

use Fga\Melange\Laravel\Policies\FgaPolicy;

final class DocumentPolicy extends FgaPolicy
{
    public function view(User $user, Document $document): bool
    {
        return $this->allows($user, 'can_read', $document);
    }
}
