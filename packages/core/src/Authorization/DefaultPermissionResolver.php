<?php

declare(strict_types=1);

namespace Moox\Core\Authorization;

use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Contracts\PermissionResolver;

/**
 * Permissive default when no dedicated permission package is installed.
 *
 * Always allows role-based permission checks. Ownership, tenancy, and other
 * domain rules stay in the calling policies.
 */
class DefaultPermissionResolver implements PermissionResolver
{
    public function enforces(): bool
    {
        return false;
    }

    public function allows(Authenticatable $user, string $permission): bool
    {
        return true;
    }
}
