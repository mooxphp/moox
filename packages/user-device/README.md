![Moox UserDevice](https://github.com/mooxphp/moox/raw/main/art/banner/user-device.jpg)

# Moox UserDevice

Moox User Device adds device tracking and a simple “confirm device by email” flow on top of Filament logins.

## Quick Installation

These two commmands are all you need to install the package:

```bash
composer require moox/user-device
php artisan user-device:install
```

Curious what the install command does? See manual installation below.

## What it does

<!--whatdoes-->

### Modes

| Config | Effect |
|--------|--------|
| `enabled=false` | No tracking / no sync middleware (resource stays visible) |
| `enabled=true`, `enforce_trust=true` (default) | Track + hard-block + trust mail until confirmed |
| `enabled=true`, `enforce_trust=false` | **Track only** — no login gate, no trust mail; new devices marked trusted |

### Outbound mail

The trust mail uses `USER_DEVICE_MAILER` when set, otherwise the application default mailer. `USER_DEVICE_MAIL_ENABLED=false` still records the device and sends nothing.

### User flow (secure mode: `enforce_trust=true`)

1. **User logs in**
   - A `user_devices` record is created/updated for the user + IP + user-agent.
   - If the record is **new**, the user receives an email with a **signed “Trust this device” link**.

2. **Device is untrusted (`whitelisted = false`)**
   - Panel access is blocked for **every** authenticated user (roles do not bypass the gate): logout + redirect to the **login screen** with a toast (check email / confirm device).
   - The user must click the **email trust link** before they can sign in.

3. **Trusting a device**
   - The signed link marks the device as `whitelisted = true`.
   - After that, the user can sign in and use Filament normally.

4. **Ops actions (Shield permissions / roles — UI only, not the login gate)**
   - Who may **list / trust / untrust / delete** devices in the Filament resource is controlled by Shield permissions (e.g. `ViewAll:UserDevice`) and roles.
   - That AuthZ does **not** skip device trust on login.

### Track-only mode (`enforce_trust=false`)

- Devices are still created/updated on login and linked to the session.
- No hard-block middleware; new-device email is still sent (notify-only, without trust CTA).
- New devices are stored as trusted (`whitelisted=true`).

### What the package ships

- **Model**
  - `Moox\UserDevice\Models\UserDevice` (stores device metadata, `whitelisted`, `ip_address`, …)

- **Tracking**
  - Listener: `Moox\UserDevice\Listeners\TrackUserDeviceOnLogin`
  - Service: `Moox\UserDevice\Services\UserDeviceTracker`
  - Middleware: `SyncDeviceIdToSessionRow` (when `enabled`)

- **Enforcement** (when `enforce_trust`)
  - Middleware: `Moox\UserDevice\Http\Middleware\EnsureTrustedDevice`
  - Panel integration: `UserDevicePlugin` registers middleware as **persistent auth middleware** (important for Livewire).
  - New-device mail with trust CTA

- **Trust flow**
  - Route: `GET /user-device/{panel}/devices/{device}/trust` (signed)
  - Controller: `Moox\UserDevice\Http\Controllers\TrustDeviceController`

- **Email**
  - Notification: `Moox\UserDevice\Notifications\NewDeviceNotification`
  - View: `resources/views/mail/new-device.blade.php`
  - Translations: `resources/lang/{de,en}/translations.php`

- **Filament UI**
  - Resource: `Moox\UserDevice\Resources\UserDeviceResource`
  - Page: `Moox\UserDevice\Resources\UserDeviceResource\Pages\ListPage`

### Configuration (config/user-device.php)

- `enabled` (bool): device tracking on login + session sync (default: false, env: `USER_DEVICE_ENABLED`). When false: no resource, no middleware.
- `enforce_trust` (bool): hard-block + trust CTA in mail (default: true, env: `USER_DEVICE_ENFORCE_TRUST`). New-device mail is sent whenever tracking is enabled.
- `trust_link_expires_minutes` (int): signed trust link expiry
- `scope_to_authenticated_user` (bool): always scope resource to the current user
- `allow_all_devices_without_shield` (bool): allow viewing all devices when `PermissionResolver::enforces()` is false
- `resource_panels` (array): panel IDs that get the devices resource when enabled (default: `['admin']`)
- `mail_logo_url` (string): logo URL or public path for the email

### Shield (Admin)

Permission strings go through `PermissionResolver` (`UserDevicePolicy` + `UserDeviceAuthorization`). “Is RBAC on?” uses `enforces()`, not Spatie Schema probes.

- `ViewAny:UserDevice` — Devices menu / list access
- `View` / `Update` / `Delete:UserDevice` — own device (scoped by `user_id` + `user_type`)
- `ViewAll:UserDevice` (custom) — see and manage **all** devices (ops / “finance admin”); also Shield `super_admin`
- Without `ViewAll`, the list is scoped to the authenticated user; with `ViewAll`, tabs and whitelist actions stay available.
- Without permission package, Default `allows()` grants ViewAll (no RBAC installed). With package, `ViewAll:UserDevice` or Shield `super_admin` is required.


### Notes

- For track and/or trust, load `UserDevicePlugin::make()` on the Filament panel.
- Example track-only: `USER_DEVICE_ENABLED=true` + `USER_DEVICE_ENFORCE_TRUST=false`.
- Production off: `USER_DEVICE_ENABLED=false` — nothing active, no devices menu.

<!--/whatdoes-->

## Manual Installation

Instead of using the install-command `php artisan user-device:install` you are able to install this package manually step by step:

```bash
// Publish and run the migrations:
php artisan vendor:publish --tag="user-device-migrations"
php artisan migrate

// Publish the config file with:
php artisan vendor:publish --tag="user-device-config"
```

## Changelog

Please see [CHANGELOG](CHANGELOG.md) for more information on what has changed recently.

## Security Vulnerabilities

Please review [our security policy](https://github.com/mooxphp/moox/security/policy) on how to report security vulnerabilities.

## Credits

-   [All Contributors](../../contributors)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
