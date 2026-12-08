<?php

declare(strict_types=1);

namespace Moox\Localization\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Localization\Models\Localization;

class LocalizationPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Localization');
    }

    public function view(Authenticatable $authUser, Localization $localization): bool
    {
        return $this->allows($authUser, 'View:Localization');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Localization');
    }

    public function update(Authenticatable $authUser, Localization $localization): bool
    {
        return $this->allows($authUser, 'Update:Localization');
    }

    public function delete(Authenticatable $authUser, Localization $localization): bool
    {
        return $this->allows($authUser, 'Delete:Localization');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Localization');
    }

    public function restore(Authenticatable $authUser, Localization $localization): bool
    {
        return $this->allows($authUser, 'Restore:Localization');
    }

    public function forceDelete(Authenticatable $authUser, Localization $localization): bool
    {
        return $this->allows($authUser, 'ForceDelete:Localization');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Localization');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Localization');
    }

    public function replicate(Authenticatable $authUser, Localization $localization): bool
    {
        return $this->allows($authUser, 'Replicate:Localization');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Localization');
    }
}
