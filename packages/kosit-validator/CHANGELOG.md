# Changelog

## Unreleased

### Changed
- `extra.moox.stability` set from `dev` to `stable` so Split & Release publishes a stable tag (planned `5.2.0`) instead of a `*-beta` prerelease.

### Security

- Default KoSIT validator `1.6.2` -> `1.6.3`, fixing GHSA-hg2c-p2m3-q29m (unrestricted URI
  resolution in `STRICT_LOCAL` mode allowed remote stylesheet inclusion). New default SHA-256
  pin. Reinstall with `php artisan kosit:install --force` (and `php artisan config:cache` if
  your config is cached).

### Changed

- **Breaking:** validation reports and inputs are stored on a disk, relative to it, instead of as absolute `storage_path()` paths. Absolute paths pointed into release directories that zero-downtime deploys delete, so the report and download buttons returned 404 for every validation made before the latest deploy.
  - Config `output.path` is replaced by `output.disk` (`KOSIT_OUTPUT_DISK`, default `local`, must be a local driver), `output.directory` (`KOSIT_OUTPUT_DIRECTORY`, default `kosit-reports`) and `output.inputs_directory` (`KOSIT_INPUTS_DIRECTORY`, default `kosit-inputs`). `KOSIT_OUTPUT_PATH` and `KOSIT_REPORT_PATH` are no longer read.
  - New nullable column `kosit_validations.disk` (added to the create migration stub). `input_path`, `report_xml_path` and `report_html_path` are relative to that disk. Existing databases need a migration that adds the column and rewrites old rows; the package does not ship one.
  - `RecordKositValidation` stores the disk and the relative report paths, and copies the validated XML into an immutable, content-addressed snapshot `{inputs_directory}/{sha256}/{original filename}` (identical bytes share one copy). A pointer to the caller's file would show bytes that were never validated once that file is overwritten. A report path outside the disk, or a missing input, is stored as `null`.
  - `KositOutputPath` has `disk()`, `resolve(?string $subdirectory)` (absolute directory on the disk, created if missing, rejects empty and `..` segments) and `relative(?string $absolute)` (disk-relative path, or `null` when not on the disk).
  - `KositValidation::resolvedInputPath()`, `resolvedReportXmlPath()` and `resolvedReportHtmlPath()` return the absolute path when the file exists, otherwise `null`; a row without `disk` falls back to the configured output disk. `reportHtmlPath()` is removed.
  - The report controller, the view page and the report iframe use these methods. Buttons and the iframe show only when the file exists; the routes return 404 otherwise.
- `KositService::validate()` writes every run into its own new folder `{reportDirectory}/{ulid}/`. KoSIT names reports after the input file, so a second validation of the same file in the same directory overwrote the report of the first, and the older validation showed a report that was not its own. New `KositOutputPath::runDirectory(string $parentDirectory)`.
- Default XRechnung validator configuration `2026-01-31` -> `2026-08-31` (CEN Schematron
  1.3.16): CII-SR-465 / CII-SR-466 are raised from warning to error, CII-SR-475 / CII-SR-476
  are lowered to information. New default SHA-256 pin; the same reinstall applies.

- Models: `filename`, `result`, and `errors_count` accessors for config-driven relation tables.
- Assignments tab: label “Bezeichnung” / “Label”; View action instead of linking the invoice number.
- Assignments tab uses Moox Relations (`pivot_has_many` / `HasResourceRelations`); `getResourceName()` is `kosit-validator`. Removed hand-rolled `KositValidatablesRelationManager`.
### Changed

- Reduce cyclomatic complexity of `KositInstaller::install` by extracting
  backup, promote, rollback, and discard phases ([#16](https://github.com/mooxphp/kosit-validator/issues/16)).
  Checksum verification still runs in staging before any artefact is moved into
  its final location; behaviour is unchanged.

### Fixed

- Correct default SHA-256 pins for KoSIT validator `1.6.2` standalone JAR and
  XRechnung `3.0.2` / `2026-01-31` configuration zip so they match the live
  GitHub release assets (stale digests caused runtime `Installer checksum mismatch`
  during `KositService::validate()`).
- SonarQube line-length (120 cols) findings in installer checksum messages, default
  download URL test literals, `KositService::jarPath()`, and
  `InstallKositCommandTest` ([#15](https://github.com/mooxphp/kosit-validator/issues/15)).
  Long lines were wrapped or extracted into named constants/locals.
- Pint cannot enforce max line length (PHP-CS-Fixer has no such fixer), so
  120-col wraps stay manual.

- Slim down the default test harness ([#14](https://github.com/mooxphp/kosit-validator/issues/14)): `tests/TestCase.php` now only registers `CoreServiceProvider` + `KositValidatorServiceProvider` and the config Unit/most Feature tests need; the Filament admin panel, Livewire, and icon providers moved to an opt-in `tests/FilamentTestCase.php` used by `Feature/KositValidationResourceTest.php` and `Feature/KositReportControllerTest.php`.
- Defence-in-depth runtime integrity ([#12](https://github.com/mooxphp/kosit-validator/issues/12)): `validate()` checksum-verifies the XRechnung bundle and extracts it to a private temp directory before use; the validator JAR is hashed in memory and executed from a private temp copy to narrow verify→execute TOCTOU. Install now stores `{xrechnung_dir}/.xrechnung-bundle.zip`.
- Clarify SHA-256 checksum failure messages for install vs runtime validation contexts ([#11](https://github.com/mooxphp/kosit-validator/issues/11)).

We currently don't track other changes in this package. Please refer to the [Moox Monorepo](https://github.com/mooxphp/moox) for the latest changes.
