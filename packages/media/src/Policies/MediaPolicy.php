<?php

declare(strict_types=1);

namespace Moox\Media\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Media\Models\Media;

class MediaPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Media');
    }

    public function view(Authenticatable $authUser, Media $media): bool
    {
        return $this->allows($authUser, 'View:Media');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Media');
    }

    public function update(Authenticatable $authUser, Media $media): bool
    {
        if ($media->write_protected) {
            return false;
        }

        return $this->allows($authUser, 'Update:Media');
    }

    public function delete(Authenticatable $authUser, Media $media): bool
    {
        if ($media->write_protected) {
            return false;
        }

        return $this->allows($authUser, 'Delete:Media');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Media');
    }

    public function restore(Authenticatable $authUser, Media $media): bool
    {
        return $this->allows($authUser, 'Restore:Media');
    }

    public function forceDelete(Authenticatable $authUser, Media $media): bool
    {
        if ($media->write_protected) {
            return false;
        }

        return $this->allows($authUser, 'ForceDelete:Media');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Media');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Media');
    }

    public function replicate(Authenticatable $authUser, Media $media): bool
    {
        if ($media->write_protected) {
            return false;
        }

        return $this->allows($authUser, 'Replicate:Media');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Media');
    }
}
