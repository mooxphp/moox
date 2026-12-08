<?php

declare(strict_types=1);

namespace Moox\Communication\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Communication\Models\CommunicationType;
use Moox\Core\Policies\BasePolicy;

class CommunicationTypePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:CommunicationType');
    }

    public function view(Authenticatable $authUser, CommunicationType $communicationType): bool
    {
        return $this->allows($authUser, 'View:CommunicationType');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:CommunicationType');
    }

    public function update(Authenticatable $authUser, CommunicationType $communicationType): bool
    {
        return $this->allows($authUser, 'Update:CommunicationType');
    }

    public function delete(Authenticatable $authUser, CommunicationType $communicationType): bool
    {
        return $this->allows($authUser, 'Delete:CommunicationType');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:CommunicationType');
    }

    public function restore(Authenticatable $authUser, CommunicationType $communicationType): bool
    {
        return $this->allows($authUser, 'Restore:CommunicationType');
    }

    public function forceDelete(Authenticatable $authUser, CommunicationType $communicationType): bool
    {
        return $this->allows($authUser, 'ForceDelete:CommunicationType');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:CommunicationType');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:CommunicationType');
    }

    public function replicate(Authenticatable $authUser, CommunicationType $communicationType): bool
    {
        return $this->allows($authUser, 'Replicate:CommunicationType');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:CommunicationType');
    }
}
