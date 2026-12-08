<?php

declare(strict_types=1);

namespace Moox\EBilling\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\EBilling\Models\EbillingDocument;

class EbillingDocumentPolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:EbillingDocument');
    }

    public function view(Authenticatable $authUser, EbillingDocument $ebillingDocument): bool
    {
        return $this->allows($authUser, 'View:EbillingDocument');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:EbillingDocument');
    }

    public function update(Authenticatable $authUser, EbillingDocument $ebillingDocument): bool
    {
        return $this->allows($authUser, 'Update:EbillingDocument');
    }

    public function delete(Authenticatable $authUser, EbillingDocument $ebillingDocument): bool
    {
        return $this->allows($authUser, 'Delete:EbillingDocument');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:EbillingDocument');
    }

    public function restore(Authenticatable $authUser, EbillingDocument $ebillingDocument): bool
    {
        return $this->allows($authUser, 'Restore:EbillingDocument');
    }

    public function forceDelete(Authenticatable $authUser, EbillingDocument $ebillingDocument): bool
    {
        return $this->allows($authUser, 'ForceDelete:EbillingDocument');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:EbillingDocument');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:EbillingDocument');
    }

    public function replicate(Authenticatable $authUser, EbillingDocument $ebillingDocument): bool
    {
        return $this->allows($authUser, 'Replicate:EbillingDocument');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:EbillingDocument');
    }
}
