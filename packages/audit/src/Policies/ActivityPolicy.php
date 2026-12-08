<?php

declare(strict_types=1);

namespace Moox\Audit\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Audit\Models\Activity;
use Moox\Core\Policies\BasePolicy;

class ActivityPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Activity');
    }

    public function view(Authenticatable $authUser, Activity $activity): bool
    {
        return $this->allows($authUser, 'View:Activity');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Activity');
    }

    public function update(Authenticatable $authUser, Activity $activity): bool
    {
        return $this->allows($authUser, 'Update:Activity');
    }

    public function delete(Authenticatable $authUser, Activity $activity): bool
    {
        return $this->allows($authUser, 'Delete:Activity');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Activity');
    }

    public function restore(Authenticatable $authUser, Activity $activity): bool
    {
        return $this->allows($authUser, 'Restore:Activity');
    }

    public function forceDelete(Authenticatable $authUser, Activity $activity): bool
    {
        return $this->allows($authUser, 'ForceDelete:Activity');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Activity');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Activity');
    }

    public function replicate(Authenticatable $authUser, Activity $activity): bool
    {
        return $this->allows($authUser, 'Replicate:Activity');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Activity');
    }
}
