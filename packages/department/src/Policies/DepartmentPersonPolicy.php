<?php

declare(strict_types=1);

namespace Moox\Department\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Department\Models\DepartmentPerson;

class DepartmentPersonPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:DepartmentPerson');
    }

    public function view(Authenticatable $authUser, DepartmentPerson $departmentPerson): bool
    {
        return $this->allows($authUser, 'View:DepartmentPerson');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:DepartmentPerson');
    }

    public function update(Authenticatable $authUser, DepartmentPerson $departmentPerson): bool
    {
        return $this->allows($authUser, 'Update:DepartmentPerson');
    }

    public function delete(Authenticatable $authUser, DepartmentPerson $departmentPerson): bool
    {
        return $this->allows($authUser, 'Delete:DepartmentPerson');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:DepartmentPerson');
    }

    public function restore(Authenticatable $authUser, DepartmentPerson $departmentPerson): bool
    {
        return $this->allows($authUser, 'Restore:DepartmentPerson');
    }

    public function forceDelete(Authenticatable $authUser, DepartmentPerson $departmentPerson): bool
    {
        return $this->allows($authUser, 'ForceDelete:DepartmentPerson');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:DepartmentPerson');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:DepartmentPerson');
    }

    public function replicate(Authenticatable $authUser, DepartmentPerson $departmentPerson): bool
    {
        return $this->allows($authUser, 'Replicate:DepartmentPerson');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:DepartmentPerson');
    }
}
