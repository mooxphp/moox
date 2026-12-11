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

`php artisan moox:install` runs two Permission installers:

| Type | Priority | What it does |
|------|----------|----------------|
| `permission-setup` | 15 | Publish `filament-shield` + Spatie config/migrations, migrate permission tables |
| `permission-shield` | 110 | Optional `shield:generate --all --option=permissions` (DB only, **no policy files**) → **required** `shield:super-admin` |

Filament users are **not** created here — use Core’s `filament-user` installer (priority 105, after plugins). Run that first when the auth model has no users, then `permission-shield`.

Shield Artisan steps run in a **fresh PHP subprocess** (`Moox\Core\Installer\Support\ArtisanSubprocess`) so panel provider edits from PluginInstaller in the same `moox:install` run are loaded. Interactive prompts use TTY when available.

`FilamentShieldPlugin` is registered via `composer.json` → `extra.moox.install.plugins`.

Moox packages ship their own policies — Shield must only write permission **rows**, never generate policy classes into the app.

## Permission resolver

| App setup | Bound resolver | `enforces()` | Role permission checks |
|-----------|----------------|--------------|------------------------|
| Only `moox/core` | `DefaultPermissionResolver` | `false` | Always allow |
| `moox/core` + `moox/permission` | `SpatiePermissionResolver` | `true` | Spatie / Shield via Laravel Gate |

`PermissionServiceProvider` registers the Spatie resolver with `singleton()`, which overrides Core’s `singletonIf()` default.

`SpatiePermissionResolver` calls `Gate::forUser($user)->allows($permission)`. Spatie’s `Gate::before` handles `checkPermissionTo` for permission **strings** (e.g. `ViewAny:Media`). That does **not** recurse into Moox model policies (those run for `Gate::allows('update', $model)`).

There is **no** fallback to the permissive default if Spatie/Gate denies or errors (exceptions propagate; deny stays deny).

### Binding order

1. `moox/permission` `singleton(PermissionResolver)` → Spatie resolver  
2. `moox/core` `singletonIf(PermissionResolver)` → Default only if nothing bound yet  

Either boot order works: Permission first keeps Spatie; Core first then Permission overrides with Spatie. Custom apps may `singleton()` / `instance()` their own resolver.

Packages that need “is RBAC on?” (scopes, user-device) call `PermissionResolver::enforces()` — never Spatie `class_exists` / Schema probes.

## Writing package policies

1. Keep the policy in the functional package (e.g. `moox/media`).
2. Extend `Moox\Core\Policies\BasePolicy`.
3. Use `$this->allows($user, 'Action:Model')` for Shield-style permission names.
4. Put domain checks (tenancy, `write_protected`, ownership) **before** `allows()`.
5. Do **not** require `moox/permission` in the package’s `composer.json` — only `moox/core`.

Example: `Moox\Media\Policies\MediaPolicy`.

### Migrated to BasePolicy

Mechanical `$user->can('Action:Model')` → `$this->allows()` is done for package auth policies, including:

- `moox/media` — `MediaPolicy`, `MediaCollectionPolicy` (includes `write_protected` domain checks)
- CRM / content: address, company, contact, customer, person, supplier, department, tag, staff, category, page, invoice, user, product, productcategory, organization, localization, …
- Jobs, mail-*, communication, connect, data (static*), e-billing, audit `ActivityPolicy`, block-editor `TemplatePolicy`, transform, prompts, validators, login-link, …

Special cases (domain rules + `enforces()`):

- `moox/scopes` — `ScopePolicy`: when enforcing, only Shield `super_admin`
- `moox/user-device` — `UserDevicePolicy` + `UserDeviceAuthorization`: ownership + `ViewAll:UserDevice` / super_admin
- Without permission package: Default allows (including Impersonate / ViewAll / admin pages); with package: real checks

Non-policy call sites that check Shield **strings** also use `PermissionResolver::allows()` (not `$user->can('Action:…')`):

- Filament pages: `MailTestingPage`, `RunCommandPage`
- `moox/impersonate` — `ImpersonateAction::userMay()`

Gate checks with a **model** (`$user->can('update', $record)`) stay as-is — they hit the package policy, which already uses the resolver.

Note: `moox/audit` `Support\AuditPolicy` is retention config, not Laravel auth — leave unchanged.

## Default Policy

`Moox\Permission\Policies\DefaultPolicy` remains in this package for legacy use. It extends `BasePolicy` and routes permission strings through `PermissionResolver` (no `class_exists` / DB probes). Method names (`view`, `edit`, `viewOwn`, …) are legacy; new Moox resources should ship their own policies with standard Laravel ability names and Shield keys (`ViewAny:Model`, …). Core does not import or register `DefaultPolicy`.

## Shield

- Moox packages ship and register their own policies.
- Shield manages / syncs permission names; it must not replace Moox policies.
- Permission name format follows Filament Shield config (typically `Action:Model`, pascal case).

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
