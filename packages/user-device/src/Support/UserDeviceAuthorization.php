<?php

declare(strict_types=1);

namespace Moox\UserDevice\Support;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Moox\Core\Contracts\PermissionResolver;

/**
 * Shared AuthZ helpers for UserDevice policy + Filament resource scoping.
 *
 * - ViewAny / View / Update / Delete: standard Shield CRUD on UserDevice
 * - ViewAll:UserDevice: see and manage every device (ops / "finance admin")
 * - Without ViewAll: list/view/update only own devices (user_id + user_type)
 *
 * Permission strings go through PermissionResolver (no Spatie/Schema probes).
 */
final class UserDeviceAuthorization
{
    public const VIEW_ANY = 'ViewAny:UserDevice';

    public const VIEW = 'View:UserDevice';

    public const UPDATE = 'Update:UserDevice';

    public const DELETE = 'Delete:UserDevice';

    public const DELETE_ANY = 'DeleteAny:UserDevice';

    public const VIEW_ALL = 'ViewAll:UserDevice';

    public static function permissionSystemAvailable(): bool
    {
        return app(PermissionResolver::class)->enforces();
    }

    public static function can(?object $user, string $permission): bool
    {
        if (! $user instanceof Authenticatable) {
            return false;
        }

        return app(PermissionResolver::class)->allows($user, $permission);
    }

    public static function canViewAll(?object $user): bool
    {
        if ($user === null) {
            return false;
        }

        // Default resolver always allows strings — do not treat that as ViewAll.
        if (! self::permissionSystemAvailable()) {
            return false;
        }

        if (self::can($user, self::VIEW_ALL)) {
            return true;
        }

        if (! method_exists($user, 'hasRole')) {
            return false;
        }

        $roleName = (string) config('filament-shield.super_admin.name', 'super_admin');

        return (bool) $user->hasRole($roleName);
    }

    public static function ownsRecord(object $user, Model $record): bool
    {
        if (! method_exists($user, 'getAuthIdentifier')) {
            return false;
        }

        return ((string) $record->getAttribute('user_id') === (string) $user->getAuthIdentifier())
            && ((string) $record->getAttribute('user_type') === $user::class);
    }

    public static function allowOpsWithoutShield(): bool
    {
        return ! self::permissionSystemAvailable()
            && (bool) config('user-device.allow_all_devices_without_shield', false);
    }

    public static function canViewAny(?Authorizable $user): bool
    {
        if ($user === null) {
            return false;
        }

        // Without an enforcing resolver, keep previous behaviour (menu visible).
        if (! self::permissionSystemAvailable()) {
            return true;
        }

        return self::can($user, self::VIEW_ANY);
    }
}
