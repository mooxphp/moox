<?php

declare(strict_types=1);

namespace Moox\Company\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Company\Models\Company;
use Moox\Core\Policies\BasePolicy;

class CompanyPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Company');
    }

    public function view(Authenticatable $authUser, Company $company): bool
    {
        return $this->allows($authUser, 'View:Company');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Company');
    }

    public function update(Authenticatable $authUser, Company $company): bool
    {
        return $this->allows($authUser, 'Update:Company');
    }

    public function delete(Authenticatable $authUser, Company $company): bool
    {
        return $this->allows($authUser, 'Delete:Company');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Company');
    }

    public function restore(Authenticatable $authUser, Company $company): bool
    {
        return $this->allows($authUser, 'Restore:Company');
    }

    public function forceDelete(Authenticatable $authUser, Company $company): bool
    {
        return $this->allows($authUser, 'ForceDelete:Company');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Company');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Company');
    }

    public function replicate(Authenticatable $authUser, Company $company): bool
    {
        return $this->allows($authUser, 'Replicate:Company');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Company');
    }
}
