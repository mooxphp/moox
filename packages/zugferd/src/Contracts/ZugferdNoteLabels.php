<?php

declare(strict_types=1);

namespace Moox\Zugferd\Contracts;

/**
 * Labels the converter prefixes to the free-text notes it composes (line notes BT-127, the REG note with the
 * commercial register), and how a date is written in them. Bind your own implementation to emit them in the
 * invoice language.
 */
interface ZugferdNoteLabels
{
    /**
     * A date as given on the invoice (Y-m-d) written for the note text.
     */
    public function date(string $value): string;

    /**
     * A quantity written for the note text (e.g. a partial delivery's quantity).
     */
    public function quantity(float $value): string;

    public function purchaseOrder(): string;

    public function orderDate(): string;

    public function despatchAdvice(): string;

    public function consignee(): string;

    /** Prefix of the REG note that repeats the seller legal registration identifier (BT-30). */
    public function legalRegistration(): string;
}
