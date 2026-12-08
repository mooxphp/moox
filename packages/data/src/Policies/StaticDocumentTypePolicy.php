<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticDocumentType;

class StaticDocumentTypePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticDocumentType');
    }

    public function view(Authenticatable $authUser, StaticDocumentType $staticDocumentType): bool
    {
        return $this->allows($authUser, 'View:StaticDocumentType');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticDocumentType');
    }

    public function update(Authenticatable $authUser, StaticDocumentType $staticDocumentType): bool
    {
        return $this->allows($authUser, 'Update:StaticDocumentType');
    }

    public function delete(Authenticatable $authUser, StaticDocumentType $staticDocumentType): bool
    {
        return $this->allows($authUser, 'Delete:StaticDocumentType');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticDocumentType');
    }

    public function restore(Authenticatable $authUser, StaticDocumentType $staticDocumentType): bool
    {
        return $this->allows($authUser, 'Restore:StaticDocumentType');
    }

    public function forceDelete(Authenticatable $authUser, StaticDocumentType $staticDocumentType): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticDocumentType');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticDocumentType');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticDocumentType');
    }

    public function replicate(Authenticatable $authUser, StaticDocumentType $staticDocumentType): bool
    {
        return $this->allows($authUser, 'Replicate:StaticDocumentType');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticDocumentType');
    }
}
