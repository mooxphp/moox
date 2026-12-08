<?php

declare(strict_types=1);

namespace Moox\Product\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Product\Models\Product;

class ProductPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Product');
    }

    public function view(Authenticatable $authUser, Product $product): bool
    {
        return $this->allows($authUser, 'View:Product');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Product');
    }

    public function update(Authenticatable $authUser, Product $product): bool
    {
        return $this->allows($authUser, 'Update:Product');
    }

    public function delete(Authenticatable $authUser, Product $product): bool
    {
        return $this->allows($authUser, 'Delete:Product');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Product');
    }

    public function restore(Authenticatable $authUser, Product $product): bool
    {
        return $this->allows($authUser, 'Restore:Product');
    }

    public function forceDelete(Authenticatable $authUser, Product $product): bool
    {
        return $this->allows($authUser, 'ForceDelete:Product');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Product');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Product');
    }

    public function replicate(Authenticatable $authUser, Product $product): bool
    {
        return $this->allows($authUser, 'Replicate:Product');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Product');
    }
}
