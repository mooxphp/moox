<?php

declare(strict_types=1);

namespace Moox\Jobs\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Jobs\Models\FailedJob;

class FailedJobPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:FailedJob');
    }

    public function view(Authenticatable $authUser, FailedJob $failedJob): bool
    {
        return $this->allows($authUser, 'View:FailedJob');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:FailedJob');
    }

    public function update(Authenticatable $authUser, FailedJob $failedJob): bool
    {
        return $this->allows($authUser, 'Update:FailedJob');
    }

    public function delete(Authenticatable $authUser, FailedJob $failedJob): bool
    {
        return $this->allows($authUser, 'Delete:FailedJob');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:FailedJob');
    }

    public function restore(Authenticatable $authUser, FailedJob $failedJob): bool
    {
        return $this->allows($authUser, 'Restore:FailedJob');
    }

    public function forceDelete(Authenticatable $authUser, FailedJob $failedJob): bool
    {
        return $this->allows($authUser, 'ForceDelete:FailedJob');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:FailedJob');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:FailedJob');
    }

    public function replicate(Authenticatable $authUser, FailedJob $failedJob): bool
    {
        return $this->allows($authUser, 'Replicate:FailedJob');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:FailedJob');
    }
}
