# Changelog

All notable changes to `moox/verapdf` will be documented in this file.

## Unreleased

- `extra.moox.stability` set from `dev` to `stable` so Split & Release publishes a stable tag (planned `5.2.0`) instead of a `*-beta` prerelease.
- **Breaking:** validation reports and inputs are stored on a disk, relative to it, instead of as absolute `storage_path()` paths. Absolute paths pointed into release directories that zero-downtime deploys delete, so the report and download buttons returned 404 for every validation made before the latest deploy.
  - Config `output.path` is replaced by `output.disk` (`VERAPDF_OUTPUT_DISK`, default `local`, must be a local driver), `output.directory` (`VERAPDF_OUTPUT_DIRECTORY`, default `verapdf-reports`) and `output.inputs_directory` (`VERAPDF_INPUTS_DIRECTORY`, default `verapdf-inputs`). `VERAPDF_OUTPUT_PATH` is no longer read.
  - New nullable column `verapdf_validations.disk` (added to the create migration stub). `input_path`, `report_xml_path` and `report_html_path` are relative to that disk. Existing databases need a migration that adds the column and rewrites old rows; the package does not ship one.
  - `RecordVeraPdfValidation` stores the disk and the relative report paths, and copies the validated PDF into an immutable, content-addressed snapshot `{inputs_directory}/{sha256}/{original filename}` (identical bytes share one copy). A pointer to the caller's file would show bytes that were never validated once that file is overwritten. A report path outside the disk, or a missing input, is stored as `null`.
  - `VeraPdfOutputPath` has `disk()`, `resolve(?string $subdirectory)` (absolute directory on the disk, created if missing, rejects empty and `..` segments) and `relative(?string $absolute)` (disk-relative path, or `null` when not on the disk).
  - `VeraPdfValidation::resolvedInputPath()`, `resolvedReportXmlPath()` and `resolvedReportHtmlPath()` return the absolute path when the file exists, otherwise `null`; a row without `disk` falls back to the configured output disk. `reportHtmlPath()` is removed.
  - The report controller, the view page and the report iframe use these methods. Buttons and the iframe show only when the file exists; the routes return 404 otherwise.
- `VeraPdfService::validate()` writes every run into its own new folder `{reportDirectory}/{ulid}/`. Reports are named after the input file, so a second validation of the same file in the same directory overwrote the report of the first, and the older validation showed a report that was not its own. New `VeraPdfOutputPath::runDirectory(string $parentDirectory)`.

- Fix `veraPdfValidatables()` foreign key to `verapdf_validation_id` (Eloquent guessed `vera_pdf_validation_id`) so the Zuordnungen tab loads.
- Fix `VeraPdfValidation::getResourceName()` to `verapdf` so config-driven Zuordnungen (`verapdf.relations`) appear on the Filament resource.

- Models: `filename` and `result` accessors for config-driven relation tables.
- Filament: read-only `VeraPdfValidationResource` (list/view), report iframe + downloads, `VeraPdfPlugin`; MorphPivot registry wires `related_resource` for deep links from invoice tabs.

- Relations config: `verapdf_validatables` uses `pivot_has_many` / tab presentation; owner packages register `owner_types` at boot (e-billing registers `EbillingDocument`).

- Initial package: veraPDF install/validate/doctor, `VeraPdfService`, `VeraPdfResult`, audit model + morph pivot, Pest fixture tests.
