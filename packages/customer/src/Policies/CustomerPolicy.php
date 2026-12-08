<?php

declare(strict_types=1);

namespace Moox\Customer\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Customer\Models\Customer;

class CustomerPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Customer');
    }

    public function view(Authenticatable $authUser, Customer $customer): bool
    {
        return $this->allows($authUser, 'View:Customer');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Customer');
    }

    public function update(Authenticatable $authUser, Customer $customer): bool
    {
        return $this->allows($authUser, 'Update:Customer');
    }

    public function delete(Authenticatable $authUser, Customer $customer): bool
    {
        return $this->allows($authUser, 'Delete:Customer');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Customer');
    }

    public function restore(Authenticatable $authUser, Customer $customer): bool
    {
        return $this->allows($authUser, 'Restore:Customer');
    }

    public function forceDelete(Authenticatable $authUser, Customer $customer): bool
    {
        return $this->allows($authUser, 'ForceDelete:Customer');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Customer');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Customer');
    }

    public function replicate(Authenticatable $authUser, Customer $customer): bool
    {
        return $this->allows($authUser, 'Replicate:Customer');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Customer');
    }
}
