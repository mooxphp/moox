<?php

declare(strict_types=1);

namespace Moox\Data\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Data\Models\StaticLanguage;

class StaticLanguagePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:StaticLanguage');
    }

    public function view(Authenticatable $authUser, StaticLanguage $staticLanguage): bool
    {
        return $this->allows($authUser, 'View:StaticLanguage');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:StaticLanguage');
    }

    public function update(Authenticatable $authUser, StaticLanguage $staticLanguage): bool
    {
        return $this->allows($authUser, 'Update:StaticLanguage');
    }

    public function delete(Authenticatable $authUser, StaticLanguage $staticLanguage): bool
    {
        return $this->allows($authUser, 'Delete:StaticLanguage');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:StaticLanguage');
    }

    public function restore(Authenticatable $authUser, StaticLanguage $staticLanguage): bool
    {
        return $this->allows($authUser, 'Restore:StaticLanguage');
    }

    public function forceDelete(Authenticatable $authUser, StaticLanguage $staticLanguage): bool
    {
        return $this->allows($authUser, 'ForceDelete:StaticLanguage');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:StaticLanguage');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:StaticLanguage');
    }

    public function replicate(Authenticatable $authUser, StaticLanguage $staticLanguage): bool
    {
        return $this->allows($authUser, 'Replicate:StaticLanguage');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:StaticLanguage');
    }
}
