<?php

declare(strict_types=1);

namespace Moox\Core\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Contracts\PermissionResolver;

/**
 * Shared base for Moox package policies.
 *
 * Role-based checks go through PermissionResolver. Domain rules
 * (ownership, tenancy, write protection, …) stay in the concrete policy.
 */
abstract class BasePolicy
{
    protected function allows(Authenticatable $user, string $permission): bool
    {
        return app(PermissionResolver::class)->allows($user, $permission);
    }

    protected function permissionResolverEnforces(): bool
    {
        return app(PermissionResolver::class)->enforces();
    }
}
