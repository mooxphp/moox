<?php

declare(strict_types=1);

namespace Moox\EBilling\Support;

use Illuminate\Support\Str;
use Moox\EBilling\Data\BuyerMasterData;
use Moox\EBilling\Data\BuyerMasterDataAddress;
use Moox\EBilling\Services\InvoiceFieldValidator;
use Moox\Invoice\Support\En16931\Address as InvoiceAddress;
use Moox\Invoice\Support\En16931\Party;

/**
 * Corroborates the matched {@see BuyerMasterData} against buyer name, VAT, country and address.
 *
 * Never clears or rewrites attribution — only produces field-validation verdicts.
 * No public seam — only {@see InvoiceFieldValidator} calls this.
 *
 * @phpstan-type AddressDivergence array{city?: string, additional_lines?: string}
 * @phpstan-type AddressMatch array{exists: bool, matched_id: string, divergence?: AddressDivergence}
 * @phpstan-type NameDivergence array{reason: string, printed?: string, expected?: string}
 */
final class AttributionCorroborator
{
    /**
     * How the buyer name differs from master data; null when it equals one of the buyer's names: the name, the
     * alternative names, or the name kept on a billing address, alone or followed by its additional line. Names are
     * compared word for word, ignoring case, punctuation, spacing, transliteration and a trailing legal form.
     * Sharing a word is not enough: a name that took in a number printed beside it ("… GmbH & Co. KG 7750") shares
     * all of its words. A number no candidate contains, or the buyer's customer number, is reported as such; any
     * other difference names the buyer's first name as expected value, when it has one.
     *
     * @return NameDivergence|null
     */
    public function nameDivergence(?string $invoiceName, BuyerMasterData $buyer): ?array
    {
        $ending = $this->incompleteNameEnding((string) $invoiceName);
        if ($ending !== null) {
            return ['reason' => 'name_incomplete', 'printed' => $ending];
        }

        $candidates = $this->buyerNames($buyer);
        $invoiceFullName = $this->withoutLegalFormSuffix($this->nameParts($invoiceName ?? ''));

        foreach ($candidates as $candidate) {
            $candidateFullName = $this->withoutLegalFormSuffix($this->nameParts($candidate));
            if ($invoiceFullName !== [] && $invoiceFullName === $candidateFullName) {
                return null;
            }
        }

        preg_match_all('/\d+/', implode(' ', $candidates), $knownNumbers);
        preg_match_all('/\d+/', (string) $invoiceName, $printedNumbers);
        $customerNumber = trim((string) $buyer->customerNumber);
        foreach ($printedNumbers[0] as $number) {
            if ($number === $customerNumber || ! in_array($number, $knownNumbers[0], true)) {
                return ['reason' => 'name_contains_unknown_number', 'printed' => $number];
            }
        }

        return ['reason' => 'name_differs_from_master_data']
            + ($candidates !== [] ? ['expected' => $candidates[0]] : []);
    }

    /**
     * Corroborate a separate consignee (ADR 0023): its address must match one of the buyer's addresses of
     * `$addressRoles` (`delivery`, `billing`, searched in that order) and its name must pass the name check against
     * the name kept on that address (`address` in `$nameSources`) or against the buyer's names (`buyer`). Without
     * name sources the address alone decides. Null when the consignee has no address.
     *
     * @param  list<string>  $addressRoles
     * @param  list<string>  $nameSources
     * @return AddressMatch|null
     */
    public function corroborateConsignee(
        Party $consignee,
        BuyerMasterData $buyer,
        array $addressRoles,
        array $nameSources,
    ): ?array {
        $tiers = [];
        foreach ($addressRoles as $role) {
            $tiers[] = match ($role) {
                'delivery' => $buyer->deliveryAddresses,
                'billing' => $buyer->billingAddresses,
                default => [],
            };
        }

        $acceptsName = $nameSources === [] ? null : function (BuyerMasterDataAddress $address) use (
            $consignee,
            $buyer,
            $nameSources,
        ): bool {
            $candidates = [];
            if (in_array('address', $nameSources, true)) {
                $candidates[] = $address->name;
            }
            if (in_array('buyer', $nameSources, true)) {
                array_push($candidates, $buyer->name, ...$buyer->alternativeNames);
            }

            return $this->nameMatchesAny($consignee->name, $candidates);
        };

        return $this->findAddressAmongTiers($consignee->address, $buyer, $tiers, $acceptsName);
    }

