<?php

namespace App\Domain\Services\Stock;

use App\Domain\Services\Stock\Contracts\StockOperatorInterface;
use App\Enums\ReceiptTypeEnum;

class PurchaseStockOperator implements StockOperatorInterface
{

    /**
     * @inheritDoc
     */
    public function getOperator(string $receiptType, bool $add = true): string
    {
        if ($add) {
            return ReceiptTypeEnum::isCreditNote($receiptType) ? self::OPERATOR_SUBTRACT : self::OPERATOR_ADD;
        }

        return ReceiptTypeEnum::isCreditNote($receiptType) ? self::OPERATOR_ADD : self::OPERATOR_SUBTRACT;
    }
}