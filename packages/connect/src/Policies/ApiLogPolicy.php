<?php

declare(strict_types=1);

namespace Moox\Connect\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Connect\Models\ApiLog;
use Moox\Core\Policies\BasePolicy;

class ApiLogPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:ApiLog');
    }

    public function view(Authenticatable $authUser, ApiLog $apiLog): bool
    {
        return $this->allows($authUser, 'View:ApiLog');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:ApiLog');
    }

    public function update(Authenticatable $authUser, ApiLog $apiLog): bool
    {
        return $this->allows($authUser, 'Update:ApiLog');
    }

    public function delete(Authenticatable $authUser, ApiLog $apiLog): bool
    {
        return $this->allows($authUser, 'Delete:ApiLog');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:ApiLog');
    }

    public function restore(Authenticatable $authUser, ApiLog $apiLog): bool
    {
        return $this->allows($authUser, 'Restore:ApiLog');
    }

    public function forceDelete(Authenticatable $authUser, ApiLog $apiLog): bool
    {
        return $this->allows($authUser, 'ForceDelete:ApiLog');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:ApiLog');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:ApiLog');
    }

    public function replicate(Authenticatable $authUser, ApiLog $apiLog): bool
    {
        return $this->allows($authUser, 'Replicate:ApiLog');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:ApiLog');
    }
}
