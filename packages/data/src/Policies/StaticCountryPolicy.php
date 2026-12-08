<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticCountry;

class StaticCountryPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticCountry');
    }

    public function view(Authenticatable $authUser, StaticCountry $staticCountry): bool
    {
        return $this->allows($authUser, 'View:StaticCountry');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticCountry');
    }

    public function update(Authenticatable $authUser, StaticCountry $staticCountry): bool
    {
        return $this->allows($authUser, 'Update:StaticCountry');
    }

    public function delete(Authenticatable $authUser, StaticCountry $staticCountry): bool
    {
        return $this->allows($authUser, 'Delete:StaticCountry');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticCountry');
    }

    public function restore(Authenticatable $authUser, StaticCountry $staticCountry): bool
    {
        return $this->allows($authUser, 'Restore:StaticCountry');
    }

    public function forceDelete(Authenticatable $authUser, StaticCountry $staticCountry): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticCountry');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticCountry');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticCountry');
    }

    public function replicate(Authenticatable $authUser, StaticCountry $staticCountry): bool
    {
        return $this->allows($authUser, 'Replicate:StaticCountry');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticCountry');
    }
}
