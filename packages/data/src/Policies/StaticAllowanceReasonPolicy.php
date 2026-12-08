<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticAllowanceReason;

class StaticAllowanceReasonPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticAllowanceReason');
    }

    public function view(Authenticatable $authUser, StaticAllowanceReason $staticAllowanceReason): bool
    {
        return $this->allows($authUser, 'View:StaticAllowanceReason');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticAllowanceReason');
    }

    public function update(Authenticatable $authUser, StaticAllowanceReason $staticAllowanceReason): bool
    {
        return $this->allows($authUser, 'Update:StaticAllowanceReason');
    }

    public function delete(Authenticatable $authUser, StaticAllowanceReason $staticAllowanceReason): bool
    {
        return $this->allows($authUser, 'Delete:StaticAllowanceReason');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticAllowanceReason');
    }

    public function restore(Authenticatable $authUser, StaticAllowanceReason $staticAllowanceReason): bool
    {
        return $this->allows($authUser, 'Restore:StaticAllowanceReason');
    }

    public function forceDelete(Authenticatable $authUser, StaticAllowanceReason $staticAllowanceReason): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticAllowanceReason');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticAllowanceReason');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticAllowanceReason');
    }

    public function replicate(Authenticatable $authUser, StaticAllowanceReason $staticAllowanceReason): bool
    {
        return $this->allows($authUser, 'Replicate:StaticAllowanceReason');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticAllowanceReason');
    }
}
