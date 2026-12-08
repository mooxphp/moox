<?php

declare(strict_types=1);

namespace Moox\MailTesting\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\MailTesting\Models\MailTestingMessage;

class MailTestingMessagePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:MailTestingMessage');
    }

    public function view(Authenticatable $authUser, MailTestingMessage $mailTestingMessage): bool
    {
        return $this->allows($authUser, 'View:MailTestingMessage');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:MailTestingMessage');
    }

    public function update(Authenticatable $authUser, MailTestingMessage $mailTestingMessage): bool
    {
        return $this->allows($authUser, 'Update:MailTestingMessage');
    }

    public function delete(Authenticatable $authUser, MailTestingMessage $mailTestingMessage): bool
    {
        return $this->allows($authUser, 'Delete:MailTestingMessage');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:MailTestingMessage');
    }

    public function restore(Authenticatable $authUser, MailTestingMessage $mailTestingMessage): bool
    {
        return $this->allows($authUser, 'Restore:MailTestingMessage');
    }

    public function forceDelete(Authenticatable $authUser, MailTestingMessage $mailTestingMessage): bool
    {
        return $this->allows($authUser, 'ForceDelete:MailTestingMessage');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:MailTestingMessage');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:MailTestingMessage');
    }

    public function replicate(Authenticatable $authUser, MailTestingMessage $mailTestingMessage): bool
    {
        return $this->allows($authUser, 'Replicate:MailTestingMessage');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:MailTestingMessage');
    }
}
