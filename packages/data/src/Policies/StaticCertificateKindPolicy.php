<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticCertificateKind;

class StaticCertificateKindPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticCertificateKind');
    }

    public function view(Authenticatable $authUser, StaticCertificateKind $staticCertificateKind): bool
    {
        return $this->allows($authUser, 'View:StaticCertificateKind');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticCertificateKind');
    }

    public function update(Authenticatable $authUser, StaticCertificateKind $staticCertificateKind): bool
    {
        return $this->allows($authUser, 'Update:StaticCertificateKind');
    }

    public function delete(Authenticatable $authUser, StaticCertificateKind $staticCertificateKind): bool
    {
        return $this->allows($authUser, 'Delete:StaticCertificateKind');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticCertificateKind');
    }

    public function restore(Authenticatable $authUser, StaticCertificateKind $staticCertificateKind): bool
    {
        return $this->allows($authUser, 'Restore:StaticCertificateKind');
    }

    public function forceDelete(Authenticatable $authUser, StaticCertificateKind $staticCertificateKind): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticCertificateKind');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticCertificateKind');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticCertificateKind');
    }

    public function replicate(Authenticatable $authUser, StaticCertificateKind $staticCertificateKind): bool
    {
        return $this->allows($authUser, 'Replicate:StaticCertificateKind');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticCertificateKind');
    }
}
