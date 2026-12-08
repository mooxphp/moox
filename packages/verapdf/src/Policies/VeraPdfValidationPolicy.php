<?php

declare(strict_types=1);

namespace Moox\VeraPdf\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\VeraPdf\Models\VeraPdfValidation;

class VeraPdfValidationPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:VeraPdfValidation');
    }

    public function view(Authenticatable $authUser, VeraPdfValidation $veraPdfValidation): bool
    {
        return $this->allows($authUser, 'View:VeraPdfValidation');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:VeraPdfValidation');
    }

    public function update(Authenticatable $authUser, VeraPdfValidation $veraPdfValidation): bool
    {
        return $this->allows($authUser, 'Update:VeraPdfValidation');
    }

    public function delete(Authenticatable $authUser, VeraPdfValidation $veraPdfValidation): bool
    {
        return $this->allows($authUser, 'Delete:VeraPdfValidation');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:VeraPdfValidation');
    }

    public function restore(Authenticatable $authUser, VeraPdfValidation $veraPdfValidation): bool
    {
        return $this->allows($authUser, 'Restore:VeraPdfValidation');
    }

    public function forceDelete(Authenticatable $authUser, VeraPdfValidation $veraPdfValidation): bool
    {
        return $this->allows($authUser, 'ForceDelete:VeraPdfValidation');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:VeraPdfValidation');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:VeraPdfValidation');
    }

    public function replicate(Authenticatable $authUser, VeraPdfValidation $veraPdfValidation): bool
    {
        return $this->allows($authUser, 'Replicate:VeraPdfValidation');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:VeraPdfValidation');
    }
}
