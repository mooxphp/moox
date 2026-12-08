<?php

declare(strict_types=1);

namespace Moox\Person\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Person\Models\Person;

class PersonPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Person');
    }

    public function view(Authenticatable $authUser, Person $person): bool
    {
        return $this->allows($authUser, 'View:Person');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Person');
    }

    public function update(Authenticatable $authUser, Person $person): bool
    {
        return $this->allows($authUser, 'Update:Person');
    }

    public function delete(Authenticatable $authUser, Person $person): bool
    {
        return $this->allows($authUser, 'Delete:Person');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Person');
    }

    public function restore(Authenticatable $authUser, Person $person): bool
    {
        return $this->allows($authUser, 'Restore:Person');
    }

    public function forceDelete(Authenticatable $authUser, Person $person): bool
    {
        return $this->allows($authUser, 'ForceDelete:Person');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Person');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Person');
    }

    public function replicate(Authenticatable $authUser, Person $person): bool
    {
        return $this->allows($authUser, 'Replicate:Person');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Person');
    }
}
