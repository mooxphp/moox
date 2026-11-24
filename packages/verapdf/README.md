![Moox VeraPdf](https://github.com/mooxphp/moox/raw/main/art/banner/record.jpg)

# Moox VeraPdf

veraPDF CLI wrapper for PDF/A-3 validation. The package headless-installs the official greenfield veraPDF distribution, runs the launcher against a PDF, persists audit rows on `verapdf_validations`, and optionally links validations to domain owners via `verapdf_validatables`.


## Filament

Register `VeraPdfPlugin` on the admin panel for the read-only validations list/view (reports + downloads). Invoice detail deep-links via `RelatedModelUrlResolver` when the plugin is present.

## Features

- veraPDF greenfield install (`verapdf:install`, `--force`) via IzPack headless auto-install (CLI pack only; no GUI)
- Health checks (`verapdf:doctor`) and CLI validation (`verapdf:validate`)
- Programmatic validation via `VeraPdfService` and structured `VeraPdfResult` (MRR XML parsing)
- `RecordVeraPdfValidation` action for audit persistence
- Morph pivot `verapdf_validatables` (UUID owners) for optional multi-owner linking
- Moox-standard layout: config, two stub migrations, `resources/lang` (EN/DE)

## Responsibility Boundaries

- `moox/verapdf` owns veraPDF installation, PDF/A-3 validation, report output paths, and validation audit persistence.
- Owner packages are external; register allowed types under `verapdf.relations.verapdf_validatables.owner_types` when wiring morph history.
- This package stays generic — no e-billing or host-app knowledge.

## Requirements

| Requirement | Purpose |
|-------------|---------|
| `moox/core` | Base model, Moox installer, morph pivot registry |
| Java runtime | Headless IzPack install and veraPDF launcher (`VERAPDF_JAVA_BINARY`, default `java`) |

### Server prerequisites (headless)

Deploy on a server with a **JRE only** — no desktop/X11 packages required.

| Prerequisite | Notes |
|--------------|-------|
| Java **8, 11, 17, or 21** | Prefer a headless JRE on Ubuntu: `sudo apt install default-jre-headless` (or Temurin 17 JRE) |
| No GUI/X11 | `verapdf:install` runs IzPack automated mode with `-Djava.awt.headless=true` and selects the **veraPDF CLI** pack only (GUI/documentation/plugins excluded) |

```bash
# Headless install (CLI pack only)
php artisan verapdf:install

# Confirm Java + CLI launcher + bin/*cli*.jar
php artisan verapdf:doctor

# Smoke-test PDF/A-3 validation
php artisan verapdf:validate /absolute/path/to/file.pdf
```

The auto-install stub matches the pinned greenfield installer **1.30.1+** pack list (`veraPDF CLI` / `veraPDF GUI`). Do not point `VERAPDF_DOWNLOAD_URL` at a pre-1.30 zip without updating `resources/install/auto-install.xml.stub`.

## Installation

```bash
composer require moox/verapdf
php artisan moox:install
```

Install veraPDF artefacts (CLI pack only; safe on headless servers):

```bash
php artisan verapdf:install
```

### Installer integrity

`verapdf:install` verifies the downloaded greenfield zip against a **pinned SHA-256** (`verapdf.installer.sha256` / `VERAPDF_INSTALLER_SHA256`) before extraction, and rejects archive entries that resolve outside the extract directory (zip-slip). A mismatch or unsafe entry aborts with a clear error and does **not** wipe an existing install (even with `--force`).

When bumping the pinned veraPDF version, update `installer.version`, `installer.download_url`, and `installer.sha256` together. How to recompute the digest is documented in [SECURITY.md](SECURITY.md).

Verify Java, CLI launcher, CLI jar, and report directory writability:

```bash
php artisan verapdf:doctor
```

Optionally publish configuration and migrations:

```bash
php artisan vendor:publish --tag=verapdf-config --force
php artisan vendor:publish --tag=verapdf-migrations --force
php artisan config:clear
```

## Usage

### Environment variables

| Variable | Config key | Purpose |
|----------|------------|---------|
| `VERAPDF_BASE_PATH` | `base_path` | Root for veraPDF install (default `storage/app/private/verapdf`) |
| `VERAPDF_VERSION` | `installer.version` | Installer version label |
| `VERAPDF_DOWNLOAD_URL` | `installer.download_url` | Greenfield installer zip URL |
| `VERAPDF_INSTALLER_SHA256` | `installer.sha256` | Pinned SHA-256 of that zip (required) |
| `VERAPDF_JAVA_BINARY` | `java_binary` | Java executable (default `java`) |
| `VERAPDF_FLAVOUR` | `flavour` | PDF/A flavour code (default `3b`) |
| `VERAPDF_OUTPUT_DISK` | `output.disk` | Filesystem disk for reports and input snapshots (default `local`; must be a local driver) |
| `VERAPDF_OUTPUT_DIRECTORY` | `output.directory` | Report directory on that disk (default `verapdf-reports`) |
| `VERAPDF_INPUTS_DIRECTORY` | `output.inputs_directory` | Input snapshot directory on that disk (default `verapdf-inputs`) |

`VERAPDF_OUTPUT_PATH` is no longer read. Reports and input snapshots live on a disk, not under an absolute path, so they survive deploys that replace the application directory (for example zero-downtime releases). The disk must use a local driver, because veraPDF needs real filesystem paths.

`VeraPdfOutputPath` has four methods:

| Method | Description |
|--------|-------------|
| `disk()` | The configured output disk (`output.disk`) |
| `resolve(?string $subdirectory)` | Absolute directory under `output.directory` on the disk; creates it if missing and optionally appends a subdirectory. Rejects an empty or `..` segment |
| `runDirectory(string $parentDirectory)` | A new `{ulid}` folder inside the given directory, created on disk. `VeraPdfService::validate()` writes each run there, so reports of the same file never overwrite each other |
| `relative(?string $absolute)` | The path relative to the disk root, or `null` when the path is not on the disk |

### Persistence and resolution

`RecordVeraPdfValidation` stores the disk name in `disk` and the report paths relative to that disk. It also copies the validated PDF into an immutable, content-addressed snapshot, `{inputs_directory}/{sha256}/{original filename}`, and stores that path in `input_path`. Identical bytes share one copy. A caller's file can be overwritten later (e-billing rewrites an artifact in place when a document that is not yet sent is regenerated), so the validation points at its own copy, never at the caller's file.

A report path outside the disk, or an input file that does not exist, is stored as `null`.

To read a file, use the model methods, not the stored paths:

- `resolvedInputPath()`, `resolvedReportXmlPath()` and `resolvedReportHtmlPath()` on `VeraPdfValidation` return the absolute path when the file exists, otherwise `null`.
- A row without `disk` (created before the column existed) falls back to the configured output disk.
- `reportHtmlPath()` is removed; use `resolvedReportHtmlPath()`.

The report controller, the Filament view page and the report iframe use these methods. The report and download buttons and the iframe appear only when the file exists, and the report routes return 404 otherwise.

### CLI validation

```bash
php artisan verapdf:validate /absolute/path/to/file.pdf
```

Requires a prior `verapdf:install`. Always persists via `RecordVeraPdfValidation` and prints the validation ID.

### Programmatic validation

```php
use Moox\VeraPdf\Services\VeraPdfService;
use Moox\VeraPdf\Actions\RecordVeraPdfValidation;
use Moox\VeraPdf\Support\VeraPdfOutputPath;

$reportDir = VeraPdfOutputPath::resolve('2026-07-17'); // absolute directory; each run gets its own subfolder
$result = app(VeraPdfService::class)->validate('/path/to/file.pdf', $reportDir);
$validation = app(RecordVeraPdfValidation::class)($result);

if (! app(VeraPdfService::class)->isInstalled()) {
    // degrade gracefully — run verapdf:install
}
```

## Database schema

### `verapdf_validations`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `disk` | string nullable | Disk that holds the paths below; `null` falls back to `output.disk` |
| `input_path` | string(1024) nullable | Snapshot of the validated PDF, relative to `disk` |
| `passed` | boolean | From report `isCompliant` / exit code |
| `errors` | json nullable | Normalized validation messages |
| `report_xml_path` | string(1024) nullable | Relative to `disk` |
| `report_html_path` | string(1024) nullable | Relative to `disk` |
| `validated_at` | timestamp | |
| `created_at`, `updated_at` | timestamps | |
| `scope` | string nullable, indexed | Reserved |

### `verapdf_validatables`

| Column | Type | Notes |
|--------|------|-------|
| `id` | bigint PK | |
| `validatable_type`, `validatable_id` | uuid morph | Owner |
| `verapdf_validation_id` | foreignId | Cascade delete |
| `created_at`, `updated_at` | timestamps | |
| `scope` | string nullable, indexed | Reserved |

## Public API

| Kind | FQCN |
|------|------|
| Service | `Moox\VeraPdf\Services\VeraPdfService` |
| Result DTO | `Moox\VeraPdf\DTOs\VeraPdfResult` |
| Record action | `Moox\VeraPdf\Actions\RecordVeraPdfValidation` |
| Output path | `Moox\VeraPdf\Support\VeraPdfOutputPath` |
| Relation config | `Moox\VeraPdf\Support\VeraPdfRelationConfig` |

### Artisan commands

| Command | Options | Description |
|---------|---------|-------------|
| `verapdf:install` | `--force` | Download and headless-install veraPDF (CLI pack only) |
| `verapdf:validate` | `{path}` | Validate PDF, persist audit row |
| `verapdf:doctor` | — | Check Java, CLI launcher/jar, writable output path |

## Running tests

From the package directory:

```bash
composer test
```

Or from the monorepo root:

```bash
php vendor/bin/pest --configuration=packages/verapdf/phpunit.xml packages/verapdf/tests/Unit packages/verapdf/tests/Feature
```

Parsing tests use XML fixtures and do not require a live JVM.

## License

The MIT License (MIT). Please see [our license and copyright information](https://github.com/mooxphp/moox/blob/main/LICENSE.md) for more information.
