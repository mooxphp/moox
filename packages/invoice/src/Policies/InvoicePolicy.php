<?php

declare(strict_types=1);

namespace Moox\Invoice\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Contracts\Auth\Authenticatable;
use Moox\Core\Policies\BasePolicy;
use Moox\Invoice\Models\Invoice;

class InvoicePolicy extends BasePolicy
{
    use HandlesAuthorization;

    public function viewAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ViewAny:Invoice');
    }

    public function view(Authenticatable $authUser, Invoice $invoice): bool
    {
        return $this->allows($authUser, 'View:Invoice');
    }

    public function create(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Create:Invoice');
    }

    public function update(Authenticatable $authUser, Invoice $invoice): bool
    {
        return $this->allows($authUser, 'Update:Invoice');
    }

    public function delete(Authenticatable $authUser, Invoice $invoice): bool
    {
        return $this->allows($authUser, 'Delete:Invoice');
    }

    public function deleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'DeleteAny:Invoice');
    }

    public function restore(Authenticatable $authUser, Invoice $invoice): bool
    {
        return $this->allows($authUser, 'Restore:Invoice');
    }

    public function forceDelete(Authenticatable $authUser, Invoice $invoice): bool
    {
        return $this->allows($authUser, 'ForceDelete:Invoice');
    }

    public function forceDeleteAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'ForceDeleteAny:Invoice');
    }

    public function restoreAny(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'RestoreAny:Invoice');
    }

    public function replicate(Authenticatable $authUser, Invoice $invoice): bool
    {
        return $this->allows($authUser, 'Replicate:Invoice');
    }

    public function reorder(Authenticatable $authUser): bool
    {
        return $this->allows($authUser, 'Reorder:Invoice');
    }
}
