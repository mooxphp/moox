<?php

declare(strict_types=1);

namespace Moox\LoginLink\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\LoginLink\Models\LoginLink;

class LoginLinkPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:LoginLink');
    }

    public function view(Authenticatable $authUser, LoginLink $loginLink): bool
    {
        return $this->allows($authUser, 'View:LoginLink');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:LoginLink');
    }

    public function update(Authenticatable $authUser, LoginLink $loginLink): bool
    {
        return $this->allows($authUser, 'Update:LoginLink');
    }

    public function delete(Authenticatable $authUser, LoginLink $loginLink): bool
    {
        return $this->allows($authUser, 'Delete:LoginLink');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:LoginLink');
    }

    public function restore(Authenticatable $authUser, LoginLink $loginLink): bool
    {
        return $this->allows($authUser, 'Restore:LoginLink');
    }

    public function forceDelete(Authenticatable $authUser, LoginLink $loginLink): bool
    {
        return $this->allows($authUser, 'ForceDelete:LoginLink');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:LoginLink');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:LoginLink');
    }

    public function replicate(Authenticatable $authUser, LoginLink $loginLink): bool
    {
        return $this->allows($authUser, 'Replicate:LoginLink');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:LoginLink');
    }
}
