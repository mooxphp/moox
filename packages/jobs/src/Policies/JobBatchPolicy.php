<?php

declare(strict_types=1);

namespace Moox\Jobs\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Jobs\Models\JobBatch;

class JobBatchPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:JobBatch');
    }

    public function view(Authenticatable $authUser, JobBatch $jobBatch): bool
    {
        return $this->allows($authUser, 'View:JobBatch');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:JobBatch');
    }

    public function update(Authenticatable $authUser, JobBatch $jobBatch): bool
    {
        return $this->allows($authUser, 'Update:JobBatch');
    }

    public function delete(Authenticatable $authUser, JobBatch $jobBatch): bool
    {
        return $this->allows($authUser, 'Delete:JobBatch');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:JobBatch');
    }

    public function restore(Authenticatable $authUser, JobBatch $jobBatch): bool
    {
        return $this->allows($authUser, 'Restore:JobBatch');
    }

    public function forceDelete(Authenticatable $authUser, JobBatch $jobBatch): bool
    {
        return $this->allows($authUser, 'ForceDelete:JobBatch');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:JobBatch');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:JobBatch');
    }

    public function replicate(Authenticatable $authUser, JobBatch $jobBatch): bool
    {
        return $this->allows($authUser, 'Replicate:JobBatch');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:JobBatch');
    }
}