    /**
     * The last word of a name that broke off (`e-billing.corroboration.name_incomplete_endings`, or a trailing
     * hyphen): master data may hold the same cut name, so this check does not depend on it.
     */
    private function incompleteNameEnding(string $name): ?string
    {
        $name = trim($name);
        if (str_ends_with($name, '-')) {
            return '-';
        }

        $lastWord = mb_strtolower(Str::afterLast($name, ' '));
        $endings = array_map(mb_strtolower(...), config('e-billing.corroboration.name_incomplete_endings', []));

        return in_array($lastWord, $endings, true) ? $lastWord : null;
    }

    /**
     * The buyer's non-empty names in order: name, alternative names, then each billing address name alone and with
     * its additional line.
     *
     * @return list<string>
     */
    private function buyerNames(BuyerMasterData $buyer): array
    {
        $names = [$buyer->name, ...$buyer->alternativeNames];
        foreach ($buyer->billingAddresses as $address) {
            $names[] = $address->name;
            if (filled($address->name) && filled($address->line2)) {
                $names[] = $address->name.' '.$address->line2;
            }
        }

        return array_values(array_unique(array_filter(
            array_map(static fn (?string $name): string => trim((string) $name), $names),
            static fn (string $name): bool => $name !== '',
        )));
    }

    /**
     * @param  list<?string>  $candidates
     */
    private function nameMatchesAny(?string $invoiceName, array $candidates): bool
    {
        $invoiceParts = $this->nameParts($invoiceName ?? '');
        $invoiceTokens = $this->significantTokensOf($invoiceParts);
        $invoiceFullName = $this->withoutLegalFormSuffix($invoiceParts);

        foreach ($candidates as $candidate) {
            if (! is_string($candidate) || trim($candidate) === '') {
                continue;
            }

            $candidateParts = $this->nameParts($candidate);
            $candidateTokens = $this->significantTokensOf($candidateParts);

            if ($invoiceTokens !== [] && $candidateTokens !== []) {
                $corroborates = array_intersect($invoiceTokens, $candidateTokens) !== [];
            } else {
                $corroborates = $invoiceFullName !== []
                    && $invoiceFullName === $this->withoutLegalFormSuffix($candidateParts);
            }

            if ($corroborates) {
                return true;
            }
        }

        return false;
    }

    /**
     * Compare VAT identifiers when both sides are present.
     *
     * @return bool|null true = agree, false = diverge, null = not comparable
     */
    public function compareVat(?string $invoiceVat, ?string $masterDataVat): ?bool
    {
        $left = VatIdNormalizer::normalize($invoiceVat);
        $right = VatIdNormalizer::normalize($masterDataVat);

        if ($left === null || $right === null) {
            return null;
        }

        return strcasecmp($left, $right) === 0;
    }

    /**
     * Compare country codes when both sides are present.
     *
     * Invoice country must appear on at least one billing address of the buyer.
     *
     * @return bool|null true = agree, false = diverge, null = not comparable
     */
    public function compareCountry(?string $invoiceCountry, BuyerMasterData $buyer): ?bool
    {
        $invoice = $this->normalizeCountryCode($invoiceCountry);

        if ($invoice === null) {
            return null;
        }

        $knownCountries = [];
        foreach ($buyer->billingAddresses as $address) {
            $known = $this->normalizeCountryCode($address->countryCode);
            if ($known !== null) {
                $knownCountries[$known] = true;
            }
        }

        if ($knownCountries === []) {
            // No master-data country to compare — not a divergence (#25).
            return null;
        }

        return isset($knownCountries[$invoice]);
    }

