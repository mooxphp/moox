<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticChargeReason;

class StaticChargeReasonPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticChargeReason');
    }

    public function view(Authenticatable $authUser, StaticChargeReason $staticChargeReason): bool
    {
        return $this->allows($authUser, 'View:StaticChargeReason');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticChargeReason');
    }

    public function update(Authenticatable $authUser, StaticChargeReason $staticChargeReason): bool
    {
        return $this->allows($authUser, 'Update:StaticChargeReason');
    }

    public function delete(Authenticatable $authUser, StaticChargeReason $staticChargeReason): bool
    {
        return $this->allows($authUser, 'Delete:StaticChargeReason');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticChargeReason');
    }

    public function restore(Authenticatable $authUser, StaticChargeReason $staticChargeReason): bool
    {
        return $this->allows($authUser, 'Restore:StaticChargeReason');
    }

    public function forceDelete(Authenticatable $authUser, StaticChargeReason $staticChargeReason): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticChargeReason');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticChargeReason');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticChargeReason');
    }

    public function replicate(Authenticatable $authUser, StaticChargeReason $staticChargeReason): bool
    {
        return $this->allows($authUser, 'Replicate:StaticChargeReason');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticChargeReason');
    }
}
