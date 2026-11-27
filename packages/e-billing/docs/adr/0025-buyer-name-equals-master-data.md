---
status: accepted
date: 2026-11-26
---

# The buyer name must equal the master-data name

## Context

After the resolver has matched the buyer by customer number (ADR 0020), `AttributionCorroborator` checks the printed buyer name (BT-44) against the matched master data. Until now `corroborateName()` called the name corroborated as soon as it shared one significant token with the buyer's name or an alternative name (#108).

That rule only catches total strangeness. A parser that takes a number printed beside the name into the name ("Muster Apparatebau GmbH & Co. KG 12345") still shares every word with the master-data name, so the field was `db_validated` and the document was approved automatically with a wrong BT-44 in the XML.

## Decision

`corroborateName()` is replaced by `AttributionCorroborator::nameDivergence(?string $invoiceName, BuyerMasterData $buyer): ?array`.

- **Exact comparison.** The result is `null` (no divergence) when the buyer name equals one of the candidates word for word. Names are lowercased and ASCII-transliterated, punctuation and spacing are ignored, and trailing legal-form words are ignored. The short-name fallback comparison of #108 now applies to every name.
- **Candidates.** The buyer's `name`, its `alternativeNames`, and for each billing address its `name` alone and `name` followed by `line2`.
- **Divergence reasons.** First, if the name broke off (next item), the result is `['reason' => 'name_incomplete', 'printed' => <ending>]`. Otherwise, if the invoice name contains a digit run that no candidate contains, or that equals the buyer's customer number (`BuyerMasterData::customerNumber`), the result is `['reason' => 'name_contains_unknown_number', 'printed' => <digits>]`. The customer-number case applies even when a master-data name contains that number, unless the whole name already equals a candidate (that check runs first). Any other difference is `['reason' => 'name_differs_from_master_data', 'expected' => <first candidate>]`; when the buyer has no master-data names at all, `expected` is omitted.
- **Broken-off names.** Before the comparison, `nameDivergence()` checks whether the name ends mid-phrase: its last word is in `e-billing.corroboration.name_incomplete_endings` (package default `['and', 'of', 'for', 'the', '&', '+']`, compared case-insensitively) or it ends in a hyphen. The result is `['reason' => 'name_incomplete', 'printed' => <ending>]`, whatever master data holds, because master data may contain the same cut name. A host adds the words of its own language.
- **Review.** `InvoiceFieldValidator` marks `customer_name` as `needs_review` with that reason (and `printed` or `expected`). `customer_name` is a must field, so the status blocks automatic approval; a reviewer can still confirm manually. A match stays `db_validated`.
- **Hints.** New lang keys `hint_review_name_differs_from_master_data` (`:expected`) and `hint_review_name_contains_unknown_number` (`:printed`) and `hint_review_name_incomplete` (`:printed`) in `resources/lang/{de,en}/fields.php`, rendered by `InvoiceFieldLabels::hint()`. Without an `expected` value the hint falls back to the general `hint_review_customer_name` text.
- **Consignee unchanged.** The consignee name check (`corroborateConsignee()`, ADR 0023) keeps its token-overlap rule.

## Considered options

- **Keep token overlap.** Rejected: a name with an appended number shares all its words and passes.
- **Token overlap plus a digit check only.** Rejected: it catches one known symptom. Other additions (a department, a second company name) would still pass.
- **Exact comparison.** Chosen: the check then states what the buyer party in the XML should be, and every deviation is visible to a reviewer.

## Consequences

- More documents go to review where the printed name legitimately differs from master data (abbreviations, a typo in the master data). On a local sample of 111 invoices, 5 differed. A reviewer confirms them manually; a fix in the master data removes the review for later documents.
- A name that took in a number is named in the hint, so the cause is visible.
- The consignee check keeps token overlap, because a consignee name often is a site or a department of the buyer.
- Documents already approved are not revalidated.
- Replaces the token-overlap rule (#108) for the buyer's own BT-44 wherever other docs describe it; the rule for the consignee stays (ADR 0023).
- A name that broke off is reviewed even when master data holds the identical cut name, so a cut name in master data is not silently accepted. A legitimate name that ends in a configured word needs a reviewer's manual confirmation, or the word removed from `name_incomplete_endings`.
- **Known limitation:** billing-address names count as candidates. They are usually the same source the document was printed from, so the exact check then confirms that the document was read faithfully, not that the master data itself is correct.
