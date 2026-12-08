<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticVatCategory;

class StaticVatCategoryPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticVatCategory');
    }

    public function view(Authenticatable $authUser, StaticVatCategory $staticVatCategory): bool
    {
        return $this->allows($authUser, 'View:StaticVatCategory');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticVatCategory');
    }

    public function update(Authenticatable $authUser, StaticVatCategory $staticVatCategory): bool
    {
        return $this->allows($authUser, 'Update:StaticVatCategory');
    }

    public function delete(Authenticatable $authUser, StaticVatCategory $staticVatCategory): bool
    {
        return $this->allows($authUser, 'Delete:StaticVatCategory');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticVatCategory');
    }

    public function restore(Authenticatable $authUser, StaticVatCategory $staticVatCategory): bool
    {
        return $this->allows($authUser, 'Restore:StaticVatCategory');
    }

    public function forceDelete(Authenticatable $authUser, StaticVatCategory $staticVatCategory): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticVatCategory');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticVatCategory');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticVatCategory');
    }

    public function replicate(Authenticatable $authUser, StaticVatCategory $staticVatCategory): bool
    {
        return $this->allows($authUser, 'Replicate:StaticVatCategory');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticVatCategory');
    }
}
