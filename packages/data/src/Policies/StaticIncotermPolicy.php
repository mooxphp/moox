<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticIncoterm;

class StaticIncotermPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticIncoterm');
    }

    public function view(Authenticatable $authUser, StaticIncoterm $staticIncoterm): bool
    {
        return $this->allows($authUser, 'View:StaticIncoterm');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticIncoterm');
    }

    public function update(Authenticatable $authUser, StaticIncoterm $staticIncoterm): bool
    {
        return $this->allows($authUser, 'Update:StaticIncoterm');
    }

    public function delete(Authenticatable $authUser, StaticIncoterm $staticIncoterm): bool
    {
        return $this->allows($authUser, 'Delete:StaticIncoterm');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticIncoterm');
    }

    public function restore(Authenticatable $authUser, StaticIncoterm $staticIncoterm): bool
    {
        return $this->allows($authUser, 'Restore:StaticIncoterm');
    }

    public function forceDelete(Authenticatable $authUser, StaticIncoterm $staticIncoterm): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticIncoterm');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticIncoterm');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticIncoterm');
    }

    public function replicate(Authenticatable $authUser, StaticIncoterm $staticIncoterm): bool
    {
        return $this->allows($authUser, 'Replicate:StaticIncoterm');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticIncoterm');
    }
}
