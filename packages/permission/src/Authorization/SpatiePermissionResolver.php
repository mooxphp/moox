<?php

declare(strict_types=1);

namespace Moox\Permission\Authorization;

use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Contracts\PermissionResolver;

/**
 * Permission checks via Laravel Gate + Spatie Permission.
 *
 * Spatie registers Gate::before → checkPermissionTo($ability). Calling
 * Gate::allows('ViewAny:Media') therefore hits Spatie, not a Moox policy
 * (policies are used for Gate::allows('update', $model)).
 *
 * No fallback to the default permissive resolver on failure.
 */
class SpatiePermissionResolver implements PermissionResolver
{
    public function __construct(
        protected Gate $gate,
    ) {
    }

    public function enforces(): bool
    {
        return true;
    }

    public function allows(Authenticatable $user, string $permission): bool
    {
        return $this->gate
            ->forUser($user)
            ->allows($permission);
    }
}
