<?php

declare(strict_types=1);

namespace Moox\UserDevice\Policies;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Moox\Core\Policies\BasePolicy;
use Moox\UserDevice\Support\UserDeviceAuthorization;

/**
 * User devices: Shield permissions via resolver + ownership domain rules.
 *
 * ViewAll / super_admin bypass ownership. create() stays denied (devices
 * are registered by the trust flow, not Filament create).
 */
class UserDevicePolicy extends BasePolicy
{
    public function viewAny(Authenticatable $user): bool
    {
        return UserDeviceAuthorization::canViewAny($user);
    }

    public function view(Authenticatable $user, Model $record): bool
    {
        if (UserDeviceAuthorization::canViewAll($user)) {
            return true;
        }

        if (UserDeviceAuthorization::allowOpsWithoutShield()) {
            return true;
        }

        return $this->allows($user, UserDeviceAuthorization::VIEW)
            && UserDeviceAuthorization::ownsRecord($user, $record);
    }

    public function create(Authenticatable $user): bool
    {
        return false;
    }

    public function update(Authenticatable $user, Model $record): bool
    {
        if (UserDeviceAuthorization::canViewAll($user)) {
            return true;
        }

        if (UserDeviceAuthorization::allowOpsWithoutShield()) {
            return true;
        }

        return $this->allows($user, UserDeviceAuthorization::UPDATE)
            && UserDeviceAuthorization::ownsRecord($user, $record);
    }

    public function delete(Authenticatable $user, Model $record): bool
    {
        if (UserDeviceAuthorization::canViewAll($user)) {
            return true;
        }

        if (UserDeviceAuthorization::allowOpsWithoutShield()) {
            return true;
        }

        return $this->allows($user, UserDeviceAuthorization::DELETE)
            && UserDeviceAuthorization::ownsRecord($user, $record);
    }

    public function deleteAny(Authenticatable $user): bool
    {
        if (UserDeviceAuthorization::allowOpsWithoutShield()) {
            return true;
        }

        return UserDeviceAuthorization::canViewAll($user);
    }
}
