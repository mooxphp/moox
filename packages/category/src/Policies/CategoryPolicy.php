<?php

declare(strict_types=1);

namespace Moox\Category\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Category\Models\Category;
use Moox\Core\Policies\BasePolicy;

class CategoryPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Category');
    }

    public function view(Authenticatable $authUser, Category $category): bool
    {
        return $this->allows($authUser, 'View:Category');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Category');
    }

    public function update(Authenticatable $authUser, Category $category): bool
    {
        return $this->allows($authUser, 'Update:Category');
    }

    public function delete(Authenticatable $authUser, Category $category): bool
    {
        return $this->allows($authUser, 'Delete:Category');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Category');
    }

    public function restore(Authenticatable $authUser, Category $category): bool
    {
        return $this->allows($authUser, 'Restore:Category');
    }

    public function forceDelete(Authenticatable $authUser, Category $category): bool
    {
        return $this->allows($authUser, 'ForceDelete:Category');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Category');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Category');
    }

    public function replicate(Authenticatable $authUser, Category $category): bool
    {
        return $this->allows($authUser, 'Replicate:Category');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Category');
    }
}
