<?php

declare(strict_types=1);

namespace Moox\Core\Contracts;

use Illuminate\Contracts\Auth\Authenticatable;

interface PermissionResolver
{
    /**
     * Whether this resolver enforces role/permission checks.
     *
     * Default (no permission package): false — packages may stay open.
     * Spatie / other backends: true — packages must not probe Spatie/Schema.
     */
    public function enforces(): bool;

    public function allows(Authenticatable $user, string $permission): bool;
}
