<?php

declare(strict_types=1);

namespace Moox\Product\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Product\Models\Variant;

class VariantPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Variant');
    }

    public function view(Authenticatable $authUser, Variant $variant): bool
    {
        return $this->allows($authUser, 'View:Variant');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Variant');
    }

    public function update(Authenticatable $authUser, Variant $variant): bool
    {
        return $this->allows($authUser, 'Update:Variant');
    }

    public function delete(Authenticatable $authUser, Variant $variant): bool
    {
        return $this->allows($authUser, 'Delete:Variant');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Variant');
    }

    public function restore(Authenticatable $authUser, Variant $variant): bool
    {
        return $this->allows($authUser, 'Restore:Variant');
    }

    public function forceDelete(Authenticatable $authUser, Variant $variant): bool
    {
        return $this->allows($authUser, 'ForceDelete:Variant');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Variant');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Variant');
    }

    public function replicate(Authenticatable $authUser, Variant $variant): bool
    {
        return $this->allows($authUser, 'Replicate:Variant');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Variant');
    }
}