    /**
     * Existence check of the parsed buyer address among the buyer's billing addresses.
     *
     * @return AddressMatch|null null when invoice address is empty
     */
    public function findMatchingAddress(?InvoiceAddress $invoiceAddress, BuyerMasterData $buyer): ?array
    {
        return $this->findAddressAmongTiers($invoiceAddress, $buyer, [$buyer->billingAddresses]);
    }

    /**
     * A match without divergence in a later tier wins over an earlier tier's divergent one (#96). `$accepts`
     * narrows the candidate addresses, e.g. to those whose name passes ({@see self::corroborateConsignee()}).
     *
     * @param  list<list<BuyerMasterDataAddress>>  $tiers
     * @param  (callable(BuyerMasterDataAddress): bool)|null  $accepts
     * @return AddressMatch|null
     */
    private function findAddressAmongTiers(
        ?InvoiceAddress $invoiceAddress,
        BuyerMasterData $buyer,
        array $tiers,
        ?callable $accepts = null,
    ): ?array {
        if ($invoiceAddress === null || $invoiceAddress->isEmpty()) {
            return null;
        }

        $firstDivergentMatch = null;
        foreach ($tiers as $addresses) {
            if ($accepts !== null) {
                $addresses = array_values(array_filter($addresses, $accepts));
            }

            $match = $this->findFingerprintAmong($invoiceAddress, $buyer, $addresses);
            if ($match === null) {
                continue;
            }

            if (! isset($match['divergence'])) {
                return $match;
            }

            $firstDivergentMatch ??= $match;
        }

        return $firstDivergentMatch ?? [
            'exists' => false,
            'matched_id' => $buyer->party->id,
        ];
    }

    /**
     * The lowercased ASCII words of a name in printed order, without punctuation.
     *
     * @return list<string>
     */
    private function nameParts(string $name): array
    {
        $folded = Str::lower(Str::ascii($name));
        $stripped = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $folded) ?? '';

