<?php

declare(strict_types=1);

namespace Moox\MailTemplate\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\MailTemplate\Models\MailLayout;

class MailLayoutPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:MailLayout');
    }

    public function view(Authenticatable $authUser, MailLayout $mailLayout): bool
    {
        return $this->allows($authUser, 'View:MailLayout');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:MailLayout');
    }

    public function update(Authenticatable $authUser, MailLayout $mailLayout): bool
    {
        return $this->allows($authUser, 'Update:MailLayout');
    }

    public function delete(Authenticatable $authUser, MailLayout $mailLayout): bool
    {
        return $this->allows($authUser, 'Delete:MailLayout');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:MailLayout');
    }

    public function restore(Authenticatable $authUser, MailLayout $mailLayout): bool
    {
        return $this->allows($authUser, 'Restore:MailLayout');
    }

    public function forceDelete(Authenticatable $authUser, MailLayout $mailLayout): bool
    {
        return $this->allows($authUser, 'ForceDelete:MailLayout');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:MailLayout');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:MailLayout');
    }

    public function replicate(Authenticatable $authUser, MailLayout $mailLayout): bool
    {
        return $this->allows($authUser, 'Replicate:MailLayout');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:MailLayout');
    }
}
