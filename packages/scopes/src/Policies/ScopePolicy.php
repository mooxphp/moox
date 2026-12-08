<?php

declare(strict_types=1);

namespace Moox\Scopes\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Moox\Core\Contracts\PermissionResolver;
use Moox\Core\Policies\BasePolicy;

/**
 * Scopes control record isolation and navigation.
 *
 * Auth rules (domain — not Shield Action:Model strings):
 * - PermissionResolver does not enforce → panel login is enough
 * - User has no role API / no roles assigned yet → allow (bootstrap)
 * - User has roles → only Filament Shield super_admin
 */
class ScopePolicy extends BasePolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return $this->isAuthorized($user);
    }

    public function view(Authenticatable $user, Model $record): bool
    {
        return $this->isAuthorized($user);
    }

    public function create(Authenticatable $user): bool
    {
        return $this->isAuthorized($user);
    }

    public function update(Authenticatable $user, Model $record): bool
    {
        return $this->isAuthorized($user);
    }

    public function delete(Authenticatable $user, Model $record): bool
    {
        return $this->isAuthorized($user);
    }

    public function restore(Authenticatable $user, Model $record): bool
    {
        return $this->isAuthorized($user);
    }

    public function forceDelete(Authenticatable $user, Model $record): bool
    {
        return $this->isAuthorized($user);
    }

    protected function isAuthorized(Authenticatable $user): bool
    {
        if (! $this->permissionResolverEnforces()) {
            return true;
        }

        if (! method_exists($user, 'hasRole') || ! method_exists($user, 'getRoleNames')) {
            return true;
        }

        // Roles API exists, but this user has none → do not lock the UI out.
        if ($this->userHasNoRoles($user)) {
            return true;
        }

        return $this->isShieldAdmin($user);
    }

    protected function permissionResolverEnforces(): bool
    {
        return app(PermissionResolver::class)->enforces();
    }

    protected function userHasNoRoles(Authenticatable $user): bool
    {
        /** @var iterable<int, string>|mixed $names */
        $names = $user->getRoleNames();

        return collect($names)->isEmpty();
    }

    protected function isShieldAdmin(Authenticatable $user): bool
    {
        $roleName = (string) config('filament-shield.super_admin.name', 'super_admin');

        return (bool) $user->hasRole($roleName);
    }
}
