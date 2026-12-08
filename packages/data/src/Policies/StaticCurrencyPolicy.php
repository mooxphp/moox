<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticCurrency;

class StaticCurrencyPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticCurrency');
    }

    public function view(Authenticatable $authUser, StaticCurrency $staticCurrency): bool
    {
        return $this->allows($authUser, 'View:StaticCurrency');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticCurrency');
    }

    public function update(Authenticatable $authUser, StaticCurrency $staticCurrency): bool
    {
        return $this->allows($authUser, 'Update:StaticCurrency');
    }

    public function delete(Authenticatable $authUser, StaticCurrency $staticCurrency): bool
    {
        return $this->allows($authUser, 'Delete:StaticCurrency');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticCurrency');
    }

    public function restore(Authenticatable $authUser, StaticCurrency $staticCurrency): bool
    {
        return $this->allows($authUser, 'Restore:StaticCurrency');
    }

    public function forceDelete(Authenticatable $authUser, StaticCurrency $staticCurrency): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticCurrency');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticCurrency');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticCurrency');
    }

    public function replicate(Authenticatable $authUser, StaticCurrency $staticCurrency): bool
    {
        return $this->allows($authUser, 'Replicate:StaticCurrency');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticCurrency');
    }
}
