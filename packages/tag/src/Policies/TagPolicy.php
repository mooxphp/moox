<?php

declare(strict_types=1);

namespace Moox\Tag\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Tag\Models\Tag;

class TagPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Tag');
    }

    public function view(Authenticatable $authUser, Tag $tag): bool
    {
        return $this->allows($authUser, 'View:Tag');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Tag');
    }

    public function update(Authenticatable $authUser, Tag $tag): bool
    {
        return $this->allows($authUser, 'Update:Tag');
    }

    public function delete(Authenticatable $authUser, Tag $tag): bool
    {
        return $this->allows($authUser, 'Delete:Tag');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Tag');
    }

    public function restore(Authenticatable $authUser, Tag $tag): bool
    {
        return $this->allows($authUser, 'Restore:Tag');
    }

    public function forceDelete(Authenticatable $authUser, Tag $tag): bool
    {
        return $this->allows($authUser, 'ForceDelete:Tag');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Tag');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Tag');
    }

    public function replicate(Authenticatable $authUser, Tag $tag): bool
    {
        return $this->allows($authUser, 'Replicate:Tag');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Tag');
    }
}
