<?php

declare(strict_types=1);

namespace Moox\Organization\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Organization\Models\OrganizationType;

class OrganizationTypePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:OrganizationType');
    }

    public function view(Authenticatable $authUser, OrganizationType $organizationType): bool
    {
        return $this->allows($authUser, 'View:OrganizationType');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:OrganizationType');
    }

    public function update(Authenticatable $authUser, OrganizationType $organizationType): bool
    {
        return $this->allows($authUser, 'Update:OrganizationType');
    }

    public function delete(Authenticatable $authUser, OrganizationType $organizationType): bool
    {
        return $this->allows($authUser, 'Delete:OrganizationType');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:OrganizationType');
    }

    public function restore(Authenticatable $authUser, OrganizationType $organizationType): bool
    {
        return $this->allows($authUser, 'Restore:OrganizationType');
    }

    public function forceDelete(Authenticatable $authUser, OrganizationType $organizationType): bool
    {
        return $this->allows($authUser, 'ForceDelete:OrganizationType');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:OrganizationType');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:OrganizationType');
    }

    public function replicate(Authenticatable $authUser, OrganizationType $organizationType): bool
    {
        return $this->allows($authUser, 'Replicate:OrganizationType');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:OrganizationType');
    }
}
