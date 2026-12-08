![Moox Permission](https://github.com/mooxphp/moox/raw/main/art/banner/permission.jpg)

# Moox Permission

Moox Permission is a thin layer around [Filament Shield](https://github.com/bezhanSalleh/filament-shield). It pulls in Shield via Composer, registers `SpatiePermissionResolver` for `moox/core`'s `PermissionResolver` contract, and provides a shared `DefaultPolicy` fallback when no dedicated policy exists.

## Installation

```bash
composer require moox/permission
php artisan moox:install
```

The installer publishes Shield/Spatie configuration, runs the permission migrations, and registers `FilamentShieldPlugin` in your panel (via `composer.json` → `extra.moox.install.plugins`).

Shield-specific setup (`shield:generate`, roles, super admin) stays in Shield itself — not in this package.

## Permission resolver

- Without this package, `moox/core` binds `DefaultPermissionResolver` (role checks allow).
- With this package installed, `SpatiePermissionResolver` replaces that binding and checks Spatie/Shield permissions.
- Package policies should extend `Moox\Core\Policies\BasePolicy` and call `$this->allows(...)`.

## Default Policy

`Moox\Permission\Policies\DefaultPolicy` remains available as a shared fallback class. Package resources should ship and register their own policies; Core no longer references this class.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
