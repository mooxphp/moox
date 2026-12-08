<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticPaymentMean;

class StaticPaymentMeanPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticPaymentMean');
    }

    public function view(Authenticatable $authUser, StaticPaymentMean $staticPaymentMean): bool
    {
        return $this->allows($authUser, 'View:StaticPaymentMean');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticPaymentMean');
    }

    public function update(Authenticatable $authUser, StaticPaymentMean $staticPaymentMean): bool
    {
        return $this->allows($authUser, 'Update:StaticPaymentMean');
    }

    public function delete(Authenticatable $authUser, StaticPaymentMean $staticPaymentMean): bool
    {
        return $this->allows($authUser, 'Delete:StaticPaymentMean');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticPaymentMean');
    }

    public function restore(Authenticatable $authUser, StaticPaymentMean $staticPaymentMean): bool
    {
        return $this->allows($authUser, 'Restore:StaticPaymentMean');
    }

    public function forceDelete(Authenticatable $authUser, StaticPaymentMean $staticPaymentMean): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticPaymentMean');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticPaymentMean');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticPaymentMean');
    }

    public function replicate(Authenticatable $authUser, StaticPaymentMean $staticPaymentMean): bool
    {
        return $this->allows($authUser, 'Replicate:StaticPaymentMean');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticPaymentMean');
    }
}
