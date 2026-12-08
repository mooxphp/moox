<?php

declare(strict_types=1);

namespace Moox\Prompts\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Prompts\Models\CommandExecution;

class CommandExecutionPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:CommandExecution');
    }

    public function view(Authenticatable $authUser, CommandExecution $commandExecution): bool
    {
        return $this->allows($authUser, 'View:CommandExecution');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:CommandExecution');
    }

    public function update(Authenticatable $authUser, CommandExecution $commandExecution): bool
    {
        return $this->allows($authUser, 'Update:CommandExecution');
    }

    public function delete(Authenticatable $authUser, CommandExecution $commandExecution): bool
    {
        return $this->allows($authUser, 'Delete:CommandExecution');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:CommandExecution');
    }

    public function restore(Authenticatable $authUser, CommandExecution $commandExecution): bool
    {
        return $this->allows($authUser, 'Restore:CommandExecution');
    }

    public function forceDelete(Authenticatable $authUser, CommandExecution $commandExecution): bool
    {
        return $this->allows($authUser, 'ForceDelete:CommandExecution');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:CommandExecution');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:CommandExecution');
    }

    public function replicate(Authenticatable $authUser, CommandExecution $commandExecution): bool
    {
        return $this->allows($authUser, 'Replicate:CommandExecution');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:CommandExecution');
    }
}
