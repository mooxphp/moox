<?php

declare(strict_types=1);

namespace Moox\Jobs\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Jobs\Models\Job;

class JobPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Job');
    }

    public function view(Authenticatable $authUser, Job $job): bool
    {
        return $this->allows($authUser, 'View:Job');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Job');
    }

    public function update(Authenticatable $authUser, Job $job): bool
    {
        return $this->allows($authUser, 'Update:Job');
    }

    public function delete(Authenticatable $authUser, Job $job): bool
    {
        return $this->allows($authUser, 'Delete:Job');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Job');
    }

    public function restore(Authenticatable $authUser, Job $job): bool
    {
        return $this->allows($authUser, 'Restore:Job');
    }

    public function forceDelete(Authenticatable $authUser, Job $job): bool
    {
        return $this->allows($authUser, 'ForceDelete:Job');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Job');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Job');
    }

    public function replicate(Authenticatable $authUser, Job $job): bool
    {
        return $this->allows($authUser, 'Replicate:Job');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Job');
    }
}
