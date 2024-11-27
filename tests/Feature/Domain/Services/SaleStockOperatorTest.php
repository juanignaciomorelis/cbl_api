<?php

namespace Tests\Feature\Domain\Services;

use App\Domain\Services\Stock\SaleStockOperator;
use App\Enums\ReceiptTypeEnum;
use Tests\TestCase;

class SaleStockOperatorTest extends TestCase
{
    private SaleStockOperator $saleStockOperator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->saleStockOperator = new SaleStockOperator();
    }

    public function testGetOperator_whenAddTrueAndIsCreditNoteTrue_shouldReturnAdd(): void
    {
        $operator = $this->saleStockOperator->getOperator(ReceiptTypeEnum::NCE->value, true);

        $this->assertEquals(SaleStockOperator::OPERATOR_ADD, $operator);
    }

    public function testGetOperator_whenAddTrueAndIsCreditNoteFalse_shouldReturnSubtract(): void
    {
        $operator = $this->saleStockOperator->getOperator(ReceiptTypeEnum::FCE->value, true);

        $this->assertEquals(SaleStockOperator::OPERATOR_SUBTRACT, $operator);
    }

    public function testGetOperator_whenAddFalseAndIsCreditNoteTrue_shouldReturnSubtract(): void
    {
        $operator = $this->saleStockOperator->getOperator(ReceiptTypeEnum::NCE->value, false);

        $this->assertEquals(SaleStockOperator::OPERATOR_SUBTRACT, $operator);
    }

    public function testGetOperator_whenAddFalseAndIsCreditNoteFalse_shouldReturnAdd(): void
    {
        $operator = $this->saleStockOperator->getOperator(ReceiptTypeEnum::FCE->value, false);

        $this->assertEquals(SaleStockOperator::OPERATOR_ADD, $operator);
    }
}