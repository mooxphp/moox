<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticEasScheme;

class StaticEasSchemePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticEasScheme');
    }

    public function view(Authenticatable $authUser, StaticEasScheme $staticEasScheme): bool
    {
        return $this->allows($authUser, 'View:StaticEasScheme');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticEasScheme');
    }

    public function update(Authenticatable $authUser, StaticEasScheme $staticEasScheme): bool
    {
        return $this->allows($authUser, 'Update:StaticEasScheme');
    }

    public function delete(Authenticatable $authUser, StaticEasScheme $staticEasScheme): bool
    {
        return $this->allows($authUser, 'Delete:StaticEasScheme');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticEasScheme');
    }

    public function restore(Authenticatable $authUser, StaticEasScheme $staticEasScheme): bool
    {
        return $this->allows($authUser, 'Restore:StaticEasScheme');
    }

    public function forceDelete(Authenticatable $authUser, StaticEasScheme $staticEasScheme): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticEasScheme');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticEasScheme');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticEasScheme');
    }

    public function replicate(Authenticatable $authUser, StaticEasScheme $staticEasScheme): bool
    {
        return $this->allows($authUser, 'Replicate:StaticEasScheme');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticEasScheme');
    }
}
