<?php

namespace Dynamic\Foxy\Parser\Foxy;

use SilverStripe\View\ArrayData;

/**
 * Interface for parsing Foxy transaction data from various sources (XML, JSON).
 */
interface TransactionInterface
{
    /**
     * Check if the transaction data exists and is valid.
     */
    public function exists(): bool;

    /**
     * Return parsed transaction data as ArrayData containing:
     * - transaction: ArrayData with transaction fields
     * - products: ArrayList of product details
     * - discounts: ArrayList of discount details
     * - custom_fields: ArrayList of custom field data
     */
    public function getParsedTransactionData(): ArrayData;

    /**
     * Get the original encrypted/raw data received from Foxy.
     */
    public function getEncryptedData(): ?string;
}
