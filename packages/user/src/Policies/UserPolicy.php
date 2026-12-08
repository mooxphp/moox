<?php

declare(strict_types=1);

namespace Moox\User\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\User\Models\User;

/**
 * User resource permissions via PermissionResolver (Shield names unchanged).
 *
 * Previously probed Spatie tables / permission rows before calling can();
 * that locked apps out or skipped checks inconsistently. Resolver handles
 * with/without moox/permission.
 */
class UserPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:User');
    }

    public function viewAll(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAll:User');
    }

    public function viewTabs(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewTabs:User');
    }

    public function view(Authenticatable $authUser, User $user): bool
    {
        return $this->allows($authUser, 'View:User');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:User');
    }

    public function update(Authenticatable $authUser, User $user): bool
    {
        return $this->allows($authUser, 'Update:User');
    }

    public function delete(Authenticatable $authUser, User $user): bool
    {
        return $this->allows($authUser, 'Delete:User');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:User');
    }

    public function restore(Authenticatable $authUser, User $user): bool
    {
        return $this->allows($authUser, 'Restore:User');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:User');
    }

    public function forceDelete(Authenticatable $authUser, User $user): bool
    {
        return $this->allows($authUser, 'ForceDelete:User');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:User');
    }

    public function replicate(Authenticatable $authUser, User $user): bool
    {
        return $this->allows($authUser, 'Replicate:User');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:User');
    }
}
