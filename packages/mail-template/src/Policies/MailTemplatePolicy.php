<?php

declare(strict_types=1);

namespace Moox\MailTemplate\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\MailTemplate\Models\MailTemplate;

class MailTemplatePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:MailTemplate');
    }

    public function view(Authenticatable $authUser, MailTemplate $mailTemplate): bool
    {
        return $this->allows($authUser, 'View:MailTemplate');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:MailTemplate');
    }

    public function update(Authenticatable $authUser, MailTemplate $mailTemplate): bool
    {
        return $this->allows($authUser, 'Update:MailTemplate');
    }

    public function delete(Authenticatable $authUser, MailTemplate $mailTemplate): bool
    {
        return $this->allows($authUser, 'Delete:MailTemplate');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:MailTemplate');
    }

    public function restore(Authenticatable $authUser, MailTemplate $mailTemplate): bool
    {
        return $this->allows($authUser, 'Restore:MailTemplate');
    }

    public function forceDelete(Authenticatable $authUser, MailTemplate $mailTemplate): bool
    {
        return $this->allows($authUser, 'ForceDelete:MailTemplate');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:MailTemplate');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:MailTemplate');
    }

    public function replicate(Authenticatable $authUser, MailTemplate $mailTemplate): bool
    {
        return $this->allows($authUser, 'Replicate:MailTemplate');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:MailTemplate');
    }
}
