<?php

declare(strict_types=1);

namespace Moox\Connect\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Connect\Models\ApiEndpoint;
use Moox\Core\Policies\BasePolicy;

class ApiEndpointPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:ApiEndpoint');
    }

    public function view(Authenticatable $authUser, ApiEndpoint $apiEndpoint): bool
    {
        return $this->allows($authUser, 'View:ApiEndpoint');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:ApiEndpoint');
    }

    public function update(Authenticatable $authUser, ApiEndpoint $apiEndpoint): bool
    {
        return $this->allows($authUser, 'Update:ApiEndpoint');
    }

    public function delete(Authenticatable $authUser, ApiEndpoint $apiEndpoint): bool
    {
        return $this->allows($authUser, 'Delete:ApiEndpoint');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:ApiEndpoint');
    }

    public function restore(Authenticatable $authUser, ApiEndpoint $apiEndpoint): bool
    {
        return $this->allows($authUser, 'Restore:ApiEndpoint');
    }

    public function forceDelete(Authenticatable $authUser, ApiEndpoint $apiEndpoint): bool
    {
        return $this->allows($authUser, 'ForceDelete:ApiEndpoint');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:ApiEndpoint');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:ApiEndpoint');
    }

    public function replicate(Authenticatable $authUser, ApiEndpoint $apiEndpoint): bool
    {
        return $this->allows($authUser, 'Replicate:ApiEndpoint');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:ApiEndpoint');
    }
}
