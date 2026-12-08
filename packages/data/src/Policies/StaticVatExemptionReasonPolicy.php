<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticVatExemptionReason;

class StaticVatExemptionReasonPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticVatExemptionReason');
    }

    public function view(Authenticatable $authUser, StaticVatExemptionReason $staticVatExemptionReason): bool
    {
        return $this->allows($authUser, 'View:StaticVatExemptionReason');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticVatExemptionReason');
    }

    public function update(Authenticatable $authUser, StaticVatExemptionReason $staticVatExemptionReason): bool
    {
        return $this->allows($authUser, 'Update:StaticVatExemptionReason');
    }

    public function delete(Authenticatable $authUser, StaticVatExemptionReason $staticVatExemptionReason): bool
    {
        return $this->allows($authUser, 'Delete:StaticVatExemptionReason');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticVatExemptionReason');
    }

    public function restore(Authenticatable $authUser, StaticVatExemptionReason $staticVatExemptionReason): bool
    {
        return $this->allows($authUser, 'Restore:StaticVatExemptionReason');
    }

    public function forceDelete(Authenticatable $authUser, StaticVatExemptionReason $staticVatExemptionReason): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticVatExemptionReason');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticVatExemptionReason');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticVatExemptionReason');
    }

    public function replicate(Authenticatable $authUser, StaticVatExemptionReason $staticVatExemptionReason): bool
    {
        return $this->allows($authUser, 'Replicate:StaticVatExemptionReason');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticVatExemptionReason');
    }
}
