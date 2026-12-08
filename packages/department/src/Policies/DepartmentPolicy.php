<?php

declare(strict_types=1);

namespace Moox\Department\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Department\Models\Department;

class DepartmentPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Department');
    }

    public function view(Authenticatable $authUser, Department $department): bool
    {
        return $this->allows($authUser, 'View:Department');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Department');
    }

    public function update(Authenticatable $authUser, Department $department): bool
    {
        return $this->allows($authUser, 'Update:Department');
    }

    public function delete(Authenticatable $authUser, Department $department): bool
    {
        return $this->allows($authUser, 'Delete:Department');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Department');
    }

    public function restore(Authenticatable $authUser, Department $department): bool
    {
        return $this->allows($authUser, 'Restore:Department');
    }

    public function forceDelete(Authenticatable $authUser, Department $department): bool
    {
        return $this->allows($authUser, 'ForceDelete:Department');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Department');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Department');
    }

    public function replicate(Authenticatable $authUser, Department $department): bool
    {
        return $this->allows($authUser, 'Replicate:Department');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Department');
    }
}
