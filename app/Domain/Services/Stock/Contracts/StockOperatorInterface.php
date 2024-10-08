<?php

namespace App\Domain\Services\Stock\Contracts;

interface StockOperatorInterface
{
    public const OPERATOR_ADD = 'Suma';
    public const OPERATOR_SUBTRACT = 'Resta';

    /**
     * Get the operator for the stock movement.
     *
     * @param string $receiptType The type of the receipt.
     * @param bool $add Whether to add or subtract the stock.
     * @return string The operator for the stock movement.
     */
    public function getOperator(string $receiptType, bool $add = true): string;
}