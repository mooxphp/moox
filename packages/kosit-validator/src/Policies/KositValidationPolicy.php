<?php

declare(strict_types=1);

namespace Moox\KositValidator\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\KositValidator\Models\KositValidation;

class KositValidationPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:KositValidation');
    }

    public function view(Authenticatable $authUser, KositValidation $kositValidation): bool
    {
        return $this->allows($authUser, 'View:KositValidation');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:KositValidation');
    }

    public function update(Authenticatable $authUser, KositValidation $kositValidation): bool
    {
        return $this->allows($authUser, 'Update:KositValidation');
    }

    public function delete(Authenticatable $authUser, KositValidation $kositValidation): bool
    {
        return $this->allows($authUser, 'Delete:KositValidation');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:KositValidation');
    }

    public function restore(Authenticatable $authUser, KositValidation $kositValidation): bool
    {
        return $this->allows($authUser, 'Restore:KositValidation');
    }

    public function forceDelete(Authenticatable $authUser, KositValidation $kositValidation): bool
    {
        return $this->allows($authUser, 'ForceDelete:KositValidation');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:KositValidation');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:KositValidation');
    }

    public function replicate(Authenticatable $authUser, KositValidation $kositValidation): bool
    {
        return $this->allows($authUser, 'Replicate:KositValidation');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:KositValidation');
    }
}
