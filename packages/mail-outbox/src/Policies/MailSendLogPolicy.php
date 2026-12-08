<?php

declare(strict_types=1);

namespace Moox\MailOutbox\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\MailOutbox\Models\MailSendLog;

class MailSendLogPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:MailSendLog');
    }

    public function view(Authenticatable $authUser, MailSendLog $mailSendLog): bool
    {
        return $this->allows($authUser, 'View:MailSendLog');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:MailSendLog');
    }

    public function update(Authenticatable $authUser, MailSendLog $mailSendLog): bool
    {
        return $this->allows($authUser, 'Update:MailSendLog');
    }

    public function delete(Authenticatable $authUser, MailSendLog $mailSendLog): bool
    {
        return $this->allows($authUser, 'Delete:MailSendLog');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:MailSendLog');
    }

    public function restore(Authenticatable $authUser, MailSendLog $mailSendLog): bool
    {
        return $this->allows($authUser, 'Restore:MailSendLog');
    }

    public function forceDelete(Authenticatable $authUser, MailSendLog $mailSendLog): bool
    {
        return $this->allows($authUser, 'ForceDelete:MailSendLog');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:MailSendLog');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:MailSendLog');
    }

    public function replicate(Authenticatable $authUser, MailSendLog $mailSendLog): bool
    {
        return $this->allows($authUser, 'Replicate:MailSendLog');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:MailSendLog');
    }
}
