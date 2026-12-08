<?php

declare(strict_types=1);

namespace Moox\Transform\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Transform\Models\TransformRecord;

class TransformRecordPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:TransformRecord');
    }

    public function view(Authenticatable $authUser, TransformRecord $transformRecord): bool
    {
        return $this->allows($authUser, 'View:TransformRecord');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:TransformRecord');
    }

    public function update(Authenticatable $authUser, TransformRecord $transformRecord): bool
    {
        return $this->allows($authUser, 'Update:TransformRecord');
    }

    public function delete(Authenticatable $authUser, TransformRecord $transformRecord): bool
    {
        return $this->allows($authUser, 'Delete:TransformRecord');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:TransformRecord');
    }

    public function restore(Authenticatable $authUser, TransformRecord $transformRecord): bool
    {
        return $this->allows($authUser, 'Restore:TransformRecord');
    }

    public function forceDelete(Authenticatable $authUser, TransformRecord $transformRecord): bool
    {
        return $this->allows($authUser, 'ForceDelete:TransformRecord');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:TransformRecord');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:TransformRecord');
    }

    public function replicate(Authenticatable $authUser, TransformRecord $transformRecord): bool
    {
        return $this->allows($authUser, 'Replicate:TransformRecord');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:TransformRecord');
    }
}
