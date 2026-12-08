![Moox Permission](https://github.com/mooxphp/moox/raw/main/art/banner/permission.jpg)

# Moox Permission

Moox Permission is a thin layer around [Filament Shield](https://github.com/bezhanSalleh/filament-shield) and [Spatie Laravel Permission](https://github.com/spatie/laravel-permission).

It:

- Registers `SpatiePermissionResolver` for the `Moox\Core\Contracts\PermissionResolver` contract
- Integrates Filament Shield (roles / permission sync UI)
- Keeps `DefaultPolicy` available as a legacy/shared fallback class

Core owns the abstraction; this package only supplies the Spatie-backed implementation.

## Installation

```bash
composer require moox/permission
php artisan moox:install
```

The installer publishes Shield/Spatie configuration, runs the permission migrations, and registers `FilamentShieldPlugin` in your panel (via `composer.json` → `extra.moox.install.plugins`).

Shield-specific setup (`shield:generate`, roles, super admin) stays in Shield itself — not in this package.

## Permission resolver

| App setup | Bound resolver | Role permission checks |
|-----------|----------------|------------------------|
| Only `moox/core` | `DefaultPermissionResolver` | Always allow |
| `moox/core` + `moox/permission` | `SpatiePermissionResolver` | Spatie / Shield via Laravel Gate |

`PermissionServiceProvider` registers the Spatie resolver with `singleton()`, which overrides Core’s `singletonIf()` default.

`SpatiePermissionResolver` calls `Gate::forUser($user)->allows($permission)`. Spatie’s `Gate::before` handles `checkPermissionTo` for permission **strings** (e.g. `ViewAny:Media`). That does **not** recurse into Moox model policies (those run for `Gate::allows('update', $model)`).

There is **no** fallback to the permissive default if Spatie/Gate denies or errors.

## Writing package policies

1. Keep the policy in the functional package (e.g. `moox/media`).
2. Extend `Moox\Core\Policies\BasePolicy`.
3. Use `$this->allows($user, 'Action:Model')` for Shield-style permission names.
4. Put domain checks (tenancy, `write_protected`, ownership) **before** `allows()`.
5. Do **not** require `moox/permission` in the package’s `composer.json` — only `moox/core`.

Example: `Moox\Media\Policies\MediaPolicy`.

### Migrated to BasePolicy (so far)

- `moox/media` — `MediaPolicy`, `MediaCollectionPolicy` (includes `write_protected` domain checks)
- `moox/invoice` — `InvoicePolicy`
- `moox/category` — `CategoryPolicy`
- `moox/page` — `PagePolicy`
- `moox/user` — `UserPolicy` (removed Spatie table / permission-exists probes)
- `moox/address` — `AddressPolicy`
- `moox/company` — `CompanyPolicy`
- `moox/contact` — `ContactPolicy`
- `moox/customer` — `CustomerPolicy`
- `moox/person` — `PersonPolicy`
- `moox/supplier` — `SupplierPolicy`
- `moox/department` — `DepartmentPolicy`, `DepartmentPersonPolicy`
- `moox/tag` — `TagPolicy`
- `moox/staff` — `StaffPolicy`

Still pending: remaining package policies (same mechanical change) and special cases such as `ScopePolicy`.

## Default Policy

`Moox\Permission\Policies\DefaultPolicy` remains in this package for legacy use. It extends `BasePolicy` and routes permission strings through `PermissionResolver` (no `class_exists` / DB probes). Method names (`view`, `edit`, `viewOwn`, …) are legacy; new Moox resources should ship their own policies with standard Laravel ability names and Shield keys (`ViewAny:Model`, …). Core does not import or register `DefaultPolicy`.

## Shield

- Moox packages ship and register their own policies.
- Shield manages / syncs permission names; it must not replace Moox policies.
- Permission name format follows Filament Shield config (typically `Action:Model`, pascal case).

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
