<?php

declare(strict_types=1);

namespace Moox\Staff\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Staff\Models\Staff;

class StaffPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Staff');
    }

    public function view(Authenticatable $authUser, Staff $staff): bool
    {
        return $this->allows($authUser, 'View:Staff');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Staff');
    }

    public function update(Authenticatable $authUser, Staff $staff): bool
    {
        return $this->allows($authUser, 'Update:Staff');
    }

    public function delete(Authenticatable $authUser, Staff $staff): bool
    {
        return $this->allows($authUser, 'Delete:Staff');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Staff');
    }

    public function restore(Authenticatable $authUser, Staff $staff): bool
    {
        return $this->allows($authUser, 'Restore:Staff');
    }

    public function forceDelete(Authenticatable $authUser, Staff $staff): bool
    {
        return $this->allows($authUser, 'ForceDelete:Staff');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Staff');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Staff');
    }

    public function replicate(Authenticatable $authUser, Staff $staff): bool
    {
        return $this->allows($authUser, 'Replicate:Staff');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Staff');
    }
}
