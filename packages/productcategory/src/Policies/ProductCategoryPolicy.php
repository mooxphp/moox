<?php

declare(strict_types=1);

namespace Moox\ProductCategory\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\ProductCategory\Models\ProductCategory;

class ProductCategoryPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:ProductCategory');
    }

    public function view(Authenticatable $authUser, ProductCategory $productCategory): bool
    {
        return $this->allows($authUser, 'View:ProductCategory');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:ProductCategory');
    }

    public function update(Authenticatable $authUser, ProductCategory $productCategory): bool
    {
        return $this->allows($authUser, 'Update:ProductCategory');
    }

    public function delete(Authenticatable $authUser, ProductCategory $productCategory): bool
    {
        return $this->allows($authUser, 'Delete:ProductCategory');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:ProductCategory');
    }

    public function restore(Authenticatable $authUser, ProductCategory $productCategory): bool
    {
        return $this->allows($authUser, 'Restore:ProductCategory');
    }

    public function forceDelete(Authenticatable $authUser, ProductCategory $productCategory): bool
    {
        return $this->allows($authUser, 'ForceDelete:ProductCategory');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:ProductCategory');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:ProductCategory');
    }

    public function replicate(Authenticatable $authUser, ProductCategory $productCategory): bool
    {
        return $this->allows($authUser, 'Replicate:ProductCategory');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:ProductCategory');
    }
}
