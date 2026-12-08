<?php

declare(strict_types=1);

namespace Moox\Communication\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Communication\Models\Communication;
use Moox\Core\Policies\BasePolicy;

class CommunicationPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Communication');
    }

    public function view(Authenticatable $authUser, Communication $communication): bool
    {
        return $this->allows($authUser, 'View:Communication');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Communication');
    }

    public function update(Authenticatable $authUser, Communication $communication): bool
    {
        return $this->allows($authUser, 'Update:Communication');
    }

    public function delete(Authenticatable $authUser, Communication $communication): bool
    {
        return $this->allows($authUser, 'Delete:Communication');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Communication');
    }

    public function restore(Authenticatable $authUser, Communication $communication): bool
    {
        return $this->allows($authUser, 'Restore:Communication');
    }

    public function forceDelete(Authenticatable $authUser, Communication $communication): bool
    {
        return $this->allows($authUser, 'ForceDelete:Communication');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Communication');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Communication');
    }

    public function replicate(Authenticatable $authUser, Communication $communication): bool
    {
        return $this->allows($authUser, 'Replicate:Communication');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Communication');
    }
}
