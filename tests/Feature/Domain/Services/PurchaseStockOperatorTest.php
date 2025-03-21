<?php

namespace Tests\Feature\Domain\Services;

use App\Domain\Services\Stock\Contracts\StockOperatorInterface;
use App\Domain\Services\Stock\PurchaseStockOperator;
use App\Enums\ReceiptTypeEnum;
use Tests\TestCase;

class PurchaseStockOperatorTest extends TestCase
{
    private $purchaseStockOperator;

    protected function setUp(): void
    {
        $this->purchaseStockOperator = new PurchaseStockOperator();
    }

    public function testCaseIsCreditNoteReceiptTypeAndAddIsTrue()
    {
        $receiptType = ReceiptTypeEnum::NCA->value;
        $operator = $this->purchaseStockOperator->getOperator($receiptType);
        $this->assertEquals(StockOperatorInterface::OPERATOR_SUBTRACT, $operator);
    }

    public function testCaseIsNotCreditNoteReceiptTypeAndAddIsTrue()
    {
        $receiptType = ReceiptTypeEnum::FCA->value;
        $operator = $this->purchaseStockOperator->getOperator($receiptType);
        $this->assertEquals(StockOperatorInterface::OPERATOR_ADD, $operator);
    }

    public function testCaseIsCreditNoteReceiptTypeAndAddIsFalse()
    {
        $receiptType = ReceiptTypeEnum::NCA->value;
        $operator = $this->purchaseStockOperator->getOperator($receiptType, false);
        $this->assertEquals(StockOperatorInterface::OPERATOR_ADD, $operator);
    }

    public function testCaseIsNotCreditNoteReceiptTypeAndAddIsFalse()
    {
        $receiptType = ReceiptTypeEnum::FCA->value;
        $operator = $this->purchaseStockOperator->getOperator($receiptType, false);
        $this->assertEquals(StockOperatorInterface::OPERATOR_SUBTRACT, $operator);
    }
}