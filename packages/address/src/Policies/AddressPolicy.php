<?php

declare(strict_types=1);

namespace Moox\Address\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Address\Models\Address;
use Moox\Core\Policies\BasePolicy;

class AddressPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Address');
    }

    public function view(Authenticatable $authUser, Address $address): bool
    {
        return $this->allows($authUser, 'View:Address');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Address');
    }

    public function update(Authenticatable $authUser, Address $address): bool
    {
        return $this->allows($authUser, 'Update:Address');
    }

    public function delete(Authenticatable $authUser, Address $address): bool
    {
        return $this->allows($authUser, 'Delete:Address');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Address');
    }

    public function restore(Authenticatable $authUser, Address $address): bool
    {
        return $this->allows($authUser, 'Restore:Address');
    }

    public function forceDelete(Authenticatable $authUser, Address $address): bool
    {
        return $this->allows($authUser, 'ForceDelete:Address');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Address');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Address');
    }

    public function replicate(Authenticatable $authUser, Address $address): bool
    {
        return $this->allows($authUser, 'Replicate:Address');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Address');
    }
}
