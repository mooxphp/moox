---
status: accepted
---

# Mixed review workspace and leave-edit pipeline

## Context

Invoice review split **value correction** (restoring parsed fields to what the source document says) from **customer attribution** (binding the document to a customer). Separate admin actions for set-attribution, re-match, and regenerate/revalidate multiplied entry points and made it unclear when the artifact was stale relative to review changes.

Product decisions in [#40](https://github.com/mooxphp/e-billing/issues/40) (amendment), [#47](https://github.com/mooxphp/e-billing/issues/47), and [#48](https://github.com/mooxphp/e-billing/issues/48) supersede the standalone attribution UI from [#27](https://github.com/mooxphp/e-billing/issues/27). Domain rules from #27 remain: `attribution_source` distinguishes auto vs manual, and rematch must not silently overwrite a manual attribution.

## Decision

### Mixed review workspace

One **edit mode** on the existing invoice admin document view combines:

- **Value corrections** on the configured **correctable** field set (per-field save, append-only correction records — [#45](https://github.com/mooxphp/e-billing/issues/45) / [#47](https://github.com/mooxphp/e-billing/issues/47)).
- **Customer attribution** on the same surface (searchable customer control; sets `attribution_source = manual` when the operator chooses a customer).

There is no separate attribution-only screen and no parallel edit flow.

### Master-data pickers (document-only)

For fields in the configured **cross-checked** set (same catalogue as corroboration / divergence — not a second list), the editor offers a searchable dropdown of master-data / bound data-package options **scoped to the currently attributed customer**, plus:

- **Default (permissive):** free text on the **document** when the value is not in that list.
- **Strict (later config):** select-only — free text disabled for that set and for the customer control.

Review **never writes master data**. Free entry and select-only only constrain what is stored on the document.

### Customer change mid-edit

When the attributed customer changes while still editing:

- Field values already on the document are **kept**.
- Master-data dropdown options **re-scope** to the new customer immediately.
- Values absent from the new customer’s master data are **flagged** (not auto-cleared, not written into master data).

### Per-field save vs leave-edit pipeline

- **Per-field saves** persist value corrections only; they do **not** rematch, regenerate, or revalidate.
- **Confirmed leave-edit** is the single reviewer-facing trigger for: rematch (manual attribution preserved) → regenerate via the existing idempotent path when needed → revalidate (existing validation job path). The reviewer is warned before this runs.
- Durable **Validating… / done / failed** status appears on the invoice admin surface; an actor notification on completion is allowed in addition to that status.
- Standalone set-attribution, re-match, and regenerate/revalidate admin actions are **retired** when this ships.

### Stale-artifact approval invariant

Approval remains refused while the artifact predates the most recent correction, while the leave-edit pipeline is in progress, or after a failed re-validation. Approval itself never starts regeneration.

### Semantics that stay

- Value correction still restores what the **source document** says — it does not align the document to master data to hide a divergence.
- Master-data divergence reporting stays separate ([ADR 0002](0002-reports-live-in-the-package-that-owns-their-data.md)).
- Manual `attribution_source` still survives rematch overwrite, including rematch started by leave-edit.

## Considered options

- **(a) Keep separate attribution and re-match buttons.** Rejected: duplicate entry points and unclear staleness relative to field corrections ([#47](https://github.com/mooxphp/e-billing/issues/47)).
- **(b) Auto-rematch on every field save.** Rejected: thrashing and unpredictable approval gates; #27 required an explicit human rematch trigger — leave-edit is that trigger ([#48](https://github.com/mooxphp/e-billing/issues/48)).
- **(c) Free entry writes master data from review.** Rejected: blurs document truth vs CRM stewardship; destroys a clean divergence baseline ([#40](https://github.com/mooxphp/e-billing/issues/40) out of scope).
- **(d) Keep a separate regenerate button alongside leave-edit.** Rejected: two contracts for the same downstream work.

## Consequences

- Operators get one mental model: edit fields and customer together, save fields incrementally, confirm once to refresh match and artifacts.
- Implementers must wire leave-edit to the existing rematch / generate / validate paths rather than inventing a second pipeline.
- Hosts must not expect master-data CRUD from review; CRM gaps stay on the divergence report and owning resources.
- Strict select-only is a config upgrade without changing workspace shape.
- Tests should assert: per-field save does not enqueue the full pipeline; leave-edit does; approval stays blocked under stale / in-progress / failed validation; manual attribution survives rematch.

## Addendum (2026-09-30): implementation decisions

Decisions taken while implementing [#47](https://github.com/mooxphp/e-billing/issues/47).

### Every row resolves to an edit or a reason

Each row of the document view resolves through `ReviewFieldCatalog` (row keys `invoice:{field}`, `notes:{index}`, `line:{lineId}:{field}`) to an edit or a visible, translated reason (`e-billing::fields.review_not_editable.*`: `not_configured`, `not_audited`, `unknown_key`, `unknown_field`, `no_charge_row`, `document_level`, `not_classifiable`, `derived_from_lines`). No row silently lacks a control.

- Addresses (buyer, seller, delivery, line delivery) and bank accounts edit in one slide-over but record **one correction per changed sub-field** (`CorrectFieldValueAction::executeMany()`), so the correction data stays per field.
- Header charges and line surcharges edit the **existing** allowance/charge row (`amount`, `percentage`, `reason_text`). A missing row is **not creatable** for now (`no_charge_row` is shown); adding allowance/charge rows is out of scope.
- The purchase orders note of a multi-order invoice (BT-22, key `purchase_orders`) is derived from the line order numbers: shown read-only with `derived_from_lines`; the reviewer corrects the line orders.
- A line's `vat_category` is document-level: shown with the `document_level` reason.
- `document_type` is a classification, not a value correction: it switches between the configured types through `ClassifyDocumentTypeAction` (ADR 0011); other types show `not_classifiable`.

### Value correction may create a fixed set of keys

This amends [#45](https://github.com/mooxphp/e-billing/issues/45)'s "a correction never adds keys". The parser leaves some JSON sub-keys out when the source has nothing to read (contact details, the consignee, payment means detail), and the reviewer must be able to supply them. `CorrectFieldValueAction` may therefore create the keys in `CREATABLE_KEYS` only: seller/buyer contact name/phone/email, delivery name and address parts, `payment_means` code and the first bank account's `iban` / `bic` / `bank_name`, and the first preceding invoice's number/date. The recorded parsed value is `null`. Any other unknown key is still refused. JSON sub-keys of one column are written together, and a value a JSON value object would drop is refused rather than silently lost.

### One catalogue for cross-checked fields

The "cross-checked set" of this ADR is `e-billing.cross_checked`: `fields` maps a field to the matched record (`customer` or `company`) and either an `attribute` or its `addresses` in the buyer or delivery corroboration roles; `strict` (default `false`) switches from datalist suggestions plus free text to select-only. `CrossCheckedFields` scopes options to the attributed customer; addresses use an "Address from master data" picker that fills the parts. Values not in the attributed customer's master data are flagged in edit mode, never cleared; review never writes master data. The divergence report ([#46](https://github.com/mooxphp/e-billing/issues/46)) is meant to derive from the same mapping so there is one list, not two.

### Delivery recipient is a reviewer-set document value

The delivery recipient is `buyer.contact.email` (BT-58), which the parser never fills, so a value there is always the reviewer's. `EbillingDocument::recipientEmail()` returns it, else the inbox To address.

- Mail-sourced documents: setting it is a value correction (`SetRecipientEmailAction`).
- Other sources (manual upload): there is no mail to have read it from, so it is not a parser mistake. The action writes the value and logs an audited `recipient_set` activity, which keeps it out of parser-feedback data.
- `ConfigurableDeliveryRecipientResolver` gains the strategy `document` (only the document's address); `inbox_to` prefers the document's address when set. `InvoiceFieldValidator` treats a set document recipient as present.
- The recipient is also the XML's buyer electronic address (BT-49): `GenerateArtifactJob` passes `recipientEmail()` to `ZugferdInvoiceAdapter`, so a changed recipient reaches the XML through the leave-edit regeneration.

### Leave-edit pipeline and approval block (#48, phase 1)

Confirmed leave-edit runs `LeaveEditAction` (replaces `RematchAttributionAction`), for pending documents only and refused while the pipeline runs (row lock).

- It always re-runs matching and field checks synchronously (`review_status` reset to `parser_created`, then `InvoiceFieldValidator::validate()`; manual attribution preserved), so fixed master data is picked up.
- Only when `EbillingDocument::hasReviewChangesSinceArtifact()` it sets `gateway_status = generating` and dispatches `GenerateArtifactJob`. That path is idempotent: it reads the corrected Invoice rows, overwrites the same storage paths, then runs `ValidateArtifactJob`. Per-field saves never start the pipeline.
- `ebilling_documents.review_changed_at` is stamped by `markReviewChanged()` in the four reviewer acts (`CorrectFieldValueAction`, `ClassifyDocumentTypeAction`, `SetRecipientEmailAction` on the `recipient_set` path, `SetInvoiceAttributionAction` only on an actual change). `hasReviewChangesSinceArtifact()` compares it with `processed_at`. This is an interim stand-in until the record files of [#86](https://github.com/mooxphp/e-billing/issues/86) carry the generation time; it is safe because edits are refused while the pipeline runs (`Approval\DocumentEditGuard`, also behind `ReviewWorkspace::isAvailable()`).
- `AutoApproveEvaluator` fails with `review_changed` whenever `review_changed_at` is set: a reviewer-changed document is approved by a human who has seen the re-validation result.
- `DocumentApprovalGuard::blockReason()` returns a code (`not_pending`, `pipeline_running`, `artifact_failed`, `artifact_not_validated`, `must_field_missing`, `human_review_required`, `credit_note_negative_total`, checked in this order; see the ADR 0005 amendment) or `null`.

Approve is still **hidden while editing**, so an approval never skips the re-check that leave-edit runs. Outside edit mode it is shown for every pending document and disabled with the block reason as tooltip; the status banner repeats the reason and shows `generating` / `validating`, and the page polls only while the pipeline runs. Edit mode exists only while the approval status is `pending`, the pipeline is idle and moox/audit auditing is available.

**Amendment ([#109](https://github.com/mooxphp/e-billing/issues/109)):** no approval status yet counts like `pending` for edit mode, value corrections, the recipient and leave-edit, as long as its artifact is not deliverable and the document has no delivery attempt (with `approval.required` off every document has no approval status, and a deliverable one may be dispatched any moment). A document whose artifact failed validation never enters approval, and that is exactly when a correction is needed. Leaving edit mode regenerates and revalidates it; a passing validation initializes approval to `pending` as usual. Approved and rejected documents stay locked.

Known follow-up (phase 2, after #86): the stale-artifact approval block comparing `review_changed_at` with the transmitted record file's `updated_at`. Until then approval is blocked by the running pipeline and by failed validation, not by staleness alone.
