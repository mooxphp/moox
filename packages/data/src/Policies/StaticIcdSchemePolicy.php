<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticIcdScheme;

class StaticIcdSchemePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticIcdScheme');
    }

    public function view(Authenticatable $authUser, StaticIcdScheme $staticIcdScheme): bool
    {
        return $this->allows($authUser, 'View:StaticIcdScheme');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticIcdScheme');
    }

    public function update(Authenticatable $authUser, StaticIcdScheme $staticIcdScheme): bool
    {
        return $this->allows($authUser, 'Update:StaticIcdScheme');
    }

    public function delete(Authenticatable $authUser, StaticIcdScheme $staticIcdScheme): bool
    {
        return $this->allows($authUser, 'Delete:StaticIcdScheme');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticIcdScheme');
    }

    public function restore(Authenticatable $authUser, StaticIcdScheme $staticIcdScheme): bool
    {
        return $this->allows($authUser, 'Restore:StaticIcdScheme');
    }

    public function forceDelete(Authenticatable $authUser, StaticIcdScheme $staticIcdScheme): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticIcdScheme');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticIcdScheme');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticIcdScheme');
    }

    public function replicate(Authenticatable $authUser, StaticIcdScheme $staticIcdScheme): bool
    {
        return $this->allows($authUser, 'Replicate:StaticIcdScheme');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticIcdScheme');
    }
}
