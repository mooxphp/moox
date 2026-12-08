<?php

declare(strict_types=1);

namespace Moox\Contact\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;

class ContactPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Contact');
    }

    public function view(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'View:Contact');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Contact');
    }

    public function update(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Update:Contact');
    }

    public function delete(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Delete:Contact');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Contact');
    }

    public function restore(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Restore:Contact');
    }

    public function forceDelete(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDelete:Contact');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Contact');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Contact');
    }

    public function replicate(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Replicate:Contact');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Contact');
    }
}
