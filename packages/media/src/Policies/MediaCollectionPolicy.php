<?php

declare(strict_types=1);

namespace Moox\Media\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Media\Models\MediaCollection;

class MediaCollectionPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:MediaCollection');
    }

    public function view(Authenticatable $authUser, MediaCollection $mediaCollection): bool
    {
        return $this->allows($authUser, 'View:MediaCollection');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:MediaCollection');
    }

    public function update(Authenticatable $authUser, MediaCollection $mediaCollection): bool
    {
        return $this->allows($authUser, 'Update:MediaCollection');
    }

    public function delete(Authenticatable $authUser, MediaCollection $mediaCollection): bool
    {
        return $this->allows($authUser, 'Delete:MediaCollection');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:MediaCollection');
    }

    public function restore(Authenticatable $authUser, MediaCollection $mediaCollection): bool
    {
        return $this->allows($authUser, 'Restore:MediaCollection');
    }

    public function forceDelete(Authenticatable $authUser, MediaCollection $mediaCollection): bool
    {
        return $this->allows($authUser, 'ForceDelete:MediaCollection');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:MediaCollection');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:MediaCollection');
    }

    public function replicate(Authenticatable $authUser, MediaCollection $mediaCollection): bool
    {
        return $this->allows($authUser, 'Replicate:MediaCollection');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:MediaCollection');
    }
}
