<?php

declare(strict_types=1);

namespace Moox\Page\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Page\Models\Page;

class PagePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Page');
    }

    public function view(Authenticatable $authUser, Page $page): bool
    {
        return $this->allows($authUser, 'View:Page');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Page');
    }

    public function update(Authenticatable $authUser, Page $page): bool
    {
        return $this->allows($authUser, 'Update:Page');
    }

    public function delete(Authenticatable $authUser, Page $page): bool
    {
        return $this->allows($authUser, 'Delete:Page');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Page');
    }

    public function restore(Authenticatable $authUser, Page $page): bool
    {
        return $this->allows($authUser, 'Restore:Page');
    }

    public function forceDelete(Authenticatable $authUser, Page $page): bool
    {
        return $this->allows($authUser, 'ForceDelete:Page');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Page');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Page');
    }

    public function replicate(Authenticatable $authUser, Page $page): bool
    {
        return $this->allows($authUser, 'Replicate:Page');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Page');
    }
}
