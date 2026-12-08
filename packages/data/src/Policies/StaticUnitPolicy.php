<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticUnit;

class StaticUnitPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticUnit');
    }

    public function view(Authenticatable $authUser, StaticUnit $staticUnit): bool
    {
        return $this->allows($authUser, 'View:StaticUnit');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticUnit');
    }

    public function update(Authenticatable $authUser, StaticUnit $staticUnit): bool
    {
        return $this->allows($authUser, 'Update:StaticUnit');
    }

    public function delete(Authenticatable $authUser, StaticUnit $staticUnit): bool
    {
        return $this->allows($authUser, 'Delete:StaticUnit');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticUnit');
    }

    public function restore(Authenticatable $authUser, StaticUnit $staticUnit): bool
    {
        return $this->allows($authUser, 'Restore:StaticUnit');
    }

    public function forceDelete(Authenticatable $authUser, StaticUnit $staticUnit): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticUnit');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticUnit');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticUnit');
    }

    public function replicate(Authenticatable $authUser, StaticUnit $staticUnit): bool
    {
        return $this->allows($authUser, 'Replicate:StaticUnit');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticUnit');
    }
}
