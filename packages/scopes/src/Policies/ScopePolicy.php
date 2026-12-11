<?php

declare(strict_types=1);

namespace Moox\Scopes\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Moox\Core\Policies\BasePolicy;

/**
 * Scopes control record isolation and navigation.
 *
 * Auth rules (domain — not Shield Action:Model strings):
 * - PermissionResolver does not enforce → panel login is enough
 * - Enforcing → only Filament Shield super_admin (no empty-role bootstrap)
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

        if (! method_exists($user, 'hasRole')) {
            return false;
        }

        return $this->isShieldAdmin($user);
    }

    protected function isShieldAdmin(Authenticatable $user): bool
    {
        $roleName = (string) config('filament-shield.super_admin.name', 'super_admin');

        return (bool) $user->hasRole($roleName);
    }
}
