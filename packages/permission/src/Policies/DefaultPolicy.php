<?php

declare(strict_types=1);

namespace Moox\Permission\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Auth;
use Moox\Core\Policies\BasePolicy;

/**
 * Legacy shared fallback policy.
 *
 * Prefer package-owned policies that extend BasePolicy with standard
 * Laravel signatures (viewAny, view, update, …) and Shield permission names.
 *
 * Permission checks go through PermissionResolver (no class_exists / Schema probes).
 */
class DefaultPolicy extends BasePolicy
{
    protected mixed $user;

    public function __construct($guard = null)
    {
        $guard ??= Auth::getDefaultDriver();

        $this->user = Auth::guard($guard)->user();
    }

    protected function hasPermission(string $permission): bool
    {
        if (! $this->user instanceof Authenticatable) {
            // Legacy behaviour: no authenticated user → do not block.
            return true;
        }

        return $this->allows($this->user, $permission);
    }

    public function view(): bool
    {
        return $this->hasPermission('view');
    }

    public function edit(): bool
    {
        return $this->hasPermission('edit');
    }

    public function create(): bool
    {
        return $this->hasPermission('create');
    }

    public function delete(): bool
    {
        return $this->hasPermission('delete');
    }

    public function restore(): bool
    {
        return $this->hasPermission('restore');
    }

    public function publish(): bool
    {
        return $this->hasPermission('publish');
    }

    public function viewOwn($model): bool
    {
        if (! $this->user instanceof Authenticatable) {
            return false;
        }

        return $this->hasPermission('view own') && $model->user_id === $this->user->id;
    }

    public function editOwn($model): bool
    {
        if (! $this->user instanceof Authenticatable) {
            return false;
        }

        return $this->hasPermission('edit own') && $model->user_id === $this->user->id;
    }

    public function deleteOwn($model): bool
    {
        if (! $this->user instanceof Authenticatable) {
            return false;
        }

        return $this->hasPermission('delete own') && $model->user_id === $this->user->id;
    }

    public function publishOwn($model): bool
    {
        if (! $this->user instanceof Authenticatable) {
            return false;
        }

        return $this->hasPermission('publish own') && $model->user_id === $this->user->id;
    }

    public function bulkModify(): bool
    {
        return $this->hasPermission('bulk modify');
    }

    public function timeTravel(): bool
    {
        return $this->hasPermission('time travel');
    }

    public function forceDelete(): bool
    {
        return $this->hasPermission('force delete');
    }
}
