<?php

declare(strict_types=1);

namespace Moox\Connect\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Connect\Models\ApiConnection;
use Moox\Core\Policies\BasePolicy;

class ApiConnectionPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:ApiConnection');
    }

    public function view(Authenticatable $authUser, ApiConnection $apiConnection): bool
    {
        return $this->allows($authUser, 'View:ApiConnection');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:ApiConnection');
    }

    public function update(Authenticatable $authUser, ApiConnection $apiConnection): bool
    {
        return $this->allows($authUser, 'Update:ApiConnection');
    }

    public function delete(Authenticatable $authUser, ApiConnection $apiConnection): bool
    {
        return $this->allows($authUser, 'Delete:ApiConnection');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:ApiConnection');
    }

    public function restore(Authenticatable $authUser, ApiConnection $apiConnection): bool
    {
        return $this->allows($authUser, 'Restore:ApiConnection');
    }

    public function forceDelete(Authenticatable $authUser, ApiConnection $apiConnection): bool
    {
        return $this->allows($authUser, 'ForceDelete:ApiConnection');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:ApiConnection');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:ApiConnection');
    }

    public function replicate(Authenticatable $authUser, ApiConnection $apiConnection): bool
    {
        return $this->allows($authUser, 'Replicate:ApiConnection');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:ApiConnection');
    }
}
