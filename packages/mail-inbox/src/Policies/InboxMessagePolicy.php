<?php

declare(strict_types=1);

namespace Moox\MailInbox\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\MailInbox\Models\InboxMessage;

class InboxMessagePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:InboxMessage');
    }

    public function view(Authenticatable $authUser, InboxMessage $inboxMessage): bool
    {
        return $this->allows($authUser, 'View:InboxMessage');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:InboxMessage');
    }

    public function update(Authenticatable $authUser, InboxMessage $inboxMessage): bool
    {
        return $this->allows($authUser, 'Update:InboxMessage');
    }

    public function delete(Authenticatable $authUser, InboxMessage $inboxMessage): bool
    {
        return $this->allows($authUser, 'Delete:InboxMessage');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:InboxMessage');
    }

    public function restore(Authenticatable $authUser, InboxMessage $inboxMessage): bool
    {
        return $this->allows($authUser, 'Restore:InboxMessage');
    }

    public function forceDelete(Authenticatable $authUser, InboxMessage $inboxMessage): bool
    {
        return $this->allows($authUser, 'ForceDelete:InboxMessage');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:InboxMessage');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:InboxMessage');
    }

    public function replicate(Authenticatable $authUser, InboxMessage $inboxMessage): bool
    {
        return $this->allows($authUser, 'Replicate:InboxMessage');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:InboxMessage');
    }
}
