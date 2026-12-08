<?php

declare(strict_types=1);

namespace Moox\Builder\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Builder\Models\FieldGroup;
use Moox\Core\Policies\BasePolicy;

class FieldGroupPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:FieldGroup');
    }

    public function view(Authenticatable $authUser, FieldGroup $fieldGroup): bool
    {
        return $this->allows($authUser, 'View:FieldGroup');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:FieldGroup');
    }

    public function update(Authenticatable $authUser, FieldGroup $fieldGroup): bool
    {
        return $this->allows($authUser, 'Update:FieldGroup');
    }

    public function delete(Authenticatable $authUser, FieldGroup $fieldGroup): bool
    {
        return $this->allows($authUser, 'Delete:FieldGroup');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:FieldGroup');
    }

    public function restore(Authenticatable $authUser, FieldGroup $fieldGroup): bool
    {
        return $this->allows($authUser, 'Restore:FieldGroup');
    }

    public function forceDelete(Authenticatable $authUser, FieldGroup $fieldGroup): bool
    {
        return $this->allows($authUser, 'ForceDelete:FieldGroup');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:FieldGroup');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:FieldGroup');
    }

    public function replicate(Authenticatable $authUser, FieldGroup $fieldGroup): bool
    {
        return $this->allows($authUser, 'Replicate:FieldGroup');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:FieldGroup');
    }
}
