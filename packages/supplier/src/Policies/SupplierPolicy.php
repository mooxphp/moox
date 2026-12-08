<?php

declare(strict_types=1);

namespace Moox\Supplier\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Supplier\Models\Supplier;

class SupplierPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Supplier');
    }

    public function view(Authenticatable $authUser, Supplier $supplier): bool
    {
        return $this->allows($authUser, 'View:Supplier');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Supplier');
    }

    public function update(Authenticatable $authUser, Supplier $supplier): bool
    {
        return $this->allows($authUser, 'Update:Supplier');
    }

    public function delete(Authenticatable $authUser, Supplier $supplier): bool
    {
        return $this->allows($authUser, 'Delete:Supplier');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Supplier');
    }

    public function restore(Authenticatable $authUser, Supplier $supplier): bool
    {
        return $this->allows($authUser, 'Restore:Supplier');
    }

    public function forceDelete(Authenticatable $authUser, Supplier $supplier): bool
    {
        return $this->allows($authUser, 'ForceDelete:Supplier');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Supplier');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Supplier');
    }

    public function replicate(Authenticatable $authUser, Supplier $supplier): bool
    {
        return $this->allows($authUser, 'Replicate:Supplier');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Supplier');
    }
}
