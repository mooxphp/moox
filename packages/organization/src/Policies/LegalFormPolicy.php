<?php

declare(strict_types=1);

namespace Moox\Organization\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Organization\Models\LegalForm;

class LegalFormPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:LegalForm');
    }

    public function view(Authenticatable $authUser, LegalForm $legalForm): bool
    {
        return $this->allows($authUser, 'View:LegalForm');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:LegalForm');
    }

    public function update(Authenticatable $authUser, LegalForm $legalForm): bool
    {
        return $this->allows($authUser, 'Update:LegalForm');
    }

    public function delete(Authenticatable $authUser, LegalForm $legalForm): bool
    {
        return $this->allows($authUser, 'Delete:LegalForm');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:LegalForm');
    }

    public function restore(Authenticatable $authUser, LegalForm $legalForm): bool
    {
        return $this->allows($authUser, 'Restore:LegalForm');
    }

    public function forceDelete(Authenticatable $authUser, LegalForm $legalForm): bool
    {
        return $this->allows($authUser, 'ForceDelete:LegalForm');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:LegalForm');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:LegalForm');
    }

    public function replicate(Authenticatable $authUser, LegalForm $legalForm): bool
    {
        return $this->allows($authUser, 'Replicate:LegalForm');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:LegalForm');
    }
}
