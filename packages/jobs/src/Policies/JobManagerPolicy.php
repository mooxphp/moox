<?php

declare(strict_types=1);

namespace Moox\Jobs\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Jobs\Models\JobManager;

class JobManagerPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:JobManager');
    }

    public function view(Authenticatable $authUser, JobManager $jobManager): bool
    {
        return $this->allows($authUser, 'View:JobManager');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:JobManager');
    }

    public function update(Authenticatable $authUser, JobManager $jobManager): bool
    {
        return $this->allows($authUser, 'Update:JobManager');
    }

    public function delete(Authenticatable $authUser, JobManager $jobManager): bool
    {
        return $this->allows($authUser, 'Delete:JobManager');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:JobManager');
    }

    public function restore(Authenticatable $authUser, JobManager $jobManager): bool
    {
        return $this->allows($authUser, 'Restore:JobManager');
    }

    public function forceDelete(Authenticatable $authUser, JobManager $jobManager): bool
    {
        return $this->allows($authUser, 'ForceDelete:JobManager');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:JobManager');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:JobManager');
    }

    public function replicate(Authenticatable $authUser, JobManager $jobManager): bool
    {
        return $this->allows($authUser, 'Replicate:JobManager');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:JobManager');
    }
}
