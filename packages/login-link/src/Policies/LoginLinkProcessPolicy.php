<?php

declare(strict_types=1);

namespace Moox\LoginLink\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\LoginLink\Models\LoginLinkProcess;

class LoginLinkProcessPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:LoginLinkProcess');
    }

    public function view(Authenticatable $authUser, LoginLinkProcess $loginLinkProcess): bool
    {
        return $this->allows($authUser, 'View:LoginLinkProcess');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:LoginLinkProcess');
    }

    public function update(Authenticatable $authUser, LoginLinkProcess $loginLinkProcess): bool
    {
        return $this->allows($authUser, 'Update:LoginLinkProcess');
    }

    public function delete(Authenticatable $authUser, LoginLinkProcess $loginLinkProcess): bool
    {
        return $this->allows($authUser, 'Delete:LoginLinkProcess');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:LoginLinkProcess');
    }

    public function restore(Authenticatable $authUser, LoginLinkProcess $loginLinkProcess): bool
    {
        return $this->allows($authUser, 'Restore:LoginLinkProcess');
    }

    public function forceDelete(Authenticatable $authUser, LoginLinkProcess $loginLinkProcess): bool
    {
        return $this->allows($authUser, 'ForceDelete:LoginLinkProcess');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:LoginLinkProcess');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:LoginLinkProcess');
    }

    public function replicate(Authenticatable $authUser, LoginLinkProcess $loginLinkProcess): bool
    {
        return $this->allows($authUser, 'Replicate:LoginLinkProcess');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:LoginLinkProcess');
    }
}
