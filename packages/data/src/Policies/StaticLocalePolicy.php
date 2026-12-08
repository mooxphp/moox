<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticLocale;

class StaticLocalePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticLocale');
    }

    public function view(Authenticatable $authUser, StaticLocale $staticLocale): bool
    {
        return $this->allows($authUser, 'View:StaticLocale');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticLocale');
    }

    public function update(Authenticatable $authUser, StaticLocale $staticLocale): bool
    {
        return $this->allows($authUser, 'Update:StaticLocale');
    }

    public function delete(Authenticatable $authUser, StaticLocale $staticLocale): bool
    {
        return $this->allows($authUser, 'Delete:StaticLocale');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticLocale');
    }

    public function restore(Authenticatable $authUser, StaticLocale $staticLocale): bool
    {
        return $this->allows($authUser, 'Restore:StaticLocale');
    }

    public function forceDelete(Authenticatable $authUser, StaticLocale $staticLocale): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticLocale');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticLocale');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticLocale');
    }

    public function replicate(Authenticatable $authUser, StaticLocale $staticLocale): bool
    {
        return $this->allows($authUser, 'Replicate:StaticLocale');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticLocale');
    }
}
