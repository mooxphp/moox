<?php

declare(strict_types=1);

namespace Moox\Transform\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Transform\Models\TransformDefinition;

class TransformDefinitionPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:TransformDefinition');
    }

    public function view(Authenticatable $authUser, TransformDefinition $transformDefinition): bool
    {
        return $this->allows($authUser, 'View:TransformDefinition');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:TransformDefinition');
    }

    public function update(Authenticatable $authUser, TransformDefinition $transformDefinition): bool
    {
        return $this->allows($authUser, 'Update:TransformDefinition');
    }

    public function delete(Authenticatable $authUser, TransformDefinition $transformDefinition): bool
    {
        return $this->allows($authUser, 'Delete:TransformDefinition');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:TransformDefinition');
    }

    public function restore(Authenticatable $authUser, TransformDefinition $transformDefinition): bool
    {
        return $this->allows($authUser, 'Restore:TransformDefinition');
    }

    public function forceDelete(Authenticatable $authUser, TransformDefinition $transformDefinition): bool
    {
        return $this->allows($authUser, 'ForceDelete:TransformDefinition');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:TransformDefinition');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:TransformDefinition');
    }

    public function replicate(Authenticatable $authUser, TransformDefinition $transformDefinition): bool
    {
        return $this->allows($authUser, 'Replicate:TransformDefinition');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:TransformDefinition');
    }
}
