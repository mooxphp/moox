<?php

declare(strict_types=1);

namespace Moox\Communication\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;

class CommunicationRulePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:CommunicationRule');
    }

    public function view(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'View:CommunicationRule');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:CommunicationRule');
    }

    public function update(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Update:CommunicationRule');
    }

    public function delete(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Delete:CommunicationRule');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:CommunicationRule');
    }

    public function restore(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Restore:CommunicationRule');
    }

    public function forceDelete(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDelete:CommunicationRule');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:CommunicationRule');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:CommunicationRule');
    }

    public function replicate(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Replicate:CommunicationRule');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:CommunicationRule');
    }
}
