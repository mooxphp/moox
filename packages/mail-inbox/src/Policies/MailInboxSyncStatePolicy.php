<?php

declare(strict_types=1);

namespace Moox\MailInbox\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\MailInbox\Models\MailInboxSyncState;

class MailInboxSyncStatePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:MailInboxSyncState');
    }

    public function view(Authenticatable $authUser, MailInboxSyncState $mailInboxSyncState): bool
    {
        return $this->allows($authUser, 'View:MailInboxSyncState');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:MailInboxSyncState');
    }

    public function update(Authenticatable $authUser, MailInboxSyncState $mailInboxSyncState): bool
    {
        return $this->allows($authUser, 'Update:MailInboxSyncState');
    }

    public function delete(Authenticatable $authUser, MailInboxSyncState $mailInboxSyncState): bool
    {
        return $this->allows($authUser, 'Delete:MailInboxSyncState');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:MailInboxSyncState');
    }

    public function restore(Authenticatable $authUser, MailInboxSyncState $mailInboxSyncState): bool
    {
        return $this->allows($authUser, 'Restore:MailInboxSyncState');
    }

    public function forceDelete(Authenticatable $authUser, MailInboxSyncState $mailInboxSyncState): bool
    {
        return $this->allows($authUser, 'ForceDelete:MailInboxSyncState');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:MailInboxSyncState');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:MailInboxSyncState');
    }

    public function replicate(Authenticatable $authUser, MailInboxSyncState $mailInboxSyncState): bool
    {
        return $this->allows($authUser, 'Replicate:MailInboxSyncState');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:MailInboxSyncState');
    }
}