        return preg_split('/\s+/u', trim($stripped), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * @param  list<string>  $parts
     * @return list<string>
     */
    private function significantTokensOf(array $parts): array
    {
        $minLength = (int) config('e-billing.corroboration.name_min_token_length', 4);
        $stopWords = $this->legalFormStopWords();

        return array_values(array_unique(array_filter(
            $parts,
            fn (string $part): bool => mb_strlen($part) >= $minLength && ! isset($stopWords[$part]),
        )));
    }

    /**
     * The parts without the trailing legal-form stop words ("abc gmbh co kg" → "abc"), keeping at least the first
     * part: a short name may itself be a stop word ("AB GmbH").
     *
     * @param  list<string>  $parts
     * @return list<string>
     */
    private function withoutLegalFormSuffix(array $parts): array
    {
        $stopWords = $this->legalFormStopWords();
        while (count($parts) > 1 && isset($stopWords[$parts[count($parts) - 1]])) {
            array_pop($parts);
        }

        return $parts;
    }

    /**
     * Street, postal code and country must match exactly; the city must match word for word, or one city must
     * contain the other as whole words ("Town / Region" against "Town"); a city missing on either side is not
     * compared (#25). A city that only contains the other and differing additional address lines never block the
     * match: they are a master-data divergence, information only, returned in `divergence` (#96). An address
     * without divergence is preferred over the first one with. Null when no address matches.
     *
     * @param  list<BuyerMasterDataAddress>  $addresses
     * @return AddressMatch|null
     */
    private function findFingerprintAmong(
        InvoiceAddress $invoiceAddress,
        BuyerMasterData $buyer,
        array $addresses,
    ): ?array {
        $invoiceFingerprint = $this->postalFingerprint(
            $invoiceAddress->line1,
            $invoiceAddress->postal_code,
            $invoiceAddress->country_code,
        );
        $invoiceCityWords = $this->cityWords($invoiceAddress->city);
        $invoiceLines = $this->normalizedAdditionalLines($invoiceAddress->line2);

        $firstDivergentMatch = null;
        foreach ($addresses as $address) {
            $fingerprint = $this->postalFingerprint($address->line1, $address->postalCode, $address->countryCode);
            if ($fingerprint !== $invoiceFingerprint) {
                continue;
            }

            $divergence = [];

            $masterCityWords = $this->cityWords($address->city);
            if ($masterCityWords !== [] && $invoiceCityWords !== [] && $masterCityWords !== $invoiceCityWords) {
                if (! $this->containsWords($invoiceCityWords, $masterCityWords)
                    && ! $this->containsWords($masterCityWords, $invoiceCityWords)) {
                    continue;
                }
                $divergence['city'] = trim((string) $address->city);
            }

            if ($this->normalizedAdditionalLines($address->line2) !== $invoiceLines) {
                $divergence['additional_lines'] = implode(', ', $this->lines($address->line2, trim(...)));
            }

            $match = [
                'exists' => true,
                'matched_id' => $address->reference ?? $buyer->party->id,
            ];

            if ($divergence === []) {
                return $match;
            }

            $firstDivergentMatch ??= $match + ['divergence' => $divergence];
        }

        return $firstDivergentMatch;
    }

    /**
     * Street and postal code trimmed, country upper-cased; empty parts are null.
     *
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function postalFingerprint(?string $street, ?string $postalCode, ?string $countryCode): array
    {
        $trimmed = static fn (?string $value): ?string => trim((string) $value) !== '' ? trim((string) $value) : null;

        return [$trimmed($street), $trimmed($postalCode), $this->normalizeCountryCode($countryCode)];
    }

    /**
     * @return list<string>
     */
    private function cityWords(?string $value): array
    {
        return preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($value ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    /**
     * Whether `$needle` occurs in `$haystack` as a contiguous run of whole words.
     *
     * @param  list<string>  $haystack
     * @param  list<string>  $needle
     */
    private function containsWords(array $haystack, array $needle): bool
    {
        $length = count($needle);
        if ($length === 0) {
            return false;
        }

        for ($offset = 0; $offset + $length <= count($haystack); $offset++) {
            if (array_slice($haystack, $offset, $length) === $needle) {
                return true;
            }
        }

        return false;
    }

    /**
     * Additional lines compared case-, whitespace- and order-insensitively, ignoring surrounding punctuation and
     * symbols such as the dashes in "-Accounts Payable-".
     *
     * @return list<string>
     */
    private function normalizedAdditionalLines(?string $lines): array
    {
        $normalized = $this->lines($lines, $this->normalizedLine(...));
        sort($normalized);

        return $normalized;
    }

    /**
     * The non-empty lines of a multi-line value, each passed through `$transform`.
     *
     * @param  callable(string): string  $transform
     * @return list<string>
     */
    private function lines(?string $value, callable $transform): array
    {
        return array_values(array_filter(
            array_map($transform, preg_split('/\R/u', $value ?? '') ?: []),
            static fn (string $line): bool => $line !== '',
        ));
    }

    /**
     * Lower-cased, whitespace collapsed, surrounding punctuation and symbols dropped; '' when empty.
     */
    private function normalizedLine(?string $line): string
    {
        $line = preg_replace('/^[\p{P}\p{S}\s]+|[\p{P}\p{S}\s]+$/u', '', mb_strtolower($line ?? '')) ?? '';

        return preg_replace('/\s+/u', ' ', $line) ?? '';
    }

    /**
     * @return array<string, true>
     */
    private function legalFormStopWords(): array
    {
        $configured = config('e-billing.corroboration.name_legal_form_stop_words', []);
        if (! is_array($configured)) {
            $configured = [];
        }

        $map = [];
        foreach ($configured as $word) {
            if (! is_string($word) || $word === '') {
                continue;
            }
            $map[Str::lower(Str::ascii($word))] = true;
        }

        return $map;
    }

    private function normalizeCountryCode(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = strtoupper(trim($value));

        return $trimmed === '' ? null : $trimmed;
    }
}
