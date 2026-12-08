<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticTimezone;

class StaticTimezonePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticTimezone');
    }

    public function view(Authenticatable $authUser, StaticTimezone $staticTimezone): bool
    {
        return $this->allows($authUser, 'View:StaticTimezone');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticTimezone');
    }

    public function update(Authenticatable $authUser, StaticTimezone $staticTimezone): bool
    {
        return $this->allows($authUser, 'Update:StaticTimezone');
    }

    public function delete(Authenticatable $authUser, StaticTimezone $staticTimezone): bool
    {
        return $this->allows($authUser, 'Delete:StaticTimezone');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticTimezone');
    }

    public function restore(Authenticatable $authUser, StaticTimezone $staticTimezone): bool
    {
        return $this->allows($authUser, 'Restore:StaticTimezone');
    }

    public function forceDelete(Authenticatable $authUser, StaticTimezone $staticTimezone): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticTimezone');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticTimezone');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticTimezone');
    }

    public function replicate(Authenticatable $authUser, StaticTimezone $staticTimezone): bool
    {
        return $this->allows($authUser, 'Replicate:StaticTimezone');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticTimezone');
    }
}
