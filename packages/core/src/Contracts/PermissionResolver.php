<?php

declare(strict_types=1);

namespace Moox\Core\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

interface PermissionResolver
{
    public function allows(Authenticatable $user, string $permission): bool;
}
